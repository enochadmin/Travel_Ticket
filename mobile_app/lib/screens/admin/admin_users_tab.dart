import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/empty_state.dart';
import '../../models/admin_models.dart';
import '../../models/project_model.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';
import 'admin_user_form_dialog.dart';

class AdminUsersTab extends StatefulWidget {
  final AuthSession session;
  final bool initialUnassignedOnly;

  const AdminUsersTab({
    super.key,
    required this.session,
    this.initialUnassignedOnly = false,
  });

  @override
  State<AdminUsersTab> createState() => AdminUsersTabState();
}

class AdminUsersTabState extends State<AdminUsersTab> {
  final _searchController = TextEditingController();
  bool _loading = true;
  String? _error;
  List<AdminUserItem> _users = const [];
  List<String> _roles = const [];
  List<ProjectModel> _projects = const [];
  bool _unassignedOnly = false;
  String? _selectedRole;
  String? _selectedStatus;
  int? _busyUserId;

  @override
  void initState() {
    super.initState();
    _unassignedOnly = widget.initialUnassignedOnly;
    refresh();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void applyFilter({bool? unassignedOnly}) {
    setState(() {
      if (unassignedOnly != null) {
        _unassignedOnly = unassignedOnly;
      }
    });
    refresh();
  }

  Future<void> refresh() async {
    if (!mounted) return;
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final result = await widget.session.api.fetchAdminUsers(
        search: _searchController.text.trim(),
        unassigned: _unassignedOnly,
        role: _selectedRole,
        status: _selectedStatus,
      );
      if (!mounted) return;
      setState(() {
        _users = result.users;
        _roles = result.meta.roles;
        _projects = result.meta.projects;
        _loading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.message;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = 'Failed to load users: $e';
        _loading = false;
      });
    }
  }

