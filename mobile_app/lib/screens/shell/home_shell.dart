import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/eec_brand_logo.dart';
import '../../models/travel_request_model.dart';
import '../../services/auth_session.dart';
import '../dashboard/dashboard_screen.dart';
import '../notifications/notifications_screen.dart';
import '../profile/profile_screen.dart';
import '../reception/reception_queue_screen.dart';
import '../tickets/ticket_form_screen.dart';
import '../tickets/tickets_list_screen.dart';

class HomeShell extends StatefulWidget {
  final AuthSession session;

  const HomeShell({super.key, required this.session});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  final _dashboardKey = GlobalKey<DashboardScreenState>();
  final _ticketsKey = GlobalKey<TicketsListScreenState>();
  final _receptionKey = GlobalKey<ReceptionQueueScreenState>();

  String? _pendingTicketView;
  String? _pendingTicketStatus;
  bool _pendingReceptionArchived = false;

  void _selectIndex(int i) {
    setState(() => _index = i);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (i == 0) {
        _dashboardKey.currentState?.refresh();
      } else if (i == 1) {
        if (widget.session.user?.isReception == true) {
          _receptionKey.currentState?.refresh();
        } else {
          _ticketsKey.currentState?.refresh();
        }
      }
    });
  }

  void _openTickets({String? view, String? status}) {
    _pendingTicketView = view;
    _pendingTicketStatus = status;
    setState(() => _index = 1);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _ticketsKey.currentState?.applyFilter(view: view, status: status);
    });
  }

  void _openReception({required bool archived}) {
    _pendingReceptionArchived = archived;
    setState(() => _index = 1);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _receptionKey.currentState?.switchTab(archived: archived);
    });
  }

  Future<void> _openRaiseTicket() async {
    final created = await Navigator.push<TravelRequestModel>(
      context,
      MaterialPageRoute(
        builder: (_) => TicketFormScreen(session: widget.session),
      ),
    );
    if (created != null && mounted) {
      _dashboardKey.currentState?.refresh();
      _ticketsKey.currentState?.refresh();
    }
  }

  String _pageTitle(bool isReception, dynamic user) {
    switch (_index) {
      case 0:
        return 'Dashboard';
      case 1:
        if (isReception) return 'Reception Tickets';
        return user?.isApprover == true ? 'Travel Requests & Approvals' : 'Travel History';
      case 2:
        return 'Profile & Settings';
      default:
        return 'EEC Travel';
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = widget.session.user;
    final isReception = user?.isReception == true;
    final unread = widget.session.unreadNotifications;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final width = MediaQuery.of(context).size.width;
    final isWide = width >= 880;

    final pages = <Widget>[
      DashboardScreen(
        key: _dashboardKey,
        session: widget.session,
        onOpenTickets: _openTickets,
        onOpenReception: _openReception,
      ),
      if (isReception)
        ReceptionQueueScreen(
          key: _receptionKey,
          session: widget.session,
          initialArchived: _pendingReceptionArchived,
        )
      else
        TicketsListScreen(
          key: _ticketsKey,
          session: widget.session,
          initialView: _pendingTicketView,
          initialStatusFilter: _pendingTicketStatus,
        ),
      ProfileScreen(session: widget.session),
    ];

    if (isWide) {
      return Scaffold(
        body: Row(
          children: [
            _WebSidebar(
              session: widget.session,
              selectedIndex: _index,
              isReception: isReception,
              unreadCount: unread,
              onSelectIndex: _selectIndex,
              onRaiseTicket: user?.canCreateRequests == true ? _openRaiseTicket : null,
              onOpenArchived: isReception ? () => _openReception(archived: true) : null,
              onOpenApproved: isReception ? () => _openReception(archived: false) : null,
              onOpenNotifications: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => NotificationsScreen(session: widget.session),
                  ),
                );
              },
            ),
            Expanded(
              child: Column(
                children: [
                  _WebTopBar(
                    title: _pageTitle(isReception, user),
                    unreadCount: unread,
                    isDark: isDark,
                    onRefresh: () => _selectIndex(_index),
                    onToggleTheme: widget.session.toggleThemeMode,
                    onOpenNotifications: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => NotificationsScreen(session: widget.session),
                        ),
                      );
                    },
                  ),
                  Expanded(
                    child: IndexedStack(
                      index: _index,
                      children: pages,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(
        title: const Row(
          children: [
            EecEmblemMark(size: 26),
            SizedBox(width: 10),
            Text(
              'EEC Travel',
              style: TextStyle(fontWeight: FontWeight.w800, fontSize: 18),
            ),
          ],
        ),
        actions: [
          IconButton(
            tooltip: 'Notifications',
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => NotificationsScreen(session: widget.session),
                ),
              );
            },
            icon: Badge(
              isLabelVisible: unread > 0,
              label: Text(unread > 99 ? '99+' : '$unread'),
              backgroundColor: EecColors.amber,
              child: const Icon(Icons.notifications_outlined),
            ),
          ),
          IconButton(
            tooltip: isDark ? 'Switch to light mode' : 'Switch to dark mode',
            onPressed: widget.session.toggleThemeMode,
            icon: Icon(isDark ? Icons.light_mode_outlined : Icons.dark_mode_outlined),
          ),
        ],
      ),
      body: IndexedStack(
        index: _index,
        children: pages,
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: _selectIndex,
        destinations: [
          const NavigationDestination(
            icon: Icon(Icons.dashboard_outlined),
            selectedIcon: Icon(Icons.dashboard),
            label: 'Dashboard',
          ),
          if (isReception)
            const NavigationDestination(
              icon: Icon(Icons.airplane_ticket_outlined),
              selectedIcon: Icon(Icons.airplane_ticket),
              label: 'Booking Queue',
            )
          else
            NavigationDestination(
              icon: const Icon(Icons.confirmation_number_outlined),
              selectedIcon: const Icon(Icons.confirmation_number),
              label: user?.isApprover == true ? 'Requests' : 'My Tickets',
            ),
          const NavigationDestination(
            icon: Icon(Icons.person_outline),
            selectedIcon: Icon(Icons.person),
            label: 'Profile',
          ),
        ],
      ),
    );
  }
}

