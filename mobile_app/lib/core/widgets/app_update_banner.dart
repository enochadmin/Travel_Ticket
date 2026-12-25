import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../models/admin_models.dart';
import '../../services/auth_session.dart';
import '../constants/api_config.dart';
import '../theme/app_theme.dart';

Future<void> launchUpdateDownload(BuildContext context, AppUpdateInfo info) async {
  final uri = Uri.tryParse(info.downloadUrl);
  if (uri == null) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Invalid download URL.'),
          backgroundColor: EecColors.rose,
        ),
      );
    }
    return;
  }

  final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
  if (!launched && context.mounted) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('Could not open download link: ${info.downloadUrl}'),
        backgroundColor: EecColors.rose,
      ),
    );
  }
}

Future<void> showAppUpdateDialog(
  BuildContext context,
  AuthSession session,
  AppUpdateInfo info,
) async {
  final action = await showDialog<bool>(
    context: context,
    barrierDismissible: !info.forceUpdate,
    builder: (ctx) => AlertDialog(
      title: const Row(
        children: [
          Icon(Icons.system_update_alt_rounded, color: EecColors.cyanPrimary),
          SizedBox(width: 10),
          Expanded(child: Text('New Update Available')),
        ],
      ),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'A newer version of EEC TravelPass is available on the server.',
            style: Theme.of(ctx).textTheme.bodyMedium,
          ),
          const SizedBox(height: 12),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: EecColors.cyanPrimary.withValues(alpha: 0.10),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: EecColors.cyanPrimary.withValues(alpha: 0.3)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Installed: v${ApiConfig.appVersion} (Build ${ApiConfig.appBuildNumber})',
                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w500),
                ),
                const SizedBox(height: 4),
                Text(
                  'Latest: v${info.version} (Build ${info.build})',
                  style: const TextStyle(
                    fontSize: 13.5,
                    fontWeight: FontWeight.w800,
                    color: EecColors.deepTeal,
                  ),
                ),
              ],
            ),
          ),
          if (info.releaseNotes != null && info.releaseNotes!.trim().isNotEmpty) ...[
            const SizedBox(height: 12),
            const Text(
              'What is new:',
              style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 4),
            Text(info.releaseNotes!.trim(), style: const TextStyle(fontSize: 13)),
          ],
        ],
      ),
      actions: [
        if (!info.forceUpdate)
          TextButton(
            onPressed: () {
              session.dismissUpdatePrompt();
              Navigator.pop(ctx, false);
            },
            child: const Text('Later'),
          ),
        ElevatedButton.icon(
          onPressed: () => Navigator.pop(ctx, true),
          icon: const Icon(Icons.download_rounded, size: 18),
          label: const Text('Download Update'),
        ),
      ],
    ),
  );

  if (action == true && context.mounted) {
    await launchUpdateDownload(context, info);
  }
}

class AppUpdateBanner extends StatelessWidget {
  final AuthSession session;
  final AppUpdateInfo info;

  const AppUpdateBanner({
    super.key,
    required this.session,
    required this.info,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0A3342) : const Color(0xFFE0F7FA),
        border: Border(
          bottom: BorderSide(
            color: isDark ? EecColors.cyanDark : const Color(0xFF80DEEA),
          ),
        ),
      ),
      child: Row(
        children: [
          const Icon(Icons.system_update_rounded, size: 18, color: EecColors.cyanDark),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  'New update available: v${info.version} (Build ${info.build})',
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: isDark ? Colors.white : EecColors.deepTealDark,
                  ),
                ),
                if (info.releaseNotes != null && info.releaseNotes!.trim().isNotEmpty)
                  Text(
                    info.releaseNotes!.trim(),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 11.5,
                      color: isDark ? const Color(0xFFA5F3FC) : EecColors.deepTeal,
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          FilledButton.tonal(
            style: FilledButton.styleFrom(
              backgroundColor: EecColors.deepTeal,
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              minimumSize: Size.zero,
              tapTargetSize: MaterialTapTargetSize.shrinkWrap,
            ),
            onPressed: () => launchUpdateDownload(context, info),
            child: const Text('Update', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
          ),
          if (!info.forceUpdate) ...[
            const SizedBox(width: 4),
            IconButton(
              tooltip: 'Dismiss',
              visualDensity: VisualDensity.compact,
              onPressed: session.dismissUpdatePrompt,
              icon: const Icon(Icons.close, size: 18),
            ),
          ],
        ],
      ),
    );
  }
}
