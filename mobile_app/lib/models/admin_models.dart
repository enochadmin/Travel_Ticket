import 'project_model.dart';
import 'user_model.dart';

String formatRoleDisplay(String role) {
  switch (role) {
    case 'admin':
      return 'Admin';
    case 'project-manager':
      return 'Project Manager (PM)';
    case 'head-office-manager':
      return 'Head Office Manager';
    case 'commercial-director':
      return 'Commercial Director (CM)';
    case 'head-office-director':
      return 'Head Office Director';
    case 'reception':
      return 'Reception Booker';
    case 'ceo':
      return 'CEO';
    case 'user':
      return 'User / Requester';
    default:
      return role
          .split('-')
          .where((p) => p.isNotEmpty)
          .map((p) => p[0].toUpperCase() + p.substring(1))
          .join(' ');
  }
}

class AdminMetaModel {
  final List<String> roles;
  final List<ProjectModel> projects;

  const AdminMetaModel({
    required this.roles,
    required this.projects,
  });

  factory AdminMetaModel.fromJson(Map<String, dynamic> json) {
    return AdminMetaModel(
      roles: (json['roles'] as List<dynamic>? ?? const [])
          .map((e) => e.toString())
          .toList(),
      projects: (json['projects'] as List<dynamic>? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(ProjectModel.fromJson)
          .toList(),
    );
  }
}

class AdminUserItem {
  final int id;
  final String name;
  final String email;
  final String? phone;
  final String? jobTitle;
  final String status;
  final bool mustChangePassword;
  final int? projectId;
  final ProjectModel? project;
  final ProjectModel? managedProject;
  final String initials;
  final String? avatarUrl;
  final List<String> roles;
  final bool isOnline;
  final String presenceLabel;
  final DateTime? lastActivityAt;
  final DateTime? createdAt;
  final bool canOpenAs;
  final bool canDelete;
  final String? requestedProjectName;

  const AdminUserItem({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    this.jobTitle,
    required this.status,
    this.mustChangePassword = false,
    this.projectId,
    this.project,
    this.managedProject,
    required this.initials,
    this.avatarUrl,
    required this.roles,
    this.isOnline = false,
    this.presenceLabel = 'Offline',
    this.lastActivityAt,
    this.createdAt,
    this.canOpenAs = false,
    this.canDelete = false,
    this.requestedProjectName,
  });

  factory AdminUserItem.fromJson(Map<String, dynamic> json) {
    final name = (json['name'] ?? '').toString();
    final projectJson = json['project'] as Map<String, dynamic>?;
    final managedJson = json['managed_project'] as Map<String, dynamic>?;

    return AdminUserItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: name,
      email: (json['email'] ?? '').toString(),
      phone: json['phone']?.toString(),
      jobTitle: json['job_title']?.toString(),
      status: (json['status'] ?? 'active').toString(),
      mustChangePassword: json['must_change_password'] == true,
      projectId: (json['project_id'] as num?)?.toInt(),
      project: projectJson != null ? ProjectModel.fromJson(projectJson) : null,
      managedProject: managedJson != null ? ProjectModel.fromJson(managedJson) : null,
      initials: (json['initials'] ?? _initialsFor(name)).toString(),
      avatarUrl: json['avatar_url']?.toString(),
      roles: (json['roles'] as List<dynamic>? ?? const [])
          .map((e) => e.toString())
          .toList(),
      isOnline: json['is_online'] == true,
      presenceLabel: (json['presence_label'] ?? 'Offline').toString(),
      lastActivityAt: DateTime.tryParse((json['last_activity_at'] ?? '').toString()),
      createdAt: DateTime.tryParse((json['created_at'] ?? '').toString()),
      canOpenAs: json['can_open_as'] == true,
      canDelete: json['can_delete'] == true,
      requestedProjectName: json['requested_project_name']?.toString(),
    );
  }

