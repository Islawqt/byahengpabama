import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart' show LatLng;

import 'api.dart';
import 'app_state.dart';
import 'design.dart';

/// "Along the route" as on the website: a Google-style map (CARTO) with the
/// road in thick Pabama red, a dot for each stop and a red tag for each bus.
/// - The map stays still (no dragging or pinching); tapping a stop or a bus
///   glides in, and "Full route" glides back out.
/// - The red line draws itself when the map first comes on screen, when the
///   direction changes and when a stop is picked; then the map glides in to
///   your stop and the next bus (shown as a pin with its time).
/// - Buses that already passed your stop are greyed, so they are not taken
///   for coming ones.
/// - Town names are drawn above the red line, so it never hides them.
class RouteMap extends StatefulWidget {
  const RouteMap({
    super.key,
    required this.routeId,
    required this.stops,
    required this.onRoute,
    required this.coming,
    required this.hereId,
    required this.onPickStop,
  });

  final int routeId;
  final List<Map<String, dynamic>> stops;
  final List<Map<String, dynamic>> onRoute;
  final List<Map<String, dynamic>> coming;
  final int? hereId;
  final ValueChanged<int> onPickStop;

  @override
  State<RouteMap> createState() => _RouteMapState();
}

class _RouteMapState extends State<RouteMap> with TickerProviderStateMixin {
  final _map = MapController();
  bool _mapReady = false;
  String? _key; // the map key for the pictures (null: OpenStreetMap)

  // The road, and where each stop sits on it.
  List<LatLng> _road = [];
  List<double> _cum = [];
  List<int> _at = [];
  int? _roadFor;

  // The line drawing itself: 0 = nothing, 1 = the whole route.
  late final AnimationController _draw = AnimationController(vsync: this, duration: const Duration(milliseconds: 1500), value: 1)
    ..addListener(() => setState(() {}));
  late final Animation<double> _drawn = CurvedAnimation(parent: _draw, curve: Curves.easeInOutCubic);
  String? _drawnFor; // route|stop the line was last drawn for
  bool _waitingToDraw = false;
  bool _checking = false;

  // Gliding the camera.
  AnimationController? _fly;

  int? _selected; // a stop tapped on the map
  bool _zoomed = false;

