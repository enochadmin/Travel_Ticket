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
import '../reports/project_report_screen.dart';
import '../tickets/ticket_form_screen.dart';
import '../tickets/tickets_list_screen.dart';

enum _NavTab { dashboard, admin, pendingCm, tickets, reception, report, profile }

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
  final _pendingCmKey = GlobalKey<TicketsListScreenState>();
  final _ticketsKey = GlobalKey<TicketsListScreenState>();
  final _receptionKey = GlobalKey<ReceptionQueueScreenState>();
  final _reportKey = GlobalKey<ProjectReportScreenState>();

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

  List<_NavTab> _tabsForUser(AppUser? user) {
    final isAdminMode = user?.isAdmin == true && user?.impersonating != true;
    final isReception = user?.isReception == true;
    final isCmMode =
        user?.isCommercialDirector == true && user?.impersonating != true && !isAdminMode;
    final canViewReports =
        user?.canViewProjectReports == true && user?.impersonating != true;

    return <_NavTab>[
      _NavTab.dashboard,
      if (isAdminMode) _NavTab.admin,
      if (isCmMode) _NavTab.pendingCm,
      if (isReception) _NavTab.reception else _NavTab.tickets,
      if (canViewReports) _NavTab.report,
      _NavTab.profile,
    ];
  }

  void _selectIndex(int i) {
    final tabs = _tabsForUser(widget.session.user);
    final safe = i.clamp(0, tabs.length - 1);
    final tab = tabs[safe];

    setState(() => _index = safe);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      switch (tab) {
        case _NavTab.dashboard:
          _dashboardKey.currentState?.refresh();
          break;
        case _NavTab.admin:
          _adminKey.currentState?.refreshTab();
          break;
        case _NavTab.pendingCm:
          _pendingCmKey.currentState?.refresh();
          break;
        case _NavTab.reception:
          _receptionKey.currentState?.refresh();
          break;
        case _NavTab.tickets:
          _ticketsKey.currentState?.refresh();
          break;
        case _NavTab.report:
          _reportKey.currentState?.refresh();
          break;
        case _NavTab.profile:
          break;
      }
    });
  }

  void _openAdminTab(int tabIndex, {bool? unassignedUsersOnly}) {
    final tabs = _tabsForUser(widget.session.user);
    final adminIdx = tabs.indexOf(_NavTab.admin);
    if (adminIdx < 0) return;

    setState(() {
      _adminSubTab = tabIndex;
      _index = adminIdx;
    });
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _adminKey.currentState?.switchTab(
        tabIndex,
        unassignedUsersOnly: unassignedUsersOnly,
      );
    });
  }

  void _openTickets({String? view, String? status}) {
    final tabs = _tabsForUser(widget.session.user);
    final isCmPendingTarget =
        tabs.contains(_NavTab.pendingCm) && status == 'pending_commercial';

    if (isCmPendingTarget) {
      final pendingIdx = tabs.indexOf(_NavTab.pendingCm);
      setState(() => _index = pendingIdx);
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _pendingCmKey.currentState?.applyFilter(
          view: 'approved',
          status: 'pending_commercial',
        );
      });
      return;
    }

    final ticketsIndex = tabs.indexOf(_NavTab.tickets);
    if (ticketsIndex < 0) return;

    _pendingTicketView = view;
    _pendingTicketStatus = status;
    setState(() => _index = ticketsIndex);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _ticketsKey.currentState?.applyFilter(view: view, status: status);
    });
  }

  void _openReception({required bool archived}) {
    final tabs = _tabsForUser(widget.session.user);
    final receptionIdx = tabs.indexOf(_NavTab.reception);
    if (receptionIdx < 0) return;

    _pendingReceptionArchived = archived;
    setState(() => _index = receptionIdx);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _receptionKey.currentState?.switchTab(archived: archived);
    });
  }

  void _openReportTab() {
    final tabs = _tabsForUser(widget.session.user);
    final reportIdx = tabs.indexOf(_NavTab.report);
    if (reportIdx < 0) return;

    setState(() => _index = reportIdx);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _reportKey.currentState?.refresh();
    });
  }

  void _onTicketsMutated() {
    _dashboardKey.currentState?.refresh();
    _reportKey.currentState?.refresh();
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

  String _pageTitle(_NavTab tab, bool isAdminMode, AppUser? user) {
    switch (tab) {
      case _NavTab.dashboard:
        return isAdminMode ? 'Admin Dashboard' : 'Dashboard';
      case _NavTab.admin:
        return 'Administration';
      case _NavTab.pendingCm:
        return 'Pending Approvals';
      case _NavTab.reception:
        return 'Reception Tickets';
      case _NavTab.tickets:
        return user?.isApprover == true
            ? 'Travel Requests & Approvals'
            : 'Travel History';
      case _NavTab.report:
        return 'Tickets by Project';
      case _NavTab.profile:
        return 'Profile & Settings';
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = widget.session.user;
    _lastUserSignature ??= '${user?.id}_${user?.impersonating}_${user?.isAdmin}';

    final isAdminMode = user?.isAdmin == true && user?.impersonating != true;
    final isReception = user?.isReception == true;
    final isCmMode =
        user?.isCommercialDirector == true && user?.impersonating != true && !isAdminMode;
    final canViewReports =
        user?.canViewProjectReports == true && user?.impersonating != true;
    final tabs = _tabsForUser(user);
    final unread = widget.session.unreadNotifications;
    final pendingCmCount = widget.session.pendingCommercialCount;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final width = MediaQuery.of(context).size.width;
    final isWide = width >= 880;
    final showUpdateBanner = widget.session.shouldPromptUpdate;

    final pages = tabs.map((tab) {
      switch (tab) {
        case _NavTab.dashboard:
          return DashboardScreen(
            key: _dashboardKey,
            session: widget.session,
            onOpenTickets: _openTickets,
            onOpenReception: _openReception,
            onOpenAdminTab: isAdminMode ? _openAdminTab : null,
          );
        case _NavTab.admin:
          return AdminWorkspaceScreen(
            key: _adminKey,
            session: widget.session,
            initialTab: _adminSubTab,
            onDataMutated: () => _dashboardKey.currentState?.refresh(),
          );
        case _NavTab.pendingCm:
          return TicketsListScreen(
            key: _pendingCmKey,
            session: widget.session,
            initialView: 'approved',
            initialStatusFilter: 'pending_commercial',
            syncPendingCommercialBadge: true,
            onDataChanged: _onTicketsMutated,
          );
        case _NavTab.reception:
          return ReceptionQueueScreen(
            key: _receptionKey,
            session: widget.session,
            initialArchived: _pendingReceptionArchived,
          );
        case _NavTab.tickets:
          return TicketsListScreen(
            key: _ticketsKey,
            session: widget.session,
            initialView: _pendingTicketView,
            initialStatusFilter: _pendingTicketStatus,
            onDataChanged: _onTicketsMutated,
          );
        case _NavTab.report:
          return ProjectReportScreen(
            key: _reportKey,
            session: widget.session,
          );
        case _NavTab.profile:
          return ProfileScreen(session: widget.session);
      }
    }).toList();

    final safeIndex = _index.clamp(0, pages.length - 1);
    final activeTab = tabs[safeIndex];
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
              activeTab: activeTab,
              adminSubTab: _adminSubTab,
              isAdminMode: isAdminMode,
              isReception: isReception,
              isCmMode: isCmMode,
              canViewReports: canViewReports,
              pendingCmCount: pendingCmCount,
              unreadCount: unread,
              onSelectTab: (tab) {
                final idx = tabs.indexOf(tab);
                if (idx >= 0) _selectIndex(idx);
              },
              onOpenAdminTab: _openAdminTab,
              onOpenReport: _openReportTab,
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
                    title: _pageTitle(activeTab, isAdminMode, user),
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
      bottomNavigationBar: _CreativeBottomNavBar(
        selectedIndex: safeIndex,
        onDestinationSelected: _selectIndex,
        items: tabs.map((tab) {
          switch (tab) {
            case _NavTab.dashboard:
              return const _NavBarItem(
                icon: Icons.dashboard_outlined,
                selectedIcon: Icons.dashboard_rounded,
                label: 'Dashboard',
              );
            case _NavTab.admin:
              return const _NavBarItem(
                icon: Icons.admin_panel_settings_outlined,
                selectedIcon: Icons.admin_panel_settings_rounded,
                label: 'Admin',
              );
            case _NavTab.pendingCm:
              return _NavBarItem(
                icon: Icons.pending_actions_outlined,
                selectedIcon: Icons.pending_actions_rounded,
                label: 'Pending',
                badgeCount: pendingCmCount,
              );
            case _NavTab.reception:
              return const _NavBarItem(
                icon: Icons.airplane_ticket_outlined,
                selectedIcon: Icons.airplane_ticket_rounded,
                label: 'Queue',
              );
            case _NavTab.tickets:
              return _NavBarItem(
                icon: Icons.confirmation_number_outlined,
                selectedIcon: Icons.confirmation_number_rounded,
                label: user?.isApprover == true ? 'Requests' : 'Tickets',
              );
            case _NavTab.report:
              return const _NavBarItem(
                icon: Icons.bar_chart_outlined,
                selectedIcon: Icons.bar_chart_rounded,
                label: 'Report',
              );
            case _NavTab.profile:
              return const _NavBarItem(
                icon: Icons.person_outline_rounded,
                selectedIcon: Icons.person_rounded,
                label: 'Profile',
              );
          }
        }).toList(),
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

class _NavBarItem {
  final IconData icon;
  final IconData selectedIcon;
  final String label;
  final int? badgeCount;

  const _NavBarItem({
    required this.icon,
    required this.selectedIcon,
    required this.label,
    this.badgeCount,
  });
}

class _CreativeBottomNavBar extends StatelessWidget {
  final int selectedIndex;
  final ValueChanged<int> onDestinationSelected;
  final List<_NavBarItem> items;

  const _CreativeBottomNavBar({
    required this.selectedIndex,
    required this.onDestinationSelected,
    required this.items,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final barBg = isDark ? const Color(0xFF0E1721) : Colors.white;
    final borderColor = isDark ? const Color(0xFF1F2D3A) : const Color(0xFFE2E8F0);
    final activeColor = isDark ? const Color(0xFFF8FAFC) : EecColors.deepTeal;
    final inactiveColor = isDark ? const Color(0xFF7C8EA0) : const Color(0xFF64748B);
    final indicatorTint = isDark
        ? Colors.white.withValues(alpha: 0.09)
        : EecColors.deepTeal.withValues(alpha: 0.08);
    final railColor = isDark ? const Color(0xFFF8FAFC) : EecColors.deepTeal;

    final safeSelected = selectedIndex.clamp(0, items.isEmpty ? 0 : items.length - 1);

    return Container(
      decoration: BoxDecoration(
        color: barBg,
        border: Border(top: BorderSide(color: borderColor, width: 1)),
        boxShadow: [
          BoxShadow(
            color: (isDark ? Colors.black : const Color(0xFF0F172A))
                .withValues(alpha: isDark ? 0.32 : 0.06),
            blurRadius: 12,
            offset: const Offset(0, -3),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: SizedBox(
          height: 64,
          child: LayoutBuilder(
            builder: (context, constraints) {
              final count = items.length;
              final slotWidth = constraints.maxWidth / count;
              const pillMarginH = 6.0;
              final railWidth = (slotWidth * 0.44).clamp(24.0, 42.0);

              return Stack(
                children: [
                  // Sliding soft background capsule
                  AnimatedPositioned(
                    duration: const Duration(milliseconds: 280),
                    curve: Curves.easeOutCubic,
                    left: safeSelected * slotWidth + pillMarginH,
                    top: 7,
                    bottom: 7,
                    width: (slotWidth - pillMarginH * 2).clamp(24.0, 220.0),
                    child: DecoratedBox(
                      decoration: BoxDecoration(
                        color: indicatorTint,
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                  ),
                  // Sliding crisp top rail aligned with active tab
                  AnimatedPositioned(
                    duration: const Duration(milliseconds: 280),
                    curve: Curves.easeOutCubic,
                    left: safeSelected * slotWidth + (slotWidth - railWidth) / 2,
                    top: 0,
                    width: railWidth,
                    height: 2.5,
                    child: DecoratedBox(
                      decoration: BoxDecoration(
                        color: railColor,
                        borderRadius: const BorderRadius.vertical(
                          bottom: Radius.circular(3),
                        ),
                      ),
                    ),
                  ),
                  // Interactive tab items
                  Row(
                    children: List.generate(count, (i) {
                      final item = items[i];
                      final selected = i == safeSelected;
                      final badge = item.badgeCount;
                      final hasCount = badge != null;
                      final badgePositive = hasCount && badge > 0;

                      return Expanded(
                        child: Material(
                          color: Colors.transparent,
                          child: InkWell(
                            onTap: () => onDestinationSelected(i),
                            splashColor: indicatorTint,
                            highlightColor: Colors.transparent,
                            child: Padding(
                              padding: const EdgeInsets.symmetric(horizontal: 4),
                              child: Column(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  AnimatedScale(
                                    duration: const Duration(milliseconds: 220),
                                    curve: Curves.easeOutCubic,
                                    scale: selected ? 1.08 : 1.0,
                                    child: Stack(
                                      clipBehavior: Clip.none,
                                      children: [
                                        Icon(
                                          selected ? item.selectedIcon : item.icon,
                                          size: 21,
                                          color: selected ? activeColor : inactiveColor,
                                        ),
                                        if (hasCount)
                                          Positioned(
                                            right: -10,
                                            top: -6,
                                            child: Container(
                                              constraints: const BoxConstraints(
                                                minWidth: 17,
                                                minHeight: 16,
                                              ),
                                              padding: const EdgeInsets.symmetric(
                                                horizontal: 4,
                                                vertical: 1,
                                              ),
                                              decoration: BoxDecoration(
                                                color: badgePositive
                                                    ? const Color(0xFFDC2626)
                                                    : (isDark
                                                        ? const Color(0xFF334155)
                                                        : const Color(0xFF94A3B8)),
                                                borderRadius: BorderRadius.circular(999),
                                                border: Border.all(
                                                  color: barBg,
                                                  width: 1.5,
                                                ),
                                              ),
                                              child: Text(
                                                badge > 99 ? '99+' : '$badge',
                                                textAlign: TextAlign.center,
                                                style: const TextStyle(
                                                  color: Colors.white,
                                                  fontSize: 9.5,
                                                  fontWeight: FontWeight.w700,
                                                  height: 1.15,
                                                ),
                                              ),
                                            ),
                                          ),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(height: 4),
                                  FittedBox(
                                    fit: BoxFit.scaleDown,
                                    child: AnimatedDefaultTextStyle(
                                      duration: const Duration(milliseconds: 200),
                                      style: TextStyle(
                                        fontFamily: AppTheme.fontFamily,
                                        fontSize: 11,
                                        fontWeight: selected
                                            ? FontWeight.w700
                                            : FontWeight.w500,
                                        letterSpacing: selected ? -0.1 : 0,
                                        color: selected ? activeColor : inactiveColor,
                                      ),
                                      child: Text(item.label, maxLines: 1),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      );
                    }),
                  ),
                ],
              );
            },
          ),
        ),
      ),
    );
  }
}

class _WebSidebar extends StatelessWidget {
  final AuthSession session;
  final _NavTab activeTab;
  final int adminSubTab;
  final bool isAdminMode;
  final bool isReception;
  final bool isCmMode;
  final bool canViewReports;
  final int pendingCmCount;
  final int unreadCount;
  final ValueChanged<_NavTab> onSelectTab;
  final void Function(int tabIndex, {bool? unassignedUsersOnly}) onOpenAdminTab;
  final VoidCallback onOpenReport;
  final VoidCallback? onRaiseTicket;
  final VoidCallback? onOpenApproved;
  final VoidCallback? onOpenArchived;
  final VoidCallback onOpenNotifications;

  const _WebSidebar({
    required this.session,
    required this.activeTab,
    required this.adminSubTab,
    required this.isAdminMode,
    required this.isReception,
    required this.isCmMode,
    required this.canViewReports,
    required this.pendingCmCount,
    required this.unreadCount,
    required this.onSelectTab,
    required this.onOpenAdminTab,
    required this.onOpenReport,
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
                  active: activeTab == _NavTab.dashboard,
                  onTap: () => onSelectTab(_NavTab.dashboard),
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
                    active: activeTab == _NavTab.admin && adminSubTab == 0,
                    onTap: () => onOpenAdminTab(0),
                  ),
                  _SidebarNavTile(
                    icon: Icons.how_to_reg_outlined,
                    label: 'Registrations',
                    active: activeTab == _NavTab.admin && adminSubTab == 1,
                    onTap: () => onOpenAdminTab(1),
                  ),
                  _SidebarNavTile(
                    icon: Icons.devices_outlined,
                    label: 'Active Sessions',
                    active: activeTab == _NavTab.admin && adminSubTab == 2,
                    onTap: () => onOpenAdminTab(2),
                  ),
                  _SidebarNavTile(
                    icon: Icons.visibility_outlined,
                    label: 'Open-as Logs',
                    active: activeTab == _NavTab.admin && adminSubTab == 3,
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
                    active: activeTab == _NavTab.reception,
                    onTap: () {
                      if (onOpenApproved != null) {
                        onOpenApproved!();
                      } else {
                        onSelectTab(_NavTab.reception);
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
                        onSelectTab(_NavTab.reception);
                      }
                    },
                  ),
                ] else ...[
                  if (isCmMode)
                    _SidebarNavTile(
                      icon: Icons.pending_actions_outlined,
                      label: 'Pending ($pendingCmCount)',
                      active: activeTab == _NavTab.pendingCm,
                      onTap: () => onSelectTab(_NavTab.pendingCm),
                    ),
                  _SidebarNavTile(
                    icon: Icons.confirmation_number_outlined,
                    label: user?.isApprover == true ? 'Travel Requests' : 'Travel History',
                    active: activeTab == _NavTab.tickets,
                    onTap: () => onSelectTab(_NavTab.tickets),
                  ),
                  if (onRaiseTicket != null)
                    _SidebarNavTile(
                      icon: Icons.add_circle_outline,
                      label: 'Raise Ticket',
                      active: false,
                      onTap: onRaiseTicket!,
                    ),
                ],
                if (canViewReports)
                  _SidebarNavTile(
                    icon: Icons.bar_chart_outlined,
                    label: 'Project Report',
                    active: activeTab == _NavTab.report,
                    onTap: onOpenReport,
                  ),
                _SidebarNavTile(
                  icon: Icons.notifications_outlined,
                  label: unreadCount > 0 ? 'Notifications ($unreadCount)' : 'Notifications',
                  active: false,
                  onTap: onOpenNotifications,
                ),
                _SidebarNavTile(
                  icon: Icons.person_outline,
                  label: 'Profile',
                  active: activeTab == _NavTab.profile,
                  onTap: () => onSelectTab(_NavTab.profile),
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
