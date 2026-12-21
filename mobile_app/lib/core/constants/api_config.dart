import 'package:flutter/foundation.dart' show TargetPlatform, defaultTargetPlatform, kIsWeb;

class ApiConfig {
  static const String appVersion = String.fromEnvironment('APP_VERSION', defaultValue: '1.0.0');
  static const int appBuildNumber = int.fromEnvironment('APP_BUILD_NUMBER', defaultValue: 3);
  static const int defaultInactivitySeconds = int.fromEnvironment(
    'INACTIVITY_TIMEOUT_SECONDS',
    defaultValue: 120,
  );
  static const String envBaseUrl = String.fromEnvironment('API_BASE_URL');
  static const String productionBaseUrl = 'https://travelticketing.eecproducts.com/api';
  static const String androidEmulatorBaseUrl = 'http://10.0.2.2:8000/api';
  static const String localhostBaseUrl = 'http://127.0.0.1:8000/api';

  static String get defaultBaseUrl {
    if (envBaseUrl.isNotEmpty) {
      return normalizeBaseUrl(envBaseUrl);
    }
    if (kIsWeb) {
      final host = Uri.base.host;
      if ((host == 'localhost' || host == '127.0.0.1') &&
          Uri.base.port != 80 &&
          Uri.base.port != 443 &&
          Uri.base.port != 8000) {
        return 'http://$host:8000/api';
      }
      return '${Uri.base.origin}/api';
    }
    if (defaultTargetPlatform == TargetPlatform.android ||
        defaultTargetPlatform == TargetPlatform.iOS) {
      return productionBaseUrl;
    }
    return localhostBaseUrl;
  }

  static String normalizeBaseUrl(String raw) {
    var url = raw.trim();
    if (url.isEmpty) {
      return defaultBaseUrl;
    }
    if (!url.startsWith('http://') && !url.startsWith('https://')) {
      url = 'https://$url';
    }
    while (url.endsWith('/')) {
      url = url.substring(0, url.length - 1);
    }
    if (!url.endsWith('/api')) {
      url = '$url/api';
    }
    return url;
  }
}
