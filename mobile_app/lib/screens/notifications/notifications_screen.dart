import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/empty_state.dart';
import '../../models/notification_model.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';
import '../tickets/ticket_detail_screen.dart';

class NotificationsScreen extends StatefulWidget {
  final AuthSession session;

  const NotificationsScreen({super.key, required this.session});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  bool _loading = true;
  String? _error;
  List<AppNotificationModel> _items = const [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final result = await widget.session.api.fetchNotifications();
      if (!mounted) return;
      widget.session.updateUnreadCount(result.unreadCount);
      setState(() {
        _items = result.notifications;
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
        _error = 'Failed to load notifications: $e';
        _loading = false;
      });
    }
  }

  Future<void> _markAllRead() async {
    try {
      await widget.session.api.markAllNotificationsRead();
      if (!mounted) return;
      widget.session.updateUnreadCount(0);
      _load();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: EecColors.rose),
      );
    }
  }

  Future<void> _openNotification(AppNotificationModel item) async {
    if (item.isUnread) {
      try {
        final unread = await widget.session.api.markNotificationRead(item.id);
        widget.session.updateUnreadCount(unread);
      } catch (_) {}
    }

    if (item.ticketId != null && mounted) {
      await Navigator.push<bool>(
        context,
        MaterialPageRoute(
          builder: (_) => TicketDetailScreen(
            session: widget.session,
            ticketId: item.ticketId!,
          ),
        ),
      );
      if (mounted) _load();
    } else if (mounted) {
      _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Scaffold(
      appBar: AppBar(
        title: const Text('Notifications'),
        actions: [
          if (_items.any((n) => n.isUnread))
            TextButton(
              onPressed: _markAllRead,
              child: const Text(
                'Mark All Read',
                style: TextStyle(color: Colors.white),
              ),
            ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? ErrorStateView(message: _error!, onRetry: _load)
              : _items.isEmpty
                  ? const EmptyStateView(
                      icon: Icons.notifications_none_outlined,
                      title: 'No notifications yet',
                      message: 'Updates on ticket approvals, rejections, and bookings will show here.',
                    )
                  : RefreshIndicator(
                      onRefresh: _load,
                      child: Center(
                        child: ConstrainedBox(
                          constraints: const BoxConstraints(maxWidth: 760),
                          child: ListView.separated(
                            padding: const EdgeInsets.all(16),
                        itemCount: _items.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 8),
                        itemBuilder: (context, index) {
                          final item = _items[index];
                          final accent = _colorForType(item.type);
                          return Card(
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(14),
                              side: BorderSide(
                                color: item.isUnread
                                    ? EecColors.cyanPrimary
                                    : (isDark ? EecColors.darkBorder : EecColors.lightBorder),
                                width: item.isUnread ? 1.5 : 1,
                              ),
                            ),
                            child: ListTile(
                              onTap: () => _openNotification(item),
                              leading: CircleAvatar(
                                backgroundColor: accent.withValues(alpha: 0.14),
                                child: Icon(_iconForType(item.type), color: accent, size: 20),
                              ),
                              title: Text(
                                item.message,
                                style: TextStyle(
                                  fontSize: 13.5,
                                  fontWeight: item.isUnread ? FontWeight.w700 : FontWeight.w500,
                                ),
                              ),
                              subtitle: item.destination != null
                                  ? Text('Destination: ${item.destination}',
                                      style: const TextStyle(fontSize: 12))
                                  : null,
                              trailing: item.isUnread
                                  ? const Icon(Icons.circle, size: 10, color: EecColors.cyanPrimary)
                                  : null,
                            ),
                          );
                        },
                          ),
                        ),
                      ),
                    ),
    );
  }

  Color _colorForType(String type) {
    switch (type) {
      case 'success':
        return EecColors.emerald;
      case 'warning':
        return EecColors.amber;
      case 'error':
        return EecColors.rose;
      default:
        return EecColors.cyanPrimary;
    }
  }

  IconData _iconForType(String type) {
    switch (type) {
      case 'success':
        return Icons.check_circle_outline;
      case 'warning':
        return Icons.pending_actions_outlined;
      case 'error':
        return Icons.cancel_outlined;
      default:
        return Icons.notifications_outlined;
    }
  }
}
