import 'package:flutter/material.dart';

import 'core/theme/app_theme.dart';
import 'core/widgets/eec_brand_logo.dart';
import 'core/widgets/inactivity_guard.dart';
import 'screens/auth/login_screen.dart';
import 'screens/shell/home_shell.dart';
import 'services/auth_session.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const EecTravelApp());
}

class EecTravelApp extends StatefulWidget {
  final AuthSession? session;

  const EecTravelApp({super.key, this.session});

  @override
  State<EecTravelApp> createState() => _EecTravelAppState();
}

class _EecTravelAppState extends State<EecTravelApp> {
  late final AuthSession _session = widget.session ?? AuthSession();
  final GlobalKey<NavigatorState> _navigatorKey = GlobalKey<NavigatorState>();

  @override
  void initState() {
    super.initState();
    if (!_session.isInitialized) {
      _session.initialize();
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: _session,
      builder: (context, _) {
        return MaterialApp(
          navigatorKey: _navigatorKey,
          title: 'EEC TravelPass',
          debugShowCheckedModeBanner: false,
          theme: AppTheme.light,
          darkTheme: AppTheme.dark,
          themeMode: _session.themeMode,
          builder: (context, child) {
            final content = child ?? const SizedBox.shrink();
            if (!_session.isAuthenticated) {
              return content;
            }
            return InactivityGuard(
              session: _session,
              navigatorKey: _navigatorKey,
              child: content,
            );
          },
          home: !_session.isInitialized
              ? const _SplashView()
              : _session.isAuthenticated
                  ? HomeShell(session: _session)
                  : LoginScreen(session: _session),
        );
      },
    );
  }
}

class _SplashView extends StatelessWidget {
  const _SplashView();

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            EecBrandHeader(),
            SizedBox(height: 24),
            CircularProgressIndicator(),
          ],
        ),
      ),
    );
  }
}
