import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/empty_state.dart';
import '../../core/widgets/ticket_card.dart';
import '../../models/project_model.dart';
import '../../models/travel_request_model.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';
import '../tickets/ticket_detail_screen.dart';
import 'reception_booking_sheet.dart';

class ReceptionQueueScreen extends StatefulWidget {
  final AuthSession session;
  final bool initialArchived;

  const ReceptionQueueScreen({
    super.key,
    required this.session,
    this.initialArchived = false,
  });

  @override
  State<ReceptionQueueScreen> createState() => ReceptionQueueScreenState();
}

class ReceptionQueueScreenState extends State<ReceptionQueueScreen> {
  final _searchController = TextEditingController();

  bool _loading = true;
  bool _processing = false;
  String? _error;

  bool _showArchived = false;
  int? _selectedProjectId;
  List<TravelRequestModel> _tickets = const [];
  List<ProjectModel> _projects = const [];
  final Set<int> _selectedIds = <int>{};
  int _pendingProcessing = 0;
  int _archivedTotal = 0;

  @override
  void initState() {
    super.initState();
    _showArchived = widget.initialArchived;
    refresh();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void switchTab({required bool archived}) {
    setState(() {
      _showArchived = archived;
      _selectedIds.clear();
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
      final result = await widget.session.api.fetchReceptionTickets(
        archived: _showArchived,
        projectId: _selectedProjectId,
        keyword: _searchController.text.trim(),
      );
      if (!mounted) return;
      setState(() {
        _tickets = result.tickets;
        _projects = result.projects;
        _pendingProcessing = result.pendingProcessing;
        _archivedTotal = result.archivedTotal;
        if (_selectedProjectId != null &&
            !_projects.any((p) => p.id == _selectedProjectId)) {
          _selectedProjectId = null;
        }
        _selectedIds.removeWhere((id) => !_tickets.any((t) => t.id == id));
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
        _error = 'Failed to load reception queue: $e';
        _loading = false;
      });
    }
  }

  Future<void> _processSelected() async {
    if (_selectedIds.isEmpty) return;
    setState(() => _processing = true);
    try {
      final count = await widget.session.api.processReceptionTickets(_selectedIds.toList());
      if (!mounted) return;
      _selectedIds.clear();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('$count ticket(s) processed and archived.'),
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
      if (mounted) setState(() => _processing = false);
    }
  }

  Future<void> _quickBook(TravelRequestModel ticket) async {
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

  @override
  Widget build(BuildContext context) {
    final isWide = MediaQuery.of(context).size.width >= 760;
    final readOnly = widget.session.user?.impersonating == true;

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
                        Wrap(
                          spacing: 12,
                          runSpacing: 10,
                          alignment: WrapAlignment.spaceBetween,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            SegmentedButton<bool>(
                              segments: [
                                ButtonSegment(
                                  value: false,
                                  icon: const Icon(Icons.pending_actions_outlined),
                                  label: Text('Approved ($_pendingProcessing)'),
                                ),
                                ButtonSegment(
                                  value: true,
                                  icon: const Icon(Icons.inventory_2_outlined),
                                  label: Text('Archived ($_archivedTotal)'),
                                ),
                              ],
                              selected: {_showArchived},
                              onSelectionChanged: (set) {
                                setState(() {
                                  _showArchived = set.first;
                                  _selectedIds.clear();
                                });
                                refresh();
                              },
                            ),
                            if (!_showArchived && !readOnly && _selectedIds.isNotEmpty && isWide)
                              ElevatedButton.icon(
                                onPressed: _processing ? null : _processSelected,
                                icon: const Icon(Icons.inventory_2_outlined, size: 18),
                                label: Text('Archive Selected (${_selectedIds.length})'),
                              ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            Expanded(
                              flex: 3,
                              child: TextField(
                                controller: _searchController,
                                textInputAction: TextInputAction.search,
                                onSubmitted: (_) => refresh(),
                                decoration: InputDecoration(
                                  isDense: true,
                                  hintText: 'Traveler, city, phone...',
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
                            if (_projects.isNotEmpty) ...[
                              const SizedBox(width: 10),
                              Expanded(
                                flex: 2,
                                child: DropdownButtonFormField<int?>(
                                  key: ValueKey('recp_proj_${_selectedProjectId ?? 'all'}'),
                                  initialValue: _selectedProjectId,
                                  isExpanded: true,
                                  decoration: const InputDecoration(
                                    isDense: true,
                                    contentPadding: EdgeInsets.symmetric(
                                      horizontal: 12,
                                      vertical: 11,
                                    ),
                                  ),
                                  hint: const Text('All Projects', overflow: TextOverflow.ellipsis),
                                  items: [
                                    const DropdownMenuItem<int?>(
                                      value: null,
                                      child: Text('All Projects', overflow: TextOverflow.ellipsis),
                                    ),
                                    ..._projects.map(
                                      (p) => DropdownMenuItem<int?>(
                                        value: p.id,
                                        child: Text(p.name, overflow: TextOverflow.ellipsis),
                                      ),
                                    ),
                                  ],
                                  onChanged: (value) {
                                    setState(() => _selectedProjectId = value);
                                    refresh();
                                  },
                                ),
                              ),
                            ],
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
                        : _tickets.isEmpty
                            ? EmptyStateView(
                                icon: _showArchived
                                    ? Icons.inventory_2_outlined
                                    : Icons.check_circle_outline,
                                title: _showArchived ? 'No archived tickets' : 'Queue is clear',
                                message: _showArchived
                                    ? 'Processed and booked tickets will appear here.'
                                    : 'No approved tickets are waiting for booking right now.',
                              )
                            : RefreshIndicator(
                                onRefresh: refresh,
                                child: ListView.separated(
                                  padding: EdgeInsets.fromLTRB(16, 4, 16, isWide ? 28 : 92),
                                  itemCount: _tickets.length,
                                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                                  itemBuilder: (context, index) {
                                    final ticket = _tickets[index];
                                    final selected = _selectedIds.contains(ticket.id);
                                    return TicketCard(
                                      ticket: ticket,
                                      selectable: !_showArchived && !readOnly,
                                      selected: selected,
                                      onSelectedChanged: (value) {
                                        setState(() {
                                          if (value == true) {
                                            _selectedIds.add(ticket.id);
                                          } else {
                                            _selectedIds.remove(ticket.id);
                                          }
                                        });
                                      },
                                      onTap: () => _openDetail(ticket),
                                      trailingAction: !_showArchived && !readOnly
                                          ? FilledButton.tonalIcon(
                                              style: FilledButton.styleFrom(
                                                backgroundColor:
                                                    EecColors.cyanPrimary.withValues(alpha: 0.14),
                                                foregroundColor: EecColors.deepTeal,
                                                visualDensity: VisualDensity.compact,
                                              ),
                                              onPressed: () => _quickBook(ticket),
                                              icon: const Icon(Icons.airplane_ticket_outlined,
                                                  size: 16),
                                              label: const Text('Book'),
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
      floatingActionButton: !_showArchived && !readOnly && _selectedIds.isNotEmpty && !isWide
          ? FloatingActionButton.extended(
              onPressed: _processing ? null : _processSelected,
              backgroundColor: EecColors.deepTeal,
              foregroundColor: Colors.white,
              icon: _processing
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.inventory_2_outlined),
              label: Text('Archive Selected (${_selectedIds.length})'),
            )
          : null,
    );
  }
}