  static String _initialsFor(String name) {
    final parts = name.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) return 'U';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return (parts.first.substring(0, 1) + parts.last.substring(0, 1)).toUpperCase();
  }

  bool get isActive => status == 'active';
  String get primaryRole => roles.isNotEmpty ? roles.first : 'user';
  String get primaryRoleLabel => formatRoleDisplay(primaryRole);
}

class AdminUsersResult {
  final List<AdminUserItem> users;
  final AdminMetaModel meta;
  final int total;

  const AdminUsersResult({
    required this.users,
    required this.meta,
    required this.total,
  });
}

class UserRegistrationItem {
  final int id;
  final String name;
  final String email;
  final String projectName;
  final int? projectId;
  final String role;
  final String roleLabel;
  final String status;
  final bool usesCustomProject;
  final bool hasPassword;
  final UserSummary? user;
  final ProjectModel? project;
  final UserSummary? approver;
  final DateTime? approvedAt;
  final DateTime? createdAt;

  const UserRegistrationItem({
    required this.id,
    required this.name,
    required this.email,
    required this.projectName,
    this.projectId,
    required this.role,
    required this.roleLabel,
    required this.status,
    required this.usesCustomProject,
    required this.hasPassword,
    this.user,
    this.project,
    this.approver,
    this.approvedAt,
    this.createdAt,
  });

  factory UserRegistrationItem.fromJson(Map<String, dynamic> json) {
    final userJson = json['user'] as Map<String, dynamic>?;
    final projectJson = json['project'] as Map<String, dynamic>?;
    final approverJson = json['approver'] as Map<String, dynamic>?;

    final role = (json['role'] ?? 'user').toString();
    return UserRegistrationItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '').toString(),
      email: (json['email'] ?? '').toString(),
      projectName: (json['project_name'] ?? '').toString(),
      projectId: (json['project_id'] as num?)?.toInt(),
      role: role,
      roleLabel: (json['role_label'] ?? formatRoleDisplay(role)).toString(),
      status: (json['status'] ?? 'pending').toString(),
      usesCustomProject: json['uses_custom_project'] == true,
      hasPassword: json['has_password'] == true,
      user: userJson != null ? UserSummary.fromJson(userJson) : null,
      project: projectJson != null ? ProjectModel.fromJson(projectJson) : null,
      approver: approverJson != null ? UserSummary.fromJson(approverJson) : null,
      approvedAt: DateTime.tryParse((json['approved_at'] ?? '').toString()),
      createdAt: DateTime.tryParse((json['created_at'] ?? '').toString()),
    );
  }

  bool get isPending => status == 'pending';
}

class RegistrationCounts {
  final int pending;
  final int approved;
  final int rejected;

  const RegistrationCounts({
    required this.pending,
    required this.approved,
    required this.rejected,
  });

  factory RegistrationCounts.fromJson(Map<String, dynamic> json) {
    return RegistrationCounts(
      pending: (json['pending'] as num?)?.toInt() ?? 0,
      approved: (json['approved'] as num?)?.toInt() ?? 0,
      rejected: (json['rejected'] as num?)?.toInt() ?? 0,
    );
  }
}

class RegistrationsResult {
  final List<UserRegistrationItem> registrations;
  final RegistrationCounts counts;

  const RegistrationsResult({
    required this.registrations,
    required this.counts,
  });
}

class SessionItem {
  final String id;
  final String? ipAddress;
  final String? userAgent;
  final String browser;
  final int lastActivity;
  final DateTime? lastActivityAt;
  final bool isActive;
  final String status;
  final AdminUserItem? user;

  const SessionItem({
    required this.id,
    this.ipAddress,
    this.userAgent,
    required this.browser,
    required this.lastActivity,
    this.lastActivityAt,
    required this.isActive,
    required this.status,
    this.user,
  });