  AppState get app => AppScope.read(context);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _loadKey());
  }

  @override
  void didUpdateWidget(RouteMap old) {
    super.didUpdateWidget(old);
    if (old.routeId != widget.routeId) _selected = null;
    if (old.hereId != widget.hereId) _selected = null;
    // After this frame: _prepare changes the drawing, which can't happen mid-build.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) _prepare();
    });
  }

  @override
  void dispose() {
    _draw.dispose();
    _fly?.dispose();
    super.dispose();
  }

  Future<void> _loadKey() async {
    final kept = app.api.saved('/app');
    if (kept != null && mounted) setState(() => _key = kept.data['mapKey'] as String?);
    try {
      final fresh = await app.api.get('/app');
      if (mounted) setState(() => _key = fresh.data['mapKey'] as String?);
    } on ApiException {
      // Keep OpenStreetMap or the kept key.
    }
    _prepare();
  }

  /// Load the road for this route, then draw the line in once the map is on screen.
  Future<void> _prepare() async {
    if (widget.stops.length < 2) return;
    if (_roadFor != widget.routeId) {
      _roadFor = widget.routeId;
      _build(const []);
      final points = await app.api.road(widget.routeId);
      if (!mounted || _roadFor != widget.routeId) return;
      setState(() => _build(points));
    }
    final want = '${widget.routeId}|${widget.hereId}';
    if (_drawnFor != want) {
      _drawnFor = want;
      _draw.value = 0;
      _waitingToDraw = true;
      if (_mapReady) _fitFull(animate: false);
      WidgetsBinding.instance.addPostFrameCallback((_) => _startWhenSeen());
    }
  }

  void _build(List<List<double>> points) {
    final pts = points.length >= 2
        ? [for (final p in points) LatLng(p[0], p[1])]
        : [for (final s in widget.stops) LatLng((s['lat'] as num).toDouble(), (s['lng'] as num).toDouble())];
    final cum = <double>[0];
    for (var i = 1; i < pts.length; i++) {
      final a = pts[i - 1], b = pts[i];
      cum.add(cum[i - 1] + math.sqrt(math.pow(b.latitude - a.latitude, 2) + math.pow((b.longitude - a.longitude) * math.cos(b.latitude * math.pi / 180), 2)));
    }
    // Each stop's place on the road: the nearest point, never going backwards.
    var from = 0;
    final at = <int>[];
    for (final s in widget.stops) {
      final lat = (s['lat'] as num).toDouble(), lng = (s['lng'] as num).toDouble();
      var best = from;
      var bestD = double.infinity;
      for (var i = from; i < pts.length; i++) {
        final d = math.pow(pts[i].latitude - lat, 2) + math.pow(pts[i].longitude - lng, 2);
        if (d < bestD) {
          bestD = d.toDouble();
          best = i;
        }
      }
      from = best;
      at.add(best);
    }
    _road = pts;
    _cum = cum;
    _at = at;
  }

  /// The spot on the road for a stop index with a fraction (2.4 = 40% from stop 3 to stop 4).
  LatLng _pointAt(double progress) {
    final n = widget.stops.length;
    final i = progress.floor().clamp(0, n - 1);
    final f = progress - i;
    if (i >= n - 1 || f <= 0 || _at.length != n) return _road[_at.isEmpty ? 0 : _at[i]];
    final target = _cum[_at[i]] + f * (_cum[_at[i + 1]] - _cum[_at[i]]);
    var k = _at[i];
    while (k < _at[i + 1] && _cum[k + 1] < target) {
      k++;
    }
    final a = _road[k], b = _road[math.min(k + 1, _road.length - 1)];
    final span = (_cum[math.min(k + 1, _cum.length - 1)] - _cum[k]).abs();
    final t = span == 0 ? 0.0 : ((target - _cum[k]) / span).clamp(0.0, 1.0);
    return LatLng(a.latitude + (b.latitude - a.latitude) * t, a.longitude + (b.longitude - a.longitude) * t);
  }

  /// The part of the road drawn so far.
  List<LatLng> get _drawnRoad {
    final d = _drawn.value;
    if (d >= 1 || _road.length < 2) return _road;
    final target = _cum.last * d;
    final out = <LatLng>[_road.first];
    for (var i = 1; i < _road.length; i++) {
      if (_cum[i] <= target) {
        out.add(_road[i]);
      } else {
        final span = _cum[i] - _cum[i - 1];
        final t = span == 0 ? 0.0 : (target - _cum[i - 1]) / span;
        final a = _road[i - 1], b = _road[i];
        out.add(LatLng(a.latitude + (b.latitude - a.latitude) * t, a.longitude + (b.longitude - a.longitude) * t));
        break;
      }
    }
    return out;
  }

  /// How far along the road (0–1) each stop is, so it pops up as the line reaches it.
  double _reach(int i) => _cum.isEmpty || _at.length <= i || _cum.last == 0 ? 0 : _cum[_at[i]] / _cum.last;

  /// The line draws itself only once the map is on screen (it sits below the buses).
  void _startWhenSeen() {
    if (!mounted || !_waitingToDraw) return;
    final box = context.findRenderObject() as RenderBox?;
    final screen = MediaQuery.sizeOf(context).height;
    final top = box != null && box.hasSize ? box.localToGlobal(Offset.zero).dy : screen;
    if (top < screen * 0.8 && TickerMode.valuesOf(context).enabled) {
      _waitingToDraw = false;
      _draw.forward(from: 0).whenComplete(() {
        if (mounted && widget.hereId != null) _focusTrip();
      });
    } else {
      // Not on screen yet (the user hasn't scrolled to it): look again shortly.
      if (_checking) return;
      _checking = true;
      Future.delayed(const Duration(milliseconds: 250), () {
        _checking = false;
        _startWhenSeen();
      });
    }
  }

  LatLngBounds get _allStops => LatLngBounds.fromPoints([
        for (final s in widget.stops) LatLng((s['lat'] as num).toDouble(), (s['lng'] as num).toDouble()),
      ]);

  static const _fit = EdgeInsets.all(32);

  void _fitFull({bool animate = true}) {
    if (!_mapReady || widget.stops.length < 2) return;
    final target = CameraFit.bounds(bounds: _allStops, padding: _fit).fit(_map.camera);
    if (animate) {
      _flyTo(target.center, target.zoom, 1200);
    } else {
      _map.move(target.center, target.zoom);
    }
    _zoomed = false;
  }

  /// After the line is drawn: glide in to your stop and the next bus.
  void _focusTrip() {
    final i = widget.stops.indexWhere((s) => s['id'] == widget.hereId);
    if (i < 0 || !_mapReady) return;
    final spots = [LatLng((widget.stops[i]['lat'] as num).toDouble(), (widget.stops[i]['lng'] as num).toDouble())];
    final next = _nextOnRoute;
    if (next != null) spots.add(_pointAt((next['position'] as num).toDouble()));
    final target = CameraFit.bounds(
      bounds: LatLngBounds.fromPoints(spots.length == 1 ? [spots.first, spots.first] : spots),
      padding: const EdgeInsets.fromLTRB(48, 84, 48, 48),
      maxZoom: 13,
    ).fit(_map.camera);
    _flyTo(target.center, target.zoom, 1300);
    setState(() => _zoomed = true);
  }

  void _select(int stopId) {
    final s = widget.stops.firstWhere((s) => s['id'] == stopId);
    setState(() {
      _selected = stopId;
      _zoomed = true;
    });
    _flyTo(LatLng((s['lat'] as num).toDouble(), (s['lng'] as num).toDouble()), 12, 1400);
  }

  void _full() {
    setState(() => _selected = null);
    _fitFull();
  }

  void _flyTo(LatLng to, double zoom, int ms) {
    _fly?.dispose();
    final from = _map.camera.center, z0 = _map.camera.zoom;
    final c = AnimationController(vsync: this, duration: Duration(milliseconds: ms));
    final a = CurvedAnimation(parent: c, curve: Curves.easeInOutCubic);
    c.addListener(() {
      final t = a.value;
      // A slight zoom-out in the middle, like a map app's glide.
      final dip = math.sin(t * math.pi) * math.min(1.0, (from.latitude - to.latitude).abs() * 2 + (from.longitude - to.longitude).abs() * 2) * 0.6;
      _map.move(
        LatLng(from.latitude + (to.latitude - from.latitude) * t, from.longitude + (to.longitude - from.longitude) * t),
        z0 + (zoom - z0) * t - dip,
      );
    });
    _fly = c..forward();
  }

  int get _hereIndex => widget.stops.indexWhere((s) => s['id'] == widget.hereId);

  /// The next bus to your stop, as it sits on the route (for its pin).
  Map<String, dynamic>? get _nextOnRoute {
    if (widget.hereId == null || widget.coming.isEmpty) return null;
    final id = widget.coming.first['id'];
    for (final b in widget.onRoute) {
      if (b['id'] == id && b['position'] != null) return b;
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final c = Bp.of(context);
    final state = AppScope.of(context);
    if (widget.stops.length < 2 || _road.isEmpty) {
      return SizedBox(height: 120, child: Center(child: CircularProgressIndicator(color: c.brand)));
    }

    final height = math.min(460.0, MediaQuery.sizeOf(context).height * 0.62);
    final drawn = _drawn.value;
    final retina = RetinaMode.isHighDensity(context);
    String carto(String style) => 'https://basemaps.cartocdn.com/rastertiles/$style/{z}/{x}/{y}{r}.png?key={key}';

    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      NotificationListener<ScrollNotification>(
        onNotification: (_) => false,
        child: ClipRRect(
          borderRadius: BorderRadius.circular(S.rMd),
          child: Container(
            height: height,
            decoration: BoxDecoration(color: c.surface2, border: Border.all(color: c.border), borderRadius: BorderRadius.circular(S.rMd)),
            child: Stack(children: [
              FlutterMap(
                mapController: _map,
                options: MapOptions(
                  initialCameraFit: CameraFit.bounds(bounds: _allStops, padding: _fit),
                  interactionOptions: const InteractionOptions(flags: InteractiveFlag.none),
                  backgroundColor: c.surface2,
                  minZoom: 6,
                  maxZoom: 17,
                  onMapReady: () {
                    _mapReady = true;
                    WidgetsBinding.instance.addPostFrameCallback((_) => _startWhenSeen());
                  },
                ),
                children: [
                  if (_key != null)
                    TileLayer(
                      urlTemplate: carto('voyager_nolabels'),
                      additionalOptions: {'key': _key!},
                      retinaMode: retina,
                      userAgentPackageName: 'site.byahengpabama.app',
                    )
                  else
                    TileLayer(urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', userAgentPackageName: 'site.byahengpabama.app'),
                  // The road: a white casing under thick Pabama red.
                  PolylineLayer(polylines: [
                    Polyline(points: _drawnRoad, strokeWidth: 12, color: Colors.white, strokeCap: StrokeCap.round, strokeJoin: StrokeJoin.round),
                    Polyline(points: _drawnRoad, strokeWidth: 7, color: c.dark ? Bp.light.brand : c.brand, strokeCap: StrokeCap.round, strokeJoin: StrokeJoin.round),
                  ]),
                  // Town names above the red line (CARTO's names layer).
                  if (_key != null)
                    TileLayer(
                      urlTemplate: carto('voyager_only_labels'),
                      additionalOptions: {'key': _key!},
                      retinaMode: retina,
                      userAgentPackageName: 'site.byahengpabama.app',
                    ),
                  MarkerLayer(markers: [..._stopMarkers(drawn), if (drawn >= 1) ..._busMarkers(state)]),
                  // The map pictures' credit, small in the corner (as on the website).
                  Align(
                    alignment: Alignment.bottomRight,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                      color: const Color(0xCCFFFFFF),
                      child: Text(_key != null ? '© OpenStreetMap contributors, © CARTO' : '© OpenStreetMap contributors',
                          style: const TextStyle(fontSize: 11, color: Color(0xFF333333))),
                    ),
                  ),
                ],
              ),
              if (_selected != null || _zoomed)
                Positioned(
                  left: 12,
                  top: 12,
                  child: Material(
                    color: Colors.white,
                    shape: const StadiumBorder(),
                    elevation: 2,
                    shadowColor: const Color(0x40000000),
                    child: InkWell(
                      customBorder: const StadiumBorder(),
                      onTap: _full,
                      child: Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                        child: Row(mainAxisSize: MainAxisSize.min, children: [
                          const Icon(Icons.arrow_back_rounded, size: 16, color: Color(0xFF1A1A1A)),
                          const SizedBox(width: 4),
                          Text(state.t('Full route'), style: const TextStyle(color: Color(0xFF1A1A1A), fontWeight: FontWeight.w700, fontSize: Fs.sm)),
                        ]),
                      ),
                    ),
                  ),
                ),
            ]),
          ),
        ),
      ),
      const SizedBox(height: S.s3),
      _info(context, state),
      const SizedBox(height: S.s2),
      Text(state.t('Bus positions between checkpoints are estimates.'), style: TextStyle(color: c.ink2, fontSize: Fs.xs)),
    ]);
  }

  List<Marker> _stopMarkers(double drawn) {
    final last = widget.stops.length - 1;
    return [
      for (var i = 0; i < widget.stops.length; i++)
        if (drawn >= _reach(i) - 0.005)
          Marker(
            point: LatLng((widget.stops[i]['lat'] as num).toDouble(), (widget.stops[i]['lng'] as num).toDouble()),
            width: 40,
            height: 40,
            child: GestureDetector(
              behavior: HitTestBehavior.opaque,
              onTap: () => _select(widget.stops[i]['id'] as int),
              child: Center(
                child: TweenAnimationBuilder<double>(
                  key: ValueKey('${_drawnFor}_$i'),
                  tween: Tween(begin: 0, end: 1),
                  duration: const Duration(milliseconds: 360),
                  curve: const Cubic(0.3, 1.6, 0.6, 1),
                  builder: (context, s, child) => Transform.scale(scale: s, child: child),
                  child: _StopDot(
                    end: i == 0 || i == last,
                    here: widget.stops[i]['id'] == widget.hereId,
                    selected: widget.stops[i]['id'] == _selected,
                  ),
                ),
              ),
            ),
          ),
    ];
  }

  List<Marker> _busMarkers(AppState state) {
    final here = _hereIndex;
    final next = _nextOnRoute;
    // Buses at (nearly) the same spot share one tag.
    final groups = <int, List<Map<String, dynamic>>>{};
    for (final b in widget.onRoute) {
      final p = (b['position'] as num?)?.toDouble();
      if (p == null || b['id'] == next?['id']) continue;
      groups.putIfAbsent((p * 10).round(), () => []).add(b);
    }
    var n = 0;
    final markers = <Marker>[
      for (final g in groups.values)
        Marker(
          point: _pointAt((g.first['position'] as num).toDouble()),
          width: 90,
          height: 30,
          child: GestureDetector(
            onTap: () {
              final i = ((g.first['position'] as num).toDouble()).floor().clamp(0, widget.stops.length - 1);
              _select(widget.stops[i]['id'] as int);
            },
            child: Center(
              child: _Land(
                key: ValueKey('${_drawnFor}_b${n++}'),
                delay: n * 60,
                child: Opacity(
                  // Already past your stop: greyed, so it isn't taken for a coming bus.
                  opacity: here >= 0 && (g.first['position'] as num).toDouble() > here ? 0.4 : 1,
                  child: _BusTag(text: g.length == 1 ? '${g.first['number']}' : '×${g.length}'),
                ),
              ),
            ),
          ),
        ),
    ];
    if (next != null) {
      final eta = widget.coming.first['etaLabel'] as String?;
      // The pin stands above the line (its tip 5 px over it), so your stop's dot stays visible.
      markers.add(Marker(
        point: _pointAt((next['position'] as num).toDouble()),
        width: 180,
        height: 80,
        child: Align(
          alignment: Alignment.topCenter,
          child: Padding(
            padding: const EdgeInsets.only(top: 2),
            child: _Land(
              key: ValueKey('${_drawnFor}_next'),
              delay: 0,
              drop: true,
              child: _BusTag(text: '${next['number']}', eta: eta, pin: true),
            ),
          ),
        ),
      ));
    }
    return markers;
  }

  /// Under the map: the next bus to your stop, a tapped stop, or a hint.
  Widget _info(BuildContext context, AppState state) {
    final c = Bp.of(context);
    Widget box(Widget child) => Container(
          padding: const EdgeInsets.all(S.s3),
          decoration: BoxDecoration(color: c.surface2, borderRadius: BorderRadius.circular(S.rMd)),
          child: child,
        );
    if (_selected != null) {
      final i = widget.stops.indexWhere((s) => s['id'] == _selected);
      final stop = widget.stops[i];
      final there = widget.onRoute.where((b) => ((b['position'] as num?)?.toDouble() ?? -1).floor() == i).toList();
      return box(Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Flexible(child: Text(stop['name'] as String, style: TextStyle(fontWeight: FontWeight.w700, fontSize: Fs.lg, color: c.ink))),
          if (stop['id'] == widget.hereId) ...[
            const SizedBox(width: S.s1),
            Text(state.t('Your stop'), style: TextStyle(color: c.brandText, fontSize: Fs.xs, fontWeight: FontWeight.w700)),
          ],
        ]),
        if (widget.hereId == null) ...[
          const SizedBox(height: S.s1),
          if (there.isEmpty)
            Text(state.t('No bus reported here yet.'), style: TextStyle(color: c.ink2, fontSize: Fs.sm))
          else
            Wrap(spacing: S.s2, runSpacing: S.s1, children: [for (final b in there) _BusTag(text: '${b['number']}')]),
        ],
        if (stop['id'] != widget.hereId) ...[
          const SizedBox(height: S.s3),
          OutlinedButton(
            style: OutlinedButton.styleFrom(minimumSize: const Size(0, 40), textStyle: const TextStyle(fontSize: Fs.sm, fontWeight: FontWeight.w600)),
            onPressed: () => widget.onPickStop(stop['id'] as int),
            child: Text(state.t('Show buses coming here')),
          ),
        ],
      ]));
    }
    if (widget.hereId != null) {
      if (widget.coming.isEmpty) return box(Text(state.t('No bus is coming to your stop yet.'), style: TextStyle(color: c.ink2, fontSize: Fs.sm)));
      final b = widget.coming.first;
      final seen = b['lastSeen'] as Map<String, dynamic>?;
      return box(Row(children: [
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(state.t('Next bus: :bus', {'bus': '${b['number']}'}), style: TextStyle(fontWeight: FontWeight.w700, fontSize: Fs.lg, color: c.ink)),
            Text(
              [b['classLabel'], if (seen != null) state.t('Last seen at :stop, :ago', {'stop': '${seen['stop']}', 'ago': '${seen['ago']}'})].join(' · '),
              style: TextStyle(color: c.ink2, fontSize: Fs.sm),
            ),
          ]),
        ),
        const SizedBox(width: S.s3),
        ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 150),
          child: Text(b['etaLabel'] as String? ?? '', textAlign: TextAlign.right, style: h(Fs.xl, weight: FontWeight.w800, height: 1.15, color: c.brandText)),
        ),
      ]));
    }
    return box(Text(state.t('Tap a bus or a stop for details.'), style: TextStyle(color: c.ink2, fontSize: Fs.sm)));
  }
}