  Future<void> _openCreateOrEdit([AdminUserItem? user]) async {
    var roles = _roles;
    var projects = _projects;
    if (roles.isEmpty || projects.isEmpty) {
      try {
        final meta = await widget.session.api.fetchAdminUsersMeta();
        roles = meta.roles;
        projects = meta.projects;
      } catch (_) {
        // Dialog uses safe defaults if meta fetch fails.
      }
    }
    if (!mounted) return;

    final saved = await showAdminUserFormDialog(
      context,
      session: widget.session,
      roles: roles,
      projects: projects,
      existingUser: user,
    );

    if (saved != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            user == null
                ? 'Created user ${saved.name}.'
                : 'Updated user ${saved.name}.',
          ),
          backgroundColor: EecColors.deepTeal,
        ),
      );
      refresh();
    }
  }

  Future<void> _confirmDelete(AdminUserItem user) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Delete User'),
        content: Text(
          'Permanently delete ${user.name} (${user.email})? This action cannot be undone.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: EecColors.rose),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Delete User'),
          ),
        ],
      ),
    );
    if (confirm != true) return;

    setState(() => _busyUserId = user.id);
    try {
      await widget.session.api.deleteAdminUser(user.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Deleted ${user.name}.'),
          backgroundColor: EecColors.deepTeal,
        ),
      );
      refresh();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: EecColors.rose),
      );
    } finally {
      if (mounted) setState(() => _busyUserId = null);
    }
  }

  Future<void> _openAsUser(AdminUserItem user) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Row(
          children: [
            const Icon(Icons.visibility_outlined, color: EecColors.amber),
            const SizedBox(width: 8),
            Expanded(child: Text('Open as ${user.name}?')),
          ],
        ),
        content: const Text(
          'You will view EEC TravelPass in read-only mode exactly as this user sees it. Making changes is disabled until you exit back to Administrator view.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Open Read-Only View'),
          ),
        ],
      ),
    );
    if (confirm != true) return;

    setState(() => _busyUserId = user.id);
    try {
      final msg = await widget.session.startImpersonation(user.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(msg), backgroundColor: EecColors.deepTeal),
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: EecColors.rose),
      );
    } finally {
      if (mounted) setState(() => _busyUserId = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
          child: Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: _searchController,
                          textInputAction: TextInputAction.search,
                          onSubmitted: (_) => refresh(),
                          decoration: InputDecoration(
                            hintText: 'Search users by name or email...',
                            prefixIcon: const Icon(Icons.search, size: 20),
                            isDense: true,
                            suffixIcon: _searchController.text.isNotEmpty
                                ? IconButton(
                                    onPressed: () {
                                      _searchController.clear();
                                      refresh();
                                    },
                                    icon: const Icon(Icons.clear, size: 18),
                                  )
                                : null,
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      ElevatedButton.icon(
                        onPressed: () => _openCreateOrEdit(),
                        icon: const Icon(Icons.person_add_alt_1, size: 18),
                        label: const Text('Add User'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    children: [
                      FilterChip(
                        label: const Text('Unassigned Project'),
                        selected: _unassignedOnly,
                        onSelected: (selected) {
                          setState(() => _unassignedOnly = selected);
                          refresh();
                        },
                      ),
                      DropdownButton<String?>(
                        value: _selectedRole,
                        hint: const Text('All Roles'),
                        underline: const SizedBox.shrink(),
                        items: [
                          const DropdownMenuItem<String?>(
                            value: null,
                            child: Text('All Roles'),
                          ),
                          ..._roles.map(
                            (r) => DropdownMenuItem<String?>(
                              value: r,
                              child: Text(formatRoleDisplay(r)),
                            ),
                          ),
                        ],
                        onChanged: (v) {
                          setState(() => _selectedRole = v);
                          refresh();
                        },
                      ),
                      DropdownButton<String?>(
                        value: _selectedStatus,
                        hint: const Text('All Statuses'),
                        underline: const SizedBox.shrink(),
                        items: const [
                          DropdownMenuItem<String?>(
                            value: null,
                            child: Text('All Statuses'),
                          ),
                          DropdownMenuItem<String?>(
                            value: 'active',
                            child: Text('Active'),
                          ),
                          DropdownMenuItem<String?>(
                            value: 'inactive',
                            child: Text('Inactive'),
                          ),
                        ],
                        onChanged: (v) {
                          setState(() => _selectedStatus = v);
                          refresh();
                        },
                      ),
                      Text(
                        '${_users.length} user${_users.length == 1 ? '' : 's'}',
                        style: TextStyle(fontSize: 12, color: muted, fontWeight: FontWeight.w600),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : _error != null
                  ? ErrorStateView(message: _error!, onRetry: refresh)
                  : _users.isEmpty
                      ? const EmptyStateView(
                          icon: Icons.people_outline,
                          title: 'No matching users',
                          message: 'Try clearing your search or filter criteria.',
                        )
                      : RefreshIndicator(
                          onRefresh: refresh,
                          child: ListView.separated(
                            padding: const EdgeInsets.fromLTRB(16, 4, 16, 28),
                            itemCount: _users.length,
                            separatorBuilder: (context, index) => const SizedBox(height: 10),
                            itemBuilder: (context, index) {
                              final user = _users[index];
                              final busy = _busyUserId == user.id;
                              return _AdminUserCard(
                                user: user,
                                busy: busy,
                                muted: muted,
                                isDark: isDark,
                                onEdit: () => _openCreateOrEdit(user),
                                onDelete: user.canDelete ? () => _confirmDelete(user) : null,
                                onOpenAs: user.canOpenAs ? () => _openAsUser(user) : null,
                              );
                            },
                          ),
                        ),
        ),
      ],
    );
  }
}

class _AdminUserCard extends StatelessWidget {
  final AdminUserItem user;
  final bool busy;
  final Color muted;
  final bool isDark;
  final VoidCallback onEdit;
  final VoidCallback? onDelete;
  final VoidCallback? onOpenAs;

  const _AdminUserCard({
    required this.user,
    required this.busy,
    required this.muted,
    required this.isDark,
    required this.onEdit,
    this.onDelete,
    this.onOpenAs,
  });

  @override
  Widget build(BuildContext context) {
    final projectName = user.managedProject != null
        ? 'Manages: ${user.managedProject!.name}'
        : user.project?.name;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Stack(
                  children: [
                    CircleAvatar(
                      radius: 21,
                      backgroundColor: EecColors.deepTeal,
                      child: Text(
                        user.initials,
                        style: const TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.w800,
                          fontSize: 14,
                        ),
                      ),
                    ),
                    Positioned(
                      right: 0,
                      bottom: 0,
                      child: Container(
                        width: 11,
                        height: 11,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: user.isOnline ? EecColors.emerald : Colors.grey.shade400,
                          border: Border.all(
                            color: isDark ? EecColors.darkSurface : Colors.white,
                            width: 1.8,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        user.name,
                        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 2),
                      Text(user.email, style: TextStyle(fontSize: 12.5, color: muted)),
                      const SizedBox(height: 4),
                      Text(
                        user.presenceLabel,
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w600,
                          color: user.isOnline ? EecColors.emerald : muted,
                        ),
                      ),
                    ],
                  ),
                ),
                _Pill(
                  label: user.isActive ? 'ACTIVE' : 'INACTIVE',
                  color: user.isActive ? EecColors.emerald : EecColors.rose,
                ),
              ],
            ),
            const SizedBox(height: 10),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: [
                _Pill(label: user.primaryRoleLabel, color: EecColors.cyanDark),
                if (projectName != null)
                  _Pill(label: projectName, color: EecColors.deepTeal)
                else
                  _Pill(label: 'Unassigned Project', color: EecColors.amber),
                if (user.mustChangePassword)
                  _Pill(label: 'Default Password', color: EecColors.purple),
              ],
            ),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                if (onOpenAs != null)
                  OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(0, 38),
                      foregroundColor: EecColors.amber,
                      side: BorderSide(color: EecColors.amber.withValues(alpha: 0.5)),
                    ),
                    onPressed: busy ? null : onOpenAs,
                    icon: const Icon(Icons.visibility_outlined, size: 17),
                    label: const Text('Open as'),
                  ),
                OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(minimumSize: const Size(0, 38)),
                  onPressed: busy ? null : onEdit,
                  icon: const Icon(Icons.edit_outlined, size: 17),
                  label: const Text('Edit'),
                ),
                if (onDelete != null)
                  OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(0, 38),
                      foregroundColor: EecColors.rose,
                      side: BorderSide(color: EecColors.rose.withValues(alpha: 0.5)),
                    ),
                    onPressed: busy ? null : onDelete,
                    icon: const Icon(Icons.delete_outline, size: 17),
                    label: const Text('Delete'),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _Pill extends StatelessWidget {
  final String label;
  final Color color;

  const _Pill({required this.label, required this.color});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3.5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Text(
        label,
        style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: color),
      ),
    );
  }
}
