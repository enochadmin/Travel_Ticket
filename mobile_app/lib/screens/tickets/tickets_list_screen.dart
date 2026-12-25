import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/empty_state.dart';
import '../../core/widgets/ticket_card.dart';
import '../../models/travel_request_model.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';
import '../reception/reception_booking_sheet.dart';
import 'ticket_detail_screen.dart';
import 'ticket_form_screen.dart';

class TicketsListScreen extends StatefulWidget {
  final AuthSession session;
  final String? initialStatusFilter;
  final String? initialView;
  final VoidCallback? onDataChanged;
  final bool syncPendingCommercialBadge;

  const TicketsListScreen({
    super.key,
    required this.session,
    this.initialStatusFilter,
    this.initialView,
    this.onDataChanged,
    this.syncPendingCommercialBadge = false,
  });

  @override
  State<TicketsListScreen> createState() => TicketsListScreenState();
}

class TicketsListScreenState extends State<TicketsListScreen> {
  final _searchController = TextEditingController();
  bool _loading = true;
  String? _error;
  List<TravelRequestModel> _tickets = const [];

  late String _selectedView;
  String _selectedStatus = 'all';
  String _selectedFlightType = 'all';
  String? _selectedBookingCategory;
  int? _busyTicketId;

  @override
  void initState() {
    super.initState();
    _selectedStatus = widget.initialStatusFilter ?? 'all';
    _selectedView = widget.initialView ?? _defaultViewForUser();
    refresh();
  }

