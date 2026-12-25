import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/empty_state.dart';
import '../../models/admin_models.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';

class AdminSessionsTab extends StatefulWidget {
  final AuthSession session;
  final VoidCallback? onSessionsChanged;

  const AdminSessionsTab({
    super.key,
    required this.session,
    this.onSessionsChanged,
  });

  @override
  State<AdminSessionsTab> createState() => AdminSessionsTabState();
}

class AdminSessionsTabState extends State<AdminSessionsTab> {
  bool _loading = true;
  bool _busy = false;
  String? _error;
  bool _usesDatabase = true;
  String _sessionDriver = 'database';
  int _sessionLifetime = 120;
  List<SessionItem> _sessions = const [];
  final Set<String> _selectedIds = {};

  @override
  void initState() {
    super.initState();
    refresh();
  }

  Future<void> refresh() async {
    if (!mounted) return;
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final result = await widget.session.api.fetchAdminSessions();
      if (!mounted) return;
      setState(() {
        _sessions = result.sessions;
        _usesDatabase = result.usesDatabase;
        _sessionDriver = result.sessionDriver;
        _sessionLifetime = result.sessionLifetime;
        _selectedIds.retainWhere((id) => _sessions.any((s) => s.id == id));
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
        _error = 'Failed to load sessions: $e';
        _loading = false;
      });
    }
  }

  Future<void> _terminateOne(SessionItem item) async {
    final userName = item.user?.name ?? 'this session';
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Terminate Session'),
        content: Text(
          'End active web session for $userName (${item.browser})? They will need to sign in again.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: EecColors.rose),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Terminate'),
          ),
        ],
      ),
    );
    if (confirm != true) return;

    setState(() => _busy = true);
    try {
      await widget.session.api.terminateSession(item.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Session terminated.'),
          backgroundColor: EecColors.deepTeal,
        ),
      );
      widget.onSessionsChanged?.call();
      refresh();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: EecColors.rose),
      );
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _terminateSelected() async {
    if (_selectedIds.isEmpty) return;
    final count = _selectedIds.length;
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Terminate $count Session${count == 1 ? '' : 's'}'),
        content: Text('End $count selected session(s)? Affected users will need to sign in again.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: EecColors.rose),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Terminate Selected'),
          ),
        ],
      ),
    );
    if (confirm != true) return;

    setState(() => _busy = true);
    try {
      final terminated = await widget.session.api.bulkTerminateSessions(_selectedIds.toList());
      if (!mounted) return;
      _selectedIds.clear();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('$terminated session(s) terminated.'),
          backgroundColor: EecColors.deepTeal,
        ),
      );
      widget.onSessionsChanged?.call();
      refresh();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: EecColors.rose),
      );
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;

    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null) {
      return ErrorStateView(message: _error!, onRetry: refresh);
    }

    if (!_usesDatabase) {
      return Padding(
        padding: const EdgeInsets.all(20),
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 520),
            child: Card(
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.storage_outlined, size: 40, color: EecColors.amber),
                    const SizedBox(height: 12),
                    const Text(
                      'Database Sessions Not Enabled',
                      style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      'The server is currently using the "$_sessionDriver" session driver. Set SESSION_DRIVER=database in the server .env to view and terminate live web sessions.',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 13.5, color: muted),
                    ),
                    const SizedBox(height: 14),
                    OutlinedButton.icon(
                      onPressed: refresh,
                      icon: const Icon(Icons.refresh),
                      label: const Text('Check Again'),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      );
    }

    final allSelected =
        _sessions.isNotEmpty && _selectedIds.length == _sessions.length;

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
          child: Card(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              child: Wrap(
                spacing: 10,
                runSpacing: 8,
                crossAxisAlignment: WrapCrossAlignment.center,
                alignment: WrapAlignment.spaceBetween,
                children: [
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (_sessions.isNotEmpty)
                        Checkbox(
                          value: allSelected,
                          onChanged: _busy
                              ? null
                              : (checked) {
                                  setState(() {
                                    if (checked == true) {
                                      _selectedIds
                                        ..clear()
                                        ..addAll(_sessions.map((s) => s.id));
                                    } else {
                                      _selectedIds.clear();
                                    }
                                  });
                                },
                        ),
                      Text(
                        '${_sessions.length} session${_sessions.length == 1 ? '' : 's'} (${_sessionLifetime}m lifetime)',
                        style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: muted),
                      ),
                    ],
                  ),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      if (_selectedIds.isNotEmpty)
                        ElevatedButton.icon(
                          style: ElevatedButton.styleFrom(
                            minimumSize: const Size(0, 38),
                            backgroundColor: EecColors.rose,
                          ),
                          onPressed: _busy ? null : _terminateSelected,
                          icon: const Icon(Icons.power_settings_new, size: 17),
                          label: Text('Terminate (${_selectedIds.length})'),
                        ),
                      OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(minimumSize: const Size(0, 38)),
                        onPressed: _busy ? null : refresh,
                        icon: const Icon(Icons.refresh, size: 17),
                        label: const Text('Refresh'),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ),
        Expanded(
          child: _sessions.isEmpty
              ? const EmptyStateView(
                  icon: Icons.devices_outlined,
                  title: 'No active sessions',
                  message: 'There are currently no non-expired web sessions stored.',
                )
              : RefreshIndicator(
                  onRefresh: refresh,
                  child: ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 4, 16, 28),
                    itemCount: _sessions.length,
                    separatorBuilder: (context, index) => const SizedBox(height: 10),
                    itemBuilder: (context, index) {
                      final session = _sessions[index];
                      final selected = _selectedIds.contains(session.id);
                      final user = session.user;
                      final activityText = session.lastActivityAt != null
                          ? DateFormat('MMM d, h:mm:ss a')
                              .format(session.lastActivityAt!.toLocal())
                          : '';
                      final statusColor =
                          session.isActive ? EecColors.emerald : EecColors.amber;

                      return Card(
                        child: Padding(
                          padding: const EdgeInsets.all(14),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Checkbox(
                                value: selected,
                                onChanged: _busy
                                    ? null
                                    : (checked) {
                                        setState(() {
                                          if (checked == true) {
                                            _selectedIds.add(session.id);
                                          } else {
                                            _selectedIds.remove(session.id);
                                          }
                                        });
                                      },
                              ),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Expanded(
                                          child: Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              Text(
                                                user?.name ?? 'Guest / Unresolved Session',
                                                style: const TextStyle(
                                                  fontSize: 14.5,
                                                  fontWeight: FontWeight.w800,
                                                ),
                                              ),
                                              if (user != null)
                                                Text(
                                                  '${user.email} · ${user.primaryRoleLabel}',
                                                  style: TextStyle(fontSize: 12, color: muted),
                                                ),
                                            ],
                                          ),
                                        ),
                                        Container(
                                          padding: const EdgeInsets.symmetric(
                                              horizontal: 9, vertical: 3.5),
                                          decoration: BoxDecoration(
                                            color: statusColor.withValues(alpha: 0.12),
                                            borderRadius: BorderRadius.circular(999),
                                          ),
                                          child: Text(
                                            session.status,
                                            style: TextStyle(
                                              fontSize: 11,
                                              fontWeight: FontWeight.w700,
                                              color: statusColor,
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 8),
                                    Wrap(
                                      spacing: 12,
                                      runSpacing: 4,
                                      children: [
                                        _InfoMeta(
                                          icon: Icons.devices,
                                          label: session.browser,
                                          muted: muted,
                                        ),
                                        if (session.ipAddress != null &&
                                            session.ipAddress!.isNotEmpty)
                                          _InfoMeta(
                                            icon: Icons.public,
                                            label: session.ipAddress!,
                                            muted: muted,
                                          ),
                                        if (activityText.isNotEmpty)
                                          _InfoMeta(
                                            icon: Icons.access_time,
                                            label: activityText,
                                            muted: muted,
                                          ),
                                      ],
                                    ),
                                    const SizedBox(height: 10),
                                    OutlinedButton.icon(
                                      style: OutlinedButton.styleFrom(
                                        minimumSize: const Size(0, 36),
                                        foregroundColor: EecColors.rose,
                                        side: BorderSide(
                                          color: EecColors.rose.withValues(alpha: 0.5),
                                        ),
                                      ),
                                      onPressed: _busy ? null : () => _terminateOne(session),
                                      icon: const Icon(Icons.logout, size: 16),
                                      label: const Text('Terminate'),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                ),
        ),
      ],
    );
  }
}

class _InfoMeta extends StatelessWidget {
  final IconData icon;
  final String label;
  final Color muted;

  const _InfoMeta({
    required this.icon,
    required this.label,
    required this.muted,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 14, color: muted),
        const SizedBox(width: 4),
        Text(label, style: TextStyle(fontSize: 12, color: muted)),
      ],
    );
  }
}
