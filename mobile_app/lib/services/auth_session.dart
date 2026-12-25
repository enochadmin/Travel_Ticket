import 'dart:async';

import 'package:flutter/foundation.dart' show TargetPlatform, defaultTargetPlatform, kDebugMode;
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../core/constants/api_config.dart';
import '../models/admin_models.dart';
import '../models/user_model.dart';
import 'api_client.dart';

class AuthSession extends ChangeNotifier {
  static const _keyToken = 'eec_auth_token';
  static const _keyServerUrl = 'eec_server_url';
  static const _keyThemeMode = 'eec_theme_mode';
  static const _keyCachedPhone = 'eec_cached_phone';
  static const _keyLastActivityMs = 'eec_last_activity_ms';

  final http.Client? httpClient;
  final Duration? inactivityTimeoutOverride;

  AuthSession({
    this.httpClient,
    this.inactivityTimeoutOverride,
  });

  SharedPreferences? _prefs;
  String? _token;
  AppUser? _user;
  String? _cachedPhone;
  String _baseUrl = ApiConfig.defaultBaseUrl;
  static const String inactivitySignedOutMessage =
      'You have been signed out, please sign in again.';

  ThemeMode _themeMode = ThemeMode.light;
  int _unreadNotifications = 0;
  int _pendingCommercialCount = 0;
  bool _initialized = false;
  AppUpdateInfo? _availableUpdate;
  bool _updateDismissed = false;
  Duration _inactivityTimeout = const Duration(
    seconds: ApiConfig.defaultInactivitySeconds,
  );
  DateTime _lastActivityAt = DateTime.now();
  DateTime? _lastPersistedActivityAt;
  String? _sessionNotice;
  bool _showInactivityPopup = false;

  late final ApiClient api = ApiClient(
    baseUrlProvider: () => _baseUrl,
    tokenProvider: () => _token,
    onUnauthorized: _handleServerUnauthorized,
    httpClient: httpClient,
  );

  bool get isInitialized => _initialized;
  bool get isAuthenticated => _token != null && _token!.isNotEmpty && _user != null;
  AppUser? get user => _user;
  String? get cachedPhone => _cachedPhone;
  String get baseUrl => _baseUrl;
  ThemeMode get themeMode => _themeMode;
  int get unreadNotifications => _unreadNotifications;
  int get pendingCommercialCount => _pendingCommercialCount;
  AppUpdateInfo? get availableUpdate => _availableUpdate;
  Duration get inactivityTimeout => inactivityTimeoutOverride ?? _inactivityTimeout;
  DateTime get lastActivityAt => _lastActivityAt;
  String? get sessionNotice => _sessionNotice;
  bool get showInactivityPopup => _showInactivityPopup;
  bool get hasUpdateAvailable =>
      _availableUpdate != null &&
      _availableUpdate!.isNewerThan(
        currentVersion: ApiConfig.appVersion,
        currentBuild: ApiConfig.appBuildNumber,
      );
  bool get shouldPromptUpdate => hasUpdateAvailable && (!_updateDismissed || _availableUpdate!.forceUpdate);

  void _handleServerUnauthorized(String? reason, String message) {
    if (!isAuthenticated) return;
    final isInactivity = reason == 'inactivity_timeout';
    final notice = isInactivity
        ? inactivitySignedOutMessage
        : 'Your session has expired. Please sign in again.';
    unawaited(_expireLocalSession(notice: notice, showInactivityPopup: isInactivity));
  }

  Future<void> _expireLocalSession({
    required String notice,
    bool showInactivityPopup = false,
  }) async {
    await _clearAuthOnly();
    _sessionNotice = notice;
    _showInactivityPopup = showInactivityPopup;
    notifyListeners();
  }

  void acknowledgeInactivityPopup() {
    if (_showInactivityPopup) {
      _showInactivityPopup = false;
    }
  }

  void clearSessionNotice() {
    if (_sessionNotice != null || _showInactivityPopup) {
      _sessionNotice = null;
      _showInactivityPopup = false;
      notifyListeners();
    }
  }

