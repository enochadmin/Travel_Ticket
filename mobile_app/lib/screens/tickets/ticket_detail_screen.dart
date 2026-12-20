import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/empty_state.dart';
import '../../core/widgets/status_badge.dart';
import '../../models/travel_request_model.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';
import '../reception/reception_booking_sheet.dart';
import 'ticket_form_screen.dart';

class TicketDetailScreen extends StatefulWidget {
  final AuthSession session;
  final int ticketId;
  final TravelRequestModel? initialTicket;

  const TicketDetailScreen({
    super.key,
    required this.session,
    required this.ticketId,
    this.initialTicket,
  });

  @override
  State<TicketDetailScreen> createState() => _TicketDetailScreenState();
}

class _TicketDetailScreenState extends State<TicketDetailScreen> {
  TravelRequestModel? _ticket;
  bool _loading = true;
  bool _busy = false;
  bool _changed = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _ticket = widget.initialTicket;
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _ticket == null;
      _error = null;
    });
    try {
      final isReception = widget.session.user?.isReception == true;
      final fetched = isReception
          ? await widget.session.api.fetchReceptionTicket(widget.ticketId)
          : await widget.session.api.fetchTravelRequest(widget.ticketId);
      if (!mounted) return;
      setState(() {
        _ticket = fetched;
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
        _error = 'Failed to load ticket: $e';
        _loading = false;
      });
    }
  }

  Future<void> _approve() async {
    setState(() => _busy = true);
    try {
      final updated = await widget.session.api.approveTravelRequest(widget.ticketId);
      if (!mounted) return;
      setState(() {
        _ticket = updated;
        _busy = false;
        _changed = true;
      });
      _snack('Ticket approved.');
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _busy = false);
      _snack(e.message, isError: true);
    }
  }

  Future<void> _reject() async {
    final reason = await showRejectionReasonDialog(
      context,
      title: 'Reject Request #${widget.ticketId}',
      subtitle: 'This rejection reason will be visible to the requester and audit log.',
    );
    if (reason == null) return;

    setState(() => _busy = true);
    try {
      final isReception = widget.session.user?.isReception == true;
      final updated = isReception
          ? await widget.session.api.rejectReceptionTicket(widget.ticketId, reason)
          : await widget.session.api.rejectTravelRequest(widget.ticketId, reason);
      if (!mounted) return;
      setState(() {
        _ticket = updated;
        _busy = false;
        _changed = true;
      });
      _snack('Ticket rejected.');
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _busy = false);
      _snack(e.message, isError: true);
    }
  }

  Future<void> _edit() async {
    final current = _ticket;
    if (current == null) return;

    final updated = await Navigator.push<TravelRequestModel>(
      context,
      MaterialPageRoute(
        builder: (_) => TicketFormScreen(session: widget.session, existing: current),
      ),
    );
    if (updated != null && mounted) {
      setState(() {
        _ticket = updated;
        _changed = true;
      });
      _snack('Travel request updated.');
    }
  }

  Future<void> _delete() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Delete Travel Request?'),
        content: const Text('This pending ticket will be permanently removed.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Cancel')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: EecColors.rose),
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Delete'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;

    setState(() => _busy = true);
    try {
      await widget.session.api.deleteTravelRequest(widget.ticketId);
      if (!mounted) return;
      Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _busy = false);
      _snack(e.message, isError: true);
    }
  }

  Future<void> _processReception() async {
    setState(() => _busy = true);
    try {
      await widget.session.api.processReceptionTickets([widget.ticketId]);
      await _load();
      if (!mounted) return;
      setState(() {
        _busy = false;
        _changed = true;
      });
      _snack('Ticket processed and archived.');
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _busy = false);
      _snack(e.message, isError: true);
    }
  }

  Future<void> _bookReception() async {
    final current = _ticket;
    if (current == null) return;
    final updated = await showReceptionBookSheet(
      context,
      session: widget.session,
      ticket: current,
    );
    if (updated != null && mounted) {
      setState(() {
        _ticket = updated;
        _changed = true;
      });
      _snack('Booking recorded and ticket archived.');
    }
  }

  void _snack(String message, {bool isError = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: isError ? EecColors.rose : EecColors.deepTeal,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final ticket = _ticket;
    final user = widget.session.user;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) {
          Navigator.pop(context, _changed);
        }
      },
      child: Scaffold(
        appBar: AppBar(
          title: Text('Ticket #${widget.ticketId}'),
          actions: [
            IconButton(
              tooltip: 'Refresh',
              onPressed: _loading ? null : _load,
              icon: const Icon(Icons.refresh),
            ),
          ],
        ),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null && ticket == null
                ? ErrorStateView(message: _error!, onRetry: _load)
                : ticket == null
                    ? const SizedBox.shrink()
                    : RefreshIndicator(
                        onRefresh: _load,
                        child: SingleChildScrollView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          padding: const EdgeInsets.fromLTRB(16, 16, 16, 110),
                          child: Center(
                            child: ConstrainedBox(
                              constraints: const BoxConstraints(maxWidth: 820),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: [
                            // Hero Header
                            Container(
                              padding: const EdgeInsets.all(18),
                              decoration: BoxDecoration(
                                borderRadius: BorderRadius.circular(18),
                                gradient: const LinearGradient(
                                  begin: Alignment.topLeft,
                                  end: Alignment.bottomRight,
                                  colors: [
                                    EecColors.deepTealDark,
                                    EecColors.deepTeal,
                                    EecColors.cyanPrimary,
                                  ],
                                ),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.symmetric(
                                          horizontal: 10,
                                          vertical: 4,
                                        ),
                                        decoration: BoxDecoration(
                                          color: Colors.white.withValues(alpha: 0.16),
                                          borderRadius: BorderRadius.circular(8),
                                        ),
                                        child: Text(
                                          ticket.isInternational ? 'INTERNATIONAL' : 'NATIONAL',
                                          style: const TextStyle(
                                            color: Colors.white,
                                            fontSize: 11,
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                      ),
                                      StatusBadge(
                                        status: ticket.status,
                                        isArchived: ticket.isArchived,
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 14),
                                  Text(
                                    '${ticket.origin} → ${ticket.destination}',
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 22,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    'Submitted by ${ticket.user?.name ?? 'Unknown'}',
                                    style: TextStyle(
                                      color: Colors.white.withValues(alpha: 0.88),
                                      fontSize: 13,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            if (ticket.isOnBehalf) ...[
                              const SizedBox(height: 12),
                              Container(
                                padding: const EdgeInsets.all(14),
                                decoration: BoxDecoration(
                                  color: EecColors.amber.withValues(alpha: isDark ? 0.2 : 0.12),
                                  borderRadius: BorderRadius.circular(14),
                                  border: Border.all(
                                    color: EecColors.amber.withValues(alpha: 0.45),
                                  ),
                                ),
                                child: Row(
                                  children: [
                                    const Icon(Icons.groups_outlined, color: EecColors.amber),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          const Text(
                                            'On-Behalf (Delegated) Ticket',
                                            style: TextStyle(
                                              fontWeight: FontWeight.w700,
                                              fontSize: 13,
                                            ),
                                          ),
                                          Text(
                                            'Traveler: ${ticket.primaryTravelerName}'
                                            '${ticket.travelerDepartment != null && ticket.travelerDepartment!.isNotEmpty ? ' · ${ticket.travelerDepartment}' : ''}',
                                            style: const TextStyle(fontSize: 12.5),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                            if (ticket.status == 'rejected' &&
                                ticket.rejectionReason != null &&
                                ticket.rejectionReason!.isNotEmpty) ...[
                              const SizedBox(height: 12),
                              Container(
                                padding: const EdgeInsets.all(14),
                                decoration: BoxDecoration(
                                  color: EecColors.rose.withValues(alpha: isDark ? 0.2 : 0.10),
                                  borderRadius: BorderRadius.circular(14),
                                  border: Border.all(
                                    color: EecColors.rose.withValues(alpha: 0.45),
                                  ),
                                ),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Icon(Icons.cancel_outlined, color: EecColors.rose),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          const Text(
                                            'Rejection Reason',
                                            style: TextStyle(
                                              fontWeight: FontWeight.w700,
                                              color: EecColors.rose,
                                            ),
                                          ),
                                          const SizedBox(height: 3),
                                          Text(ticket.rejectionReason!),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                            const SizedBox(height: 14),
                            // Key Details
                            Card(
                              child: Padding(
                                padding: const EdgeInsets.all(16),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Text(
                                      'Trip Details',
                                      style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800),
                                    ),
                                    const SizedBox(height: 12),
                                    _DetailRow(
                                      label: 'Project',
                                      value: ticket.project?.displayLabel ?? 'N/A',
                                    ),
                                    _DetailRow(
                                      label: 'Travel Date',
                                      value: ticket.travelDate,
                                    ),
                                    _DetailRow(
                                      label: 'Return Date',
                                      value: ticket.returnDate?.isNotEmpty == true
                                          ? ticket.returnDate!
                                          : 'One-way',
                                    ),
                                    _DetailRow(
                                      label: 'Contact Phone',
                                      value: ticket.phoneNumber?.isNotEmpty == true
                                          ? ticket.phoneNumber!
                                          : (ticket.user?.phone ?? 'Not provided'),
                                    ),
                                    _DetailRow(
                                      label: 'Booking Category',
                                      value: ticket.isOnBehalf ? 'On Behalf' : 'For Self',
                                    ),
                                  ],
                                ),
                              ),
                            ),
                            const SizedBox(height: 12),
                            // Passengers
                            Card(
                              child: Padding(
                                padding: const EdgeInsets.all(16),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      'Passengers (${ticket.passengerCount})',
                                      style: const TextStyle(
                                          fontSize: 15.5, fontWeight: FontWeight.w800),
                                    ),
                                    const SizedBox(height: 10),
                                    Wrap(
                                      spacing: 8,
                                      runSpacing: 8,
                                      children: ticket.allPassengerNames
                                          .asMap()
                                          .entries
                                          .map(
                                            (entry) => Chip(
                                              avatar: CircleAvatar(
                                                backgroundColor: EecColors.deepTeal,
                                                child: Text(
                                                  '${entry.key + 1}',
                                                  style: const TextStyle(
                                                    color: Colors.white,
                                                    fontSize: 11,
                                                  ),
                                                ),
                                              ),
                                              label: Text(entry.value),
                                            ),
                                          )
                                          .toList(),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                            const SizedBox(height: 12),
                            // Purpose & Remarks
                            Card(
                              child: Padding(
                                padding: const EdgeInsets.all(16),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Text(
                                      'Purpose & Remarks',
                                      style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800),
                                    ),
                                    const SizedBox(height: 10),
                                    Text('PURPOSE',
                                        style: TextStyle(
                                            fontSize: 11,
                                            fontWeight: FontWeight.w700,
                                            color: muted)),
                                    const SizedBox(height: 4),
                                    Text(ticket.purpose, style: const TextStyle(fontSize: 14)),
                                    if (ticket.remarks != null && ticket.remarks!.isNotEmpty) ...[
                                      const SizedBox(height: 12),
                                      Text('REMARKS',
                                          style: TextStyle(
                                              fontSize: 11,
                                              fontWeight: FontWeight.w700,
                                              color: muted)),
                                      const SizedBox(height: 4),
                                      Text(ticket.remarks!, style: const TextStyle(fontSize: 14)),
                                    ],
                                  ],
                                ),
                              ),
                            ),
                            const SizedBox(height: 12),
                            // Approval Timeline
                            Card(
                              child: Padding(
                                padding: const EdgeInsets.all(16),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Text(
                                      'Approval & Booking Timeline',
                                      style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800),
                                    ),
                                    const SizedBox(height: 12),
                                    _TimelineStep(
                                      title: 'Submitted',
                                      subtitle: ticket.user?.name ?? 'Requester',
                                      completed: true,
                                    ),
                                    _TimelineStep(
                                      title: 'Project Manager (PM)',
                                      subtitle: ticket.pm != null
                                          ? ticket.pm!.name
                                          : (ticket.status == 'pending_pm'
                                              ? 'Awaiting PM review'
                                              : 'Skipped / Direct to CM'),
                                      completed: ticket.pmApprovedAt != null,
                                      active: ticket.status == 'pending_pm',
                                    ),
                                    _TimelineStep(
                                      title: 'Commercial Director (CM)',
                                      subtitle: ticket.hod != null
                                          ? ticket.hod!.name
                                          : (ticket.status == 'pending_commercial' ||
                                                  ticket.status == 'pending_hod'
                                              ? 'Awaiting CM decision'
                                              : 'Pending'),
                                      completed: ticket.hodApprovedAt != null,
                                      active: ticket.status == 'pending_commercial' ||
                                          ticket.status == 'pending_hod',
                                    ),
                                    if (ticket.isInternational)
                                      _TimelineStep(
                                        title: 'CEO Approval (International)',
                                        subtitle: ticket.status == 'approved'
                                            ? 'Approved'
                                            : (ticket.status == 'pending_ceo'
                                                ? 'Awaiting CEO'
                                                : 'Pending'),
                                        completed: ticket.status == 'approved',
                                        active: ticket.status == 'pending_ceo',
                                      ),
                                    _TimelineStep(
                                      title: 'Reception Booking & Archive',
                                      subtitle: ticket.isArchived
                                          ? 'Processed by ${ticket.archivedBy?.name ?? 'Reception'}'
                                          : (ticket.status == 'approved'
                                              ? 'Ready for Reception booking'
                                              : 'Waiting for approval'),
                                      completed: ticket.isArchived,
                                      active: ticket.status == 'approved' && !ticket.isArchived,
                                      isLast: true,
                                    ),
                                  ],
                                ),
                              ),
                            ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      ),
        bottomNavigationBar: ticket == null
            ? null
            : _buildActionBar(ticket, user),
      ),
    );
  }

  Widget? _buildActionBar(TravelRequestModel ticket, dynamic user) {
    final isReception = user?.isReception == true;

    if (isReception && ticket.status == 'approved') {
      return SafeArea(
        child: Container(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
          decoration: BoxDecoration(
            color: Theme.of(context).cardTheme.color,
            border: Border(top: BorderSide(color: Theme.of(context).dividerColor)),
          ),
          child: Center(
            heightFactor: 1,
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 820),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  OutlinedButton(
                    style: OutlinedButton.styleFrom(foregroundColor: EecColors.rose),
                    onPressed: _busy ? null : _reject,
                    child: const Text('Reject'),
                  ),
                  if (!ticket.isArchived) ...[
                    const SizedBox(width: 8),
                    OutlinedButton(
                      onPressed: _busy ? null : _processReception,
                      child: const Text('Archive'),
                    ),
                  ],
                  const SizedBox(width: 8),
                  ElevatedButton.icon(
                    onPressed: _busy ? null : _bookReception,
                    icon: const Icon(Icons.airplane_ticket_outlined, size: 18),
                    label: Text(ticket.isArchived ? 'Update Booking' : 'Book & Archive'),
                  ),
                ],
              ),
            ),
          ),
        ),
      );
    }

    final actions = <Widget>[];
    if (ticket.canReject) {
      actions.add(
        OutlinedButton.icon(
          style: OutlinedButton.styleFrom(foregroundColor: EecColors.rose),
          onPressed: _busy ? null : _reject,
          icon: const Icon(Icons.close, size: 18),
          label: const Text('Reject'),
        ),
      );
    }
    if (ticket.canApprove) {
      if (actions.isNotEmpty) actions.add(const SizedBox(width: 10));
      actions.add(
        ElevatedButton.icon(
          style: ElevatedButton.styleFrom(backgroundColor: EecColors.emerald),
          onPressed: _busy ? null : _approve,
          icon: const Icon(Icons.check, size: 18),
          label: const Text('Approve'),
        ),
      );
    }
    if (ticket.canDelete) {
      if (actions.isNotEmpty) actions.add(const SizedBox(width: 10));
      actions.add(
        OutlinedButton.icon(
          style: OutlinedButton.styleFrom(foregroundColor: EecColors.rose),
          onPressed: _busy ? null : _delete,
          icon: const Icon(Icons.delete_outline, size: 18),
          label: const Text('Delete'),
        ),
      );
    }
    if (ticket.canEdit) {
      if (actions.isNotEmpty) actions.add(const SizedBox(width: 10));
      actions.add(
        ElevatedButton.icon(
          onPressed: _busy ? null : _edit,
          icon: const Icon(Icons.edit_outlined, size: 18),
          label: const Text('Edit'),
        ),
      );
    }

    if (actions.isEmpty) return null;

    return SafeArea(
      child: Container(
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
        decoration: BoxDecoration(
          color: Theme.of(context).cardTheme.color,
          border: Border(top: BorderSide(color: Theme.of(context).dividerColor)),
        ),
        child: Center(
          heightFactor: 1,
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 820),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.end,
              children: actions,
            ),
          ),
        ),
      ),
    );
  }
}

