import 'package:flutter/material.dart';

import '../../core/constants/api_config.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_update_banner.dart';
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

  Future<void> _openChangePassword() async {
    final user = widget.session.user;
    if (user?.impersonating == true) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Password changes are disabled in read-only Open-as view.'),
          backgroundColor: EecColors.amber,
        ),
      );
      return;
    }

    final updatedMessage = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _ChangePasswordSheet(session: widget.session),
    );

    if (updatedMessage != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(updatedMessage),
          backgroundColor: EecColors.emerald,
        ),
      );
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
                    const Divider(height: 1),
                    ListTile(
                      leading: const Icon(Icons.lock_reset_outlined),
                      title: const Text('Change Password',
                          style: TextStyle(fontWeight: FontWeight.w600)),
                      subtitle: const Text('Update your account sign-in password'),
                      trailing: const Icon(Icons.chevron_right),
                      onTap: _openChangePassword,
                    ),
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

class _ChangePasswordSheet extends StatefulWidget {
  final AuthSession session;

  const _ChangePasswordSheet({required this.session});

  @override
  State<_ChangePasswordSheet> createState() => _ChangePasswordSheetState();
}

class _ChangePasswordSheetState extends State<_ChangePasswordSheet> {
  final _formKey = GlobalKey<FormState>();
  final _currentController = TextEditingController();
  final _newController = TextEditingController();
  final _confirmController = TextEditingController();

  bool _hideCurrent = true;
  bool _hideNew = true;
  bool _hideConfirm = true;
  bool _saving = false;
  String? _error;

  @override
  void dispose() {
    _currentController.dispose();
    _newController.dispose();
    _confirmController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    FocusScope.of(context).unfocus();

    setState(() {
      _saving = true;
      _error = null;
    });

    try {
      final msg = await widget.session.api.changePassword(
        currentPassword: _currentController.text,
        newPassword: _newController.text,
        confirmPassword: _confirmController.text,
      );
      if (!mounted) return;
      Navigator.pop(context, msg);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _error = e.message);
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = 'Could not update password: $e');
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final muted = isDark ? EecColors.darkMuted : EecColors.lightMuted;
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;

    return Padding(
      padding: EdgeInsets.fromLTRB(20, 14, 20, 20 + bottomInset),
      child: SingleChildScrollView(
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 36,
                  height: 4,
                  margin: const EdgeInsets.only(bottom: 14),
                  decoration: BoxDecoration(
                    color: isDark ? EecColors.darkBorder : const Color(0xFFCBD5E1),
                    borderRadius: BorderRadius.circular(999),
                  ),
                ),
              ),
              const Text(
                'Change Password',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 4),
              Text(
                'Enter your current password and choose a new password.',
                style: TextStyle(fontSize: 12.5, color: muted),
              ),
              const SizedBox(height: 16),
              if (_error != null) ...[
                Container(
                  padding: const EdgeInsets.all(11),
                  margin: const EdgeInsets.only(bottom: 14),
                  decoration: BoxDecoration(
                    color: EecColors.rose.withValues(alpha: 0.10),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: EecColors.rose.withValues(alpha: 0.35)),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Icon(Icons.error_outline, size: 17, color: EecColors.rose),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          _error!,
                          style: const TextStyle(
                            fontSize: 12.5,
                            color: EecColors.rose,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              TextFormField(
                controller: _currentController,
                obscureText: _hideCurrent,
                textInputAction: TextInputAction.next,
                decoration: InputDecoration(
                  labelText: 'Current Password',
                  prefixIcon: const Icon(Icons.lock_outline),
                  suffixIcon: IconButton(
                    tooltip: _hideCurrent ? 'Show password' : 'Hide password',
                    onPressed: () => setState(() => _hideCurrent = !_hideCurrent),
                    icon: Icon(
                      _hideCurrent
                          ? Icons.visibility_outlined
                          : Icons.visibility_off_outlined,
                    ),
                  ),
                ),
                validator: (v) =>
                    (v == null || v.isEmpty) ? 'Current password is required.' : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _newController,
                obscureText: _hideNew,
                textInputAction: TextInputAction.next,
                decoration: InputDecoration(
                  labelText: 'New Password',
                  prefixIcon: const Icon(Icons.key_outlined),
                  suffixIcon: IconButton(
                    tooltip: _hideNew ? 'Show password' : 'Hide password',
                    onPressed: () => setState(() => _hideNew = !_hideNew),
                    icon: Icon(
                      _hideNew
                          ? Icons.visibility_outlined
                          : Icons.visibility_off_outlined,
                    ),
                  ),
                ),
                validator: (v) {
                  if (v == null || v.isEmpty) return 'New password is required.';
                  if (v.length < 8) return 'Must be at least 8 characters.';
                  if (v == _currentController.text) {
                    return 'New password must be different from current password.';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _confirmController,
                obscureText: _hideConfirm,
                textInputAction: TextInputAction.done,
                onFieldSubmitted: (_) => _saving ? null : _submit(),
                decoration: InputDecoration(
                  labelText: 'Confirm New Password',
                  prefixIcon: const Icon(Icons.check_circle_outline),
                  suffixIcon: IconButton(
                    tooltip: _hideConfirm ? 'Show password' : 'Hide password',
                    onPressed: () => setState(() => _hideConfirm = !_hideConfirm),
                    icon: Icon(
                      _hideConfirm
                          ? Icons.visibility_outlined
                          : Icons.visibility_off_outlined,
                    ),
                  ),
                ),
                validator: (v) {
                  if (v == null || v.isEmpty) return 'Please confirm your new password.';
                  if (v != _newController.text) return 'Passwords do not match.';
                  return null;
                },
              ),
              const SizedBox(height: 18),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: _saving ? null : () => Navigator.pop(context),
                      child: const Text('Cancel'),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: ElevatedButton(
                      onPressed: _saving ? null : _submit,
                      child: _saving
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Colors.white,
                              ),
                            )
                          : const Text('Update Password'),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
