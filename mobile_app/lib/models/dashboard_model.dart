import 'admin_models.dart';
import 'project_model.dart';
import 'travel_request_model.dart';

class DestinationStat {
  final String name;
  final int count;

  const DestinationStat({required this.name, required this.count});

  factory DestinationStat.fromJson(Map<String, dynamic> json) {
    return DestinationStat(
      name: (json['name'] ?? '').toString(),
      count: (json['count'] as num?)?.toInt() ?? 0,
    );
  }
}

class ProjectTicketStat {
  final int? projectId;
  final String projectName;
  final String? projectCode;
  final int requestCount;
  final int approvedCount;
  final int pendingCount;
  final int rejectedCount;
  final double sharePercent;

  const ProjectTicketStat({
    this.projectId,
    required this.projectName,
    this.projectCode,
    required this.requestCount,
    this.approvedCount = 0,
    this.pendingCount = 0,
    this.rejectedCount = 0,
    this.sharePercent = 0,
  });

  factory ProjectTicketStat.fromJson(Map<String, dynamic> json) {
    return ProjectTicketStat(
      projectId: (json['project_id'] as num?)?.toInt(),
      projectName: (json['project_name'] ?? 'Unassigned').toString(),
      projectCode: json['project_code']?.toString(),
      requestCount: (json['request_count'] as num?)?.toInt() ?? 0,
      approvedCount: (json['approved_count'] as num?)?.toInt() ?? 0,
      pendingCount: (json['pending_count'] as num?)?.toInt() ?? 0,
      rejectedCount: (json['rejected_count'] as num?)?.toInt() ?? 0,
      sharePercent: (json['share_percent'] as num?)?.toDouble() ?? 0.0,
    );
  }
}

class ProjectReportModel {
  final String period;
  final int totalRequests;
  final int totalProjects;
  final ProjectTicketStat? topProject;
  final List<ProjectTicketStat> projects;

  const ProjectReportModel({
    required this.period,
    required this.totalRequests,
    required this.totalProjects,
    this.topProject,
    required this.projects,
  });

  factory ProjectReportModel.fromJson(Map<String, dynamic> json) {
    final rows = (json['data'] as List<dynamic>? ?? const [])
        .whereType<Map<String, dynamic>>()
        .map(ProjectTicketStat.fromJson)
        .toList();
    final topJson = json['top_project'] as Map<String, dynamic>?;
    return ProjectReportModel(
      period: (json['period'] ?? 'all').toString(),
      totalRequests: (json['total_requests'] as num?)?.toInt() ?? 0,
      totalProjects: (json['total_projects'] as num?)?.toInt() ?? rows.length,
      topProject: topJson != null
          ? ProjectTicketStat.fromJson(topJson)
          : (rows.isNotEmpty ? rows.first : null),
      projects: rows,
    );
  }
}

class DashboardModel {
  final String role;
  final String title;
  final String subtitle;
  final int totalRequests;
  final int approved;
  final int rejected;
  final int pending;
  final int pendingPm;
  final int pendingCommercial;
  final int pendingCeo;
  final int approvedTotal;
  final int archivedTotal;
  final int pendingProcessing;
  final int myTotal;
  final int myPending;
  final int unreadNotifications;
  final int totalUsers;
  final int totalProjects;
  final int activeProjects;
  final int unassignedUsers;
  final int pendingRegistrations;
  final int activeSessions;
  final ProjectModel? project;
  final TravelRequestModel? nextUpcomingTrip;
  final List<TravelRequestModel> queue;
  final List<TravelRequestModel> recentRequests;
  final List<TravelRequestModel> recentArchived;
  final List<DestinationStat> topDestinations;
  final List<AdminUserItem> latestUsers;

  const DashboardModel({
    required this.role,
    required this.title,
    required this.subtitle,
    required this.totalRequests,
    required this.approved,
    required this.rejected,
    required this.pending,
    required this.pendingPm,
    required this.pendingCommercial,
    required this.pendingCeo,
    required this.approvedTotal,
    required this.archivedTotal,
    required this.pendingProcessing,
    required this.myTotal,
    required this.myPending,
    required this.unreadNotifications,
    this.totalUsers = 0,
    this.totalProjects = 0,
    this.activeProjects = 0,
    this.unassignedUsers = 0,
    this.pendingRegistrations = 0,
    this.activeSessions = 0,
    this.project,
    this.nextUpcomingTrip,
    required this.queue,
    required this.recentRequests,
    required this.recentArchived,
    required this.topDestinations,
    this.latestUsers = const [],
  });

  factory DashboardModel.fromJson(Map<String, dynamic> json) {
    List<TravelRequestModel> parseList(String key) {
      final raw = json[key] as List<dynamic>? ?? const [];
      return raw
          .whereType<Map<String, dynamic>>()
          .map(TravelRequestModel.fromJson)
          .toList();
    }

    final projectJson = json['project'] as Map<String, dynamic>?;
    final nextTripJson = json['next_upcoming_trip'] as Map<String, dynamic>?;

    return DashboardModel(
      role: (json['role'] ?? 'user').toString(),
      title: (json['title'] ?? 'Dashboard').toString(),
      subtitle: (json['subtitle'] ?? '').toString(),
      totalRequests: (json['total_requests'] as num?)?.toInt() ?? 0,
      approved: (json['approved'] as num?)?.toInt() ?? 0,
      rejected: (json['rejected'] as num?)?.toInt() ?? 0,
      pending: (json['pending'] as num?)?.toInt() ?? 0,
      pendingPm: (json['pending_pm'] as num?)?.toInt() ?? 0,
      pendingCommercial: (json['pending_commercial'] as num?)?.toInt() ?? 0,
      pendingCeo: (json['pending_ceo'] as num?)?.toInt() ?? 0,
      approvedTotal: (json['approved_total'] as num?)?.toInt() ?? 0,
      archivedTotal: (json['archived_total'] as num?)?.toInt() ?? 0,
      pendingProcessing: (json['pending_processing'] as num?)?.toInt() ?? 0,
      myTotal: (json['my_total'] as num?)?.toInt() ?? 0,
      myPending: (json['my_pending'] as num?)?.toInt() ?? 0,
      unreadNotifications: (json['unread_notifications'] as num?)?.toInt() ?? 0,
      totalUsers: (json['total_users'] as num?)?.toInt() ?? 0,
      totalProjects: (json['total_projects'] as num?)?.toInt() ?? 0,
      activeProjects: (json['active_projects'] as num?)?.toInt() ?? 0,
      unassignedUsers: (json['unassigned_users'] as num?)?.toInt() ?? 0,
      pendingRegistrations: (json['pending_registrations'] as num?)?.toInt() ?? 0,
      activeSessions: (json['active_sessions'] as num?)?.toInt() ?? 0,
      project: projectJson != null ? ProjectModel.fromJson(projectJson) : null,
      nextUpcomingTrip: nextTripJson != null ? TravelRequestModel.fromJson(nextTripJson) : null,
      queue: parseList('queue'),
      recentRequests: parseList('recent_requests'),
      recentArchived: parseList('recent_archived'),
      topDestinations: (json['top_destinations'] as List<dynamic>? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(DestinationStat.fromJson)
          .toList(),
      latestUsers: (json['latest_users'] as List<dynamic>? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(AdminUserItem.fromJson)
          .toList(),
    );
  }
}
