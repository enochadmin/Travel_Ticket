import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/empty_state.dart';
import '../../models/admin_models.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';

class AdminRegistrationsTab extends StatefulWidget {
  final AuthSession session;
  final VoidCallback? onPendingCountChanged;

  const AdminRegistrationsTab({
    super.key,
    required this.session,
    this.onPendingCountChanged,
  });

  @override
  State<AdminRegistrationsTab> createState() => AdminRegistrationsTabState();
}

class AdminRegistrationsTabState extends State<AdminRegistrationsTab> {
  final _searchController = TextEditingController();
  String _status = 'pending';
  bool _loading = true;
  String? _error;
  List<UserRegistrationItem> _items = const [];
  RegistrationCounts _counts = const RegistrationCounts(pending: 0, approved: 0, rejected: 0);
  int? _busyId;

  @override
  void initState() {
    super.initState();
    refresh();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> refresh() async {
    if (!mounted) return;
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final result = await widget.session.api.fetchAdminRegistrations(
        status: _status,
        search: _searchController.text.trim(),
      );
      if (!mounted) return;
      setState(() {
        _items = result.registrations;
        _counts = result.counts;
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
        _error = 'Failed to load registrations: $e';
        _loading = false;
      });
    }
  }

  Future<void> _approve(UserRegistrationItem item) async {
    setState(() => _busyId = item.id);
    try {
      await widget.session.api.approveRegistration(item.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Approved registration for ${item.name}.'),
          backgroundColor: EecColors.deepTeal,
        ),
      );
      widget.onPendingCountChanged?.call();
      refresh();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: EecColors.rose),
      );
    } finally {
      if (mounted) setState(() => _busyId = null);
    }
  }

  Future<void> _approveWithProject(UserRegistrationItem item) async {
    final controller = TextEditingController(text: item.projectName);
    final confirmedName = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Create Project & Approve User'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Approve ${item.name} (${item.roleLabel}) and link or create this project:',
            ),
            const SizedBox(height: 12),
            TextField(
              controller: controller,
              decoration: const InputDecoration(
                labelText: 'Project Name',
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, controller.text.trim()),
            child: const Text('Confirm & Approve'),
          ),
        ],
      ),
    );
    controller.dispose();

    if (confirmedName == null || confirmedName.isEmpty) return;

    setState(() => _busyId = item.id);
    try {
      await widget.session.api.approveRegistrationWithProject(
        item.id,
        projectName: confirmedName,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Approved ${item.name} with project "$confirmedName".'),
          backgroundColor: EecColors.deepTeal,
        ),
      );
      widget.onPendingCountChanged?.call();
      refresh();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: EecColors.rose),
      );
    } finally {
      if (mounted) setState(() => _busyId = null);
    }
  }

  Future<void> _reject(UserRegistrationItem item) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Reject Registration'),
        content: Text('Reject self-registration request from ${item.name} (${item.email})?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: EecColors.rose),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Reject'),
          ),
        ],
      ),
    );
    if (confirm != true) return;

    setState(() => _busyId = item.id);
    try {
      await widget.session.api.rejectRegistration(item.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Rejected registration for ${item.name}.'),
          backgroundColor: EecColors.deepTeal,
        ),
      );
      widget.onPendingCountChanged?.call();
      refresh();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: EecColors.rose),
      );
    } finally {
      if (mounted) setState(() => _busyId = null);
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
                  TextField(
                    controller: _searchController,
                    textInputAction: TextInputAction.search,
                    onSubmitted: (_) => refresh(),
                    decoration: InputDecoration(
                      hintText: 'Search by name, email, or requested project...',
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
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      _statusChip('pending', 'Pending (${_counts.pending})'),
                      _statusChip('approved', 'Approved (${_counts.approved})'),
                      _statusChip('rejected', 'Rejected (${_counts.rejected})'),
                      _statusChip('all', 'All'),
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
                  : _items.isEmpty
                      ? EmptyStateView(
                          icon: Icons.how_to_reg_outlined,
                          title: 'No $_status registrations',
                          message: _status == 'pending'
                              ? 'All self-registration requests have been reviewed.'
                              : 'No registrations match the current filter.',
                        )
                      : RefreshIndicator(
                          onRefresh: refresh,
                          child: ListView.separated(
                            padding: const EdgeInsets.fromLTRB(16, 4, 16, 28),
                            itemCount: _items.length,
                            separatorBuilder: (context, index) => const SizedBox(height: 10),
                            itemBuilder: (context, index) {
                              final item = _items[index];
                              final busy = _busyId == item.id;
                              return _RegistrationCard(
                                item: item,
                                busy: busy,
                                muted: muted,
                                onApprove: item.isPending && !item.usesCustomProject
                                    ? () => _approve(item)
                                    : null,
                                onApproveWithProject:
                                    item.isPending ? () => _approveWithProject(item) : null,
                                onReject: item.isPending ? () => _reject(item) : null,
                              );
                            },
                          ),
                        ),
        ),
      ],
    );
  }

  Widget _statusChip(String value, String label) {
    final selected = _status == value;
    return ChoiceChip(
      label: Text(label),
      selected: selected,
      onSelected: (_) {
        setState(() => _status = value);
        refresh();
      },
    );
  }
}

