import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/empty_state.dart';
import '../../core/widgets/status_badge.dart';
import '../../core/widgets/ticket_card.dart';
import '../../models/admin_models.dart';
import '../../models/dashboard_model.dart';
import '../../models/travel_request_model.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';
import '../reception/reception_booking_sheet.dart';
import '../tickets/ticket_detail_screen.dart';
import '../tickets/ticket_form_screen.dart';

class DashboardScreen extends StatefulWidget {
  final AuthSession session;
  final void Function({String? view, String? status}) onOpenTickets;
  final void Function({required bool archived}) onOpenReception;
  final void Function(int tabIndex, {bool? unassignedUsersOnly})? onOpenAdminTab;

  const DashboardScreen({
    super.key,
    required this.session,
    required this.onOpenTickets,
    required this.onOpenReception,
    this.onOpenAdminTab,
  });

  @override
  State<DashboardScreen> createState() => DashboardScreenState();
}

class DashboardScreenState extends State<DashboardScreen> {
  bool _loading = true;
  String? _error;
  DashboardModel? _dashboard;
  int? _busyTicketId;
  String? _lastIdentity;

  @override
  void initState() {
    super.initState();
    final user = widget.session.user;
    _lastIdentity = '${user?.id}_${user?.impersonating}';
    refresh();
  }

  Future<void> refresh() async {
    if (!mounted) return;
    setState(() {
      _loading = _dashboard == null;
      _error = null;
    });
    try {
      final data = await widget.session.api.fetchDashboard();
      if (!mounted) return;
      widget.session.updateUnreadCount(data.unreadNotifications);
      if (data.role == 'commercial-director') {
        widget.session.updatePendingCommercialCount(data.pendingCommercial);
      }
      setState(() {
        _dashboard = data;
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
        _error = 'Failed to load dashboard: $e';
        _loading = false;
      });
    }
  }

  Future<void> _openCreate() async {
    final created = await Navigator.push<TravelRequestModel>(
      context,
      MaterialPageRoute(
        builder: (_) => TicketFormScreen(session: widget.session),
      ),
    );
    if (created != null && mounted) {
      refresh();
    }
  }

  Future<void> _openDetail(TravelRequestModel ticket) async {
    final changed = await Navigator.push<bool>(
      context,
      MaterialPageRoute(
        builder: (_) => TicketDetailScreen(
          session: widget.session,
          ticketId: ticket.id,
          initialTicket: ticket,
        ),
      ),
    );
    if (changed == true && mounted) {
      refresh();
    }
  }

