import 'package:flutter/material.dart';

import 'core/theme/app_theme.dart';
import 'core/widgets/inactivity_guard.dart';
import 'screens/auth/login_screen.dart';
import 'screens/shell/home_shell.dart';
import 'screens/splash/eec_splash_screen.dart';
import 'services/auth_session.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const EecTravelApp());
}

class EecTravelApp extends StatefulWidget {
  final AuthSession? session;
  final bool showSplash;

  const EecTravelApp({
    super.key,
    this.session,
    this.showSplash = true,
  });

  @override
  State<EecTravelApp> createState() => _EecTravelAppState();
}

class _EecTravelAppState extends State<EecTravelApp> {
  late final AuthSession _session = widget.session ?? AuthSession();
  final GlobalKey<NavigatorState> _navigatorKey = GlobalKey<NavigatorState>();
  late bool _splashDone = !widget.showSplash;
  bool _wasAuthenticated = false;

  @override
  void initState() {
    super.initState();
    _wasAuthenticated = _session.isAuthenticated;
    _session.addListener(_onSessionChange);
    if (!_session.isInitialized) {
      _session.initialize();
    }
  }

  @override
  void dispose() {
    _session.removeListener(_onSessionChange);
    super.dispose();
  }

  void _onSessionChange() {
    final isAuth = _session.isAuthenticated;
    if (_wasAuthenticated && !isAuth) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _navigatorKey.currentState?.popUntil((route) => route.isFirst);
      });
    }
    _wasAuthenticated = isAuth;
  }

  void _onSplashComplete() {
    if (!mounted || _splashDone) return;
    setState(() => _splashDone = true);
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: _session,
      builder: (context, _) {
        final ready = _session.isInitialized && _splashDone;

        final Widget home = !ready
            ? EecSplashScreen(
                key: const ValueKey('splash'),
                onComplete: _onSplashComplete,
              )
            : _session.isAuthenticated
                ? HomeShell(
                    key: const ValueKey('home'),
                    session: _session,
                  )
                : LoginScreen(
                    key: const ValueKey('login'),
                    session: _session,
                  );

        return MaterialApp(
          navigatorKey: _navigatorKey,
          title: 'EEC TravelPass',
          debugShowCheckedModeBanner: false,
          theme: AppTheme.light,
          darkTheme: AppTheme.dark,
          themeMode: _session.themeMode,
          builder: (context, child) {
            final content = child ?? const SizedBox.shrink();
            if (!ready || !_session.isAuthenticated) {
              return content;
            }
            return InactivityGuard(
              session: _session,
              navigatorKey: _navigatorKey,
              child: content,
            );
          },
          home: AnimatedSwitcher(
            duration: const Duration(milliseconds: 320),
            switchInCurve: Curves.easeOut,
            switchOutCurve: Curves.easeIn,
            child: home,
          ),
        );
      },
    );
  }
}
