import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import '../models/admin_models.dart';
import '../models/dashboard_model.dart';
import '../models/notification_model.dart';
import '../models/project_model.dart';
import '../models/travel_request_model.dart';
import '../models/user_model.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;
  final Map<String, List<String>> fieldErrors;

  const ApiException(
    this.message, {
    this.statusCode,
    this.fieldErrors = const {},
  });

  @override
  String toString() => message;
}

class LoginResult {
  final String token;
  final AppUser user;
  final String? cachedPhone;
  final int unreadNotificationsCount;
  final int? inactivityTimeoutSeconds;

  const LoginResult({
    required this.token,
    required this.user,
    this.cachedPhone,
    required this.unreadNotificationsCount,
    this.inactivityTimeoutSeconds,
  });
}

class ReceptionQueueResult {
  final List<TravelRequestModel> tickets;
  final int approvedTotal;
  final int archivedTotal;
  final int pendingProcessing;
  final List<ProjectModel> projects;

  const ReceptionQueueResult({
    required this.tickets,
    required this.approvedTotal,
    required this.archivedTotal,
    required this.pendingProcessing,
    required this.projects,
  });
}

class NotificationsResult {
  final List<AppNotificationModel> notifications;
  final int unreadCount;

  const NotificationsResult({
    required this.notifications,
    required this.unreadCount,
  });
}

class ApiClient {
  final String Function() baseUrlProvider;
  final String? Function() tokenProvider;
  final void Function(String? reason, String message)? onUnauthorized;
  final http.Client _http;

  ApiClient({
    required this.baseUrlProvider,
    required this.tokenProvider,
    this.onUnauthorized,
    http.Client? httpClient,
  }) : _http = httpClient ?? http.Client();

  Uri _uri(String path, [Map<String, String?>? query]) {
    final base = baseUrlProvider();
    final cleanPath = path.startsWith('/') ? path : '/$path';
    final uri = Uri.parse('$base$cleanPath');
    if (query == null || query.isEmpty) {
      return uri;
    }
    final filtered = <String, String>{};
    for (final entry in query.entries) {
      final val = entry.value?.trim();
      if (val != null && val.isNotEmpty) {
        filtered[entry.key] = val;
      }
    }
    return filtered.isEmpty ? uri : uri.replace(queryParameters: filtered);
  }

