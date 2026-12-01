import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';
import 'strings.dart';

/// The passenger's choices, kept on the phone: language and the trip
/// they last looked at (so Track a bus opens straight to their stop).
class AppState extends ChangeNotifier {
  AppState(this._prefs, {http.Client? client}) : api = Api(_prefs, client: client) {
    lang = _prefs.getString('lang') ?? 'en';
    api.lang = lang;
    // Like the website: each time the app opens it follows the phone's light
    // or dark mode; the header switch changes it until the app is closed.
    theme = ThemeMode.system;
    routeId = _prefs.getInt('route');
    fromId = _prefs.getInt('from');
    toId = _prefs.getInt('to');
    type = _prefs.getString('type') ?? 'all';
  }

  final SharedPreferences _prefs;
  final Api api;

  late String lang;
  late ThemeMode theme;
  int? routeId;
  int? fromId;
  int? toId;
  late String type;

  /// Which tab is open (0 Home, 1 Track a bus, 2 Fares, 3 News).
  int tab = 0;

  String t(String key, [Map<String, String> fill = const {}]) => tr(lang, key, fill);

  void openTab(int index) {
    tab = index;
    notifyListeners();
  }

  void setLang(String value) {
    lang = value;
    api.lang = value;
    _prefs.setString('lang', value);
    notifyListeners();
  }

  /// Dark now: chosen with the switch, or the phone is in dark mode.
  bool isDark(BuildContext context) =>
      theme == ThemeMode.dark || (theme == ThemeMode.system && MediaQuery.platformBrightnessOf(context) == Brightness.dark);

  void setTheme(ThemeMode value) {
    theme = value;
    notifyListeners();
  }

  void setTrip({int? route, int? from, int? to, String? type, bool clearFrom = false, bool clearTo = false}) {
    if (route != null) routeId = route;
    if (from != null || clearFrom) fromId = clearFrom ? null : from;
    if (to != null || clearTo) toId = clearTo ? null : to;
    if (type != null) this.type = type;
    _save('route', routeId);
    _save('from', fromId);
    _save('to', toId);
    _prefs.setString('type', this.type);
    notifyListeners();
  }

  void _save(String key, int? value) => value == null ? _prefs.remove(key) : _prefs.setInt(key, value);
}

/// Gives every screen the AppState without extra packages.
class AppScope extends InheritedNotifier<AppState> {
  const AppScope({super.key, required AppState state, required super.child}) : super(notifier: state);

  /// In build methods: rebuilds the widget when a setting changes.
  static AppState of(BuildContext context) =>
      context.dependOnInheritedWidgetOfExactType<AppScope>()!.notifier!;

  /// In callbacks, timers and async code: reads without listening.
  static AppState read(BuildContext context) =>
      context.getInheritedWidgetOfExactType<AppScope>()!.notifier!;
}
