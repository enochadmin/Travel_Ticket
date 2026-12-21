import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/empty_state.dart';
import '../../models/admin_models.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';

class AdminImpersonationLogsTab extends StatefulWidget {
  final AuthSession session;

  const AdminImpersonationLogsTab({super.key, required this.session});

  @override
  State<AdminImpersonationLogsTab> createState() => AdminImpersonationLogsTabState();
}

class AdminImpersonationLogsTabState extends State<AdminImpersonationLogsTab> {
  bool _loading = true;
  String? _error;
  List<ImpersonationLogItem> _logs = const [];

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
      final list = await widget.session.api.fetchImpersonationLogs();
      if (!mounted) return;
      setState(() {
        _logs = list;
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
        _error = 'Failed to load audit logs: $e';
        _loading = false;
      });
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
    if (_logs.isEmpty) {
      return const EmptyStateView(
        icon: Icons.history_toggle_off,
        title: 'No Open-as logs yet',
        message: 'When administrators inspect another account in read-only mode, entries appear here.',
      );
    }

    return RefreshIndicator(
      onRefresh: refresh,
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
        itemCount: _logs.length,
        separatorBuilder: (context, index) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          final log = _logs[index];
          final isStart = log.action == 'start';
          final actionColor = isStart ? EecColors.amber : EecColors.emerald;
          final timestamp = log.createdAt != null
              ? DateFormat('MMM d, y · h:mm a').format(log.createdAt!.toLocal())
              : '';

          return Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: actionColor.withValues(alpha: 0.14),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Icon(
                      isStart ? Icons.visibility_outlined : Icons.exit_to_app,
                      size: 20,
                      color: actionColor,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                              decoration: BoxDecoration(
                                color: actionColor.withValues(alpha: 0.14),
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: Text(
                                isStart ? 'OPENED VIEW' : 'EXITED VIEW',
                                style: TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w800,
                                  color: actionColor,
                                ),
                              ),
                            ),
                            const Spacer(),
                            if (timestamp.isNotEmpty)
                              Text(timestamp, style: TextStyle(fontSize: 11.5, color: muted)),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Text(
                          '${log.admin?.name ?? 'Admin'} → ${log.target?.name ?? 'User'}',
                          style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
                        ),
                        if (log.target?.email != null) ...[
                          const SizedBox(height: 2),
                          Text(
                            'Target: ${log.target!.email}',
                            style: TextStyle(fontSize: 12, color: muted),
                          ),
                        ],
                        if (log.ipAddress != null && log.ipAddress!.isNotEmpty) ...[
                          const SizedBox(height: 4),
                          Text(
                            'IP: ${log.ipAddress}',
                            style: TextStyle(fontSize: 11.5, color: muted),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}