  Future<void> _quickApprove(TravelRequestModel ticket) async {
    setState(() => _busyTicketId = ticket.id);
    try {
      await widget.session.api.approveTravelRequest(ticket.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Request #${ticket.id} approved.'),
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
      if (mounted) setState(() => _busyTicketId = null);
    }
  }

  Future<void> _quickReject(TravelRequestModel ticket) async {
    final reason = await showRejectionReasonDialog(
      context,
      title: 'Reject Request #${ticket.id}',
      subtitle: '${ticket.primaryTravelerName} · ${ticket.origin} → ${ticket.destination}',
    );
    if (reason == null) return;

    setState(() => _busyTicketId = ticket.id);
    try {
      await widget.session.api.rejectTravelRequest(ticket.id, reason);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Request #${ticket.id} rejected.'),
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
      if (mounted) setState(() => _busyTicketId = null);
    }
  }

  Future<void> _openAsUser(AdminUserItem target) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Open as ${target.name}?'),
        content: const Text(
          'You will preview their workspace in read-only mode until you exit back to Administrator.',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Open Read-Only'),
          ),
        ],
      ),
    );
    if (confirm != true) return;

    try {
      final msg = await widget.session.startImpersonation(target.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(msg), backgroundColor: EecColors.deepTeal),
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: EecColors.rose),
      );
    }
  }

  Future<void> _bookTicket(TravelRequestModel ticket) async {
    final updated = await showReceptionBookSheet(
      context,
      session: widget.session,
      ticket: ticket,
    );
    if (updated != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Ticket #${ticket.id} booked and archived.'),
          backgroundColor: EecColors.deepTeal,
        ),
      );
      refresh();
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = widget.session.user;
    final identity = '${user?.id}_${user?.impersonating}';
    if (_lastIdentity != identity) {
      _lastIdentity = identity;
      _dashboard = null;
      _error = null;
      _loading = true;
      WidgetsBinding.instance.addPostFrameCallback((_) => refresh());
    }
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null && _dashboard == null) {
      return ErrorStateView(message: _error!, onRetry: refresh);
    }

    final dash = _dashboard!;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;

    return RefreshIndicator(
      onRefresh: refresh,
      child: LayoutBuilder(
        builder: (context, constraints) {
          final isWide = constraints.maxWidth >= 760;

          return SingleChildScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 40),
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 1080),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    if (_error != null) ...[
                      Container(
                        margin: const EdgeInsets.only(bottom: 12),
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                        decoration: BoxDecoration(
                          color: EecColors.amber.withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: EecColors.amber.withValues(alpha: 0.4)),
                        ),
                        child: Row(
                          children: [
                            const Icon(Icons.warning_amber_rounded, color: EecColors.amber, size: 18),
                            const SizedBox(width: 8),
                            Expanded(child: Text(_error!, style: const TextStyle(fontSize: 13))),
                            TextButton(onPressed: refresh, child: const Text('Retry')),
                          ],
                        ),
                      ),
                    ],

                    // Clean Editorial Welcome Header (matches Web version)
                    _WelcomeHeader(
                      userName: user?.name ?? 'User',
                      subtitle: dash.role == 'admin'
                          ? 'Organization-wide travel desk overview'
                          : (dash.project?.name ?? dash.subtitle),
                      canCreate: user?.canCreateRequests == true && dash.role != 'admin',
                      isReception: user?.isReception == true,
                      onCreate: _openCreate,
                      onOpenReceptionQueue: () => widget.onOpenReception(archived: false),
                    ),
                    const SizedBox(height: 18),

                    // Compact Responsive Stat Cards (matches Web layout, never giant)
                    _buildCompactStats(dash, constraints.maxWidth),
                    const SizedBox(height: 18),

                    if (dash.role == 'admin' && widget.onOpenAdminTab != null) ...[
                      _AdminQuickToolsCard(
                        pendingRegistrations: dash.pendingRegistrations,
                        activeSessions: dash.activeSessions,
                        onOpenTab: widget.onOpenAdminTab!,
                      ),
                      const SizedBox(height: 16),
                    ],

                    if (dash.role == 'admin' && dash.latestUsers.isNotEmpty) ...[
                      _LatestUsersCard(
                        users: dash.latestUsers,
                        muted: muted,
                        onManageAll: () => widget.onOpenAdminTab?.call(0),
                        onOpenAs: _openAsUser,
                      ),
                      const SizedBox(height: 16),
                    ],

                    // Next Upcoming Trip (for Requesters)
                    if (dash.nextUpcomingTrip != null) ...[
                      _SectionCard(
                        title: 'Next Upcoming Approved Trip',
                        subtitle: 'Your nearest confirmed departure',
                        actionLabel: 'View Ticket →',
                        onAction: () => _openDetail(dash.nextUpcomingTrip!),
                        child: TicketCard(
                          ticket: dash.nextUpcomingTrip!,
                          onTap: () => _openDetail(dash.nextUpcomingTrip!),
                        ),
                      ),
                      const SizedBox(height: 16),
                    ],

                    // Action Queue (PM / CM / CEO / Reception)
                    if (dash.queue.isNotEmpty) ...[
                      _SectionCard(
                        title: dash.role == 'reception'
                            ? 'Upcoming Tickets Ready for Booking'
                            : 'Awaiting Your Decision',
                        badgeCount: dash.queue.length,
                        subtitle: dash.role == 'reception'
                            ? 'Nearest travel dates in the active approved queue'
                            : 'Review and approve or reject directly',
                        actionLabel: 'View all →',
                        onAction: () {
                          if (dash.role == 'reception') {
                            widget.onOpenReception(archived: false);
                          } else if (dash.role == 'commercial-director') {
                            widget.onOpenTickets(view: 'approved', status: 'pending_commercial');
                          } else if (dash.role == 'project-manager' ||
                              dash.role == 'head-office-manager') {
                            widget.onOpenTickets(view: 'team', status: 'pending_pm');
                          } else {
                            widget.onOpenTickets(status: 'pending');
                          }
                        },
                        child: Column(
                          children: dash.queue.map((ticket) {
                            final busy = _busyTicketId == ticket.id;
                            return _QueueRow(
                              ticket: ticket,
                              isReception: dash.role == 'reception',
                              busy: busy,
                              onTap: () => _openDetail(ticket),
                              onApprove: ticket.canApprove ? () => _quickApprove(ticket) : null,
                              onReject: ticket.canReject ? () => _quickReject(ticket) : null,
                              onBook: dash.role == 'reception' ? () => _bookTicket(ticket) : null,
                            );
                          }).toList(),
                        ),
                      ),
                      const SizedBox(height: 16),
                    ] else if (dash.role == 'reception') ...[
                      const Card(
                        child: Padding(
                          padding: EdgeInsets.all(24),
                          child: EmptyStateView(
                            icon: Icons.check_circle_outline,
                            title: 'Queue is clear',
                            message: 'No approved tickets waiting to be processed right now.',
                          ),
                        ),
                      ),
                      const SizedBox(height: 16),
                    ],

                    // Bottom Grid: Recent Requests + Top Destinations (2 cols on wide, stacked on mobile)
                    if (isWide && (dash.recentRequests.isNotEmpty || dash.topDestinations.isNotEmpty))
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (dash.recentRequests.isNotEmpty)
                            Expanded(
                              flex: 3,
                              child: _RecentRequestsCard(
                                requests: dash.recentRequests,
                                onViewAll: () => dash.role == 'reception'
                                    ? widget.onOpenReception(archived: false)
                                    : widget.onOpenTickets(view: 'all', status: 'all'),
                                onTapTicket: _openDetail,
                              ),
                            ),
                          if (dash.recentRequests.isNotEmpty && dash.topDestinations.isNotEmpty)
                            const SizedBox(width: 16),
                          if (dash.topDestinations.isNotEmpty)
                            Expanded(
                              flex: 2,
                              child: _TopDestinationsCard(
                                destinations: dash.topDestinations,
                                muted: muted,
                              ),
                            ),
                        ],
                      )
                    else ...[
                      if (dash.topDestinations.isNotEmpty) ...[
                        _TopDestinationsCard(destinations: dash.topDestinations, muted: muted),
                        const SizedBox(height: 16),
                      ],
                      if (dash.recentRequests.isNotEmpty)
                        _RecentRequestsCard(
                          requests: dash.recentRequests,
                          onViewAll: () => dash.role == 'reception'
                              ? widget.onOpenReception(archived: false)
                              : widget.onOpenTickets(view: 'all', status: 'all'),
                          onTapTicket: _openDetail,
                        ),
                    ],
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildCompactStats(DashboardModel dash, double availableWidth) {
    final items = <_StatItem>[];

    if (dash.role == 'reception') {
      items.addAll([
        _StatItem(
          label: 'Awaiting Processing',
          value: '${dash.pendingProcessing}',
          subtitle: 'Ready for booking',
          dotColor: EecColors.cyanPrimary,
          icon: Icons.pending_actions_outlined,
          onTap: () => widget.onOpenReception(archived: false),
        ),
        _StatItem(
          label: 'Processed / Archived',
          value: '${dash.archivedTotal}',
          subtitle: 'Completed tickets',
          dotColor: EecColors.emerald,
          icon: Icons.inventory_2_outlined,
          onTap: () => widget.onOpenReception(archived: true),
        ),
        _StatItem(
          label: 'Total Approved',
          value: '${dash.approvedTotal}',
          subtitle: 'All approved tickets',
          dotColor: EecColors.deepTeal,
          icon: Icons.verified_outlined,
          onTap: () => widget.onOpenReception(archived: false),
        ),
      ]);
    } else if (dash.role == 'project-manager' || dash.role == 'head-office-manager') {
      items.addAll([
        _StatItem(
          label: 'Awaiting PM',
          value: '${dash.pendingPm}',
          subtitle: 'Needs your review',
          dotColor: EecColors.amber,
          icon: Icons.schedule,
          onTap: () => widget.onOpenTickets(view: 'team', status: 'pending_pm'),
        ),
        _StatItem(
          label: 'Team Approved',
          value: '${dash.approved}',
          subtitle: 'Approved trips',
          dotColor: EecColors.emerald,
          icon: Icons.check_circle_outline,
          onTap: () => widget.onOpenTickets(view: 'team', status: 'approved'),
        ),
        _StatItem(
          label: 'Rejected',
          value: '${dash.rejected}',
          subtitle: 'Declined requests',
          dotColor: EecColors.rose,
          icon: Icons.cancel_outlined,
          onTap: () => widget.onOpenTickets(view: 'team', status: 'rejected'),
        ),
        _StatItem(
          label: 'My Pending',
          value: '${dash.myPending}',
          subtitle: '${dash.myTotal} personal total',
          dotColor: EecColors.cyanPrimary,
          icon: Icons.person_outline,
          onTap: () => widget.onOpenTickets(view: 'personal', status: 'all'),
        ),
      ]);
    } else if (dash.role == 'commercial-director') {
      items.addAll([
        _StatItem(
          label: 'Awaiting CM',
          value: '${dash.pendingCommercial}',
          subtitle: 'Pending your decision',
          dotColor: EecColors.purple,
          icon: Icons.verified_user_outlined,
          onTap: () => widget.onOpenTickets(view: 'approved', status: 'pending_commercial'),
        ),
        _StatItem(
          label: 'Approved',
          value: '${dash.approved}',
          subtitle: 'Fully approved',
          dotColor: EecColors.emerald,
          icon: Icons.check_circle_outline,
          onTap: () => widget.onOpenTickets(view: 'all', status: 'approved'),
        ),
        _StatItem(
          label: 'Rejected',
          value: '${dash.rejected}',
          subtitle: 'Declined tickets',
          dotColor: EecColors.rose,
          icon: Icons.cancel_outlined,
          onTap: () => widget.onOpenTickets(view: 'all', status: 'rejected'),
        ),
        _StatItem(
          label: 'All Requests',
          value: '${dash.totalRequests}',
          subtitle: '${dash.pending} in pipeline',
          dotColor: EecColors.deepTeal,
          icon: Icons.confirmation_number_outlined,
          onTap: () => widget.onOpenTickets(view: 'all', status: 'all'),
        ),
      ]);
    } else if (dash.role == 'admin') {
      items.addAll([
        _StatItem(
          label: 'Total Users',
          value: '${dash.totalUsers}',
          subtitle: '${dash.unassignedUsers} unassigned',
          dotColor: EecColors.cyanPrimary,
          icon: Icons.people_outline,
          onTap: () => widget.onOpenAdminTab?.call(0),
        ),
        _StatItem(
          label: 'Pending Registrations',
          value: '${dash.pendingRegistrations}',
          subtitle: 'Self-registration queue',
          dotColor: dash.pendingRegistrations > 0 ? EecColors.amber : EecColors.emerald,
          icon: Icons.how_to_reg_outlined,
          onTap: () => widget.onOpenAdminTab?.call(1),
        ),
        _StatItem(
          label: 'Active Sessions',
          value: '${dash.activeSessions}',
          subtitle: 'Live web sessions',
          dotColor: EecColors.purple,
          icon: Icons.devices_outlined,
          onTap: () => widget.onOpenAdminTab?.call(2),
        ),
        _StatItem(
          label: 'Unassigned Users',
          value: '${dash.unassignedUsers}',
          subtitle: 'No primary project',
          dotColor: EecColors.amber,
          icon: Icons.person_search_outlined,
          onTap: () => widget.onOpenAdminTab?.call(0, unassignedUsersOnly: true),
        ),
        _StatItem(
          label: 'Active Projects',
          value: '${dash.activeProjects}',
          subtitle: '${dash.totalProjects} total projects',
          dotColor: EecColors.emerald,
          icon: Icons.apartment_outlined,
          onTap: () => widget.onOpenAdminTab?.call(0),
        ),
        _StatItem(
          label: 'Travel Requests',
          value: '${dash.totalRequests}',
          subtitle: '${dash.pending} pending · ${dash.approved} approved',
          dotColor: EecColors.deepTeal,
          icon: Icons.confirmation_number_outlined,
          onTap: () => widget.onOpenTickets(view: 'all', status: 'all'),
        ),
      ]);
    } else {
      items.addAll([
        _StatItem(
          label: 'Total Tickets',
          value: '${dash.totalRequests}',
          subtitle: 'All submitted',
          dotColor: EecColors.cyanPrimary,
          icon: Icons.confirmation_number_outlined,
          onTap: () => widget.onOpenTickets(view: 'all', status: 'all'),
        ),
        _StatItem(
          label: 'Pending',
          value: '${dash.pending}',
          subtitle: 'In approval chain',
          dotColor: EecColors.amber,
          icon: Icons.schedule,
          onTap: () => widget.onOpenTickets(view: 'all', status: 'pending'),
        ),
        _StatItem(
          label: 'Approved',
          value: '${dash.approved}',
          subtitle: 'Confirmed trips',
          dotColor: EecColors.emerald,
          icon: Icons.check_circle_outline,
          onTap: () => widget.onOpenTickets(view: 'all', status: 'approved'),
        ),
        _StatItem(
          label: 'Rejected',
          value: '${dash.rejected}',
          subtitle: 'Declined requests',
          dotColor: EecColors.rose,
          icon: Icons.cancel_outlined,
          onTap: () => widget.onOpenTickets(view: 'all', status: 'rejected'),
        ),
      ]);
    }

    final cols = availableWidth >= 880
        ? (items.length == 6 ? 3 : items.length)
        : 2;
    const spacing = 10.0;

    final rows = <Widget>[];
    for (var i = 0; i < items.length; i += cols) {
      final chunk = items.sublist(i, (i + cols).clamp(0, items.length));
      rows.add(
        IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              for (var j = 0; j < cols; j++) ...[
                if (j > 0) const SizedBox(width: spacing),
                Expanded(
                  child: j < chunk.length
                      ? _CompactStatCard(item: chunk[j])
                      : const SizedBox.shrink(),
                ),
              ],
            ],
          ),
        ),
      );
      if (i + cols < items.length) {
        rows.add(const SizedBox(height: spacing));
      }
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: rows,
    );
  }
}