/// A stop: a small white dot with a dark ring; the ends a little bigger; your
/// stop a blue dot (as map apps show "you are here"); a tapped stop in red.
class _StopDot extends StatelessWidget {
  const _StopDot({required this.end, required this.here, required this.selected});

  final bool end;
  final bool here;
  final bool selected;

  @override
  Widget build(BuildContext context) {
    if (here) {
      return Container(
        width: 16,
        height: 16,
        decoration: BoxDecoration(
          color: const Color(0xFF1A73E8),
          shape: BoxShape.circle,
          border: Border.all(color: Colors.white, width: 3),
          boxShadow: const [BoxShadow(color: Color(0x401A73E8), spreadRadius: 6), BoxShadow(color: Color(0x59000000), blurRadius: 3, offset: Offset(0, 1))],
        ),
      );
    }
    final brand = Bp.light.brand;
    return AnimatedScale(
      scale: selected ? 1.3 : 1,
      duration: const Duration(milliseconds: 200),
      child: Container(
        width: end ? 15 : 12,
        height: end ? 15 : 12,
        decoration: BoxDecoration(
          color: selected ? brand : Colors.white,
          shape: BoxShape.circle,
          border: Border.all(color: selected ? brand : const Color(0xFF1A1A1A), width: end ? 3 : 2.5),
          boxShadow: const [BoxShadow(color: Color(0x59000000), blurRadius: 3, offset: Offset(0, 1))],
        ),
      ),
    );
  }
}

