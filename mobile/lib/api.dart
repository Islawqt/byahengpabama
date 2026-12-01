import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

/// The demo site while testing. Build for the live site with:
/// flutter build apk --dart-define=API_BASE=https://byahengpabama.site/api/v1
const String apiBase = String.fromEnvironment(
  'API_BASE',
  defaultValue: 'https://demo.byahengpabama.site/api/v1',
);

/// The website itself (for the road line the map draws): the API base without /api/v1.
final String siteBase = apiBase.replaceFirst(RegExp(r'/api/v1/?$'), '');

class ApiResult {
  const ApiResult(this.data, {this.savedAt});

  final Map<String, dynamic> data;

  /// Set when there was no connection and this is the copy kept on the phone.
  final DateTime? savedAt;

  bool get isSaved => savedAt != null;
}

class ApiException implements Exception {
  ApiException(this.message, {this.status});

  final String message;
  final int? status;

  @override
  String toString() => message;
}

/// Talks to the Laravel API (docs/mobile-api.md). Every answer is kept on the
/// phone, so screens open with the last data at once and still work offline.
class Api {
  Api(this._prefs, {http.Client? client}) : _client = client ?? http.Client();

  final SharedPreferences _prefs;
  final http.Client _client;
  String lang = 'en';

  Uri _uri(String path, Map<String, String?> query) {
    final q = <String, String>{'lang': lang};
    query.forEach((k, v) {
      if (v != null && v.isNotEmpty) q[k] = v;
    });
    return Uri.parse('$apiBase$path').replace(queryParameters: q);
  }

  String _key(Uri uri) => 'cache:${uri.path}?${uri.query}';

  /// The copy kept from the last successful answer, if any.
  ApiResult? saved(String path, [Map<String, String?> query = const {}]) {
    final raw = _prefs.getString(_key(_uri(path, query)));
    if (raw == null) return null;
    try {
      final kept = jsonDecode(raw) as Map<String, dynamic>;
      return ApiResult(
        kept['data'] as Map<String, dynamic>,
        savedAt: DateTime.tryParse(kept['at'] as String? ?? ''),
      );
    } catch (_) {
      return null;
    }
  }

  /// Fresh data; with no connection (or a server error), the saved copy.
  Future<ApiResult> get(String path, [Map<String, String?> query = const {}]) async {
    final uri = _uri(path, query);
    http.Response res;
    try {
      res = await _client
          .get(uri, headers: {'Accept': 'application/json'})
          .timeout(const Duration(seconds: 12));
    } on SocketException {
      return _savedOr(path, query);
    } on TimeoutException {
      return _savedOr(path, query);
    } on http.ClientException {
      return _savedOr(path, query);
    }

    if (res.statusCode >= 500) return _savedOr(path, query);
    final body = jsonDecode(utf8.decode(res.bodyBytes));
    if (res.statusCode != 200 || body is! Map<String, dynamic>) {
      final message = body is Map<String, dynamic> ? body['message'] as String? : null;
      throw ApiException(message ?? 'Error ${res.statusCode}', status: res.statusCode);
    }

    await _prefs.setString(
      _key(uri),
      jsonEncode({'at': DateTime.now().toIso8601String(), 'data': body}),
    );
    return ApiResult(body);
  }

  /// The road a route follows (a list of [lat, lng]), from the website.
  /// Kept on the phone like everything else; empty when it can't be had.
  Future<List<List<double>>> road(int route) async {
    final key = 'road:$route';
    List<List<double>> parse(String raw) => ((jsonDecode(raw) as Map<String, dynamic>)['points'] as List? ?? [])
        .map((p) => (p as List).map((v) => (v as num).toDouble()).toList())
        .toList();
    try {
      final res = await _client.get(Uri.parse('$siteBase/passenger/road/$route'), headers: {'Accept': 'application/json'}).timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        final raw = utf8.decode(res.bodyBytes);
        await _prefs.setString(key, raw);
        return parse(raw);
      }
    } catch (_) {
      // Offline: the copy kept on the phone, below.
    }
    final kept = _prefs.getString(key);
    return kept == null ? [] : parse(kept);
  }

  /// Sends a form (a complaint) and returns the answer. Throws ApiException.
  Future<Map<String, dynamic>> post(String path, Map<String, String?> body) async {
    http.Response res;
    try {
      res = await _client
          .post(_uri(path, const {}), headers: {'Accept': 'application/json', 'Content-Type': 'application/json'}, body: jsonEncode(body))
          .timeout(const Duration(seconds: 15));
    } on Exception {
      throw ApiException('offline');
    }
    final decoded = res.body.isEmpty ? null : jsonDecode(utf8.decode(res.bodyBytes));
    if (res.statusCode >= 300 || decoded is! Map<String, dynamic>) {
      throw ApiException('Error ${res.statusCode}', status: res.statusCode);
    }
    return decoded;
  }

  /// JSON from the website itself (Ally's words and facts), kept on the phone
  /// for when there is no signal. Null when it can't be had at all.
  Future<Map<String, dynamic>?> site(String path) async {
    final key = 'site:$path';
    try {
      final res = await _client.get(Uri.parse('$siteBase$path'), headers: {'Accept': 'application/json'}).timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        final raw = utf8.decode(res.bodyBytes);
        await _prefs.setString(key, raw);
        return jsonDecode(raw) as Map<String, dynamic>;
      }
    } catch (_) {
      // Offline: the kept copy, below.
    }
    final kept = _prefs.getString(key);
    return kept == null ? null : jsonDecode(kept) as Map<String, dynamic>;
  }

  ApiResult _savedOr(String path, Map<String, String?> query) {
    final kept = saved(path, query);
    if (kept != null) return kept;
    throw ApiException('offline');
  }
}
