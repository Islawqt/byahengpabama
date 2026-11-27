import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';

import 'api.dart';
import 'app_state.dart';
import 'design.dart';

/// The route map from the website (Home and Track a bus): a still map with
/// the thick red road line, a dot per stop and a red tag per bus. It doesn't
/// move by hand; tapping a stop or a bus zooms in, "Full route" zooms out.
/// Home shows every bus on the road; Track a bus, once a stop is picked,
/// shows only the next bus to it and the stop as "you are here".
/// With no connection (or when the map pictures don't load) the plain line
/// diagram shows instead, as on the site.
class RouteMapCard extends StatefulWidget {
  const RouteMapCard({
    super.key,
    required this.title,
    required this.routeId,
    required this.stops,
    required this.onRoute,
    required this.offline,
    required this.fallback,
    this.hereId,
    this.next,
  });

  final String title;
  final int routeId;
  final List<Map<String, dynamic>> stops;

  /// Every bus on the route (the API's `onRoute`).
  final List<Map<String, dynamic>> onRoute;

  /// True when the screen shows saved data: the map pictures need a connection.
  final bool offline;

  /// The line diagram, shown instead of the map when it can't be used.
  final Widget fallback;

  /// The passenger's stop (Track a bus): only the next bus is drawn.
  final int? hereId;

  /// The next bus to that stop, from the bus list (its id, etaLabel, ...).
  final Map<String, dynamic>? next;

  @override
  State<RouteMapCard> createState() => _RouteMapCardState();
}

class _RouteMapCardState extends State<RouteMapCard> {
  final _map = MapController();
  List<LatLng>? _road;
  String? _key;
  bool _keyKnown = false;
  int _tileErrors = 0;
  bool _failed = false;
  int? _selected; // stop index
  bool _ready = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  @override
  void didUpdateWidget(RouteMapCard old) {
    super.didUpdateWidget(old);
    if (old.routeId != widget.routeId) {
      _road = null;
      _selected = null;
      _load();
    } else if (old.hereId != widget.hereId) {
      _selected = null;
      _fitAll();
    }
  }

  Future<void> _load() async {
    if (!mounted) return;
    final api = AppScope.read(context).api;
    final path = '/routes/${widget.routeId}/road';
    final keptRoad = api.saved(path);
    final keptApp = api.saved('/app');
    setState(() {
      if (keptRoad != null) _road = _points(keptRoad.data['points']);
      if (keptApp != null) {
        _key = keptApp.data['mapKey'] as String?;
        _keyKnown = true;
      }
    });
    try {
      final road = await api.get(path);
      if (mounted) setState(() => _road = _points(road.data['points']));
    } on ApiException {
      // The stops joined by straight lines will do.
    }
    if (!_keyKnown) {
      try {
        final info = await api.get('/app');
        if (mounted) {
          setState(() {
            _key = info.data['mapKey'] as String?;
            _keyKnown = true;
          });
        }
      } on ApiException {
        if (mounted) setState(() => _keyKnown = true);
      }
    }
  }

  static List<LatLng> _points(Object? raw) => [
        for (final p in (raw as List?) ?? const [])
          if (p is List && p.length >= 2) LatLng((p[0] as num).toDouble(), (p[1] as num).toDouble()),
      ];

  List<LatLng> get _stopPoints => [
        for (final s in widget.stops)
          if (s['lat'] != null && s['lng'] != null) LatLng((s['lat'] as num).toDouble(), (s['lng'] as num).toDouble()),
      ];

  void _fitAll() {
    final pts = _stopPoints;
    if (!_ready || pts.length < 2) return;
    _map.fitCamera(CameraFit.bounds(bounds: LatLngBounds.fromPoints(pts), padding: const EdgeInsets.all(32)));
  }

  void _select(int index) {
    final pts = _stopPoints;
    if (index < 0 || index >= pts.length) return;
    setState(() => _selected = index);
    if (_ready) _map.move(pts[index], 12);
  }

  void _clear() {
    setState(() => _selected = null);
    _fitAll();
  }

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final c = Bp.of(context);
    final stops = _stopPoints;
    final usable = !widget.offline && !_failed && _keyKnown && stops.length == widget.stops.length && stops.length >= 2;
    if (!usable) return widget.fallback;

