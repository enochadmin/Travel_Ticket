import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../services/auth_session.dart';
import 'admin_impersonation_logs_tab.dart';
import 'admin_registrations_tab.dart';
import 'admin_sessions_tab.dart';
import 'admin_users_tab.dart';

class AdminWorkspaceScreen extends StatefulWidget {
  final AuthSession session;
  final int initialTab;
  final VoidCallback? onDataMutated;

  const AdminWorkspaceScreen({
    super.key,
    required this.session,
    this.initialTab = 0,
    this.onDataMutated,
  });

  @override
  State<AdminWorkspaceScreen> createState() => AdminWorkspaceScreenState();
}

class AdminWorkspaceScreenState extends State<AdminWorkspaceScreen>
    with SingleTickerProviderStateMixin {
  late final TabController _tabController;
  final _usersKey = GlobalKey<AdminUsersTabState>();
  final _registrationsKey = GlobalKey<AdminRegistrationsTabState>();
  final _sessionsKey = GlobalKey<AdminSessionsTabState>();
  final _logsKey = GlobalKey<AdminImpersonationLogsTabState>();

  @override
  void initState() {
    super.initState();
    _tabController = TabController(
      length: 4,
      vsync: this,
      initialIndex: widget.initialTab.clamp(0, 3),
    );
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  void switchTab(int index, {bool? unassignedUsersOnly}) {
    final safeIndex = index.clamp(0, 3);
    if (_tabController.index != safeIndex) {
      _tabController.animateTo(safeIndex);
    }
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (safeIndex == 0 && unassignedUsersOnly != null) {
        _usersKey.currentState?.applyFilter(unassignedOnly: unassignedUsersOnly);
      } else {
        refreshTab(safeIndex);
      }
    });
  }

  void refreshTab([int? index]) {
    final target = index ?? _tabController.index;
    switch (target) {
      case 0:
        _usersKey.currentState?.refresh();
        break;
      case 1:
        _registrationsKey.currentState?.refresh();
        break;
      case 2:
        _sessionsKey.currentState?.refresh();
        break;
      case 3:
        _logsKey.currentState?.refresh();
        break;
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Center(
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 1080),
        child: Column(
          children: [
            Container(
              color: isDark ? const Color(0xFF071E26) : Colors.white,
              child: TabBar(
                controller: _tabController,
                isScrollable: true,
                tabAlignment: TabAlignment.start,
                labelColor: isDark ? EecColors.cyanBright : EecColors.deepTeal,
                indicatorColor: EecColors.cyanPrimary,
                onTap: (index) {
                  if (!_tabController.indexIsChanging) {
                    refreshTab(index);
                  }
                },
                tabs: const [
                  Tab(icon: Icon(Icons.people_outline, size: 18), text: 'Users'),
                  Tab(icon: Icon(Icons.how_to_reg_outlined, size: 18), text: 'Registrations'),
                  Tab(icon: Icon(Icons.devices_outlined, size: 18), text: 'Sessions'),
                  Tab(icon: Icon(Icons.visibility_outlined, size: 18), text: 'Open-as Logs'),
                ],
              ),
            ),
            const Divider(height: 1),
            Expanded(
              child: TabBarView(
                controller: _tabController,
                children: [
                  AdminUsersTab(
                    key: _usersKey,
                    session: widget.session,
                  ),
                  AdminRegistrationsTab(
                    key: _registrationsKey,
                    session: widget.session,
                    onPendingCountChanged: widget.onDataMutated,
                  ),
                  AdminSessionsTab(
                    key: _sessionsKey,
                    session: widget.session,
                    onSessionsChanged: widget.onDataMutated,
                  ),
                  AdminImpersonationLogsTab(
                    key: _logsKey,
                    session: widget.session,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
