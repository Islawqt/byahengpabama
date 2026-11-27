import 'dart:async';

import 'package:flutter/material.dart';

import '../api.dart';
import '../app_state.dart';
import '../design.dart';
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
    final c = Bp.of(context);
    if (_failed) return Center(child: LoadError(onRetry: _loadRoutes));
    if (_route == null) return const Center(child: CircularProgressIndicator());

    final buses = ((_buses?.data['buses'] as List?) ?? []).cast<Map<String, dynamic>>();
    final updated = DateTime.tryParse(_buses?.data['updatedAt'] as String? ?? '')?.toLocal();
    final stopName = _stop?['name'] as String?;

    return QuietRefresh(
      onRefresh: _loadBuses,
      child: ListView(
        physics: pullable,
        padding: screenPadding,
        children: [
          if (stopName == null) PageHead(title: app.t('Track a bus')),
          if (stopName == null || _editing) _form() else _tripBar(stopName),
          const SizedBox(height: S.s5),
          if (_buses?.isSaved == true) ...[SavedNotice(savedAt: _buses!.savedAt!), const SizedBox(height: S.s3)],
          // "Buses coming to Valencia" and when the times were worked out.
          Wrap(
            alignment: WrapAlignment.spaceBetween,
            crossAxisAlignment: WrapCrossAlignment.end,
            spacing: S.s3,
            runSpacing: S.s1,
            children: [
              Text(
                stopName == null ? app.t('Buses on this route') : app.t('Buses coming to :stop', {'stop': stopName}),
                style: h(Fs.lg, height: 1.2, color: c.ink),
              ),
              if (updated != null)
                Row(mainAxisSize: MainAxisSize.min, children: [
                  Container(width: 8, height: 8, decoration: BoxDecoration(color: c.ok, shape: BoxShape.circle)),
                  const SizedBox(width: 6),
                  Text(app.t('Updated :time', {'time': clock(updated)}), style: h(Fs.sm, weight: FontWeight.w600, color: c.ink2)),
                ]),
            ],
          ),
          const SizedBox(height: S.s3),
          if (_buses == null)
            const Padding(padding: EdgeInsets.all(S.s5), child: Center(child: CircularProgressIndicator()))
          else if (buses.isEmpty)
            BpCard(child: Text(app.t('No buses on their way yet'), style: TextStyle(color: c.ink2)))
          else
            // One card with a row per bus; the next bus is a tinted block.
            BpCard(
              padding: EdgeInsets.zero,
              child: Column(children: [
                for (var i = 0; i < buses.length; i++) ...[
                  if (i > 0 && !(i == 1 && stopName != null)) Divider(height: 1, thickness: 1, color: c.border),
                  _BusCard(bus: buses[i], next: i == 0 && stopName != null),
                ],
              ]),
            ),
          if (_buses != null) ...[
            const SizedBox(height: S.s4),
            _RouteLine(stops: _stops, onRoute: ((_buses!.data['onRoute'] as List?) ?? []).cast<Map<String, dynamic>>(), hereId: _stop?['id'] as int?),
          ],
          const SizedBox(height: S.s3),
          Center(child: Text(app.t('Pull down to refresh'), style: TextStyle(fontSize: Fs.xs, color: c.ink2))),
        ],
      ),
    );
  }

  /// Once a stop is picked, the form folds into one line so the buses come first.
  Widget _tripBar(String stopName) {
    final c = Bp.of(context);
    final typeLabel = {'all': app.t('All'), 'aircon': app.t('Aircon'), 'ordinary': app.t('Ordinary')}[app.type]!;
    return BpCard(
      padding: const EdgeInsets.fromLTRB(S.s4, S.s3, S.s3, S.s3),
      child: Row(children: [
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('$stopName → ${_route?['to']}', style: TextStyle(fontWeight: FontWeight.w700, color: c.ink, height: 1.3)),
            Text(typeLabel, style: TextStyle(fontSize: Fs.sm, color: c.ink2, height: 1.3)),
          ]),
        ),
        const SizedBox(width: S.s3),
        OutlinedButton(
          style: OutlinedButton.styleFrom(
            minimumSize: const Size(0, 44),
            shape: const StadiumBorder(),
            side: BorderSide(color: c.border),
            foregroundColor: c.brandText,
            textStyle: const TextStyle(fontWeight: FontWeight.w700, fontSize: Fs.md),
          ),
          onPressed: () => setState(() => _editing = true),
          child: Text(app.t('Change')),
        ),
      ]),
    );
  }

  Widget _form() {
    return BpCard(
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        SectionLabel(app.t('Direction')),
        Choice<int>(
          value: _route!['id'] as int,
          options: {for (final r in _routes) r['id'] as int: '${r['from']} → ${r['to']}'},
          onChanged: (id) => _change(route: id),
        ),
        const SizedBox(height: S.s4),
        SectionLabel(app.t("I'm waiting at")),
        StopPicker(
          value: _stop?['id'] as int?,
          stops: _stops,
          hint: app.t('Choose your stop'),
          onChanged: (id) => _change(from: id),
        ),
        const SizedBox(height: S.s4),
        SectionLabel(app.t('Bus type')),
        Choice<String>(
          value: app.type,
          options: {'all': app.t('All'), 'aircon': app.t('Aircon'), 'ordinary': app.t('Ordinary')},
          onChanged: (t) => _change(type: t),
        ),
      ]),
    );
  }
}

/// A row in the bus list (the site's .bus-row): bus number and status on the
/// left, the time on the right in red. The next bus is a tinted block.
class _BusCard extends StatelessWidget {
  const _BusCard({required this.bus, required this.next});