  Future<void> initialize() async {
    _prefs = await SharedPreferences.getInstance();
    if (kDebugMode) {
      final savedUrl = _prefs?.getString(_keyServerUrl);
      if (savedUrl != null && savedUrl.isNotEmpty) {
        _baseUrl = ApiConfig.normalizeBaseUrl(savedUrl);
      }
    } else {
      // Production release builds always use the compiled production URL and
      // purge any stale dev/LAN server URL left over from prior test installs.
      _baseUrl = ApiConfig.defaultBaseUrl;
      await _prefs?.remove(_keyServerUrl);
    }

    final savedTheme = _prefs?.getString(_keyThemeMode);
    if (savedTheme == 'dark') {
      _themeMode = ThemeMode.dark;
    }

    _cachedPhone = _prefs?.getString(_keyCachedPhone);
    _token = _prefs?.getString(_keyToken);

    final savedLastMs = _prefs?.getInt(_keyLastActivityMs);
    if (_token != null && _token!.isNotEmpty && savedLastMs != null) {
      final last = DateTime.fromMillisecondsSinceEpoch(savedLastMs);
      if (DateTime.now().difference(last) >= inactivityTimeout) {
        await _clearAuthOnly();
        _sessionNotice = inactivitySignedOutMessage;
        _showInactivityPopup = true;
      }
    }

    if (_token != null && _token!.isNotEmpty) {
      try {
        final me = await api.me();
        _user = me.user;
        _applyServerTimeout(me.inactivityTimeoutSeconds);
        if (me.cachedPhone != null && me.cachedPhone!.isNotEmpty) {
          _cachedPhone = me.cachedPhone;
          await _prefs?.setString(_keyCachedPhone, me.cachedPhone!);
        }
        _unreadNotifications = me.unreadCount;
        await _touchActivity(persist: true);
      } on ApiException catch (e) {
        if (e.statusCode == 401 || e.statusCode == 403) {
          await _clearAuthOnly();
          if (e.statusCode == 401) {
            _sessionNotice = e.message;
          }
        }
      } catch (_) {
        await _clearAuthOnly();
      }
    }

    _initialized = true;
    notifyListeners();
    unawaited(_checkForUpdatesSilently());
  }

  void _applyServerTimeout(int? seconds) {
    if (inactivityTimeoutOverride != null) return;
    if (seconds != null && seconds >= 30) {
      _inactivityTimeout = Duration(seconds: seconds);
    }
  }

  Future<void> _touchActivity({bool persist = false}) async {
    final now = DateTime.now();
    _lastActivityAt = now;
    if (persist ||
        _lastPersistedActivityAt == null ||
        now.difference(_lastPersistedActivityAt!) >= const Duration(seconds: 10)) {
      _lastPersistedActivityAt = now;
      await _prefs?.setInt(_keyLastActivityMs, now.millisecondsSinceEpoch);
    }
  }

  void recordUserActivity({bool persist = false}) {
    if (!isAuthenticated) return;
    unawaited(_touchActivity(persist: persist));
  }

  bool isSessionTimedOut() {
    if (!isAuthenticated) return false;
    return DateTime.now().difference(_lastActivityAt) >= inactivityTimeout;
  }

  Future<void> signIn(String email, String password) async {
    _sessionNotice = null;
    _showInactivityPopup = false;
    final result = await api.login(email, password);
    _token = result.token;
    _user = result.user;
    _unreadNotifications = result.unreadNotificationsCount;
    _applyServerTimeout(result.inactivityTimeoutSeconds);
    await _touchActivity(persist: true);

    await _prefs?.setString(_keyToken, result.token);
    if (result.cachedPhone != null && result.cachedPhone!.isNotEmpty) {
      _cachedPhone = result.cachedPhone;
      await _prefs?.setString(_keyCachedPhone, result.cachedPhone!);
    }
    notifyListeners();
  }

