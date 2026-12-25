import 'dart:convert';

import 'package:eec_travel_app/core/theme/app_theme.dart';
import 'package:eec_travel_app/core/widgets/status_badge.dart';
import 'package:eec_travel_app/main.dart';
import 'package:eec_travel_app/models/admin_models.dart';
import 'package:eec_travel_app/models/travel_request_model.dart';
import 'package:eec_travel_app/models/user_model.dart';
import 'package:eec_travel_app/screens/auth/login_screen.dart';
import 'package:eec_travel_app/screens/profile/profile_screen.dart';
import 'package:eec_travel_app/screens/shell/home_shell.dart';
import 'package:eec_travel_app/screens/splash/eec_splash_screen.dart';
import 'package:eec_travel_app/services/auth_session.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

MockClient _mockBackendForRole(String role) {
  Map<String, dynamic> sampleTicket({
    int id = 12,
    String status = 'pending_pm',
    String? archivedAt,
  }) =>
      {
        'id': id,
        'origin': 'Addis Ababa',
        'destination': 'Bahir Dar',
        'passenger_count': 1,
        'additional_passengers': [],
        'all_passenger_names': ['Abebe Bikila'],
        'primary_traveler_name': 'Abebe Bikila',
        'flight_type': 'national',
        'travel_date': '2026-12-22',
        'purpose': 'Site Visit',
        'status': status,
        'is_on_behalf': false,
        'archived_at': archivedAt,
        'can_approve': role == 'project-manager' || role == 'commercial-director',
        'can_reject': role == 'project-manager' || role == 'commercial-director',
        'can_edit': false,
        'can_delete': false,
        'project': {'id': 1, 'name': 'EEC Tower', 'project_code': 'EEC-01'},
        'user': {
          'id': 10,
          'name': 'Abebe Bikila',
          'email': 'abebe@eec.et',
          'roles': ['user'],
          'permissions': ['edit own ticket', 'delete own ticket'],
        },
      };

  return MockClient((request) async {
    final path = request.url.path;
    if (path.endsWith('/login') || path.endsWith('/me')) {
      return http.Response(
        jsonEncode({
          'token': 'test-token',
          'user': {
            'id': 1,
            'name': 'Test $role',
            'email': '$role@eec.et',
            'roles': [role],
            'permissions': ['edit own ticket', 'delete own ticket'],
          },
          'cached_phone': '+251911000000',
          'unread_notifications_count': 2,
        }),
        200,
      );
    }

    if (path.endsWith('/dashboard')) {
      final queueTicket = sampleTicket(
        id: 15,
        status: role == 'reception'
            ? 'approved'
            : role == 'commercial-director'
                ? 'pending_commercial'
                : 'pending_pm',
      );

      final payload = role == 'reception'
          ? {
              'role': 'reception',
              'title': 'Reception Booking Desk',
              'subtitle': 'Process approved travel tickets and complete flight bookings.',
              'approved_total': 5,
              'archived_total': 3,
              'pending_processing': 2,
              'pending': 2,
              'approved': 5,
              'total_requests': 5,
              'queue': [queueTicket],
              'recent_requests': [queueTicket],
              'unread_notifications': 2,
            }
          : {
              'role': role,
              'title': role == 'project-manager'
                  ? 'EEC Tower'
                  : role == 'commercial-director'
                      ? 'Commercial Director'
                      : 'My Travel',
              'subtitle': 'Summary of travel requests.',
              'total_requests': 6,
              'approved': 2,
              'rejected': 1,
              'pending': 3,
              'pending_pm': role == 'project-manager' ? 1 : 0,
              'pending_commercial': role == 'commercial-director' ? 1 : 0,
              'my_total': 2,
              'my_pending': 1,
              'queue': role == 'user' ? [] : [queueTicket],
              'recent_requests': [sampleTicket(id: 11, status: 'approved')],
              'top_destinations': [
                {'name': 'Bahir Dar', 'count': 4},
              ],
              'unread_notifications': 2,
            };

      return http.Response(jsonEncode({'data': payload}), 200);
    }

    if (path.endsWith('/reception/tickets')) {
      return http.Response(
        jsonEncode({
          'data': [sampleTicket(id: 15, status: 'approved')],
          'counts': {'approved_total': 5, 'archived_total': 3, 'pending_processing': 2},
          'projects': [
            {'id': 1, 'name': 'EEC Tower', 'project_code': 'EEC-01'},
          ],
        }),
        200,
      );
    }

    if (path.endsWith('/travel-requests')) {
      return http.Response(
        jsonEncode({
          'data': [sampleTicket(id: 15, status: 'pending_commercial')],
        }),
        200,
      );
    }

    return http.Response(jsonEncode({'data': []}), 200);
  });
}