class _WebTopBar extends StatelessWidget {
  final String title;
  final int unreadCount;
  final bool isDark;
  final VoidCallback onRefresh;
  final VoidCallback onToggleTheme;
  final VoidCallback onOpenNotifications;

  const _WebTopBar({
    required this.title,
    required this.unreadCount,
    required this.isDark,
    required this.onRefresh,
    required this.onToggleTheme,
    required this.onOpenNotifications,
  });

  @override
  Widget build(BuildContext context) {
    final today = DateFormat('EEE, MMM d, y').format(DateTime.now());
    return Container(
      height: 58,
      padding: const EdgeInsets.symmetric(horizontal: 24),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF071E26) : Colors.white,
        border: Border(
          bottom: BorderSide(
            color: isDark ? EecColors.darkBorder : EecColors.lightBorder,
          ),
        ),
      ),
      child: Row(
        children: [
          Text(
            title,
            style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
          ),
          const Spacer(),
          Text(
            today,
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w500,
              color: isDark ? EecColors.darkMuted : EecColors.lightMuted,
            ),
          ),
          const SizedBox(width: 12),
          IconButton(
            tooltip: 'Refresh',
            onPressed: onRefresh,
            icon: const Icon(Icons.refresh, size: 20),
          ),
          IconButton(
            tooltip: 'Notifications',
            onPressed: onOpenNotifications,
            icon: Badge(
              isLabelVisible: unreadCount > 0,
              label: Text(unreadCount > 99 ? '99+' : '$unreadCount'),
              backgroundColor: EecColors.amber,
              child: const Icon(Icons.notifications_outlined, size: 20),
            ),
          ),
          IconButton(
            tooltip: isDark ? 'Light mode' : 'Dark mode',
            onPressed: onToggleTheme,
            icon: Icon(isDark ? Icons.light_mode_outlined : Icons.dark_mode_outlined, size: 20),
          ),
        ],
      ),
    );
  }
}

class _WebSidebar extends StatelessWidget {
  final AuthSession session;
  final int selectedIndex;
  final bool isReception;
  final int unreadCount;
  final ValueChanged<int> onSelectIndex;
  final VoidCallback? onRaiseTicket;
  final VoidCallback? onOpenApproved;
  final VoidCallback? onOpenArchived;
  final VoidCallback onOpenNotifications;

  const _WebSidebar({
    required this.session,
    required this.selectedIndex,
    required this.isReception,
    required this.unreadCount,
    required this.onSelectIndex,
    this.onRaiseTicket,
    this.onOpenApproved,
    this.onOpenArchived,
    required this.onOpenNotifications,
  });

