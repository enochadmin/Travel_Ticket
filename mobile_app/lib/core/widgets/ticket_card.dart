import 'package:flutter/material.dart';

import '../../models/travel_request_model.dart';
import '../theme/app_theme.dart';
import 'status_badge.dart';

class TicketCard extends StatelessWidget {
  final TravelRequestModel ticket;
  final VoidCallback onTap;
  final bool selectable;
  final bool selected;
  final ValueChanged<bool?>? onSelectedChanged;
  final Widget? trailingAction;

  const TicketCard({
    super.key,
    required this.ticket,
    required this.onTap,
    this.selectable = false,
    this.selected = false,
    this.onSelectedChanged,
    this.trailingAction,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;

    return Card(
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
          color: selected
              ? EecColors.cyanPrimary
              : ticket.isOnBehalf
                  ? EecColors.amber.withValues(alpha: 0.55)
                  : (isDark ? EecColors.darkBorder : EecColors.lightBorder),
          width: selected || ticket.isOnBehalf ? 1.5 : 1,
        ),
      ),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(15),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (selectable) ...[
                    SizedBox(
                      width: 32,
                      height: 32,
                      child: Checkbox(
                        value: selected,
                        onChanged: onSelectedChanged,
                        activeColor: EecColors.cyanPrimary,
                      ),
                    ),
                    const SizedBox(width: 6),
                  ],
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Text(
                              '#${ticket.id}',
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: EecColors.cyanPrimary,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Flexible(
                              child: Text(
                                '${ticket.origin} → ${ticket.destination}',
                                style: const TextStyle(
                                  fontSize: 15.5,
                                  fontWeight: FontWeight.w700,
                                ),
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 4),
                        Text(
                          ticket.primaryTravelerName,
                          style: TextStyle(
                            fontSize: 13.5,
                            fontWeight: FontWeight.w600,
                            color: isDark ? EecColors.darkText : EecColors.lightText,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 8),
                  StatusBadge(status: ticket.status, isArchived: ticket.isArchived),
                ],
              ),
              const SizedBox(height: 10),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                crossAxisAlignment: WrapCrossAlignment.center,
                children: [
                  CategoryChip(isOnBehalf: ticket.isOnBehalf),
                  _MetaPill(
                    icon: ticket.isInternational ? Icons.public : Icons.flight_takeoff,
                    label: ticket.isInternational ? 'International' : 'National',
                    muted: muted,
                  ),
                  _MetaPill(
                    icon: Icons.calendar_today_outlined,
                    label: ticket.returnDate != null && ticket.returnDate!.isNotEmpty
                        ? '${ticket.travelDate} → ${ticket.returnDate}'
                        : ticket.travelDate,
                    muted: muted,
                  ),
                  _MetaPill(
                    icon: Icons.group_outlined,
                    label: '${ticket.passengerCount} pax',
                    muted: muted,
                  ),
                ],
              ),
              if (ticket.project != null) ...[
                const SizedBox(height: 8),
                Row(
                  children: [
                    Icon(Icons.apartment_outlined, size: 14, color: muted),
                    const SizedBox(width: 5),
                    Expanded(
                      child: Text(
                        ticket.project!.displayLabel,
                        style: TextStyle(fontSize: 12.5, color: muted),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    ?trailingAction,
                  ],
                ),
              ] else if (trailingAction != null) ...[
                const SizedBox(height: 8),
                Align(alignment: Alignment.centerRight, child: trailingAction!),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _MetaPill extends StatelessWidget {
  final IconData icon;
  final String label;
  final Color muted;

  const _MetaPill({
    required this.icon,
    required this.label,
    required this.muted,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 13, color: muted),
        const SizedBox(width: 4),
        Text(
          label,
          style: TextStyle(fontSize: 12, color: muted, fontWeight: FontWeight.w500),
        ),
      ],
    );
  }
}