  String _defaultViewForUser() {
    final user = widget.session.user;
    if (user == null) return 'personal';
    if (user.isCommercialDirector) return 'all';
    if (user.isProjectManager) return 'team';
    if (user.isCeo) return 'all';
    return 'personal';
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void applyFilter({String? view, String? status}) {
    setState(() {
      if (view != null) _selectedView = view;
      if (status != null) _selectedStatus = status;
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
      final list = await widget.session.api.fetchTravelRequests(
        view: _selectedView,
        status: _selectedStatus == 'all' ? null : _selectedStatus,
        flightType: _selectedFlightType == 'all' ? null : _selectedFlightType,
        bookingCategory: _selectedBookingCategory,
        keyword: _searchController.text.trim(),
      );
      if (!mounted) return;
      if (widget.syncPendingCommercialBadge &&
          _selectedFlightType == 'all' &&
          _selectedBookingCategory == null &&
          _searchController.text.trim().isEmpty &&
          _selectedStatus == 'pending_commercial') {
        widget.session.updatePendingCommercialCount(list.length);
      }
      setState(() {
        _tickets = list;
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
        _error = 'Failed to load tickets: $e';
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
      widget.onDataChanged?.call();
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
      widget.onDataChanged?.call();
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
      widget.onDataChanged?.call();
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
      widget.onDataChanged?.call();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: EecColors.rose),
      );
    } finally {
      if (mounted) setState(() => _busyTicketId = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = widget.session.user;
    final showScopeToggle =
        user != null && (user.isProjectManager || user.isCommercialDirector || user.isCeo);
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;
    final isWide = MediaQuery.of(context).size.width >= 760;

    return Scaffold(
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 1080),
          child: Column(
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
                child: Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Row(
                                children: [
                                  const Text(
                                    'Travel Requests',
                                    style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                                  ),
                                  const SizedBox(width: 8),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                                    decoration: BoxDecoration(
                                      color: isDark
                                          ? EecColors.darkBg
                                          : const Color(0xFFF1F5F9),
                                      borderRadius: BorderRadius.circular(999),
                                    ),
                                    child: Text(
                                      '${_tickets.length}',
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.w700,
                                        color: muted,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            if (user?.canCreateRequests == true && isWide)
                              ElevatedButton.icon(
                                onPressed: _openCreate,
                                icon: const Icon(Icons.add, size: 18),
                                label: const Text('Raise New Request'),
                              ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Wrap(
                          spacing: 10,
                          runSpacing: 10,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            if (showScopeToggle) _buildScopeSelector(user),
                            ConstrainedBox(
                              constraints: BoxConstraints(
                                maxWidth: isWide ? 340 : double.infinity,
                              ),
                              child: TextField(
                                controller: _searchController,
                                textInputAction: TextInputAction.search,
                                onSubmitted: (_) => refresh(),
                                decoration: InputDecoration(
                                  isDense: true,
                                  hintText: 'Search city, traveler, project...',
                                  prefixIcon: const Icon(Icons.search, size: 20),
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
                          ],
                        ),
                        const SizedBox(height: 10),
                        SingleChildScrollView(
                          scrollDirection: Axis.horizontal,
                          child: Row(
                            children: [
                              _FilterChipItem(
                                label: 'All',
                                selected: _selectedStatus == 'all',
                                onTap: () {
                                  setState(() => _selectedStatus = 'all');
                                  refresh();
                                },
                              ),
                              _FilterChipItem(
                                label: 'Pending',
                                selected: _selectedStatus == 'pending',
                                onTap: () {
                                  setState(() => _selectedStatus = 'pending');
                                  refresh();
                                },
                              ),
                              if (user?.isProjectManager == true)
                                _FilterChipItem(
                                  label: 'Awaiting PM',
                                  selected: _selectedStatus == 'pending_pm',
                                  onTap: () {
                                    setState(() => _selectedStatus = 'pending_pm');
                                    refresh();
                                  },
                                ),
                              if (user?.isCommercialDirector == true)
                                _FilterChipItem(
                                  label: 'Awaiting CM',
                                  selected: _selectedStatus == 'pending_commercial',
                                  onTap: () {
                                    setState(() => _selectedStatus = 'pending_commercial');
                                    refresh();
                                  },
                                ),
                              _FilterChipItem(
                                label: 'Approved',
                                selected: _selectedStatus == 'approved',
                                onTap: () {
                                  setState(() => _selectedStatus = 'approved');
                                  refresh();
                                },
                              ),
                              _FilterChipItem(
                                label: 'Rejected',
                                selected: _selectedStatus == 'rejected',
                                onTap: () {
                                  setState(() => _selectedStatus = 'rejected');
                                  refresh();
                                },
                              ),
                              const SizedBox(width: 4),
                              _FilterChipItem(
                                label: 'For Self',
                                selected: _selectedBookingCategory == 'for_self',
                                onTap: () {
                                  setState(() {
                                    _selectedBookingCategory =
                                        _selectedBookingCategory == 'for_self' ? null : 'for_self';
                                  });
                                  refresh();
                                },
                              ),
                              _FilterChipItem(
                                label: 'On Behalf',
                                selected: _selectedBookingCategory == 'on_behalf',
                                onTap: () {
                                  setState(() {
                                    _selectedBookingCategory =
                                        _selectedBookingCategory == 'on_behalf'
                                            ? null
                                            : 'on_behalf';
                                  });
                                  refresh();
                                },
                              ),
                              _FilterChipItem(
                                label: _selectedFlightType == 'all'
                                    ? 'Flight: All'
                                    : 'Flight: ${_selectedFlightType == 'national' ? 'National' : 'Intl'}',
                                selected: _selectedFlightType != 'all',
                                onTap: () {
                                  setState(() {
                                    _selectedFlightType = _selectedFlightType == 'all'
                                        ? 'national'
                                        : _selectedFlightType == 'national'
                                            ? 'international'
                                            : 'all';
                                  });
                                  refresh();
                                },
                              ),
                            ],
                          ),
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
                        : _tickets.isEmpty
                            ? EmptyStateView(
                                icon: Icons.confirmation_number_outlined,
                                title: 'No travel requests match',
                                message:
                                    'Try clearing filters or switching between Team/All/My Tickets.',
                                action: Wrap(
                                  spacing: 10,
                                  children: [
                                    OutlinedButton(
                                      onPressed: () {
                                        setState(() {
                                          _selectedStatus = 'all';
                                          _selectedFlightType = 'all';
                                          _selectedBookingCategory = null;
                                          _searchController.clear();
                                          if (user?.isCommercialDirector == true) {
                                            _selectedView = 'all';
                                          }
                                        });
                                        refresh();
                                      },
                                      child: const Text('Reset Filters'),
                                    ),
                                    if (user?.canCreateRequests == true)
                                      ElevatedButton.icon(
                                        onPressed: _openCreate,
                                        icon: const Icon(Icons.add, size: 18),
                                        label: const Text('Raise Ticket'),
                                      ),
                                  ],
                                ),
                              )
                            : RefreshIndicator(
                                onRefresh: refresh,
                                child: ListView.separated(
                                  padding: EdgeInsets.fromLTRB(16, 4, 16, isWide ? 28 : 92),
                                  itemCount: _tickets.length,
                                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                                  itemBuilder: (context, index) {
                                    final ticket = _tickets[index];
                                    final busy = _busyTicketId == ticket.id;
                                    return TicketCard(
                                      ticket: ticket,
                                      onTap: () => _openDetail(ticket),
                                      trailingAction: (ticket.canApprove || ticket.canReject)
                                          ? Row(
                                              mainAxisSize: MainAxisSize.min,
                                              children: [
                                                if (ticket.canReject)
                                                  TextButton(
                                                    style: TextButton.styleFrom(
                                                      foregroundColor: EecColors.rose,
                                                      visualDensity: VisualDensity.compact,
                                                    ),
                                                    onPressed:
                                                        busy ? null : () => _quickReject(ticket),
                                                    child: const Text('Reject'),
                                                  ),
                                                if (ticket.canApprove)
                                                  FilledButton.tonal(
                                                    style: FilledButton.styleFrom(
                                                      backgroundColor:
                                                          EecColors.emerald.withValues(alpha: 0.16),
                                                      foregroundColor: EecColors.emerald,
                                                      visualDensity: VisualDensity.compact,
                                                    ),
                                                    onPressed:
                                                        busy ? null : () => _quickApprove(ticket),
                                                    child: busy
                                                        ? const SizedBox(
                                                            width: 14,
                                                            height: 14,
                                                            child: CircularProgressIndicator(
                                                              strokeWidth: 2,
                                                            ),
                                                          )
                                                        : const Text('Approve'),
                                                  ),
                                              ],
                                            )
                                          : null,
                                    );
                                  },
                                ),
                              ),
              ),
            ],
          ),
        ),
      ),
      floatingActionButton: user?.canCreateRequests == true && !isWide
          ? FloatingActionButton.extended(
              onPressed: _openCreate,
              backgroundColor: EecColors.deepTeal,
              foregroundColor: Colors.white,
              icon: const Icon(Icons.add),
              label: const Text('Raise Ticket'),
            )
          : null,
    );
  }

  Widget _buildScopeSelector(dynamic user) {
    final segments = <ButtonSegment<String>>[];
    if (user.isCommercialDirector) {
      segments.addAll(const [
        ButtonSegment(value: 'all', label: Text('All')),
        ButtonSegment(value: 'approved', label: Text('CM Queue')),
        ButtonSegment(value: 'personal', label: Text('My Tickets')),
      ]);
    } else if (user.isProjectManager) {
      segments.addAll(const [
        ButtonSegment(value: 'team', label: Text('Team')),
        ButtonSegment(value: 'personal', label: Text('My Tickets')),
      ]);
    } else if (user.isCeo) {
      segments.addAll(const [
        ButtonSegment(value: 'all', label: Text('All')),
        ButtonSegment(value: 'queue', label: Text('CEO Queue')),
        ButtonSegment(value: 'personal', label: Text('My Tickets')),
      ]);
    }

    final validValues = segments.map((s) => s.value).toSet();
    final current = validValues.contains(_selectedView) ? _selectedView : segments.first.value;

    return SegmentedButton<String>(
      segments: segments,
      selected: {current},
      onSelectionChanged: (set) {
        setState(() => _selectedView = set.first);
        refresh();
      },
    );
  }
}

class _FilterChipItem extends StatelessWidget {
  final String label;
  final bool selected;
  final VoidCallback onTap;

  const _FilterChipItem({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 6),
      child: FilterChip(
        label: Text(label),
        selected: selected,
        onSelected: (_) => onTap(),
        selectedColor: EecColors.cyanPrimary.withValues(alpha: 0.18),
        checkmarkColor: EecColors.deepTeal,
      ),
    );
  }
}
