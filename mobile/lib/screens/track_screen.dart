import 'dart:async';

import 'package:flutter/material.dart';

import '../api.dart';
import '../app_state.dart';
import '../strings.dart';
import '../widgets.dart';

/// Track a bus: buses coming to the passenger's stop, refreshed quietly every
/// 30 seconds while the tab is open, and on pull-down.
class TrackScreen extends StatefulWidget {
  const TrackScreen({super.key});

  @override
  State<TrackScreen> createState() => _TrackScreenState();
}

class _TrackScreenState extends State<TrackScreen> with WidgetsBindingObserver {
  List<Map<String, dynamic>> _routes = [];
  ApiResult? _buses;
  bool _failed = false;
  bool _editing = false;
  Timer? _timer;
  String? _lang;

  AppState get app => AppScope.read(context);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _timer = Timer.periodic(const Duration(seconds: 30), (_) {
      if (mounted && app.tab == 1) _loadBuses();
    });
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    // First open, or the language changed: (re)load in the new language.
    final lang = AppScope.of(context).lang;
    if (_lang != lang) {
      _lang = lang;
      Future.microtask(_loadRoutes);
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && app.tab == 1) _loadBuses();
  }

  @override
  void dispose() {
    _timer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  Map<String, dynamic>? get _route {
    for (final r in _routes) {
      if (r['id'] == app.routeId) return r;
    }
    return _routes.isEmpty ? null : _routes.first;
  }

  List<Map<String, dynamic>> get _stops => ((_route?['stops'] as List?) ?? []).cast<Map<String, dynamic>>();

  Map<String, dynamic>? get _stop {
    for (final s in _stops) {
      if (s['id'] == app.fromId) return s;
    }
    return null;
  }

  Future<void> _loadRoutes() async {
    if (!mounted) return;
    final kept = app.api.saved('/routes');
    if (kept != null) _setRoutes(kept);
    try {
      _setRoutes(await app.api.get('/routes'));
    } on ApiException {
      if (_routes.isEmpty && mounted) setState(() => _failed = true);
    }
    await _loadBuses();
  }

  void _setRoutes(ApiResult result) {
    if (!mounted) return;
    setState(() {
      _routes = ((result.data['routes'] as List?) ?? []).cast<Map<String, dynamic>>();
      _failed = false;
    });
  }

  Map<String, String?> get _query => {
        'route': _route?['id']?.toString(),
        'from': _stop?['id']?.toString(),
        'type': app.type,
      };

  Future<void> _loadBuses() async {
    if (_route == null) return;
    final query = _query;
    // Show what was kept for this trip at once, then the fresh times.
    final kept = app.api.saved('/buses', query);
    if (_buses == null && kept != null && mounted) setState(() => _buses = kept);
    try {
      final fresh = await app.api.get('/buses', query);
      if (mounted && _query.toString() == query.toString()) setState(() => _buses = fresh);
    } on ApiException {
      // Keep showing what is on screen.
    }
  }

  void _change({int? route, int? from, String? type}) {
    if (route != null) {
      // Keep the stop if the other direction passes it too (it always does here).
      app.setTrip(route: route, clearTo: true);
    }
    if (from != null) app.setTrip(from: from, clearTo: true);
    if (type != null) app.setTrip(type: type);
    setState(() {
      _buses = null;
      if (from != null) _editing = false;
    });
    _loadBuses();
  }

  @override
  Widget build(BuildContext context) {
    AppScope.of(context); // rebuild when the trip or language changes
    if (_failed) return Center(child: LoadError(onRetry: _loadRoutes));
    if (_route == null) return const Center(child: CircularProgressIndicator());

    final buses = ((_buses?.data['buses'] as List?) ?? []).cast<Map<String, dynamic>>();
    final updated = DateTime.tryParse(_buses?.data['updatedAt'] as String? ?? '')?.toLocal();
    final stopName = _stop?['name'] as String?;

    return QuietRefresh(
      onRefresh: _loadBuses,
      child: ListView(
        physics: pullable,
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        children: [
          if (stopName == null || _editing) _form() else _tripBar(stopName),
          const SizedBox(height: 16),
          if (_buses?.isSaved == true) ...[SavedNotice(savedAt: _buses!.savedAt!), const SizedBox(height: 12)],
          Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
            Expanded(
              child: Text(
                stopName == null ? app.t('Pick your stop to see the next buses.') : app.t('Buses coming to :stop', {'stop': stopName}),
                style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800),
              ),
            ),
            if (updated != null)
              Text(app.t('Updated :time', {'time': clock(updated)}), style: TextStyle(fontSize: 12.5, color: Theme.of(context).hintColor)),
          ]),
          const SizedBox(height: 10),
          if (_buses == null)
            const Padding(padding: EdgeInsets.all(24), child: Center(child: CircularProgressIndicator()))
          else if (buses.isEmpty)
            Card(child: Padding(padding: const EdgeInsets.all(18), child: Text(app.t('No buses on their way yet'))))
          else
            for (var i = 0; i < buses.length; i++) ...[_BusCard(bus: buses[i], next: i == 0 && stopName != null), const SizedBox(height: 10)],
          if (_buses != null) ...[
            const SizedBox(height: 8),
            _RouteLine(stops: _stops, onRoute: ((_buses!.data['onRoute'] as List?) ?? []).cast<Map<String, dynamic>>(), hereId: _stop?['id'] as int?),
          ],
          const SizedBox(height: 12),
          Center(child: Text(app.t('Pull down to refresh'), style: TextStyle(fontSize: 12, color: Theme.of(context).hintColor))),
        ],
      ),
    );
  }

  /// Once a stop is picked, the form folds into one line so the buses come first.
  Widget _tripBar(String stopName) {
    final typeLabel = {'all': app.t('All'), 'aircon': app.t('Aircon'), 'ordinary': app.t('Ordinary')}[app.type]!;
    return Card(
      child: ListTile(
        contentPadding: const EdgeInsets.fromLTRB(16, 4, 8, 4),
        title: Text(stopName, style: const TextStyle(fontWeight: FontWeight.w800)),
        subtitle: Text('→ ${_route?['to']} · $typeLabel'),
        trailing: TextButton(onPressed: () => setState(() => _editing = true), child: Text(app.t('Choose your stop'))),
      ),
    );
  }

  Widget _form() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          SectionLabel(app.t('Direction')),
          Choice<int>(
            value: _route!['id'] as int,
            options: {for (final r in _routes) r['id'] as int: '${r['from']} → ${r['to']}'},
            onChanged: (id) => _change(route: id),
          ),
          const SizedBox(height: 16),
          SectionLabel(app.t("I'm waiting at")),
          StopPicker(
            value: _stop?['id'] as int?,
            stops: _stops,
            hint: app.t('Choose your stop'),
            onChanged: (id) => _change(from: id),
          ),
          const SizedBox(height: 16),
          SectionLabel(app.t('Bus type')),
          Choice<String>(
            value: app.type,
            options: {'all': app.t('All'), 'aircon': app.t('Aircon'), 'ordinary': app.t('Ordinary')},
            onChanged: (t) => _change(type: t),
          ),
        ]),
      ),
    );
  }
}

