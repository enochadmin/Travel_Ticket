class UserSummary {
  final int id;
  final String name;
  final String email;
  final String? phone;
  final String? jobTitle;
  final String initials;

  const UserSummary({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    this.jobTitle,
    required this.initials,
  });

  factory UserSummary.fromJson(Map<String, dynamic> json) {
    final name = (json['name'] ?? '').toString();
    return UserSummary(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: name,
      email: (json['email'] ?? '').toString(),
      phone: json['phone']?.toString(),
      jobTitle: json['job_title']?.toString(),
      initials: (json['initials'] ?? _computeInitials(name)).toString(),
    );
  }

  static String _computeInitials(String name) {
    final parts = name.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) return 'U';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return (parts.first.substring(0, 1) + parts.last.substring(0, 1)).toUpperCase();
  }
}

class AppUser {
  final int id;
  final String name;
  final String email;
  final String? phone;
  final String? jobTitle;
  final String status;
  final int? projectId;
  final String initials;
  final String? avatarUrl;
  final List<String> roles;
  final List<String> permissions;
  final bool impersonating;
  final UserSummary? impersonator;

  const AppUser({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    this.jobTitle,
    required this.status,
    this.projectId,
    required this.initials,
    this.avatarUrl,
    required this.roles,
    required this.permissions,
    this.impersonating = false,
    this.impersonator,
  });

  factory AppUser.fromJson(Map<String, dynamic> json) {
    final name = (json['name'] ?? '').toString();
    final impersonatorJson = json['impersonator'] as Map<String, dynamic>?;
    return AppUser(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: name,
      email: (json['email'] ?? '').toString(),
      phone: json['phone']?.toString(),
      jobTitle: json['job_title']?.toString(),
      status: (json['status'] ?? 'active').toString(),
      projectId: (json['project_id'] as num?)?.toInt(),
      initials: (json['initials'] ?? UserSummary._computeInitials(name)).toString(),
      avatarUrl: json['avatar_url']?.toString(),
      roles: (json['roles'] as List<dynamic>? ?? const []).map((e) => e.toString()).toList(),
      permissions: (json['permissions'] as List<dynamic>? ?? const []).map((e) => e.toString()).toList(),
      impersonating: json['impersonating'] == true,
      impersonator: impersonatorJson != null ? UserSummary.fromJson(impersonatorJson) : null,
    );
  }

  bool hasRole(String role) => roles.contains(role);
  bool hasAnyRole(List<String> targets) => targets.any(roles.contains);

  bool get isReception => hasRole('reception');
  bool get isCommercialDirector => hasRole('commercial-director');
  bool get isProjectManager => hasAnyRole(['project-manager', 'head-office-manager']);
  bool get isCeo => hasRole('ceo');
  bool get isAdmin => hasRole('admin');
  bool get isApprover => isProjectManager || isCommercialDirector || isCeo || isAdmin;
  bool get canViewProjectReports =>
      isAdmin || isCommercialDirector || isCeo || hasRole('head-office-director');
  bool get canCreateRequests => !isReception && !impersonating;

  String get primaryRoleLabel {
    if (isReception) return 'Reception Booker';
    if (isCommercialDirector) return 'Commercial Director (CM)';
    if (hasRole('head-office-manager')) return 'Head Office Manager';
    if (hasRole('project-manager')) return 'Project Manager (PM)';
    if (isCeo) return 'CEO';
    if (isAdmin) return 'Administrator';
    return 'Ticket Requester';
  }
}
