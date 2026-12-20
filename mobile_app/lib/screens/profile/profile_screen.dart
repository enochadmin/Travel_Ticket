import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/server_url_dialog.dart';
import '../../services/auth_session.dart';

class ProfileScreen extends StatelessWidget {
  final AuthSession session;

  const ProfileScreen({super.key, required this.session});

  Future<void> _editServerUrl(BuildContext context) => showServerUrlDialog(context, session);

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
      await session.signOut();
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = session.user;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;
    final isWide = MediaQuery.of(context).size.width >= 600;

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 720),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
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
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                decoration: BoxDecoration(
                                  color: EecColors.cyanPrimary.withValues(alpha: 0.14),
                                  borderRadius: BorderRadius.circular(999),
                                ),
                                child: Text(
                                  role.replaceAll('-', ' ').toUpperCase(),
                                  style: TextStyle(
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w700,
                                    color: isDark ? EecColors.cyanBright : EecColors.deepTeal,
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
                title: const Text('Dark Appearance', style: TextStyle(fontWeight: FontWeight.w600)),
                subtitle: const Text('Switch between light and dark EEC theme'),
                value: isDark,
                onChanged: (_) => session.toggleThemeMode(),
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.dns_outlined),
                title: const Text('Server Connection', style: TextStyle(fontWeight: FontWeight.w600)),
                subtitle: Text(session.baseUrl),
                trailing: const Icon(Icons.edit_outlined, size: 18),
                onTap: () => _editServerUrl(context),
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.refresh),
                title: const Text('Sync Profile & Permissions',
                    style: TextStyle(fontWeight: FontWeight.w600)),
                onTap: () async {
                  await session.refreshMe();
                  if (context.mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(content: Text('Profile synced.')),
                    );
                  }
                },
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