class _RegistrationCard extends StatelessWidget {
  final UserRegistrationItem item;
  final bool busy;
  final Color muted;
  final VoidCallback? onApprove;
  final VoidCallback? onApproveWithProject;
  final VoidCallback? onReject;

  const _RegistrationCard({
    required this.item,
    required this.busy,
    required this.muted,
    this.onApprove,
    this.onApproveWithProject,
    this.onReject,
  });

  @override
  Widget build(BuildContext context) {
    final statusColor = item.status == 'approved'
        ? EecColors.emerald
        : item.status == 'rejected'
            ? EecColors.rose
            : EecColors.amber;

    final createdText = item.createdAt != null
        ? DateFormat('MMM d, y · h:mm a').format(item.createdAt!.toLocal())
        : null;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        item.name,
                        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 2),
                      Text(item.email, style: TextStyle(fontSize: 12.5, color: muted)),
                      if (createdText != null) ...[
                        const SizedBox(height: 3),
                        Text('Requested $createdText',
                            style: TextStyle(fontSize: 11.5, color: muted)),
                      ],
                    ],
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    item.status.toUpperCase(),
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: statusColor,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Wrap(
              spacing: 8,
              runSpacing: 6,
              children: [
                _TagChip(label: item.roleLabel, color: EecColors.cyanDark),
                _TagChip(
                  label: item.usesCustomProject
                      ? 'New Project: ${item.projectName}'
                      : 'Project: ${item.projectName}',
                  color: item.usesCustomProject ? EecColors.purple : EecColors.deepTeal,
                ),
                _TagChip(
                  label: item.hasPassword ? 'Password Set' : 'Default on Approve',
                  color: item.hasPassword ? EecColors.emerald : EecColors.amber,
                ),
              ],
            ),
            if (item.approver != null) ...[
              const SizedBox(height: 8),
              Text(
                '${item.status == 'rejected' ? 'Rejected' : 'Approved'} by ${item.approver!.name}',
                style: TextStyle(fontSize: 12, color: muted),
              ),
            ],
            if (item.isPending) ...[
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  if (onApprove != null)
                    ElevatedButton.icon(
                      style: ElevatedButton.styleFrom(
                        minimumSize: const Size(0, 38),
                        backgroundColor: EecColors.emerald,
                      ),
                      onPressed: busy ? null : onApprove,
                      icon: const Icon(Icons.check, size: 17),
                      label: const Text('Approve'),
                    ),
                  if (onApproveWithProject != null)
                    ElevatedButton.icon(
                      style: ElevatedButton.styleFrom(minimumSize: const Size(0, 38)),
                      onPressed: busy ? null : onApproveWithProject,
                      icon: const Icon(Icons.add_business_outlined, size: 17),
                      label: Text(
                        item.usesCustomProject
                            ? 'Create Project & Approve'
                            : 'Approve with Project',
                      ),
                    ),
                  if (onReject != null)
                    OutlinedButton.icon(
                      style: OutlinedButton.styleFrom(
                        minimumSize: const Size(0, 38),
                        foregroundColor: EecColors.rose,
                        side: BorderSide(color: EecColors.rose.withValues(alpha: 0.5)),
                      ),
                      onPressed: busy ? null : onReject,
                      icon: const Icon(Icons.close, size: 17),
                      label: const Text('Reject'),
                    ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _TagChip extends StatelessWidget {
  final String label;
  final Color color;

  const _TagChip({required this.label, required this.color});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3.5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        label,
        style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: color),
      ),
    );
  }
}
