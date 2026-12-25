import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../models/travel_request_model.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';

Future<String?> showRejectionReasonDialog(
  BuildContext context, {
  required String title,
  required String subtitle,
}) async {
  final controller = TextEditingController();
  final formKey = GlobalKey<FormState>();

  final result = await showDialog<String>(
    context: context,
    builder: (context) => AlertDialog(
      title: Text(title),
      content: Form(
        key: formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(subtitle, style: const TextStyle(fontSize: 13)),
            const SizedBox(height: 12),
            TextFormField(
              controller: controller,
              maxLines: 3,
              autofocus: true,
              decoration: const InputDecoration(
                labelText: 'Rejection Reason *',
                hintText: 'Provide a clear reason...',
                alignLabelWithHint: true,
              ),
              validator: (v) {
                if (v == null || v.trim().isEmpty) {
                  return 'Rejection reason is required.';
                }
                return null;
              },
            ),
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Cancel'),
        ),
        ElevatedButton(
          style: ElevatedButton.styleFrom(
            backgroundColor: EecColors.rose,
            foregroundColor: Colors.white,
          ),
          onPressed: () {
            if (formKey.currentState!.validate()) {
              Navigator.pop(context, controller.text.trim());
            }
          },
          child: const Text('Reject Ticket'),
        ),
      ],
    ),
  );

  controller.dispose();
  return result;
}

Future<TravelRequestModel?> showReceptionBookSheet(
  BuildContext context, {
  required AuthSession session,
  required TravelRequestModel ticket,
}) {
  return showModalBottomSheet<TravelRequestModel>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    builder: (context) => _ReceptionBookingSheet(session: session, ticket: ticket),
  );
}

class _ReceptionBookingSheet extends StatefulWidget {
  final AuthSession session;
  final TravelRequestModel ticket;

  const _ReceptionBookingSheet({
    required this.session,
    required this.ticket,
  });

  @override
  State<_ReceptionBookingSheet> createState() => _ReceptionBookingSheetState();
}

class _ReceptionBookingSheetState extends State<_ReceptionBookingSheet> {
  final _carrierController = TextEditingController();
  final _pnrController = TextEditingController();
  final _refController = TextEditingController();
  final _notesController = TextEditingController();
  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _carrierController.dispose();
    _pnrController.dispose();
    _refController.dispose();
    _notesController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() {
      _submitting = true;
      _error = null;
    });

    try {
      final updated = await widget.session.api.bookReceptionTicket(
        widget.ticket.id,
        carrier: _carrierController.text.trim(),
        pnr: _pnrController.text.trim(),
        bookingReference: _refController.text.trim(),
        notes: _notesController.text.trim(),
      );
      if (!mounted) return;
      Navigator.pop(context, updated);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.message;
        _submitting = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = 'Failed to complete booking: $e';
        _submitting = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;

    return Padding(
      padding: EdgeInsets.fromLTRB(16, 18, 16, bottomInset + 20),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Book & Archive #${widget.ticket.id}',
                        style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        '${widget.ticket.primaryTravelerName} · ${widget.ticket.origin} → ${widget.ticket.destination}',
                        style: const TextStyle(fontSize: 13),
                      ),
                    ],
                  ),
                ),
                IconButton(
                  onPressed: () => Navigator.pop(context),
                  icon: const Icon(Icons.close),
                ),
              ],
            ),
            const SizedBox(height: 14),
            if (_error != null) ...[
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: EecColors.rose.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(_error!, style: const TextStyle(color: EecColors.rose, fontSize: 13)),
              ),
              const SizedBox(height: 12),
            ],
            TextField(
              controller: _carrierController,
              decoration: const InputDecoration(
                labelText: 'Carrier / Airline',
                hintText: 'e.g. Ethiopian Airlines',
              ),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _pnrController,
                    decoration: const InputDecoration(
                      labelText: 'PNR Code',
                      hintText: 'e.g. ET8821',
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: _refController,
                    decoration: const InputDecoration(
                      labelText: 'Booking Reference',
                      hintText: 'e.g. REF-204',
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _notesController,
              maxLines: 3,
              decoration: const InputDecoration(
                labelText: 'Booking Notes (sent to requester)',
                alignLabelWithHint: true,
              ),
            ),
            const SizedBox(height: 18),
            ElevatedButton.icon(
              onPressed: _submitting ? null : _submit,
              icon: _submitting
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.airplane_ticket_outlined),
              label: const Text('Confirm Booking & Archive'),
            ),
          ],
        ),
      ),
    );
  }
}
