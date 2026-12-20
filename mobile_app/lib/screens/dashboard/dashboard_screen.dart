import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/empty_state.dart';
import '../../core/widgets/status_badge.dart';
import '../../core/widgets/ticket_card.dart';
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

  const DashboardScreen({
    super.key,
    required this.session,
    required this.onOpenTickets,
    required this.onOpenReception,
  });

  @override
  State<DashboardScreen> createState() => DashboardScreenState();
}

class DashboardScreenState extends State<DashboardScreen> {
  bool _loading = true;
  String? _error;
  DashboardModel? _dashboard;
  int? _busyTicketId;

  @override
  void initState() {
    super.initState();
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

                    // Web-style Welcome / Role Header Card
                    _WelcomeBanner(
                      userName: user?.name ?? 'User',
                      roleLabel: user?.primaryRoleLabel ?? 'TravelPass',
                      title: dash.title,
                      subtitle: dash.subtitle,
                      totalRequests: dash.totalRequests,
                      canCreate: user?.canCreateRequests == true,
                      isReception: user?.isReception == true,
                      onCreate: _openCreate,
                      onOpenReceptionQueue: () => widget.onOpenReception(archived: false),
                    ),
                    const SizedBox(height: 16),

                    // Compact Responsive Stat Cards (matches Web layout, never giant)
                    _buildCompactStats(dash, constraints.maxWidth),
                    const SizedBox(height: 18),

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
        ? items.length
        : availableWidth >= 520
            ? 2
            : 2;
    const spacing = 12.0;
    final maxContainer = availableWidth > 1080 ? 1080.0 : availableWidth - 32;
    final itemWidth = ((maxContainer - spacing * (cols - 1)) / cols).clamp(140.0, 480.0);

    return Wrap(
      spacing: spacing,
      runSpacing: spacing,
      children: items
          .map(
            (item) => SizedBox(
              width: itemWidth,
              child: _CompactStatCard(item: item),
            ),
          )
          .toList(),
    );
  }
}

class _WelcomeBanner extends StatelessWidget {
  final String userName;
  final String roleLabel;
  final String title;
  final String subtitle;
  final int totalRequests;
  final bool canCreate;
  final bool isReception;
  final VoidCallback onCreate;
  final VoidCallback onOpenReceptionQueue;

  const _WelcomeBanner({
    required this.userName,
    required this.roleLabel,
    required this.title,
    required this.subtitle,
    required this.totalRequests,
    required this.canCreate,
    required this.isReception,
    required this.onCreate,
    required this.onOpenReceptionQueue,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(16),
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [EecColors.deepTealDark, EecColors.deepTeal, EecColors.cyanPrimary],
        ),
      ),
      child: LayoutBuilder(
        builder: (context, box) {
          final rowLayout = box.maxWidth >= 600;
          final info = Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.16),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      roleLabel.toUpperCase(),
                      style: const TextStyle(
                        color: Color(0xFFA5F3FC),
                        fontSize: 10.5,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 0.8,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(
                'Welcome back, $userName',
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 20,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 3),
              Text(
                '$title · $subtitle',
                style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.90),
                  fontSize: 13,
                ),
              ),
            ],
          );

          final cta = canCreate
              ? FilledButton.icon(
                  style: FilledButton.styleFrom(
                    backgroundColor: Colors.white,
                    foregroundColor: EecColors.deepTealDark,
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  ),
                  onPressed: onCreate,
                  icon: const Icon(Icons.add, size: 18),
                  label: const Text('Raise Ticket'),
                )
              : isReception
                  ? FilledButton.icon(
                      style: FilledButton.styleFrom(
                        backgroundColor: Colors.white,
                        foregroundColor: EecColors.deepTealDark,
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                      ),
                      onPressed: onOpenReceptionQueue,
                      icon: const Icon(Icons.airplane_ticket_outlined, size: 18),
                      label: const Text('Open Approved Queue'),
                    )
                  : null;

          if (rowLayout && cta != null) {
            return Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                Expanded(child: info),
                const SizedBox(width: 16),
                cta,
              ],
            );
          }

          return Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              info,
              if (cta != null) ...[
                const SizedBox(height: 12),
                cta,
              ],
            ],
          );
        },
      ),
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

class _CompactStatCard extends StatelessWidget {
  final _StatItem item;

  const _CompactStatCard({required this.item});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;

    return Card(
      child: InkWell(
        onTap: item.onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Row(
                      children: [
                        Container(
                          width: 7,
                          height: 7,
                          decoration: BoxDecoration(
                            color: item.dotColor,
                            shape: BoxShape.circle,
                          ),
                        ),
                        const SizedBox(width: 6),
                        Expanded(
                          child: Text(
                            item.label.toUpperCase(),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              letterSpacing: 0.5,
                              color: muted,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      item.value,
                      style: const TextStyle(
                        fontSize: 26,
                        fontWeight: FontWeight.w800,
                        height: 1.1,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      item.subtitle,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontSize: 11.5, color: muted),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 10),
              Container(
                width: 42,
                height: 42,
                decoration: BoxDecoration(
                  color: isDark
                      ? EecColors.deepTealDark.withValues(alpha: 0.7)
                      : const Color(0xFFE6F7F9),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(
                  item.icon,
                  size: 20,
                  color: isDark ? EecColors.cyanBright : EecColors.deepTeal,
                ),
              ),
            ],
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