  @override
  Widget build(BuildContext context) {
    final user = session.user;

    return Container(
      width: 248,
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          colors: [EecColors.deepTealDark, EecColors.deepTeal, EecColors.deepTealLight],
        ),
      ),
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 18),
            decoration: BoxDecoration(
              border: Border(
                bottom: BorderSide(color: Colors.white.withValues(alpha: 0.10)),
              ),
            ),
            child: const Row(
              children: [
                EecEmblemMark(size: 32),
                SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'EEC Travel',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 18,
                      fontWeight: FontWeight.w800,
                      letterSpacing: -0.3,
                    ),
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 16),
              children: [
                _SidebarNavTile(
                  icon: Icons.home_outlined,
                  label: 'Dashboard',
                  active: selectedIndex == 0,
                  onTap: () => onSelectIndex(0),
                ),
                if (isReception) ...[
                  _SidebarNavTile(
                    icon: Icons.event_available_outlined,
                    label: 'Approved Tickets',
                    active: selectedIndex == 1,
                    onTap: () {
                      if (onOpenApproved != null) {
                        onOpenApproved!();
                      } else {
                        onSelectIndex(1);
                      }
                    },
                  ),
                  _SidebarNavTile(
                    icon: Icons.inventory_2_outlined,
                    label: 'Archived Tickets',
                    active: false,
                    onTap: () {
                      if (onOpenArchived != null) {
                        onOpenArchived!();
                      } else {
                        onSelectIndex(1);
                      }
                    },
                  ),
                ] else ...[
                  _SidebarNavTile(
                    icon: Icons.confirmation_number_outlined,
                    label: user?.isApprover == true ? 'Travel Requests' : 'Travel History',
                    active: selectedIndex == 1,
                    onTap: () => onSelectIndex(1),
                  ),
                  if (onRaiseTicket != null)
                    _SidebarNavTile(
                      icon: Icons.add_circle_outline,
                      label: 'Raise Ticket',
                      active: false,
                      onTap: onRaiseTicket!,
                    ),
                ],
                _SidebarNavTile(
                  icon: Icons.notifications_outlined,
                  label: unreadCount > 0 ? 'Notifications ($unreadCount)' : 'Notifications',
                  active: false,
                  onTap: onOpenNotifications,
                ),
                _SidebarNavTile(
                  icon: Icons.person_outline,
                  label: 'Profile & Server',
                  active: selectedIndex == 2,
                  onTap: () => onSelectIndex(2),
                ),
              ],
            ),
          ),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              border: Border(
                top: BorderSide(color: Colors.white.withValues(alpha: 0.12)),
              ),
            ),
            child: Row(
              children: [
                CircleAvatar(
                  radius: 18,
                  backgroundColor: EecColors.cyanPrimary,
                  child: Text(
                    user?.initials ?? 'U',
                    style: const TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.w800,
                      fontSize: 13,
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        user?.name ?? 'User',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      Text(
                        user?.primaryRoleLabel ?? '',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: Color(0xFF9FDCE5),
                          fontSize: 11,
                        ),
                      ),
                    ],
                  ),
                ),
                IconButton(
                  tooltip: 'Sign Out',
                  onPressed: () => session.signOut(),
                  icon: const Icon(Icons.logout, size: 18, color: Color(0xFFCDEEF3)),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _SidebarNavTile extends StatelessWidget {
  final IconData icon;
  final String label;
  final bool active;
  final VoidCallback onTap;

  const _SidebarNavTile({
    required this.icon,
    required this.label,
    required this.active,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(10),
        child: Container(
          decoration: BoxDecoration(
            color: active ? EecColors.cyanBright.withValues(alpha: 0.16) : Colors.transparent,
            border: Border(
              left: BorderSide(
                color: active ? EecColors.cyanBright : Colors.transparent,
                width: 3,
              ),
            ),
          ),
          child: Material(
            type: MaterialType.transparency,
            child: ListTile(
              dense: true,
              leading: Icon(icon, size: 20, color: active ? Colors.white : const Color(0xFFCDEEF3)),
              title: Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  color: active ? Colors.white : const Color(0xFFCDEEF3),
                  fontWeight: active ? FontWeight.w700 : FontWeight.w500,
                  fontSize: 13.5,
                ),
              ),
              onTap: onTap,
            ),
          ),
        ),
      ),
    );
  }
}