    final geo = _RoadGeo((_road?.length ?? 0) >= 2 ? _road! : stops, stops);
    final hereIndex = widget.stops.indexWhere((s) => s['id'] == widget.hereId);
    final nextId = widget.next?['id'];
    final drawn = [
      for (final b in widget.onRoute)
        if (b['position'] != null && (widget.hereId == null || b['id'] == nextId)) b,
    ];
    final credit = _key == null ? '© OpenStreetMap contributors' : '© OpenStreetMap contributors © CARTO';

    return BpCard(
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        CardTitle(widget.title,
            trailing: _selected == null
                ? null
                : TextButton(onPressed: _clear, child: Text(app.t('Full route')))),
        ClipRRect(
          borderRadius: BorderRadius.circular(S.rMd),
          child: SizedBox(
            height: 280,
            child: Stack(children: [
              FlutterMap(
                mapController: _map,
                options: MapOptions(
                  initialCameraFit: CameraFit.bounds(bounds: LatLngBounds.fromPoints(stops), padding: const EdgeInsets.all(32)),
                  interactionOptions: const InteractionOptions(flags: InteractiveFlag.none),
                  backgroundColor: c.surface2,
                  onMapReady: () => _ready = true,
                ),
                children: [
                  _tiles(_key == null ? 'https://tile.openstreetmap.org/{z}/{x}/{y}.png' : _carto('voyager_nolabels')),
                  PolylineLayer(polylines: [
                    Polyline(points: geo.points, strokeWidth: 6, color: c.brand, borderStrokeWidth: 2, borderColor: Colors.white),
                  ]),
                  if (_key != null) _tiles(_carto('voyager_only_labels')),
                  MarkerLayer(markers: [
                    for (var i = 0; i < stops.length; i++)
                      Marker(
                        point: stops[i],
                        width: 30,
                        height: 30,
                        child: GestureDetector(
                          onTap: () => _select(i),
                          child: Center(child: _StopDot(here: i == hereIndex, picked: i == _selected)),
                        ),
                      ),
                    for (final b in drawn)
                      Marker(
                        point: geo.pointAt((b['position'] as num).toDouble()),
                        width: 64,
                        height: 26,
                        child: GestureDetector(
                          onTap: () => _select((b['position'] as num).floor()),
                          child: Center(child: Opacity(
                            opacity: hereIndex >= 0 && (b['position'] as num) > hereIndex ? 0.45 : 1,
                            child: BusTag(number: '${b['number']}'),
                          )),
                        ),
                      ),
                  ]),
                ],
              ),
              Positioned(
                right: 0,
                bottom: 0,
                child: Container(
                  color: Colors.white.withValues(alpha: 0.8),
                  padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                  child: Text(credit, style: const TextStyle(fontSize: 9.5, color: Color(0xFF333333))),
                ),
              ),
            ]),
          ),
        ),
        const SizedBox(height: S.s3),
        _info(app, c, hereIndex, drawn),
        const SizedBox(height: S.s2),
        Text(app.t('Bus positions between checkpoints are estimates.'), style: TextStyle(fontSize: Fs.xs, color: c.ink2)),
      ]),
    );
  }

  TileLayer _tiles(String url) => TileLayer(
        urlTemplate: url,
        userAgentPackageName: 'site.byahengpabama.app',
        maxNativeZoom: 18,
        errorTileCallback: (tile, error, stack) {
          // A few missing pictures are fine; none at all means no map today.
          if (++_tileErrors >= 8 && mounted) setState(() => _failed = true);
        },
      );

  String _carto(String style) =>
      'https://basemaps.cartocdn.com/rastertiles/$style/{z}/{x}/{y}.png?key=${Uri.encodeQueryComponent(_key!)}';

  /// Below the map: the tapped stop and its buses, the next bus (Track a
  /// bus), or a hint.
  Widget _info(AppState app, Bp c, int hereIndex, List<Map<String, dynamic>> drawn) {
    final muted = TextStyle(color: c.ink2, fontSize: Fs.sm);
    if (_selected != null) {
      final stop = widget.stops[_selected!];
      final here = widget.onRoute.where((b) => (b['position'] as num?)?.floor() == _selected).toList();
      return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Flexible(child: Text(stop['name'] as String, style: h(Fs.lg, color: c.ink))),
          if (_selected == hereIndex) ...[const SizedBox(width: S.s2), BpBadge(label: app.t('Your stop'), tone: 'brand')],
        ]),
        if (widget.hereId == null) ...[
          const SizedBox(height: S.s1),
          if (here.isEmpty)
            Text(app.t('No bus reported here yet.'), style: muted)
          else
            for (final b in here)
              Padding(
                padding: const EdgeInsets.only(top: S.s1),
                child: Text.rich(TextSpan(children: [
                  TextSpan(text: 'Bus ${b['number']}  ', style: TextStyle(fontWeight: FontWeight.w700, color: c.ink)),
                  TextSpan(text: [b['classLabel'], (b['lastSeen'] as Map?)?['ago']].whereType<String>().join(' · '), style: muted),
                ])),
              ),
        ],
      ]);
    }
    if (widget.hereId != null) {
      final b = widget.next;
      if (b == null) return Text(app.t('No bus is coming to your stop yet.'), style: muted);
      final seen = b['lastSeen'] as Map<String, dynamic>?;
      return Row(children: [
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(app.t('Next bus: :bus', {'bus': 'Bus ${b['number']}'}), style: h(Fs.md, color: c.ink)),
            if (seen != null)
              Text('${b['classLabel']} · ${app.t('Last seen at :stop, :ago', {'stop': seen['stop'] as String, 'ago': seen['ago'] as String})}',
                  style: muted),
          ]),
        ),
        if (b['etaLabel'] != null) Text(b['etaLabel'] as String, style: h(Fs.xl, weight: FontWeight.w800, color: c.brandText)),
      ]);
    }
    return Text(app.t('Tap a bus or a stop for details.'), style: muted);
  }
}