  factory SessionItem.fromJson(Map<String, dynamic> json) {
    final userJson = json['user'] as Map<String, dynamic>?;
    return SessionItem(
      id: (json['id'] ?? '').toString(),
      ipAddress: json['ip_address']?.toString(),
      userAgent: json['user_agent']?.toString(),
      browser: (json['browser'] ?? 'Unknown Device').toString(),
      lastActivity: (json['last_activity'] as num?)?.toInt() ?? 0,
      lastActivityAt: DateTime.tryParse((json['last_activity_at'] ?? '').toString()),
      isActive: json['is_active'] == true,
      status: (json['status'] ?? 'Idle').toString(),
      user: userJson != null ? AdminUserItem.fromJson(userJson) : null,
    );
  }
}

class SessionsResult {
  final List<SessionItem> sessions;
  final bool usesDatabase;
  final String sessionDriver;
  final int sessionLifetime;
  final int total;

  const SessionsResult({
    required this.sessions,
    required this.usesDatabase,
    required this.sessionDriver,
    required this.sessionLifetime,
    required this.total,
  });
}

class ImpersonationLogItem {
  final int id;
  final String action;
  final String? ipAddress;
  final String? userAgent;
  final DateTime? createdAt;
  final UserSummary? admin;
  final UserSummary? target;

  const ImpersonationLogItem({
    required this.id,
    required this.action,
    this.ipAddress,
    this.userAgent,
    this.createdAt,
    this.admin,
    this.target,
  });

  factory ImpersonationLogItem.fromJson(Map<String, dynamic> json) {
    final adminJson = json['admin'] as Map<String, dynamic>?;
    final targetJson = json['target'] as Map<String, dynamic>?;
    return ImpersonationLogItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      action: (json['action'] ?? '').toString(),
      ipAddress: json['ip_address']?.toString(),
      userAgent: json['user_agent']?.toString(),
      createdAt: DateTime.tryParse((json['created_at'] ?? '').toString()),
      admin: adminJson != null ? UserSummary.fromJson(adminJson) : null,
      target: targetJson != null ? UserSummary.fromJson(targetJson) : null,
    );
  }
}

class AppUpdateInfo {
  final String platform;
  final String version;
  final int build;
  final bool available;
  final String downloadUrl;
  final DateTime? updatedAt;
  final bool forceUpdate;
  final String? releaseNotes;

  const AppUpdateInfo({
    required this.platform,
    required this.version,
    required this.build,
    required this.available,
    required this.downloadUrl,
    this.updatedAt,
    this.forceUpdate = false,
    this.releaseNotes,
  });

  factory AppUpdateInfo.fromJson(Map<String, dynamic> json) {
    return AppUpdateInfo(
      platform: (json['platform'] ?? 'android').toString(),
      version: (json['version'] ?? '1.0.0').toString(),
      build: (json['build'] as num?)?.toInt() ?? 0,
      available: json['available'] == true,
      downloadUrl: (json['download_url'] ?? '').toString(),
      updatedAt: DateTime.tryParse((json['updated_at'] ?? '').toString()),
      forceUpdate: json['force_update'] == true,
      releaseNotes: json['release_notes']?.toString(),
    );
  }

  bool isNewerThan({required String currentVersion, required int currentBuild}) {
    if (!available || downloadUrl.isEmpty) return false;
    if (build > currentBuild) return true;
    if (build < currentBuild) return false;
    return _compareSemver(version, currentVersion) > 0;
  }

  static int _compareSemver(String a, String b) {
    final aParts = a.split('.').map((p) => int.tryParse(p) ?? 0).toList();
    final bParts = b.split('.').map((p) => int.tryParse(p) ?? 0).toList();
    final len = aParts.length > bParts.length ? aParts.length : bParts.length;
    for (var i = 0; i < len; i++) {
      final av = i < aParts.length ? aParts[i] : 0;
      final bv = i < bParts.length ? bParts[i] : 0;
      if (av != bv) return av.compareTo(bv);
    }
    return 0;
  }
}