/// A bus tag from the website's map: a small red pill with the bus number;
/// the next bus to your stop is a pin above the line with its time.
class _BusTag extends StatelessWidget {
  const _BusTag({required this.text, this.eta, this.pin = false});

  final String text;
  final String? eta;
  final bool pin;

  @override
  Widget build(BuildContext context) {
    final red = Bp.light.brand;
    final tag = Container(
      padding: EdgeInsets.fromLTRB(pin ? 7 : 5, pin ? 3 : 2, pin ? 10 : 7, pin ? 3 : 2),
      constraints: BoxConstraints(minHeight: pin ? 26 : 22),
      decoration: BoxDecoration(
        color: red,
        borderRadius: BorderRadius.circular(S.rPill),
        boxShadow: const [BoxShadow(color: Colors.white, spreadRadius: 2), BoxShadow(color: Color(0x4D000000), blurRadius: 4, offset: Offset(0, 1))],
      ),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        const BpIcon('bus', size: 12, color: Colors.white),
        const SizedBox(width: 3),
        Text(text, style: h(pin ? 13 : 12, color: Colors.white, height: 1.2)),
        if (eta != null) ...[
          Container(width: 1, height: 14, margin: const EdgeInsets.symmetric(horizontal: 6), color: const Color(0x80FFFFFF)),
          Text(eta!, style: const TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w600)),
        ],
      ]),
    );
    if (!pin) return tag;
    return Column(mainAxisSize: MainAxisSize.min, children: [
      tag,
      CustomPaint(size: const Size(14, 7), painter: _PinTip(red)),
    ]);
  }
}