class _DetailRow extends StatelessWidget {
  final String label;
  final String value;

  const _DetailRow({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 124,
            child: Text(
              label,
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.w600,
                color: isDark ? EecColors.darkMuted : EecColors.lightMuted,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600),
            ),
          ),
        ],
      ),
    );
  }
}

class _TimelineStep extends StatelessWidget {
  final String title;
  final String subtitle;
  final bool completed;
  final bool active;
  final bool isLast;

  const _TimelineStep({
    required this.title,
    required this.subtitle,
    this.completed = false,
    this.active = false,
    this.isLast = false,
  });

  @override
  Widget build(BuildContext context) {
    final color = completed
        ? EecColors.emerald
        : active
            ? EecColors.cyanPrimary
            : Colors.grey;

    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Column(
          children: [
            Container(
              width: 22,
              height: 22,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: completed ? color : color.withValues(alpha: 0.14),
                border: Border.all(color: color, width: 1.6),
              ),
              child: Icon(
                completed ? Icons.check : (active ? Icons.more_horiz : Icons.circle),
                size: completed ? 14 : 10,
                color: completed ? Colors.white : color,
              ),
            ),
            if (!isLast)
              Container(
                width: 2,
                height: 28,
                color: completed ? EecColors.emerald.withValues(alpha: 0.4) : Colors.grey.withValues(alpha: 0.25),
              ),
          ],
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
                const SizedBox(height: 2),
                Text(subtitle, style: const TextStyle(fontSize: 12.5)),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