class _WelcomeHeader extends StatelessWidget {
  final String userName;
  final String subtitle;
  final bool canCreate;
  final bool isReception;
  final VoidCallback onCreate;
  final VoidCallback onOpenReceptionQueue;

  const _WelcomeHeader({
    required this.userName,
    required this.subtitle,
    required this.canCreate,
    required this.isReception,
    required this.onCreate,
    required this.onOpenReceptionQueue,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final titleColor = isDark ? EecColors.darkText : EecColors.lightText;
    final subtitleColor = isDark ? EecColors.darkMuted : EecColors.lightMuted;

    return LayoutBuilder(
      builder: (context, box) {
        final rowLayout = box.maxWidth >= 560;
        final heading = Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Welcome, $userName',
              style: TextStyle(
                fontSize: 22,
                fontWeight: FontWeight.w600,
                letterSpacing: -0.4,
                color: titleColor,
              ),
            ),
            if (subtitle.trim().isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(
                subtitle,
                style: TextStyle(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w400,
                  color: subtitleColor,
                ),
              ),
            ],
          ],
        );

        final cta = canCreate
            ? ElevatedButton.icon(
                onPressed: onCreate,
                icon: const Icon(Icons.add, size: 17),
                label: const Text('Raise Ticket'),
              )
            : isReception
                ? ElevatedButton.icon(
                    onPressed: onOpenReceptionQueue,
                    icon: const Icon(Icons.airplane_ticket_outlined, size: 17),
                    label: const Text('Open Approved Queue'),
                  )
                : null;

        return Container(
          padding: const EdgeInsets.only(bottom: 14),
          decoration: BoxDecoration(
            border: Border(
              bottom: BorderSide(
                color: isDark ? EecColors.darkBorder : EecColors.lightBorder,
              ),
            ),
          ),
          child: rowLayout && cta != null
              ? Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    Expanded(child: heading),
                    const SizedBox(width: 16),
                    cta,
                  ],
                )
              : Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    heading,
                    if (cta != null) ...[
                      const SizedBox(height: 12),
                      cta,
                    ],
                  ],
                ),
        );
      },
    );
  }
}