  Map<String, String> _headers({bool authenticated = true}) {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };
    if (authenticated) {
      final token = tokenProvider();
      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }
    }
    return headers;
  }

  Future<Map<String, dynamic>> _request(
    String method,
    String path, {
    Map<String, String?>? query,
    Map<String, dynamic>? body,
    bool authenticated = true,
  }) async {
    final uri = _uri(path, query);
    final headers = _headers(authenticated: authenticated);
    final encodedBody = body != null ? jsonEncode(body) : null;

    http.Response response;
    try {
      switch (method) {
        case 'GET':
          response = await _http.get(uri, headers: headers).timeout(const Duration(seconds: 30));
          break;
        case 'POST':
          response = await _http.post(uri, headers: headers, body: encodedBody).timeout(const Duration(seconds: 30));
          break;
        case 'PATCH':
          response = await _http.patch(uri, headers: headers, body: encodedBody).timeout(const Duration(seconds: 30));
          break;
        case 'PUT':
          response = await _http.put(uri, headers: headers, body: encodedBody).timeout(const Duration(seconds: 30));
          break;
        case 'DELETE':
          response = await _http.delete(uri, headers: headers).timeout(const Duration(seconds: 30));
          break;
        default:
          throw ApiException('Unsupported HTTP method: $method');
      }
    } on SocketException {
      throw const ApiException('Cannot reach the server. Check your internet connection and try again.');
    } on TimeoutException {
      throw const ApiException('Request timed out. Please try again.');
    } catch (e) {
      throw ApiException('Network error: $e');
    }

    Map<String, dynamic> decoded = {};
    if (response.body.isNotEmpty) {
      try {
        final raw = jsonDecode(response.body);
        if (raw is Map<String, dynamic>) {
          decoded = raw;
        }
      } catch (_) {
        // Non-JSON error response
      }
    }

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return decoded;
    }

    final rawErrors = decoded['errors'];
    final fieldErrors = <String, List<String>>{};
    if (rawErrors is Map<String, dynamic>) {
      for (final entry in rawErrors.entries) {
        final list = entry.value;
        if (list is List) {
          fieldErrors[entry.key] = list.map((e) => e.toString()).toList();
        }
      }
    }

    String message = (decoded['message'] ?? '').toString();
    if (fieldErrors.isNotEmpty) {
      message = fieldErrors.values.first.first;
    }
    if (message.isEmpty) {
      message = 'Request failed (${response.statusCode}).';
    }

    if (response.statusCode == 401 && authenticated && !path.endsWith('/logout')) {
      final reason = decoded['reason']?.toString();
      onUnauthorized?.call(reason, message);
    }

    throw ApiException(
      message,
      statusCode: response.statusCode,
      fieldErrors: fieldErrors,
    );
  }

  Future<LoginResult> login(String email, String password) async {
    final res = await _request(
      'POST',
      '/login',
      authenticated: false,
      body: {'email': email.trim(), 'password': password},
    );

    return LoginResult(
      token: (res['token'] ?? '').toString(),
      user: AppUser.fromJson(res['user'] as Map<String, dynamic>? ?? {}),
      cachedPhone: res['cached_phone']?.toString(),
      unreadNotificationsCount: (res['unread_notifications_count'] as num?)?.toInt() ?? 0,
      inactivityTimeoutSeconds: (res['inactivity_timeout_seconds'] as num?)?.toInt(),
    );
  }

  Future<({AppUser user, String? cachedPhone, int unreadCount, int? inactivityTimeoutSeconds})> me() async {
    final res = await _request('GET', '/me');
    return (
      user: AppUser.fromJson(res['user'] as Map<String, dynamic>? ?? {}),
      cachedPhone: res['cached_phone']?.toString(),
      unreadCount: (res['unread_notifications_count'] as num?)?.toInt() ?? 0,
      inactivityTimeoutSeconds: (res['inactivity_timeout_seconds'] as num?)?.toInt(),
    );
  }

  Future<void> logout() async {
    await _request('POST', '/logout');
  }

  Future<String> changePassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) async {
    final res = await _request(
      'POST',
      '/change-password',
      body: {
        'current_password': currentPassword,
        'password': newPassword,
        'password_confirmation': confirmPassword,
      },
    );
    return (res['message'] ?? 'Password updated successfully.').toString();
  }

  Future<DashboardModel> fetchDashboard() async {
    final res = await _request('GET', '/dashboard');
    return DashboardModel.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<ProjectReportModel> fetchProjectReport({String period = 'all'}) async {
    try {
      final res = await _request(
        'GET',
        '/reports/projects',
        query: {'period': period},
      );
      return ProjectReportModel.fromJson(res);
    } on ApiException catch (e) {
      if (e.statusCode != 404) rethrow;
      // Graceful fallback when running against an older backend without /reports/projects.
      final requests = await fetchTravelRequests(view: 'all');
      final now = DateTime.now();
      final filtered = requests.where((r) {
        if (period == 'all') return true;
        final created =
            DateTime.tryParse(r.createdAt ?? '') ?? DateTime.tryParse(r.travelDate);
        if (created == null) return false;
        if (period == 'month') {
          return created.year == now.year && created.month == now.month;
        }
        if (period == 'year') {
          return created.year == now.year;
        }
        return true;
      }).toList();

      final grouped = <String, ({int? id, String name, String? code, int total, int approved, int pending, int rejected})>{};
      for (final r in filtered) {
        final key = '${r.project?.id ?? 'none'}';
        final current = grouped[key] ??
            (
              id: r.project?.id,
              name: r.project?.name ?? 'Unassigned',
              code: r.project?.projectCode,
              total: 0,
              approved: 0,
              pending: 0,
              rejected: 0,
            );
        final isApproved = r.status == 'approved';
        final isRejected = r.status == 'rejected';
        final isPending = !isApproved && !isRejected;
        grouped[key] = (
          id: current.id,
          name: current.name,
          code: current.code,
          total: current.total + 1,
          approved: current.approved + (isApproved ? 1 : 0),
          pending: current.pending + (isPending ? 1 : 0),
          rejected: current.rejected + (isRejected ? 1 : 0),
        );
      }

      final totalRequests = filtered.length;
      final rows = grouped.values
          .map(
            (g) => ProjectTicketStat(
              projectId: g.id,
              projectName: g.name,
              projectCode: g.code,
              requestCount: g.total,
              approvedCount: g.approved,
              pendingCount: g.pending,
              rejectedCount: g.rejected,
              sharePercent: totalRequests > 0
                  ? double.parse(((g.total / totalRequests) * 100).toStringAsFixed(1))
                  : 0.0,
            ),
          )
          .toList()
        ..sort((a, b) {
          final cmp = b.requestCount.compareTo(a.requestCount);
          return cmp != 0 ? cmp : a.projectName.compareTo(b.projectName);
        });

      return ProjectReportModel(
        period: period,
        totalRequests: totalRequests,
        totalProjects: rows.length,
        topProject: rows.isNotEmpty ? rows.first : null,
        projects: rows,
      );
    }
  }

  Future<List<ProjectModel>> fetchProjects() async {
    final res = await _request('GET', '/projects');
    final list = res['data'] as List<dynamic>? ?? const [];
    return list.whereType<Map<String, dynamic>>().map(ProjectModel.fromJson).toList();
  }

  Future<List<CityModel>> fetchCities() async {
    final res = await _request('GET', '/cities');
    final list = res['data'] as List<dynamic>? ?? const [];
    return list.whereType<Map<String, dynamic>>().map(CityModel.fromJson).toList();
  }

  Future<List<TravelRequestModel>> fetchTravelRequests({
    String? view,
    String? status,
    String? flightType,
    int? projectId,
    String? bookingCategory,
    String? keyword,
  }) async {
    final res = await _request(
      'GET',
      '/travel-requests',
      query: {
        'view': view,
        'status': status,
        'flight_type': flightType,
        'project_id': projectId?.toString(),
        'booking_category': bookingCategory,
        'keyword': keyword,
      },
    );
    final list = res['data'] as List<dynamic>? ?? const [];
    return list.whereType<Map<String, dynamic>>().map(TravelRequestModel.fromJson).toList();
  }

  Future<TravelRequestModel> fetchTravelRequest(int id) async {
    final res = await _request('GET', '/travel-requests/$id');
    return TravelRequestModel.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<TravelRequestModel> createTravelRequest(Map<String, dynamic> payload) async {
    final res = await _request('POST', '/travel-requests', body: payload);
    return TravelRequestModel.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<TravelRequestModel> updateTravelRequest(int id, Map<String, dynamic> payload) async {
    final res = await _request('PATCH', '/travel-requests/$id', body: payload);
    return TravelRequestModel.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<void> deleteTravelRequest(int id) async {
    await _request('DELETE', '/travel-requests/$id');
  }

  Future<TravelRequestModel> approveTravelRequest(int id) async {
    final res = await _request('PATCH', '/travel-requests/$id/approve');
    return TravelRequestModel.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<TravelRequestModel> rejectTravelRequest(int id, String reason) async {
    final res = await _request(
      'PATCH',
      '/travel-requests/$id/reject',
      body: {'rejection_reason': reason},
    );
    return TravelRequestModel.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<ReceptionQueueResult> fetchReceptionTickets({
    bool archived = false,
    int? projectId,
    String? flightType,
    String? keyword,
  }) async {
    final res = await _request(
      'GET',
      '/reception/tickets',
      query: {
        'archived': archived ? '1' : '0',
        'project_id': projectId?.toString(),
        'flight_type': flightType,
        'keyword': keyword,
      },
    );

    final list = res['data'] as List<dynamic>? ?? const [];
    final counts = res['counts'] as Map<String, dynamic>? ?? {};
    final projectsRaw = res['projects'] as List<dynamic>? ?? const [];

    return ReceptionQueueResult(
      tickets: list.whereType<Map<String, dynamic>>().map(TravelRequestModel.fromJson).toList(),
      approvedTotal: (counts['approved_total'] as num?)?.toInt() ?? 0,
      archivedTotal: (counts['archived_total'] as num?)?.toInt() ?? 0,
      pendingProcessing: (counts['pending_processing'] as num?)?.toInt() ?? 0,
      projects: projectsRaw.whereType<Map<String, dynamic>>().map(ProjectModel.fromJson).toList(),
    );
  }

  Future<TravelRequestModel> fetchReceptionTicket(int id) async {
    final res = await _request('GET', '/reception/tickets/$id');
    return TravelRequestModel.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<int> processReceptionTickets(List<int> ticketIds) async {
    final res = await _request(
      'POST',
      '/reception/tickets/process',
      body: {'ticket_ids': ticketIds},
    );
    return (res['processed_count'] as num?)?.toInt() ?? ticketIds.length;
  }

  Future<TravelRequestModel> bookReceptionTicket(
    int id, {
    String? carrier,
    String? pnr,
    String? bookingReference,
    String? notes,
  }) async {
    final res = await _request(
      'POST',
      '/reception/tickets/$id/book',
      body: {
        'carrier': carrier,
        'pnr': pnr,
        'booking_reference': bookingReference,
        'notes': notes,
      },
    );
    return TravelRequestModel.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<TravelRequestModel> rejectReceptionTicket(int id, String reason) async {
    final res = await _request(
      'POST',
      '/reception/tickets/$id/reject',
      body: {'rejection_reason': reason},
    );
    return TravelRequestModel.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<NotificationsResult> fetchNotifications() async {
    final res = await _request('GET', '/notifications');
    final list = res['data'] as List<dynamic>? ?? const [];
    return NotificationsResult(
      notifications: list.whereType<Map<String, dynamic>>().map(AppNotificationModel.fromJson).toList(),
      unreadCount: (res['unread_count'] as num?)?.toInt() ?? 0,
    );
  }

  Future<int> markNotificationRead(String id) async {
    final res = await _request('POST', '/notifications/$id/read');
    return (res['unread_count'] as num?)?.toInt() ?? 0;
  }

  Future<void> markAllNotificationsRead() async {
    await _request('POST', '/notifications/mark-all-read');
  }

  Future<AppUpdateInfo> fetchAppVersion({String? platform}) async {
    final res = await _request(
      'GET',
      '/app-version',
      authenticated: false,
      query: platform != null ? {'platform': platform} : null,
    );
    return AppUpdateInfo.fromJson(res);
  }

  Future<AdminMetaModel> fetchAdminUsersMeta() async {
    final res = await _request('GET', '/admin/users/meta');
    return AdminMetaModel.fromJson(res);
  }

  Future<AdminUsersResult> fetchAdminUsers({
    String? search,
    bool unassigned = false,
    String? role,
    String? status,
  }) async {
    final res = await _request(
      'GET',
      '/admin/users',
      query: {
        'search': search,
        'unassigned': unassigned ? '1' : null,
        'role': role,
        'status': status,
      },
    );
    final list = res['data'] as List<dynamic>? ?? const [];
    final metaJson = res['meta'] as Map<String, dynamic>? ?? {};
    final users = list.whereType<Map<String, dynamic>>().map(AdminUserItem.fromJson).toList();
    return AdminUsersResult(
      users: users,
      meta: AdminMetaModel.fromJson(metaJson),
      total: (metaJson['total'] as num?)?.toInt() ?? users.length,
    );
  }

  Future<AdminUserItem> fetchAdminUser(int id) async {
    final res = await _request('GET', '/admin/users/$id');
    return AdminUserItem.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<AdminUserItem> createAdminUser(Map<String, dynamic> payload) async {
    final res = await _request('POST', '/admin/users', body: payload);
    return AdminUserItem.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<AdminUserItem> updateAdminUser(int id, Map<String, dynamic> payload) async {
    final res = await _request('PATCH', '/admin/users/$id', body: payload);
    return AdminUserItem.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<void> deleteAdminUser(int id) async {
    await _request('DELETE', '/admin/users/$id');
  }

  Future<RegistrationsResult> fetchAdminRegistrations({
    String status = 'pending',
    String? search,
  }) async {
    final res = await _request(
      'GET',
      '/admin/registrations',
      query: {
        'status': status,
        'search': search,
      },
    );
    final list = res['data'] as List<dynamic>? ?? const [];
    final countsJson = res['counts'] as Map<String, dynamic>? ?? {};
    return RegistrationsResult(
      registrations: list
          .whereType<Map<String, dynamic>>()
          .map(UserRegistrationItem.fromJson)
          .toList(),
      counts: RegistrationCounts.fromJson(countsJson),
    );
  }

  Future<UserRegistrationItem> approveRegistration(int id) async {
    final res = await _request('POST', '/admin/registrations/$id/approve');
    return UserRegistrationItem.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<UserRegistrationItem> approveRegistrationWithProject(
    int id, {
    String? projectName,
  }) async {
    final res = await _request(
      'POST',
      '/admin/registrations/$id/approve-with-project',
      body: projectName != null && projectName.trim().isNotEmpty
          ? {'project_name': projectName.trim()}
          : null,
    );
    return UserRegistrationItem.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<UserRegistrationItem> rejectRegistration(int id) async {
    final res = await _request('POST', '/admin/registrations/$id/reject');
    return UserRegistrationItem.fromJson(res['data'] as Map<String, dynamic>? ?? {});
  }

  Future<SessionsResult> fetchAdminSessions() async {
    final res = await _request('GET', '/admin/sessions');
    final list = res['data'] as List<dynamic>? ?? const [];
    final sessions = list.whereType<Map<String, dynamic>>().map(SessionItem.fromJson).toList();
    return SessionsResult(
      sessions: sessions,
      usesDatabase: res['uses_database'] == true,
      sessionDriver: (res['session_driver'] ?? 'file').toString(),
      sessionLifetime: (res['session_lifetime'] as num?)?.toInt() ?? 120,
      total: (res['total'] as num?)?.toInt() ?? sessions.length,
    );
  }

  Future<int> terminateSession(String sessionId) async {
    final res = await _request('DELETE', '/admin/sessions/$sessionId');
    return (res['terminated_count'] as num?)?.toInt() ?? 1;
  }

  Future<int> bulkTerminateSessions(List<String> sessionIds) async {
    final res = await _request(
      'POST',
      '/admin/sessions/bulk-destroy',
      body: {'session_ids': sessionIds},
    );
    return (res['terminated_count'] as num?)?.toInt() ?? sessionIds.length;
  }

  Future<({String token, AppUser user, String message})> startImpersonation(int userId) async {
    final res = await _request('POST', '/admin/impersonation/$userId/start');
    return (
      token: (res['token'] ?? '').toString(),
      user: AppUser.fromJson(res['user'] as Map<String, dynamic>? ?? {}),
      message: (res['message'] ?? 'Opened user view.').toString(),
    );
  }

  Future<({String token, AppUser user, String message})> exitImpersonation() async {
    final res = await _request('POST', '/admin/impersonation/exit');
    return (
      token: (res['token'] ?? '').toString(),
      user: AppUser.fromJson(res['user'] as Map<String, dynamic>? ?? {}),
      message: (res['message'] ?? 'Returned to administrator view.').toString(),
    );
  }

  Future<List<ImpersonationLogItem>> fetchImpersonationLogs() async {
    final res = await _request('GET', '/admin/impersonation/logs');
    final list = res['data'] as List<dynamic>? ?? const [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(ImpersonationLogItem.fromJson)
        .toList();
  }
}
