import 'package:flutter/foundation.dart' show TargetPlatform, defaultTargetPlatform, kIsWeb;

class ApiConfig {
  static const String envBaseUrl = String.fromEnvironment('API_BASE_URL');
  static const String localLanBaseUrl = 'http://192.168.8.220:8000/api';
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
      return localLanBaseUrl;
    }
    return localhostBaseUrl;
  }

  static String normalizeBaseUrl(String raw) {
    var url = raw.trim();
    if (url.isEmpty) {
      return defaultBaseUrl;
    }
    if (!url.startsWith('http://') && !url.startsWith('https://')) {
      url = 'http://$url';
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