class _StatItem {
  final String label;
  final String value;
  final String subtitle;
  final Color dotColor;
  final IconData icon;
  final VoidCallback onTap;

  const _StatItem({
    required this.label,
    required this.value,
    required this.subtitle,
    required this.dotColor,
    required this.icon,
    required this.onTap,
  });
}

Color _readableKpiAccent(Color base, bool isDark) {
  if (!isDark) return base;
  if (base == EecColors.deepTeal) return EecColors.cyanBright;
  if (base == EecColors.cyanPrimary) return const Color(0xFF38BDF8);
  if (base == EecColors.purple) return const Color(0xFFA78BFA);
  if (base == EecColors.emerald) return const Color(0xFF34D399);
  if (base == EecColors.amber) return const Color(0xFFFBBF24);
  if (base == EecColors.rose) return const Color(0xFFFB7185);
  return base;
}

class _CompactStatCard extends StatelessWidget {
  final _StatItem item;

  const _CompactStatCard({required this.item});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;
    final accent = _readableKpiAccent(item.dotColor, isDark);

    return Container(
      decoration: BoxDecoration(
        color: isDark ? EecColors.darkSurface : EecColors.lightSurface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? const Color(0xFF263241) : const Color(0xFFDCE4EC),
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: (isDark ? Colors.black : const Color(0xFF0F172A))
                .withValues(alpha: isDark ? 0.28 : 0.06),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(12),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: item.onTap,
          borderRadius: BorderRadius.circular(12),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              mainAxisSize: MainAxisSize.max,
              children: [
                Text(
                  item.label.toUpperCase(),
                  maxLines: 2,
                  softWrap: true,
                  style: TextStyle(
                    fontSize: 10.2,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.35,
                    height: 1.25,
                    color: accent,
                  ),
                ),
                const SizedBox(height: 8),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    FittedBox(
                      fit: BoxFit.scaleDown,
                      alignment: Alignment.centerLeft,
                      child: Text(
                        item.value,
                        style: TextStyle(
                          fontSize: 23,
                          fontWeight: FontWeight.w800,
                          height: 1.05,
                          color: isDark ? EecColors.darkText : EecColors.lightText,
                        ),
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      item.subtitle,
                      maxLines: 2,
                      softWrap: true,
                      style: TextStyle(
                        fontSize: 10.8,
                        height: 1.25,
                        color: muted,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _SectionCard extends StatelessWidget {
  final String title;
  final String subtitle;
  final int? badgeCount;
  final String? actionLabel;
  final VoidCallback? onAction;
  final Widget child;

  const _SectionCard({
    required this.title,
    required this.subtitle,
    this.badgeCount,
    this.actionLabel,
    this.onAction,
    required this.child,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;

    return Card(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 12, 12),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Flexible(
                            child: Text(
                              title,
                              style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800),
                            ),
                          ),
                          if (badgeCount != null) ...[
                            const SizedBox(width: 8),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                              decoration: BoxDecoration(
                                color: EecColors.deepTeal,
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: Text(
                                '$badgeCount',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                          ],
                        ],
                      ),
                      const SizedBox(height: 2),
                      Text(subtitle, style: TextStyle(fontSize: 12, color: muted)),
                    ],
                  ),
                ),
                if (actionLabel != null && onAction != null)
                  TextButton(onPressed: onAction, child: Text(actionLabel!)),
              ],
            ),
          ),
          const Divider(height: 1),
          Padding(
            padding: const EdgeInsets.all(12),
            child: child,
          ),
        ],
      ),
    );
  }
}

