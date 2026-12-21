import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../services/auth_session.dart';
import '../theme/app_theme.dart';

class InactivityGuard extends StatefulWidget {
  final AuthSession session;
  final GlobalKey<NavigatorState>? navigatorKey;
  final Widget child;

  const InactivityGuard({
    super.key,
    required this.session,
    this.navigatorKey,
    required this.child,
  });

  static bool hasAncestor(BuildContext context) {
    return context.findAncestorStateOfType<_InactivityGuardState>() != null;
  }

  @override
  State<InactivityGuard> createState() => _InactivityGuardState();
}

class _InactivityGuardState extends State<InactivityGuard> with WidgetsBindingObserver {
  static const Duration _warningLead = Duration(seconds: 15);

  Timer? _warningTimer;
  Timer? _logoutTimer;
  DateTime _lastResetAt = DateTime.fromMillisecondsSinceEpoch(0);
  bool _warningVisible = false;
  bool _signingOut = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    HardwareKeyboard.instance.addHandler(_onKeyEvent);
    _scheduleTimers(fromNow: true);
  }

  @override
  void didUpdateWidget(covariant InactivityGuard oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.session != widget.session) {
      _scheduleTimers(fromNow: true);
    }
  }

  @override
  void dispose() {
    _cancelTimers();
    WidgetsBinding.instance.removeObserver(this);
    HardwareKeyboard.instance.removeHandler(_onKeyEvent);
    super.dispose();
  }

  bool _onKeyEvent(KeyEvent event) {
    if (event is KeyDownEvent) {
      _onActivityDetected();
    }
    return false;
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (!widget.session.isAuthenticated) return;

    if (state == AppLifecycleState.paused || state == AppLifecycleState.inactive) {
      widget.session.recordUserActivity(persist: true);
    } else if (state == AppLifecycleState.resumed) {
      if (widget.session.isSessionTimedOut()) {
        _triggerTimeoutSignOut();
      } else {
        final elapsed = DateTime.now().difference(widget.session.lastActivityAt);
        final remaining = widget.session.inactivityTimeout - elapsed;
        _scheduleTimers(remainingOverride: remaining);
      }
    }
  }

  void _cancelTimers() {
    _warningTimer?.cancel();
    _warningTimer = null;
    _logoutTimer?.cancel();
    _logoutTimer = null;
  }

  void _onActivityDetected() {
    if (!widget.session.isAuthenticated || _signingOut) return;

    final now = DateTime.now();
    if (!_warningVisible && now.difference(_lastResetAt) < const Duration(seconds: 2)) {
      return;
    }

    _lastResetAt = now;
    widget.session.recordUserActivity();

    if (_warningVisible) {
      _dismissWarningDialog();
    }
    _scheduleTimers(fromNow: true);
  }

  void _scheduleTimers({bool fromNow = false, Duration? remainingOverride}) {
    _cancelTimers();
    if (!widget.session.isAuthenticated) return;

    final total = remainingOverride ??
        (fromNow ? widget.session.inactivityTimeout : widget.session.inactivityTimeout);

    if (total <= Duration.zero) {
      _triggerTimeoutSignOut();
      return;
    }

    _logoutTimer = Timer(total, _triggerTimeoutSignOut);

    if (total > _warningLead + const Duration(seconds: 5)) {
      _warningTimer = Timer(total - _warningLead, _showWarningDialog);
    }
  }

  void _showWarningDialog() {
    if (!mounted || _warningVisible || _signingOut || !widget.session.isAuthenticated) {
      return;
    }

    final dialogContext = widget.navigatorKey?.currentContext ?? context;
    if (!dialogContext.mounted) return;

    _warningVisible = true;
    showDialog<void>(
      context: dialogContext,
      barrierDismissible: true,
      builder: (ctx) => AlertDialog(
        title: const Row(
          children: [
            Icon(Icons.schedule, color: EecColors.amber, size: 22),
            SizedBox(width: 10),
            Expanded(child: Text('Session Expiring')),
          ],
        ),
        content: const Text(
          'No activity detected. For security, you will be signed out in 15 seconds unless you continue.',
        ),
        actions: [
          TextButton(
            onPressed: () {
              Navigator.of(ctx).pop();
              _triggerTimeoutSignOut();
            },
            child: const Text('Sign Out Now'),
          ),
          ElevatedButton(
            onPressed: () {
              Navigator.of(ctx).pop();
              _onActivityDetected();
            },
            child: const Text('Stay Signed In'),
          ),
        ],
      ),
    ).whenComplete(() {
      _warningVisible = false;
    });
  }

  void _dismissWarningDialog() {
    if (!_warningVisible) return;
    _warningVisible = false;
    final dialogContext = widget.navigatorKey?.currentContext ?? context;
    if (dialogContext.mounted) {
      Navigator.of(dialogContext, rootNavigator: true).maybePop();
    }
  }

  Future<void> _triggerTimeoutSignOut() async {
    if (_signingOut || !widget.session.isAuthenticated) return;
    _signingOut = true;
    _cancelTimers();
    _dismissWarningDialog();
    try {
      await widget.session.signOutDueToInactivity();
    } finally {
      _signingOut = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Listener(
      behavior: HitTestBehavior.translucent,
      onPointerDown: (_) => _onActivityDetected(),
      onPointerMove: (_) => _onActivityDetected(),
      onPointerSignal: (_) => _onActivityDetected(),
      child: NotificationListener<ScrollNotification>(
        onNotification: (notification) {
          if (notification is ScrollStartNotification ||
              notification is ScrollUpdateNotification) {
            _onActivityDetected();
          }
          return false;
        },
        child: widget.child,
      ),
    );
  }
}