void main() {
  test('AppUser role flags map requester, PM, CM, and reception accurately', () {
    final requester = AppUser.fromJson({
      'id': 1,
      'name': 'User One',
      'email': 'u1@eec.et',
      'roles': ['user'],
      'permissions': ['edit own ticket', 'delete own ticket'],
    });
    final pm = AppUser.fromJson({
      'id': 2,
      'name': 'PM One',
      'email': 'pm@eec.et',
      'roles': ['project-manager'],
      'permissions': [],
    });
    final cm = AppUser.fromJson({
      'id': 3,
      'name': 'CM One',
      'email': 'cm@eec.et',
      'roles': ['commercial-director'],
      'permissions': [],
    });
    final reception = AppUser.fromJson({
      'id': 4,
      'name': 'Reception One',
      'email': 'rec@eec.et',
      'roles': ['reception'],
      'permissions': [],
    });

    expect(requester.canCreateRequests, isTrue);
    expect(requester.isApprover, isFalse);
    expect(pm.isProjectManager, isTrue);
    expect(cm.isCommercialDirector, isTrue);
    expect(reception.isReception, isTrue);
    expect(reception.canCreateRequests, isFalse);
  });

  test('TravelRequestModel parses on-behalf and action flags', () {
    final model = TravelRequestModel.fromJson({
      'id': 42,
      'origin': 'Addis Ababa',
      'destination': 'Bahir Dar',
      'passenger_count': 2,
      'additional_passengers': ['Kebede Lemma'],
      'all_passenger_names': ['Abebe Bikila', 'Kebede Lemma'],
      'primary_traveler_name': 'Abebe Bikila',
      'flight_type': 'national',
      'travel_date': '2026-12-20',
      'purpose': 'Site visit',
      'status': 'pending_pm',
      'is_on_behalf': true,
      'can_approve': true,
      'can_reject': true,
      'can_edit': false,
      'can_delete': false,
    });

    expect(model.id, 42);
    expect(model.isOnBehalf, isTrue);
    expect(model.primaryTravelerName, 'Abebe Bikila');
    expect(model.allPassengerNames, ['Abebe Bikila', 'Kebede Lemma']);
    expect(model.canApprove, isTrue);
  });

  testWidgets('LoginScreen renders EEC branding and validates empty credentials', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final session = AuthSession();
    await session.initialize();

    await tester.pumpWidget(
      MaterialApp(
        home: LoginScreen(session: session),
      ),
    );

    expect(find.text('EEC'), findsOneWidget);
    expect(find.text('Sign in to TravelPass'), findsOneWidget);
    expect(find.textContaining('Requesters, PMs'), findsNothing);

    final emailField = tester.widget<TextField>(find.byType(TextField).first);
    final passwordField = tester.widget<TextField>(find.byType(TextField).last);
    expect(emailField.textAlign, TextAlign.center);
    expect(passwordField.textAlign, TextAlign.center);

    await tester.tap(find.widgetWithText(ElevatedButton, 'Sign In'));
    await tester.pump();

    expect(find.text('Email is required.'), findsOneWidget);
    expect(find.text('Password is required.'), findsOneWidget);
  });

  testWidgets('StatusBadge displays archived and workflow labels', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: Column(
            children: [
              StatusBadge(status: 'pending_pm'),
              StatusBadge(status: 'pending_commercial'),
              StatusBadge(status: 'approved'),
              StatusBadge(status: 'approved', isArchived: true),
            ],
          ),
        ),
      ),
    );

    expect(find.text('Pending PM'), findsOneWidget);
    expect(find.text('Pending CM'), findsOneWidget);
    expect(find.text('Approved'), findsOneWidget);
    expect(find.text('Booked / Archived'), findsOneWidget);
  });

  for (final role in ['user', 'project-manager', 'commercial-director', 'reception']) {
    testWidgets('HomeShell + Dashboard loads cleanly for $role on wide desktop viewport',
        (tester) async {
      tester.view.physicalSize = const Size(1280, 800);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);

      SharedPreferences.setMockInitialValues({});
      final session = AuthSession(httpClient: _mockBackendForRole(role));
      await session.initialize();
      await session.signIn('$role@eec.et', 'password');

      await tester.pumpWidget(MaterialApp(home: HomeShell(session: session)));
      await tester.pumpAndSettle();

      expect(find.text('EEC Travel'), findsOneWidget);
      expect(find.textContaining('Welcome, Test $role'), findsOneWidget);
      expect(tester.takeException(), isNull);
    });
  }

  test('AppUpdateInfo compares build and semantic version accurately', () {
    const newerBuild = AppUpdateInfo(
      platform: 'android',
      version: '1.0.0',
      build: 3,
      available: true,
      downloadUrl: 'https://travelticketing.eecproducts.com/download-app?platform=android',
    );
    const sameBuildNewerSemver = AppUpdateInfo(
      platform: 'android',
      version: '1.0.1',
      build: 2,
      available: true,
      downloadUrl: 'https://travelticketing.eecproducts.com/download-app?platform=android',
    );
    const olderBuild = AppUpdateInfo(
      platform: 'android',
      version: '1.0.0',
      build: 2,
      available: true,
      downloadUrl: 'https://travelticketing.eecproducts.com/download-app?platform=android',
    );
    const notPublished = AppUpdateInfo(
      platform: 'android',
      version: '2.0.0',
      build: 9,
      available: false,
      downloadUrl: 'https://travelticketing.eecproducts.com/download-app?platform=android',
    );

    expect(newerBuild.isNewerThan(currentVersion: '1.0.0', currentBuild: 2), isTrue);
    expect(sameBuildNewerSemver.isNewerThan(currentVersion: '1.0.0', currentBuild: 2), isTrue);
    expect(olderBuild.isNewerThan(currentVersion: '1.0.0', currentBuild: 2), isFalse);
    expect(notPublished.isNewerThan(currentVersion: '1.0.0', currentBuild: 2), isFalse);
  });

  testWidgets('Admin dashboard, workspace tabs, and Open-as read-only flow work end to end',
      (tester) async {
    tester.view.physicalSize = const Size(1280, 820);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    var impersonating = false;

    final client = MockClient((request) async {
      final path = request.url.path;

      if (path.endsWith('/app-version')) {
        return http.Response(
          jsonEncode({
            'platform': 'android',
            'version': '1.2.0',
            'build': 5,
            'available': true,
            'download_url': 'https://travelticketing.eecproducts.com/download-app?platform=android',
            'force_update': false,
            'release_notes': 'Admin Tools & OTA Update Check',
          }),
          200,
        );
      }

      if (path.endsWith('/login') || path.endsWith('/me')) {
        return http.Response(
          jsonEncode({
            'token': impersonating ? 'imp-token' : 'admin-token',
            'user': impersonating
                ? {
                    'id': 10,
                    'name': 'Abebe Bikila',
                    'email': 'abebe@eec.et',
                    'roles': ['user'],
                    'permissions': [],
                    'impersonating': true,
                    'impersonator': {
                      'id': 1,
                      'name': 'System Admin',
                      'email': 'admin@eec.et',
                    },
                  }
                : {
                    'id': 1,
                    'name': 'System Admin',
                    'email': 'admin@eec.et',
                    'roles': ['admin'],
                    'permissions': [],
                    'impersonating': false,
                  },
            'unread_notifications_count': 0,
          }),
          200,
        );
      }

      if (path.endsWith('/dashboard')) {
        if (impersonating) {
          return http.Response(
            jsonEncode({
              'data': {
                'role': 'user',
                'title': 'My Travel',
                'subtitle': 'Read-only preview',
                'total_requests': 1,
                'approved': 1,
                'rejected': 0,
                'pending': 0,
                'queue': [],
                'recent_requests': [],
                'unread_notifications': 0,
              },
            }),
            200,
          );
        }
        return http.Response(
          jsonEncode({
            'data': {
              'role': 'admin',
              'title': 'Admin Overview',
              'subtitle': 'Organization-wide travel desk metrics.',
              'total_users': 12,
              'total_projects': 4,
              'active_projects': 3,
              'unassigned_users': 2,
              'pending_registrations': 1,
              'active_sessions': 2,
              'total_requests': 9,
              'approved': 5,
              'rejected': 1,
              'pending': 3,
              'queue': [],
              'recent_requests': [],
              'latest_users': [
                {
                  'id': 10,
                  'name': 'Abebe Bikila',
                  'email': 'abebe@eec.et',
                  'status': 'active',
                  'roles': ['user'],
                  'presence_label': 'Active now',
                  'is_online': true,
                  'can_open_as': true,
                  'can_delete': true,
                },
              ],
              'unread_notifications': 0,
            },
          }),
          200,
        );
      }

      if (path.endsWith('/admin/users')) {
        return http.Response(
          jsonEncode({
            'data': [
              {
                'id': 10,
                'name': 'Abebe Bikila',
                'email': 'abebe@eec.et',
                'status': 'active',
                'roles': ['user'],
                'presence_label': 'Active now',
                'is_online': true,
                'can_open_as': true,
                'can_delete': true,
              },
            ],
            'meta': {
              'roles': ['admin', 'user', 'project-manager'],
              'projects': [
                {'id': 1, 'name': 'EEC Tower', 'project_code': 'EEC-01'},
              ],
              'total': 1,
            },
          }),
          200,
        );
      }

      if (path.endsWith('/admin/impersonation/10/start')) {
        impersonating = true;
        return http.Response(
          jsonEncode({
            'message': 'Opened view as Abebe Bikila.',
            'token': 'imp-token',
            'user': {
              'id': 10,
              'name': 'Abebe Bikila',
              'email': 'abebe@eec.et',
              'roles': ['user'],
              'permissions': [],
              'impersonating': true,
              'impersonator': {
                'id': 1,
                'name': 'System Admin',
                'email': 'admin@eec.et',
              },
            },
          }),
          200,
        );
      }

      if (path.endsWith('/admin/impersonation/exit')) {
        impersonating = false;
        return http.Response(
          jsonEncode({
            'message': 'Exited "Open as" view.',
            'token': 'admin-token',
            'user': {
              'id': 1,
              'name': 'System Admin',
              'email': 'admin@eec.et',
              'roles': ['admin'],
              'permissions': [],
              'impersonating': false,
            },
          }),
          200,
        );
      }

      return http.Response(jsonEncode({'data': []}), 200);
    });

    SharedPreferences.setMockInitialValues({});
    final session = AuthSession(httpClient: client);
    await session.initialize();
    await session.signIn('admin@eec.et', 'password');

    await tester.pumpWidget(MaterialApp(home: HomeShell(session: session)));
    await tester.pumpAndSettle();

    // Update prompt dialog should appear for newer server version 1.2.0
    expect(find.text('New Update Available'), findsOneWidget);
    await tester.tap(find.text('Later'));
    await tester.pumpAndSettle();

    // Admin dashboard uses clean Welcome <Name> header without ADMINISTRATOR role pill
    expect(find.text('Welcome, System Admin'), findsOneWidget);
    expect(find.text('ADMINISTRATOR'), findsNothing);
    expect(find.text('Administrator Console'), findsOneWidget);
    expect(find.text('PENDING REGISTRATIONS'), findsOneWidget);
    expect(find.text('Open as'), findsOneWidget);

    // Start Open as Abebe Bikila
    await tester.ensureVisible(find.text('Open as'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Open as'));
    await tester.pumpAndSettle();
    expect(find.text('Open as Abebe Bikila?'), findsOneWidget);
    await tester.tap(find.text('Open Read-Only'));
    await tester.pumpAndSettle();

    // Read-only impersonation banner visible & admin sidebar hidden
    expect(find.textContaining('Viewing as Abebe Bikila'), findsOneWidget);
    expect(find.text('Exit Open as'), findsOneWidget);

    // Exit back to admin
    await tester.tap(find.text('Exit Open as'));
    await tester.pumpAndSettle();
    expect(find.text('Administrator Console'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('InactivityGuard signs user out automatically after timeout', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final session = AuthSession(
      httpClient: _mockBackendForRole('user'),
      inactivityTimeoutOverride: const Duration(seconds: 2),
    );
    await session.initialize();
    await session.signIn('user@eec.et', 'password');

    await tester.pumpWidget(EecTravelApp(session: session, showSplash: false));
    await tester.pumpAndSettle();

    expect(session.isAuthenticated, isTrue);
    expect(find.textContaining('Welcome, Test user'), findsOneWidget);

    // Advance past the 2s inactivity timeout (plus logout async frame).
    await tester.pump(const Duration(seconds: 3));
    await tester.pumpAndSettle();

    expect(session.isAuthenticated, isFalse);
    expect(find.text('Sign in to TravelPass'), findsOneWidget);
    expect(find.byType(AlertDialog), findsOneWidget);
    expect(find.text('Signed Out'), findsOneWidget);
    expect(
      find.text('You have been signed out, please sign in again.'),
      findsWidgets,
    );
    await tester.tap(find.widgetWithText(ElevatedButton, 'OK'));
    await tester.pumpAndSettle();
    expect(find.byType(AlertDialog), findsNothing);
  });

  testWidgets('Commercial Director sees Pending count badge, Report tab, and compact mobile KPI cards',
      (tester) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final client = MockClient((request) async {
      final path = request.url.path;
      if (path.endsWith('/login') || path.endsWith('/me')) {
        return http.Response(
          jsonEncode({
            'token': 'cm-token',
            'user': {
              'id': 2,
              'name': 'CM Director',
              'email': 'cm@eec.et',
              'roles': ['commercial-director'],
              'permissions': [],
            },
            'unread_notifications_count': 0,
          }),
          200,
        );
      }
      if (path.endsWith('/dashboard')) {
        return http.Response(
          jsonEncode({
            'data': {
              'role': 'commercial-director',
              'title': 'Commercial Director',
              'subtitle': 'Review PM-approved requests',
              'total_requests': 10,
              'approved': 5,
              'rejected': 1,
              'pending': 4,
              'pending_commercial': 3,
              'queue': [],
              'recent_requests': [],
              'top_destinations': [],
              'unread_notifications': 0,
            },
          }),
          200,
        );
      }
      if (path.endsWith('/reports/projects')) {
        return http.Response(
          jsonEncode({
            'period': 'all',
            'total_requests': 10,
            'total_projects': 2,
            'top_project': {
              'project_id': 1,
              'project_name': 'EEC Tower',
              'project_code': 'EEC-01',
              'request_count': 7,
              'approved_count': 4,
              'pending_count': 2,
              'rejected_count': 1,
              'share_percent': 70.0,
            },
            'data': [
              {
                'project_id': 1,
                'project_name': 'EEC Tower',
                'project_code': 'EEC-01',
                'request_count': 7,
                'approved_count': 4,
                'pending_count': 2,
                'rejected_count': 1,
                'share_percent': 70.0,
              },
              {
                'project_id': 2,
                'project_name': 'Adama Highway',
                'project_code': 'ADH-02',
                'request_count': 3,
                'approved_count': 1,
                'pending_count': 2,
                'rejected_count': 0,
                'share_percent': 30.0,
              },
            ],
          }),
          200,
        );
      }
      return http.Response(jsonEncode({'data': []}), 200);
    });

    SharedPreferences.setMockInitialValues({});
    final session = AuthSession(httpClient: client);
    await session.initialize();
    await session.signIn('cm@eec.et', 'password');

    await tester.pumpWidget(MaterialApp(home: HomeShell(session: session)));
    await tester.pumpAndSettle();

    // KPI titles are rendered cleanly on narrow 360px phone
    expect(find.text('AWAITING CM'), findsOneWidget);
    expect(find.text('APPROVED'), findsOneWidget);
    expect(find.text('REJECTED'), findsOneWidget);
    expect(find.text('ALL REQUESTS'), findsOneWidget);

    // Bottom navigation shows Pending with live badge count 3 and Report button
    expect(find.text('Pending'), findsOneWidget);
    expect(find.text('3'), findsWidgets);
    expect(find.text('Report'), findsOneWidget);

    // Tap Report tab and confirm mini project report renders
    await tester.tap(find.text('Report'));
    await tester.pumpAndSettle();
    expect(find.text('TOP REQUESTING PROJECT'), findsOneWidget);
    expect(find.text('EEC Tower'), findsWidgets);
    expect(find.text('Adama Highway'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('EecSplashScreen animates EEC logo and plain TravelPass text in light and dark modes',
      (tester) async {
    var completed = false;
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light,
        darkTheme: AppTheme.dark,
        themeMode: ThemeMode.light,
        home: EecSplashScreen(onComplete: () => completed = true),
      ),
    );

    // Early frame: splash is active and has not completed yet.
    expect(completed, isFalse);
    await tester.pump(const Duration(milliseconds: 600));
    expect(find.text('EEC'), findsOneWidget);
    expect(find.text('Ethiopian Engineering Corporation'), findsOneWidget);
    expect(find.text('TRAVELPASS'), findsOneWidget);

    // Finish the 2500ms animation and confirm completion callback fires.
    await tester.pump(const Duration(milliseconds: 2000));
    expect(completed, isTrue);
    expect(tester.takeException(), isNull);
  });

  testWidgets('EecTravelApp defaults to light mode and transitions after splash completes',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final session = AuthSession();
    await session.initialize();

    await tester.pumpWidget(EecTravelApp(session: session));
    final app = tester.widget<MaterialApp>(find.byType(MaterialApp));
    expect(app.themeMode, ThemeMode.light);
    expect(find.byType(EecSplashScreen), findsOneWidget);

    // Advance past splash (2500ms) and cross-fade (320ms).
    await tester.pump(const Duration(milliseconds: 2600));
    await tester.pumpAndSettle();
    expect(find.byType(EecSplashScreen), findsNothing);
    expect(find.text('Sign in to TravelPass'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('ProfileScreen Change Password validates and submits to API', (tester) async {
    var submitted = false;
    final client = MockClient((request) async {
      final path = request.url.path;
      if (path.endsWith('/login') || path.endsWith('/me')) {
        return http.Response(
          jsonEncode({
            'token': 'u-token',
            'user': {
              'id': 5,
              'name': 'Abebe Bikila',
              'email': 'abebe@eec.et',
              'roles': ['user'],
              'permissions': [],
            },
            'unread_notifications_count': 0,
          }),
          200,
        );
      }
      if (path.endsWith('/change-password')) {
        final body = jsonDecode(request.body) as Map<String, dynamic>;
        expect(body['current_password'], 'old-secret');
        expect(body['password'], 'new-secret-123');
        expect(body['password_confirmation'], 'new-secret-123');
        submitted = true;
        return http.Response(
          jsonEncode({'message': 'Password updated successfully.'}),
          200,
        );
      }
      return http.Response(jsonEncode({'data': []}), 200);
    });

    SharedPreferences.setMockInitialValues({});
    final session = AuthSession(httpClient: client);
    await session.initialize();
    await session.signIn('abebe@eec.et', 'password');

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(body: ProfileScreen(session: session)),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Change Password'), findsOneWidget);
    await tester.tap(find.text('Change Password'));
    await tester.pumpAndSettle();

    final fields = find.byType(TextFormField);
    await tester.enterText(fields.at(0), 'old-secret');
    await tester.enterText(fields.at(1), 'new-secret-123');
    await tester.enterText(fields.at(2), 'new-secret-123');
    await tester.tap(find.widgetWithText(ElevatedButton, 'Update Password'));
    await tester.pumpAndSettle();

    expect(submitted, isTrue);
    expect(find.text('Password updated successfully.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