class _QueueRow extends StatelessWidget {
  final TravelRequestModel ticket;
  final bool isReception;
  final bool busy;
  final VoidCallback onTap;
  final VoidCallback? onApprove;
  final VoidCallback? onReject;
  final VoidCallback? onBook;

  const _QueueRow({
    required this.ticket,
    required this.isReception,
    required this.busy,
    required this.onTap,
    this.onApprove,
    this.onReject,
    this.onBook,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;

    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: ticket.isOnBehalf
              ? EecColors.amber.withValues(alpha: 0.65)
              : (isDark ? EecColors.darkBorder : EecColors.lightBorder),
        ),
      ),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text(
                          '#${ticket.id}',
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: EecColors.cyanPrimary,
                          ),
                        ),
                        const SizedBox(width: 8),
                        Flexible(
                          child: Text(
                            ticket.primaryTravelerName,
                            style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        const SizedBox(width: 6),
                        CategoryChip(isOnBehalf: ticket.isOnBehalf),
                      ],
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '${ticket.origin} → ${ticket.destination} · ${ticket.travelDate}'
                      '${ticket.project != null ? ' · ${ticket.project!.name}' : ''}',
                      style: TextStyle(fontSize: 12.5, color: muted),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 10),
              if (isReception && onBook != null)
                FilledButton.tonalIcon(
                  style: FilledButton.styleFrom(
                    backgroundColor: EecColors.cyanPrimary.withValues(alpha: 0.14),
                    foregroundColor: EecColors.deepTeal,
                    visualDensity: VisualDensity.compact,
                  ),
                  onPressed: onBook,
                  icon: const Icon(Icons.airplane_ticket_outlined, size: 16),
                  label: const Text('Book'),
                )
              else
                Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    if (onReject != null)
                      TextButton(
                        style: TextButton.styleFrom(
                          foregroundColor: EecColors.rose,
                          visualDensity: VisualDensity.compact,
                        ),
                        onPressed: busy ? null : onReject,
                        child: const Text('Reject'),
                      ),
                    if (onApprove != null)
                      FilledButton.tonal(
                        style: FilledButton.styleFrom(
                          backgroundColor: EecColors.emerald.withValues(alpha: 0.16),
                          foregroundColor: EecColors.emerald,
                          visualDensity: VisualDensity.compact,
                        ),
                        onPressed: busy ? null : onApprove,
                        child: busy
                            ? const SizedBox(
                                width: 14,
                                height: 14,
                                child: CircularProgressIndicator(strokeWidth: 2),
                              )
                            : const Text('Approve'),
                      ),
                  ],
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _RecentRequestsCard extends StatelessWidget {
  final List<TravelRequestModel> requests;
  final VoidCallback onViewAll;
  final ValueChanged<TravelRequestModel> onTapTicket;

  const _RecentRequestsCard({
    required this.requests,
    required this.onViewAll,
    required this.onTapTicket,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;

    return _SectionCard(
      title: 'Recent Requests',
      subtitle: 'Latest travel ticket activity',
      actionLabel: 'All tickets →',
      onAction: onViewAll,
      child: Column(
        children: requests.take(6).map((ticket) {
          return InkWell(
            onTap: () => onTapTicket(ticket),
            borderRadius: BorderRadius.circular(10),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 9),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Text(
                              '#${ticket.id}',
                              style: const TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: EecColors.cyanPrimary,
                              ),
                            ),
                            const SizedBox(width: 6),
                            Flexible(
                              child: Text(
                                '${ticket.origin} → ${ticket.destination}',
                                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 2),
                        Text(
                          '${ticket.primaryTravelerName} · ${ticket.travelDate}'
                          '${ticket.project != null ? ' · ${ticket.project!.name}' : ''}',
                          style: TextStyle(fontSize: 12, color: muted),
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 8),
                  StatusBadge(status: ticket.status, isArchived: ticket.isArchived),
                ],
              ),
            ),
          );
        }).toList(),
      ),
    );
  }
}

