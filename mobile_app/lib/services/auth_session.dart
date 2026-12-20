import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../core/constants/api_config.dart';
import '../models/user_model.dart';
import 'api_client.dart';

class AuthSession extends ChangeNotifier {
  static const _keyToken = 'eec_auth_token';
  static const _keyServerUrl = 'eec_server_url';
  static const _keyThemeMode = 'eec_theme_mode';
  static const _keyCachedPhone = 'eec_cached_phone';

  final http.Client? httpClient;

  AuthSession({this.httpClient});

  SharedPreferences? _prefs;
  String? _token;
  AppUser? _user;
  String? _cachedPhone;
  String _baseUrl = ApiConfig.defaultBaseUrl;
  ThemeMode _themeMode = ThemeMode.light;
  int _unreadNotifications = 0;
  bool _initialized = false;

  late final ApiClient api = ApiClient(
    baseUrlProvider: () => _baseUrl,
    tokenProvider: () => _token,
    httpClient: httpClient,
  );

  bool get isInitialized => _initialized;
  bool get isAuthenticated => _token != null && _token!.isNotEmpty && _user != null;
  AppUser? get user => _user;
  String? get cachedPhone => _cachedPhone;
  String get baseUrl => _baseUrl;
  ThemeMode get themeMode => _themeMode;
  int get unreadNotifications => _unreadNotifications;

  Future<void> initialize() async {
    _prefs = await SharedPreferences.getInstance();
    final savedUrl = _prefs?.getString(_keyServerUrl);
    if (savedUrl != null && savedUrl.isNotEmpty) {
      _baseUrl = ApiConfig.normalizeBaseUrl(savedUrl);
    }

    final savedTheme = _prefs?.getString(_keyThemeMode);
    if (savedTheme == 'dark') {
      _themeMode = ThemeMode.dark;
    }

    _cachedPhone = _prefs?.getString(_keyCachedPhone);
    _token = _prefs?.getString(_keyToken);

    if (_token != null && _token!.isNotEmpty) {
      try {
        final me = await api.me();
        _user = me.user;
        if (me.cachedPhone != null && me.cachedPhone!.isNotEmpty) {
          _cachedPhone = me.cachedPhone;
          await _prefs?.setString(_keyCachedPhone, me.cachedPhone!);
        }
        _unreadNotifications = me.unreadCount;
      } on ApiException catch (e) {
        if (e.statusCode == 401 || e.statusCode == 403) {
          await _clearAuthOnly();
        }
      } catch (_) {
        // Keep token on transient offline launch so user can retry or inspect settings
        await _clearAuthOnly();
      }
    }

    _initialized = true;
    notifyListeners();
  }

  Future<void> signIn(String email, String password) async {
    final result = await api.login(email, password);
    _token = result.token;
    _user = result.user;
    _unreadNotifications = result.unreadNotificationsCount;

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
    if (me.cachedPhone != null && me.cachedPhone!.isNotEmpty) {
      _cachedPhone = me.cachedPhone;
      await _prefs?.setString(_keyCachedPhone, me.cachedPhone!);
    }
    notifyListeners();
  }

  void updateUnreadCount(int count) {
    if (_unreadNotifications != count) {
      _unreadNotifications = count;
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
    notifyListeners();
  }

  Future<void> toggleThemeMode() async {
    _themeMode = _themeMode == ThemeMode.dark ? ThemeMode.light : ThemeMode.dark;
    await _prefs?.setString(_keyThemeMode, _themeMode == ThemeMode.dark ? 'dark' : 'light');
    notifyListeners();
  }

  Future<void> signOut() async {
    try {
      if (_token != null && _token!.isNotEmpty) {
        await api.logout();
      }
    } catch (_) {
      // Ignore network errors on sign out
    }
    await _clearAuthOnly();
    notifyListeners();
  }

  Future<void> _clearAuthOnly() async {
    _token = null;
    _user = null;
    _unreadNotifications = 0;
    await _prefs?.remove(_keyToken);
  }
}