/// A stop on the map: a small white dot ringed in ink; your stop is red.
class _StopDot extends StatelessWidget {
  const _StopDot({required this.here, required this.picked});

  final bool here;
  final bool picked;

  @override
  Widget build(BuildContext context) {
    final c = Bp.of(context);
    final size = here || picked ? 18.0 : 13.0;
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: here ? const Color(0xFF1A73E8) : Colors.white,
        border: Border.all(color: here ? Colors.white : const Color(0xFF111111), width: here ? 3 : 2.5),
        boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.25), blurRadius: 3)],
      ),
    );
  }
}

/// Where things sit on the road: each stop's nearest point on the line, and
/// a bus's spot between two stops (2.4 = 40% of the way from the 3rd to the
/// 4th), measured along the road as on the website.
class _RoadGeo {
  _RoadGeo(this.points, List<LatLng> stops) {
    cum.add(0);
    for (var i = 1; i < points.length; i++) {
      final a = points[i - 1], b = points[i];
      final dx = (b.longitude - a.longitude) * _cos(b.latitude);
      final dy = b.latitude - a.latitude;
      cum.add(cum[i - 1] + _hypot(dx, dy));
    }
    var from = 0;
    for (final s in stops) {
      var best = from;
      var bestD = double.infinity;
      for (var i = from; i < points.length; i++) {
        final dy = points[i].latitude - s.latitude, dx = points[i].longitude - s.longitude;
        final d = dy * dy + dx * dx;
        if (d < bestD) {
          bestD = d;
          best = i;
        }
      }
      from = best;
      at.add(best);
    }
  }

  final List<LatLng> points;
  final List<double> cum = [];
  final List<int> at = [];

  static double _cos(double deg) => math.cos(deg * math.pi / 180);
  static double _hypot(double a, double b) => math.sqrt(a * a + b * b);

  LatLng pointAt(double progress) {
    final last = at.length - 1;
    final i = math.max(0, math.min(last, progress.floor()));
    final f = progress - i;
    if (i >= last || f <= 0) return points[at[i]];
    final start = cum[at[i]], end = cum[at[i + 1]];
    final target = start + f * (end - start);
    var k = at[i];
    while (k < at[i + 1] && cum[k + 1] < target) {
      k++;
    }
    final k2 = math.min(k + 1, points.length - 1);
    final a = points[k], b = points[k2];
    final span = cum[k2] - cum[k];
    final t = span == 0 ? 0.0 : ((target - cum[k]) / span).clamp(0.0, 1.0);
    return LatLng(a.latitude + (b.latitude - a.latitude) * t, a.longitude + (b.longitude - a.longitude) * t);
  }
}

/// Every stop with the buses near it, drawn like a metro line in Pabama red
/// (the site's route line). Buses that already passed the passenger's stop
/// are greyed, so they are not mistaken for coming ones.
class RouteLineDiagram extends StatelessWidget {
  const RouteLineDiagram({super.key, required this.stops, required this.onRoute, required this.hereId});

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
                      child: BusTag(number: '${b['number']}'),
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
class BusTag extends StatelessWidget {
  const BusTag({super.key, required this.number});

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