class _TopDestinationsCard extends StatelessWidget {
  final List<DestinationStat> destinations;
  final Color muted;

  const _TopDestinationsCard({
    required this.destinations,
    required this.muted,
  });

  @override
  Widget build(BuildContext context) {
    final peak = destinations.fold<int>(1, (m, d) => d.count > m ? d.count : m);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return _SectionCard(
      title: 'Top Destinations',
      subtitle: 'Most traveled routes',
      child: Column(
        children: destinations.map((d) {
          final ratio = (d.count / peak).clamp(0.05, 1.0);
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Text(
                        d.name,
                        style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    Text(
                      '${d.count}',
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: muted),
                    ),
                  ],
                ),
                const SizedBox(height: 5),
                ClipRRect(
                  borderRadius: BorderRadius.circular(999),
                  child: LinearProgressIndicator(
                    value: ratio,
                    minHeight: 6,
                    backgroundColor: isDark ? EecColors.darkBorder : const Color(0xFFE2E8F0),
                    valueColor: const AlwaysStoppedAnimation<Color>(EecColors.cyanPrimary),
                  ),
                ),
              ],
            ),
          );
        }).toList(),
      ),
    );
  }
}

class _AdminQuickToolsCard extends StatelessWidget {
  final int pendingRegistrations;
  final int activeSessions;
  final void Function(int tabIndex, {bool? unassignedUsersOnly}) onOpenTab;