class _BusCard extends StatelessWidget {
  const _BusCard({required this.bus, required this.next});

  final Map<String, dynamic> bus;
  final bool next;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final scheme = Theme.of(context).colorScheme;
    final seen = bus['lastSeen'] as Map<String, dynamic>?;
    final problem = bus['problem'] as String?;

    return Card(
      color: next ? scheme.primary.withValues(alpha: 0.10) : null,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          if (next) Text(app.t('Next bus'), style: TextStyle(color: scheme.primary, fontWeight: FontWeight.w800, fontSize: 12.5)),
          Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text('Bus ${bus['number']}', style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
                const SizedBox(height: 6),
                Wrap(spacing: 8, runSpacing: 6, crossAxisAlignment: WrapCrossAlignment.center, children: [
                  StatusPill(label: bus['statusLabel'] as String? ?? '', status: bus['status'] as String? ?? '', tone: bus['tone'] as String? ?? ''),
                  Text(bus['classLabel'] as String? ?? '', style: TextStyle(color: Theme.of(context).hintColor)),
                ]),
              ]),
            ),
            if (bus['etaLabel'] != null)
              Text(bus['etaLabel'] as String, style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: scheme.primary)),
          ]),
          if (seen != null) ...[
            const SizedBox(height: 10),
            Text('${app.t('Last seen at :stop', {'stop': seen['stop'] as String})} · ${seen['ago']}',
                style: TextStyle(fontSize: 13, color: Theme.of(context).hintColor)),
          ],
          if (problem != null) ...[
            const SizedBox(height: 6),
            Text(problem, style: TextStyle(fontSize: 13, color: scheme.error, fontWeight: FontWeight.w600)),
          ],
        ]),
      ),
    );
  }
}

/// Every stop with the buses near it. Buses that already passed the
/// passenger's stop are greyed, so they are not mistaken for coming ones.
class _RouteLine extends StatelessWidget {
  const _RouteLine({required this.stops, required this.onRoute, required this.hereId});

  final List<Map<String, dynamic>> stops;
  final List<Map<String, dynamic>> onRoute;
  final int? hereId;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final scheme = Theme.of(context).colorScheme;
    final hereIndex = stops.indexWhere((s) => s['id'] == hereId);

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(app.t('Along the route'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
          const SizedBox(height: 12),
          for (var i = 0; i < stops.length; i++)
            _row(context, i, hereIndex, scheme, app),
        ]),
      ),
    );
  }

  Widget _row(BuildContext context, int i, int hereIndex, ColorScheme scheme, AppState app) {
    final here = i == hereIndex;
    final near = onRoute.where((b) {
      final p = (b['position'] as num?)?.toDouble();
      return p != null && p.floor() == i;
    }).toList();

    return IntrinsicHeight(
      child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        SizedBox(
          width: 24,
          child: Column(children: [
            Container(
              width: 14,
              height: 14,
              margin: const EdgeInsets.only(top: 3),
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: here ? scheme.primary : scheme.surface,
                border: Border.all(color: scheme.primary, width: 3),
              ),
            ),
            if (i < stops.length - 1) Expanded(child: Container(width: 3, color: scheme.primary.withValues(alpha: 0.5))),
          ]),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Padding(
            padding: const EdgeInsets.only(bottom: 14),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                Flexible(child: Text(stops[i]['name'] as String, style: TextStyle(fontWeight: here ? FontWeight.w800 : FontWeight.w500))),
                if (here) ...[
                  const SizedBox(width: 8),
                  Text(app.t('You are here'), style: TextStyle(color: scheme.primary, fontSize: 12, fontWeight: FontWeight.w700)),
                ],
              ]),
              if (near.isNotEmpty) ...[
                const SizedBox(height: 4),
                Wrap(spacing: 6, children: [
                  for (final b in near)
                    Opacity(
                      opacity: hereIndex >= 0 && ((b['position'] as num).toDouble() > hereIndex) ? 0.4 : 1,
                      child: Chip(
                        visualDensity: VisualDensity.compact,
                        avatar: const Icon(Icons.directions_bus_rounded, size: 16),
                        label: Text('${b['number']}'),
                      ),
                    ),
                ]),
              ],
            ]),
          ),
        ),
      ]),
    );
  }
}
