import 'package:flutter/foundation.dart' show kDebugMode;
import 'package:flutter/material.dart';

import '../../core/constants/api_config.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_update_banner.dart';
import '../../core/widgets/server_url_dialog.dart';
import '../../services/api_client.dart';
import '../../services/auth_session.dart';

class ProfileScreen extends StatefulWidget {
  final AuthSession session;

  const ProfileScreen({super.key, required this.session});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  bool _checkingUpdate = false;
  bool _exitingImpersonation = false;

  Future<void> _editServerUrl(BuildContext context) =>
      showServerUrlDialog(context, widget.session);

  Future<void> _checkUpdates() async {
    setState(() => _checkingUpdate = true);
    try {
      final info = await widget.session.checkForUpdates(resetDismissed: true);
      if (!mounted) return;
      if (info != null &&
          info.isNewerThan(
            currentVersion: ApiConfig.appVersion,
            currentBuild: ApiConfig.appBuildNumber,
          )) {
        await showAppUpdateDialog(context, widget.session, info);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text(
              'You are running the latest version (v${ApiConfig.appVersion} · Build ${ApiConfig.appBuildNumber}).',
            ),
            backgroundColor: EecColors.deepTeal,
          ),
        );
      }
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: EecColors.rose),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Could not check updates: $e'), backgroundColor: EecColors.rose),
      );
    } finally {
      if (mounted) setState(() => _checkingUpdate = false);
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

  Future<void> _confirmSignOut(BuildContext context) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Sign Out'),
        content: const Text('Do you want to sign out of EEC TravelPass?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Cancel')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: EecColors.rose),
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Sign Out'),
          ),
        ],
      ),
    );
    if (confirm == true) {
      await widget.session.signOut();
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = widget.session.user;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;
    final isWide = MediaQuery.of(context).size.width >= 600;
    final hasUpdate = widget.session.hasUpdateAvailable;
    final updateInfo = widget.session.availableUpdate;

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 720),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (user?.impersonating == true) ...[
                Card(
                  color: EecColors.amber.withValues(alpha: isDark ? 0.2 : 0.12),
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Row(
                      children: [
                        const Icon(Icons.visibility_outlined, color: EecColors.amber),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Viewing as ${user!.name} (Read-Only)',
                                style: const TextStyle(fontWeight: FontWeight.w800),
                              ),
                              if (user.impersonator != null)
                                Text(
                                  'Signed in originally as ${user.impersonator!.name}',
                                  style: TextStyle(fontSize: 12.5, color: muted),
                                ),
                            ],
                          ),
                        ),
                        ElevatedButton(
                          onPressed: _exitingImpersonation ? null : _exitImpersonation,
                          child: const Text('Exit Open as'),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 14),
              ],
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(18),
                  child: Row(
                    children: [
                      CircleAvatar(
                        radius: 30,
                        backgroundColor: EecColors.deepTeal,
                        child: Text(
                          user?.initials ?? 'U',
                          style: const TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.w800,
                            fontSize: 20,
                          ),
                        ),
                      ),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              user?.name ?? 'User',
                              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              user?.email ?? '',
                              style: TextStyle(fontSize: 13, color: muted),
                            ),
                            if (user?.jobTitle != null && user!.jobTitle!.isNotEmpty) ...[
                              const SizedBox(height: 2),
                              Text(user.jobTitle!, style: TextStyle(fontSize: 12.5, color: muted)),
                            ],
                            const SizedBox(height: 8),
                            Wrap(
                              spacing: 6,
                              runSpacing: 6,
                              children: (user?.roles ?? const <String>[])
                                  .map(
                                    (role) => Container(
                                      padding: const EdgeInsets.symmetric(
                                          horizontal: 8, vertical: 3),
                                      decoration: BoxDecoration(
                                        color: EecColors.cyanPrimary.withValues(alpha: 0.14),
                                        borderRadius: BorderRadius.circular(999),
                                      ),
                                      child: Text(
                                        role.replaceAll('-', ' ').toUpperCase(),
                                        style: TextStyle(
                                          fontSize: 10.5,
                                          fontWeight: FontWeight.w700,
                                          color: isDark
                                              ? EecColors.cyanBright
                                              : EecColors.deepTeal,
                                        ),
                                      ),
                                    ),
                                  )
                                  .toList(),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 14),
              Card(
                child: Column(
                  children: [
                    SwitchListTile(
                      secondary: Icon(isDark ? Icons.dark_mode : Icons.light_mode),
                      title: const Text('Dark Appearance',
                          style: TextStyle(fontWeight: FontWeight.w600)),
                      subtitle: const Text('Switch between light and dark EEC theme'),
                      value: isDark,
                      onChanged: (_) => widget.session.toggleThemeMode(),
                    ),
                    if (kDebugMode) ...[
                      const Divider(height: 1),
                      ListTile(
                        leading: const Icon(Icons.dns_outlined),
                        title: const Text('Server Connection',
                            style: TextStyle(fontWeight: FontWeight.w600)),
                        subtitle: Text(widget.session.baseUrl),
                        trailing: const Icon(Icons.edit_outlined, size: 18),
                        onTap: () => _editServerUrl(context),
                      ),
                    ],
                    const Divider(height: 1),
                    ListTile(
                      leading: const Icon(Icons.refresh),
                      title: const Text('Sync Profile & Permissions',
                          style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () async {
                        await widget.session.refreshMe();
                        if (context.mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            const SnackBar(content: Text('Profile synced.')),
                          );
                        }
                      },
                    ),
                    const Divider(height: 1),
                    ListTile(
                      leading: const Icon(Icons.timer_outlined),
                      title: const Text('Auto Sign-Out',
                          style: TextStyle(fontWeight: FontWeight.w600)),
                      subtitle: Text(
                        'Automatically signs out after ${widget.session.inactivityTimeout.inMinutes} minutes of inactivity',
                      ),
                    ),
                    const Divider(height: 1),
                    ListTile(
                      leading: Icon(
                        Icons.system_update_alt_rounded,
                        color: hasUpdate ? EecColors.cyanPrimary : null,
                      ),
                      title: const Text('App Version & Updates',
                          style: TextStyle(fontWeight: FontWeight.w600)),
                      subtitle: Text(
                        hasUpdate && updateInfo != null
                            ? 'Installed v${ApiConfig.appVersion} · New v${updateInfo.version} available'
                            : 'Version ${ApiConfig.appVersion} (Build ${ApiConfig.appBuildNumber})',
                      ),
                      trailing: _checkingUpdate
                          ? const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : hasUpdate && updateInfo != null
                              ? FilledButton.tonal(
                                  onPressed: () =>
                                      showAppUpdateDialog(context, widget.session, updateInfo),
                                  child: const Text('Update'),
                                )
                              : const Icon(Icons.chevron_right),
                      onTap: _checkingUpdate ? null : _checkUpdates,
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 18),
              Align(
                alignment: isWide ? Alignment.centerLeft : Alignment.center,
                child: SizedBox(
                  width: isWide ? 180 : double.infinity,
                  child: OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      foregroundColor: EecColors.rose,
                      side: const BorderSide(color: EecColors.rose),
                    ),
                    onPressed: () => _confirmSignOut(context),
                    icon: const Icon(Icons.logout),
                    label: const Text('Sign Out'),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