class _PinTip extends CustomPainter {
  _PinTip(this.color);

  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    canvas.drawPath(Path()..moveTo(0, 0)..lineTo(size.width, 0)..lineTo(size.width / 2, size.height)..close(), Paint()..color = color);
  }

  @override
  bool shouldRepaint(_PinTip old) => old.color != color;
}

/// Bus tags land after the line is drawn: a small pop (the next bus drops in).
class _Land extends StatelessWidget {
  const _Land({super.key, required this.child, required this.delay, this.drop = false});

  final Widget child;
  final int delay;
  final bool drop;

  @override
  Widget build(BuildContext context) {
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0, end: 1),
      duration: Duration(milliseconds: (drop ? 520 : 380) + delay),
      builder: (context, v, child) {
        final total = (drop ? 520 : 380) + delay;
        final t = ((v * total - delay) / (total - delay)).clamp(0.0, 1.0);
        final e = Cubic(0.3, drop ? 1.2 : 1.5, 0.5, 1).transform(t);
        return Opacity(
          opacity: t.clamp(0.0, 1.0),
          child: drop
              ? Transform.translate(offset: Offset(0, (1 - e) * -22), child: child)
              : Transform.scale(scale: 0.3 + 0.7 * e, child: child),
        );
      },
      child: child,
    );
  }
}