  const _AdminQuickToolsCard({
    required this.pendingRegistrations,
    required this.activeSessions,
    required this.onOpenTab,
  });

  @override
  Widget build(BuildContext context) {
    return _SectionCard(
      title: 'Administrator Console',
      subtitle: 'Manage system users, sign-up approvals, sessions & Open-as',
      child: Padding(
        padding: const EdgeInsets.only(top: 6),
        child: Wrap(
          spacing: 10,
          runSpacing: 10,
          children: [
            ElevatedButton.icon(
              onPressed: () => onOpenTab(0),
              icon: const Icon(Icons.people_outline, size: 18),
              label: const Text('Manage Users'),
            ),
            OutlinedButton.icon(
              onPressed: () => onOpenTab(1),
              icon: const Icon(Icons.how_to_reg_outlined, size: 18),
              label: Text(
                pendingRegistrations > 0
                    ? 'Registrations ($pendingRegistrations)'
                    : 'Registrations',
              ),
            ),
            OutlinedButton.icon(
              onPressed: () => onOpenTab(2),
              icon: const Icon(Icons.devices_outlined, size: 18),
              label: Text('Sessions ($activeSessions)'),
            ),
            OutlinedButton.icon(
              onPressed: () => onOpenTab(3),
              icon: const Icon(Icons.visibility_outlined, size: 18),
              label: const Text('Open-as Logs'),
            ),
          ],
        ),
      ),
    );
  }
}

