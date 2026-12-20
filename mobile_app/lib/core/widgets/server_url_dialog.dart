import 'package:flutter/material.dart';

import '../../services/auth_session.dart';
import '../constants/api_config.dart';

Future<void> showServerUrlDialog(BuildContext context, AuthSession session) async {
  final controller = TextEditingController(text: session.baseUrl);
  final updated = await showDialog<String>(
    context: context,
    builder: (context) => AlertDialog(
      title: const Text('Server Connection'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Choose a preset or enter your Laravel TravelPass API URL.',
            style: TextStyle(fontSize: 12.5),
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              ActionChip(
                label: const Text('Same Wi-Fi LAN'),
                onPressed: () => controller.text = ApiConfig.localLanBaseUrl,
              ),
              ActionChip(
                label: const Text('Emulator'),
                onPressed: () => controller.text = ApiConfig.androidEmulatorBaseUrl,
              ),
              ActionChip(
                label: const Text('Localhost'),
                onPressed: () => controller.text = ApiConfig.localhostBaseUrl,
              ),
            ],
          ),
          const SizedBox(height: 12),
          TextField(
            controller: controller,
            keyboardType: TextInputType.url,
            decoration: const InputDecoration(
              labelText: 'API Base URL',
              hintText: ApiConfig.localLanBaseUrl,
            ),
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Cancel'),
        ),
        ElevatedButton(
          onPressed: () => Navigator.pop(context, controller.text),
          child: const Text('Save'),
        ),
      ],
    ),
  );
  controller.dispose();

  if (updated != null && updated.trim().isNotEmpty) {
    await session.setBaseUrl(updated);
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Server URL set to ${session.baseUrl}')),
      );
    }
  }
}