  final Map<String, dynamic> bus;
  final bool next;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final c = Bp.of(context);
    final seen = bus['lastSeen'] as Map<String, dynamic>?;
    final problem = bus['problem'] as String?;
    final eta = bus['etaLabel'] as String?;

    final body = Padding(
      padding: EdgeInsets.fromLTRB(S.s4, next ? S.s4 : S.s3, S.s4, S.s3),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(crossAxisAlignment: CrossAxisAlignment.center, children: [
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              if (next) Text(app.t('Next bus'), style: TextStyle(color: c.brandText, fontWeight: FontWeight.w700, fontSize: Fs.xs, letterSpacing: 0.26)),
              Text(app.t('Bus :number', {'number': '${bus['number']}'}), style: h(next ? Fs.xl : Fs.lg, height: 1.15, color: c.ink)),
              const SizedBox(height: S.s1),
              Wrap(spacing: S.s2, runSpacing: S.s1, crossAxisAlignment: WrapCrossAlignment.center, children: [
                StatusPill(label: bus['statusLabel'] as String? ?? '', status: bus['status'] as String? ?? '', tone: bus['tone'] as String? ?? ''),
                Text(bus['classLabel'] as String? ?? '', style: TextStyle(color: c.ink2, fontSize: Fs.sm)),
              ]),
            ]),
          ),
          if (eta != null) ...[
            const SizedBox(width: S.s3),
            ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 176),
              child: Text(eta,
                  textAlign: TextAlign.right,
                  style: h(next ? Fs.x2l : Fs.xl, weight: FontWeight.w800, height: 1.1, color: c.brandText)),
            ),
          ],
        ]),
        if (seen != null) ...[
          const SizedBox(height: S.s2),
          Text('${app.t('Last seen at :stop', {'stop': seen['stop'] as String})} · ${seen['ago']}',
              style: TextStyle(fontSize: Fs.sm, color: c.ink2)),
        ],
        if (problem != null) ...[
          const SizedBox(height: S.s1),
          Text(problem, style: TextStyle(fontSize: Fs.sm, color: c.danger, fontWeight: FontWeight.w600)),
        ],
      ]),
    );

    if (!next) return body;
    return Container(
      margin: const EdgeInsets.all(S.s2),
      decoration: BoxDecoration(color: c.nextTint, borderRadius: BorderRadius.circular(14)),
      child: body,
    );
  }
}

/// Every stop with the buses near it, drawn like a metro line in Pabama red
/// (the site's route line). Buses that already passed the passenger's stop
/// are greyed, so they are not mistaken for coming ones.
class _RouteLine extends StatelessWidget {
  const _RouteLine({required this.stops, required this.onRoute, required this.hereId});

  final List<Map<String, dynamic>> stops;
  final List<Map<String, dynamic>> onRoute;
  final int? hereId;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final hereIndex = stops.indexWhere((s) => s['id'] == hereId);

    return BpCard(
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        CardTitle(app.t('Along the route')),
        for (var i = 0; i < stops.length; i++) _row(context, i, hereIndex, app),
      ]),
    );
  }

  Widget _row(BuildContext context, int i, int hereIndex, AppState app) {
    final c = Bp.of(context);
    final here = i == hereIndex;
    final end = i == 0 || i == stops.length - 1;
    final near = onRoute.where((b) {
      final p = (b['position'] as num?)?.toDouble();
      return p != null && p.floor() == i;
    }).toList();

    return IntrinsicHeight(
      child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        SizedBox(
          width: 24,
          child: Stack(alignment: Alignment.topCenter, children: [
            // The line: one thick red stroke through every stop.
            Positioned(
              top: i == 0 ? 10 : 0,
              bottom: i == stops.length - 1 ? null : 0,
              height: i == stops.length - 1 ? 10 : null,
              child: Container(width: 6, color: c.brand),
            ),
            Container(
              width: here ? 18 : (end ? 16 : 14),
              height: here ? 18 : (end ? 16 : 14),
              margin: EdgeInsets.only(top: here ? 1 : (end ? 2 : 3)),
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: here ? c.brand : c.surface,
                border: Border.all(color: here ? c.surface : c.ink, width: end ? 3 : 2.5),
                boxShadow: here ? [BoxShadow(color: c.brand, spreadRadius: 2)] : null,
              ),
            ),
          ]),
        ),
        const SizedBox(width: S.s3),
        Expanded(
          child: Padding(
            padding: const EdgeInsets.only(bottom: S.s4),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                Flexible(
                  child: Text(stops[i]['name'] as String,
                      style: TextStyle(fontWeight: here || end ? FontWeight.w700 : FontWeight.w500, color: c.ink, height: 1.35)),
                ),
                if (here) ...[
                  const SizedBox(width: S.s2),
                  BpBadge(label: app.t('You are here'), tone: 'brand'),
                ],
              ]),
              if (near.isNotEmpty) ...[
                const SizedBox(height: 6),
                Wrap(spacing: 6, runSpacing: 6, children: [
                  for (final b in near)
                    Opacity(
                      opacity: hereIndex >= 0 && ((b['position'] as num).toDouble() > hereIndex) ? 0.4 : 1,
                      child: _BusTag(number: '${b['number']}'),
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

/// The small red bus tag from the site's route map.
class _BusTag extends StatelessWidget {
  const _BusTag({required this.number});

  final String number;

  @override
  Widget build(BuildContext context) {
    final c = Bp.of(context);
    return Container(
      padding: const EdgeInsets.fromLTRB(6, 3, 9, 3),
      decoration: BoxDecoration(color: c.brand, borderRadius: BorderRadius.circular(S.rPill)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        BpIcon('bus', size: 13, color: c.brandInk),
        const SizedBox(width: 3),
        Text(number, style: h(Fs.xs, color: c.brandInk, height: 1.2)),
      ]),
    );
  }
}