class _LatestUsersCard extends StatelessWidget {
  final List<AdminUserItem> users;
  final Color muted;
  final VoidCallback onManageAll;
  final ValueChanged<AdminUserItem> onOpenAs;

  const _LatestUsersCard({
    required this.users,
    required this.muted,
    required this.onManageAll,
    required this.onOpenAs,
  });

  @override
  Widget build(BuildContext context) {
    return _SectionCard(
      title: 'Recent Accounts',
      subtitle: 'Quick access to inspect non-admin users in read-only Open-as view',
      actionLabel: 'All users →',
      onAction: onManageAll,
      child: Column(
        children: users.map((u) {
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 4),
            child: Row(
              children: [
                CircleAvatar(
                  radius: 17,
                  backgroundColor: EecColors.deepTeal,
                  child: Text(
                    u.initials,
                    style: const TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.w800,
                      fontSize: 12,
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        u.name,
                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
                        overflow: TextOverflow.ellipsis,
                      ),
                      Text(
                        '${u.primaryRoleLabel} · ${u.project?.name ?? 'Unassigned'} · ${u.presenceLabel}',
                        style: TextStyle(fontSize: 12, color: muted),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
                if (u.canOpenAs) ...[
                  const SizedBox(width: 8),
                  OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(0, 34),
                      padding: const EdgeInsets.symmetric(horizontal: 10),
                      foregroundColor: EecColors.amber,
                      side: BorderSide(color: EecColors.amber.withValues(alpha: 0.5)),
                    ),
                    onPressed: () => onOpenAs(u),
                    icon: const Icon(Icons.visibility_outlined, size: 15),
                    label: const Text('Open as', style: TextStyle(fontSize: 12)),
                  ),
                ],
              ],
            ),
          );
        }).toList(),
      ),
    );
  }
}