  Future<void> refreshMe() async {
    if (_token == null) return;
    final me = await api.me();
    _user = me.user;
    _unreadNotifications = me.unreadCount;
    _applyServerTimeout(me.inactivityTimeoutSeconds);
    if (me.cachedPhone != null && me.cachedPhone!.isNotEmpty) {
      _cachedPhone = me.cachedPhone;
      await _prefs?.setString(_keyCachedPhone, me.cachedPhone!);
    }
    await _touchActivity(persist: true);
    notifyListeners();
  }

  void updateUnreadCount(int count) {
    if (_unreadNotifications != count) {
      _unreadNotifications = count;
      notifyListeners();
    }
  }

  void updatePendingCommercialCount(int count) {
    final safe = count < 0 ? 0 : count;
    if (_pendingCommercialCount != safe) {
      _pendingCommercialCount = safe;
      notifyListeners();
    }
  }

  Future<void> saveCachedPhone(String? phone) async {
    if (phone == null || phone.trim().isEmpty) return;
    _cachedPhone = phone.trim();
    await _prefs?.setString(_keyCachedPhone, _cachedPhone!);
  }

  Future<void> setBaseUrl(String rawUrl) async {
    _baseUrl = ApiConfig.normalizeBaseUrl(rawUrl);
    await _prefs?.setString(_keyServerUrl, _baseUrl);
    _updateDismissed = false;
    notifyListeners();
    unawaited(_checkForUpdatesSilently());
  }

  Future<AppUpdateInfo?> checkForUpdates({bool resetDismissed = false}) async {
    final platform = defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android';
    final info = await api.fetchAppVersion(platform: platform);
    _availableUpdate = info;
    if (resetDismissed) {
      _updateDismissed = false;
    }
    notifyListeners();
    return info;
  }

  Future<void> _checkForUpdatesSilently() async {
    try {
      await checkForUpdates();
    } catch (_) {
      // Non-fatal: offline or endpoints without /app-version simply stay quiet.
    }
  }

  void dismissUpdatePrompt() {
    if (_availableUpdate?.forceUpdate == true) return;
    _updateDismissed = true;
    notifyListeners();
  }

  Future<String> startImpersonation(int userId) async {
    final result = await api.startImpersonation(userId);
    _token = result.token;
    _user = result.user;
    await _prefs?.setString(_keyToken, result.token);
    await _touchActivity(persist: true);
    try {
      final me = await api.me();
      _user = me.user;
      _unreadNotifications = me.unreadCount;
    } catch (_) {
      _unreadNotifications = 0;
    }
    notifyListeners();
    return result.message;
  }

  Future<String> exitImpersonation() async {
    final result = await api.exitImpersonation();
    _token = result.token;
    _user = result.user;
    await _prefs?.setString(_keyToken, result.token);
    await _touchActivity(persist: true);
    try {
      final me = await api.me();
      _user = me.user;
      _unreadNotifications = me.unreadCount;
    } catch (_) {
      _unreadNotifications = 0;
    }
    notifyListeners();
    return result.message;
  }

  Future<void> toggleThemeMode() async {
    _themeMode = _themeMode == ThemeMode.dark ? ThemeMode.light : ThemeMode.dark;
    await _prefs?.setString(_keyThemeMode, _themeMode == ThemeMode.dark ? 'dark' : 'light');
    notifyListeners();
  }

  Future<void> signOutDueToInactivity() async {
    if (!isAuthenticated) return;
    await signOut(
      notice: inactivitySignedOutMessage,
      showInactivityPopup: true,
    );
  }

  Future<void> signOut({String? notice, bool showInactivityPopup = false}) async {
    try {
      if (_token != null && _token!.isNotEmpty) {
        await api.logout();
      }
    } catch (_) {
      // Ignore network errors on sign out
    }
    await _clearAuthOnly();
    _sessionNotice = notice;
    _showInactivityPopup = showInactivityPopup;
    notifyListeners();
  }

  Future<void> _clearAuthOnly() async {
    _token = null;
    _user = null;
    _unreadNotifications = 0;
    _pendingCommercialCount = 0;
    await _prefs?.remove(_keyToken);
    await _prefs?.remove(_keyLastActivityMs);
  }
}
