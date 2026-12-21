import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_update_banner.dart';
import '../../core/widgets/eec_brand_logo.dart';
import '../../core/widgets/inactivity_guard.dart';
import '../../models/travel_request_model.dart';
import '../../models/user_model.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';
import '../admin/admin_workspace_screen.dart';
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
  int _adminSubTab = 0;
  String? _lastUserSignature;
  bool _exitingImpersonation = false;
  bool _promptedUpdateDialog = false;

  final _dashboardKey = GlobalKey<DashboardScreenState>();
  final _adminKey = GlobalKey<AdminWorkspaceScreenState>();
  final _ticketsKey = GlobalKey<TicketsListScreenState>();
  final _receptionKey = GlobalKey<ReceptionQueueScreenState>();

  String? _pendingTicketView;
  String? _pendingTicketStatus;
  bool _pendingReceptionArchived = false;

  @override
  void initState() {
    super.initState();
    widget.session.addListener(_onSessionChanged);
    WidgetsBinding.instance.addPostFrameCallback((_) => _maybeShowUpdateDialog());
  }

  @override
  void dispose() {
    widget.session.removeListener(_onSessionChanged);
    super.dispose();
  }

  void _onSessionChanged() {
    if (!mounted) return;
    final user = widget.session.user;
    final sig = '${user?.id}_${user?.impersonating}_${user?.isAdmin}';
    if (_lastUserSignature != null && _lastUserSignature != sig) {
      setState(() {
        _index = 0;
        _adminSubTab = 0;
      });
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _dashboardKey.currentState?.refresh();
      });
    }
    _lastUserSignature = sig;
    _maybeShowUpdateDialog();
  }

  void _maybeShowUpdateDialog() {
    if (!mounted || _promptedUpdateDialog) return;
    if (widget.session.shouldPromptUpdate && widget.session.availableUpdate != null) {
      _promptedUpdateDialog = true;
      showAppUpdateDialog(
        context,
        widget.session,
        widget.session.availableUpdate!,
      );
    }
  }

  void _selectIndex(int i) {
    final user = widget.session.user;
    final isAdminMode = user?.isAdmin == true && user?.impersonating != true;
    final isReception = user?.isReception == true;

    setState(() => _index = i);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (i == 0) {
        _dashboardKey.currentState?.refresh();
      } else if (isAdminMode && i == 1) {
        _adminKey.currentState?.refreshTab();
      } else if ((isAdminMode && i == 2) || (!isAdminMode && i == 1)) {
        if (isReception) {
          _receptionKey.currentState?.refresh();
        } else {
          _ticketsKey.currentState?.refresh();
        }
      }
    });
  }

  void _openAdminTab(int tabIndex, {bool? unassignedUsersOnly}) {
    setState(() {
      _adminSubTab = tabIndex;
      _index = 1;
    });
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _adminKey.currentState?.switchTab(
        tabIndex,
        unassignedUsersOnly: unassignedUsersOnly,
      );
    });
  }

  void _openTickets({String? view, String? status}) {
    final user = widget.session.user;
    final isAdminMode = user?.isAdmin == true && user?.impersonating != true;
    final ticketsIndex = isAdminMode ? 2 : 1;

    _pendingTicketView = view;
    _pendingTicketStatus = status;
    setState(() => _index = ticketsIndex);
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

  Future<void> _exitImpersonation() async {
    setState(() => _exitingImpersonation = true);
    try {
      final msg = await widget.session.exitImpersonation();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(msg), backgroundColor: EecColors.deepTeal),
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: EecColors.rose),
      );
    } finally {
      if (mounted) setState(() => _exitingImpersonation = false);
    }
  }

  String _pageTitle(bool isAdminMode, bool isReception, AppUser? user) {
    if (isAdminMode) {
      switch (_index) {
        case 0:
          return 'Admin Dashboard';
        case 1:
          return 'Administration';
        case 2:
          return 'Travel Requests & Approvals';
        case 3:
          return 'Profile & Settings';
      }
    }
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
    _lastUserSignature ??= '${user?.id}_${user?.impersonating}_${user?.isAdmin}';

    final isAdminMode = user?.isAdmin == true && user?.impersonating != true;
    final isReception = user?.isReception == true;
    final unread = widget.session.unreadNotifications;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final width = MediaQuery.of(context).size.width;
    final isWide = width >= 880;
    final showUpdateBanner = widget.session.shouldPromptUpdate;

    final pages = <Widget>[
      DashboardScreen(
        key: _dashboardKey,
        session: widget.session,
        onOpenTickets: _openTickets,
        onOpenReception: _openReception,
        onOpenAdminTab: isAdminMode ? _openAdminTab : null,
      ),
      if (isAdminMode)
        AdminWorkspaceScreen(
          key: _adminKey,
          session: widget.session,
          initialTab: _adminSubTab,
          onDataMutated: () => _dashboardKey.currentState?.refresh(),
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

    final safeIndex = _index.clamp(0, pages.length - 1);
    final hasAncestorGuard = InactivityGuard.hasAncestor(context);

    Widget wrapWithInactivity(Widget content) {
      if (hasAncestorGuard) return content;
      return InactivityGuard(session: widget.session, child: content);
    }

    if (isWide) {
      return wrapWithInactivity(
        Scaffold(
          body: Row(
          children: [
            _WebSidebar(
              session: widget.session,
              selectedIndex: safeIndex,
              adminSubTab: _adminSubTab,
              isAdminMode: isAdminMode,
              isReception: isReception,
              unreadCount: unread,
              onSelectIndex: _selectIndex,
              onOpenAdminTab: _openAdminTab,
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
                  if (user?.impersonating == true)
                    _ImpersonationBanner(
                      user: user!,
                      busy: _exitingImpersonation,
                      onExit: _exitImpersonation,
                    ),
                  if (showUpdateBanner)
                    AppUpdateBanner(
                      session: widget.session,
                      info: widget.session.availableUpdate!,
                    ),
                  _WebTopBar(
                    title: _pageTitle(isAdminMode, isReception, user),
                    unreadCount: unread,
                    isDark: isDark,
                    onRefresh: () => _selectIndex(safeIndex),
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
                      index: safeIndex,
                      children: pages,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

    return wrapWithInactivity(
      Scaffold(
        appBar: AppBar(
          bottom: PreferredSize(
            preferredSize: const Size.fromHeight(1),
            child: Container(
              height: 1,
              color: isDark ? EecColors.darkBorder : EecColors.lightBorder,
            ),
          ),
          title: const Row(
            children: [
              EecEmblemMark(size: 24),
              SizedBox(width: 10),
              Text(
                'EEC Travel',
                style: TextStyle(fontWeight: FontWeight.w600, fontSize: 17),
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
      body: Column(
        children: [
          if (user?.impersonating == true)
            _ImpersonationBanner(
              user: user!,
              busy: _exitingImpersonation,
              onExit: _exitImpersonation,
            ),
          if (showUpdateBanner)
            AppUpdateBanner(
              session: widget.session,
              info: widget.session.availableUpdate!,
            ),
          Expanded(
            child: IndexedStack(
              index: safeIndex,
              children: pages,
            ),
          ),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: safeIndex,
        onDestinationSelected: _selectIndex,
        destinations: [
          const NavigationDestination(
            icon: Icon(Icons.dashboard_outlined),
            selectedIcon: Icon(Icons.dashboard),
            label: 'Dashboard',
          ),
          if (isAdminMode)
            const NavigationDestination(
              icon: Icon(Icons.admin_panel_settings_outlined),
              selectedIcon: Icon(Icons.admin_panel_settings),
              label: 'Admin',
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
    ),
  );
  }
}

class _ImpersonationBanner extends StatelessWidget {
  final AppUser user;
  final bool busy;
  final VoidCallback onExit;

  const _ImpersonationBanner({
    required this.user,
    required this.busy,
    required this.onExit,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
      decoration: const BoxDecoration(
        color: Color(0xFF78350F),
        border: Border(bottom: BorderSide(color: Color(0xFFF59E0B))),
      ),
      child: Row(
        children: [
          const Icon(Icons.visibility_outlined, size: 18, color: Color(0xFFFDE68A)),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  'Viewing as ${user.name} (${user.primaryRoleLabel}) · Read-Only',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                if (user.impersonator != null)
                  Text(
                    'Signed in originally as ${user.impersonator!.name}. Editing is disabled.',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      color: Color(0xFFFDE68A),
                      fontSize: 11,
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          FilledButton.tonalIcon(
            style: FilledButton.styleFrom(
              backgroundColor: Colors.white,
              foregroundColor: const Color(0xFF78350F),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              minimumSize: Size.zero,
              tapTargetSize: MaterialTapTargetSize.shrinkWrap,
            ),
            onPressed: busy ? null : onExit,
            icon: busy
                ? const SizedBox(
                    width: 14,
                    height: 14,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : const Icon(Icons.exit_to_app, size: 15),
            label: const Text(
              'Exit Open as',
              style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800),
            ),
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
  final int adminSubTab;
  final bool isAdminMode;
  final bool isReception;
  final int unreadCount;
  final ValueChanged<int> onSelectIndex;
  final void Function(int tabIndex, {bool? unassignedUsersOnly}) onOpenAdminTab;
  final VoidCallback? onRaiseTicket;
  final VoidCallback? onOpenApproved;
  final VoidCallback? onOpenArchived;
  final VoidCallback onOpenNotifications;

  const _WebSidebar({
    required this.session,
    required this.selectedIndex,
    required this.adminSubTab,
    required this.isAdminMode,
    required this.isReception,
    required this.unreadCount,
    required this.onSelectIndex,
    required this.onOpenAdminTab,
    this.onRaiseTicket,
    this.onOpenApproved,
    this.onOpenArchived,
    required this.onOpenNotifications,
  });

  @override
  Widget build(BuildContext context) {
    final user = session.user;
    final ticketsIdx = isAdminMode ? 2 : 1;
    final profileIdx = isAdminMode ? 3 : 2;

    return Container(
      width: 248,
      decoration: const BoxDecoration(
        color: Color(0xFF0E2930),
        border: Border(
          right: BorderSide(color: Color(0xFF1A3C45)),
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
                if (isAdminMode) ...[
                  Padding(
                    padding: const EdgeInsets.fromLTRB(12, 10, 12, 6),
                    child: Text(
                      'ADMINISTRATION',
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.55),
                        fontSize: 10.5,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 1.0,
                      ),
                    ),
                  ),
                  _SidebarNavTile(
                    icon: Icons.people_outline,
                    label: 'Users Management',
                    active: selectedIndex == 1 && adminSubTab == 0,
                    onTap: () => onOpenAdminTab(0),
                  ),
                  _SidebarNavTile(
                    icon: Icons.how_to_reg_outlined,
                    label: 'Registrations',
                    active: selectedIndex == 1 && adminSubTab == 1,
                    onTap: () => onOpenAdminTab(1),
                  ),
                  _SidebarNavTile(
                    icon: Icons.devices_outlined,
                    label: 'Active Sessions',
                    active: selectedIndex == 1 && adminSubTab == 2,
                    onTap: () => onOpenAdminTab(2),
                  ),
                  _SidebarNavTile(
                    icon: Icons.visibility_outlined,
                    label: 'Open-as Logs',
                    active: selectedIndex == 1 && adminSubTab == 3,
                    onTap: () => onOpenAdminTab(3),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(12, 10, 12, 6),
                    child: Text(
                      'OPERATIONS',
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.55),
                        fontSize: 10.5,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 1.0,
                      ),
                    ),
                  ),
                ],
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
                    active: selectedIndex == ticketsIdx,
                    onTap: () => onSelectIndex(ticketsIdx),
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
                  label: 'Profile',
                  active: selectedIndex == profileIdx,
                  onTap: () => onSelectIndex(profileIdx),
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
