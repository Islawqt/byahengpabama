import 'dart:math';

import 'package:flutter/material.dart';

import '../api.dart';
import '../app_state.dart';
import '../design.dart';
import '../route_map.dart';
import '../strings.dart';
import '../widgets.dart';

/// Home, as on the website: a greeting and an everyday line, the Pabama bus
/// on its road, the notes around it, three big shortcuts; then the
/// passenger's own stop with its next bus, and the latest news. Everything
/// opens from what the phone kept.
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

/// A different everyday line on each open, the way a neighbour would say it.
const _lines = [
  ["Where's the bus? Now you'll know.", 'See where each Pabama bus was last seen, and about when it reaches your stop.'],
  ["Don't rush. Your bus is still two towns away.", 'Check before you leave the house, so you wait at home and not by the road.'],
  ['Less waiting by the road. More time at home.', 'Pick your stop and see which buses are coming, rain or shine.'],
  ['Late for class? Check the bus first.', 'Arrival times and the student fare, in one look.'],
  ['Going home this weekend? Know your ride and your fare.', 'Regular, student, senior and PWD fares, worked out from LTFRB rates.'],
  ['Tell them what time to pick you up.', 'See about when your bus reaches your stop, then message whoever is fetching you.'],
];

class _HomeScreenState extends State<HomeScreen> {
  ApiResult? _next;
  ApiResult? _news;
  ApiResult? _app;
  ApiResult? _routes;
  ApiResult? _all; // every bus on the route, for the map
  String? _key;
  final int _line = Random().nextInt(_lines.length);

  AppState get app => AppScope.read(context);

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final state = AppScope.of(context);
    // Reload when the language or the saved stop changes.
    final key = '${state.lang}|${state.routeId}|${state.fromId}|${state.type}';
    if (_key != key) {
      _key = key;
      Future.microtask(_load);
    }
  }

  Future<void> _load() async {
    final api = app.api;
    Future<ApiResult?> safe(Future<ApiResult> f) async {
      try {
        return await f;
      } on ApiException {
        return null;
      }
    }

    if (!mounted) return;
    final trip = {'route': app.routeId?.toString(), 'from': app.fromId?.toString(), 'type': app.type};
    setState(() {
      _news ??= api.saved('/news');
      _app ??= api.saved('/app');
      _routes ??= api.saved('/routes');
      if (app.fromId != null) _next = api.saved('/buses', trip);
    });
    final results = await Future.wait([
      safe(api.get('/news')),
      safe(api.get('/app')),
      safe(api.get('/routes')),
      if (app.fromId != null && app.routeId != null) safe(api.get('/buses', trip)),
    ]);
    if (!mounted) return;
    setState(() {
      _news = results[0] ?? _news;
      _app = results[1] ?? _app;
      _routes = results[2] ?? _routes;
      if (results.length > 3) _next = results[3] ?? _next;
    });
    await _loadMap();
  }

  /// The route on the map: the passenger's direction, else the first route.
  Map<String, dynamic>? get _route {
    final routes = ((_routes?.data['routes'] as List?) ?? []).cast<Map<String, dynamic>>();
    for (final r in routes) {
      if (r['id'] == app.routeId) return r;
    }
    return routes.isEmpty ? null : routes.first;
  }

  Future<void> _loadMap() async {
    final route = _route;
    if (route == null || !mounted) return;
    final query = {'route': '${route['id']}', 'type': 'all'};
    final kept = app.api.saved('/buses', query);
    if (kept != null && _all == null) setState(() => _all = kept);
    try {
      final fresh = await app.api.get('/buses', query);
      if (mounted) setState(() => _all = fresh);
    } on ApiException {
      // Keep the saved copy.
    }
  }

  String get _greeting {
    final h = DateTime.now().hour;
    return app.t(h < 12 ? 'Good morning!' : (h < 18 ? 'Good afternoon!' : 'Good evening!'));
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final c = Bp.of(context);
    final posts = ((_news?.data['posts'] as List?) ?? []).cast<Map<String, dynamic>>();
    final [headline, lede] = _lines[_line];

    return QuietRefresh(
      onRefresh: _load,
      child: ListView(
        physics: pullable,
        padding: screenPadding.copyWith(top: S.s5),
        children: [
          // The hero: greeting, everyday line, the bus, the button.
          Text('$_greeting ${state.t('Where are you headed today?')}',
              textAlign: TextAlign.center, style: TextStyle(color: c.brandText, fontWeight: FontWeight.w600, fontSize: Fs.md)),
          const SizedBox(height: S.s2),
          Text(state.t(headline),
              textAlign: TextAlign.center, style: h(29, height: 1.12, spacing: -0.58, color: c.ink)),
          const SizedBox(height: S.s3),
          Text(state.t(lede), textAlign: TextAlign.center, style: TextStyle(color: c.ink2, fontSize: Fs.md, height: 1.5)),
          if (_app?.data['demo'] == true) ...[
            const SizedBox(height: S.s2),
            Text(state.t('Demo data: bus times are samples.'), textAlign: TextAlign.center, style: TextStyle(fontSize: Fs.xs, color: c.ink2)),
          ],
          _BusOnRoad(onTap: () => state.openTab(1)),
          const SizedBox(height: S.s5),
          Center(
            child: FilledButton(
              style: FilledButton.styleFrom(
                minimumSize: const Size(0, S.tapLg),
                padding: const EdgeInsets.symmetric(horizontal: S.s5),
                textStyle: const TextStyle(fontSize: Fs.lg, fontWeight: FontWeight.w600),
              ),
              onPressed: () => state.openTab(1),
              child: Row(mainAxisSize: MainAxisSize.min, children: [
                Text(state.t('Track a bus')),
                const SizedBox(width: S.s2),
                BpIcon('arrow-right', size: 20, color: c.brandInk),
              ]),
            ),
          ),
          const SizedBox(height: S.s2),
          Text(state.t('Or tap the bus.'), textAlign: TextAlign.center, style: TextStyle(color: c.ink2, fontSize: Fs.sm)),
          const SizedBox(height: S.s6),
          _Callouts(info: _app?.data),
          const SizedBox(height: S.s4),
          // The three things people come for.
          Row(children: [
            _QuickTile(icon: 'bus', label: state.t('Track a bus'), onTap: () => state.openTab(1)),
            const SizedBox(width: S.s2),
            _QuickTile(icon: 'calculator', label: state.t('Check the fare'), onTap: () => state.openTab(2)),
            const SizedBox(width: S.s2),
            _QuickTile(icon: 'megaphone', label: state.t('News'), onTap: () => state.openTab(3)),
          ]),
          const SizedBox(height: S.s4),
          _YourStop(next: _next),
          if (_route != null && _all != null) ...[
            const SizedBox(height: S.s6),
            RouteMapCard(
              title: '${_route!['from']} → ${_route!['to']}',
              routeId: _route!['id'] as int,
              stops: ((_route!['stops'] as List?) ?? []).cast<Map<String, dynamic>>(),
              onRoute: ((_all!.data['onRoute'] as List?) ?? []).cast<Map<String, dynamic>>(),
              offline: _all!.isSaved,
              fallback: RouteLineDiagram(
                stops: ((_route!['stops'] as List?) ?? []).cast<Map<String, dynamic>>(),
                onRoute: ((_all!.data['onRoute'] as List?) ?? []).cast<Map<String, dynamic>>(),
                hereId: null,
              ),
            ),
          ],
          if (posts.isNotEmpty) ...[
            const SizedBox(height: S.s6),
            Text(state.t('Latest'), style: h(Fs.xl, color: c.ink)),
            const SizedBox(height: S.s3),
            for (final p in posts.take(2)) ...[
              BpCard(
                onTap: () => state.openTab(3),
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  if ((p['categoryLabel'] as String?) != null) ...[
                    BpBadge(label: p['categoryLabel'] as String, tone: p['tone'] as String? ?? ''),
                    const SizedBox(height: S.s2),
                  ],
                  Text(p['title'] as String, style: h(Fs.lg, height: 1.2, color: c.ink)),
                  const SizedBox(height: S.s1),
                  Text(p['excerpt'] as String? ?? '', maxLines: 2, overflow: TextOverflow.ellipsis, style: TextStyle(color: c.ink2)),
                ]),
              ),
              const SizedBox(height: S.s2),
            ],
          ],
        ],
      ),
    );
  }
}

/// The Pabama bus on its road, from the website. Two layers of one photo:
/// in dark mode the sunny road dims to dusk, the bus stays bright. The photo
/// is wider than the bus, so the road runs past both sides.
class _BusOnRoad extends StatelessWidget {
  const _BusOnRoad({required this.onTap});

  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = Bp.of(context);
    final app = AppScope.of(context);
    return LayoutBuilder(builder: (context, box) {
      final busW = box.maxWidth * 0.86;
      final photoW = busW * 1.394;
      final photoH = photoW * 639 / 1296;
      Widget road = Image.asset('assets/images/pabama-road-1296.webp', width: photoW, height: photoH, fit: BoxFit.fill);
      if (c.dark) {
        road = Opacity(
          opacity: 0.9,
          child: ColorFiltered(
            colorFilter: const ColorFilter.matrix([
              0.45, 0.04, 0.01, 0, 0, //
              0.02, 0.47, 0.01, 0, 0,
              0.02, 0.04, 0.44, 0, 0,
              0, 0, 0, 1, 0,
            ]),
            child: road,
          ),
        );
      }
      return Padding(
        padding: const EdgeInsets.only(top: S.s4),
        child: SizedBox(
          height: photoH * 0.94, // the road fades out at the bottom: the button sits just under it
          child: OverflowBox(
            maxWidth: photoW,
            minWidth: photoW,
            alignment: Alignment.topCenter,
            child: Semantics(
              button: true,
              label: app.t('Track a bus'),
              child: GestureDetector(
                onTap: onTap,
                child: Stack(children: [
                  road,
                  Image.asset('assets/images/pabama-bus-1296.webp', width: photoW, height: photoH, fit: BoxFit.fill,
                      semanticLabel: app.t('A Pabama double-decker bus')),
                ]),
              ),
            ),
          ),
        ),
      );
    });
  }
}

/// What you can find out, around the bus: buses on the road, the latest
/// report, the lowest fare, and that it's free.
class _Callouts extends StatelessWidget {
  const _Callouts({required this.info});

  final Map<String, dynamic>? info;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final count = info?['onTheRoad'] as int?;
    final latest = info?['latestReport'] as Map<String, dynamic>?;
    final fareFrom = info?['fareFrom'] as num?;
    final items = <Widget>[
      if (count != null) _Callout(icon: 'bus', label: app.t('On the road now'), value: app.t(count == 1 ? ':count bus' : ':count buses', {'count': '$count'})),
      if (latest != null) _Callout(icon: 'pin', label: app.t('Latest report'), value: '${latest['bus']} · ${latest['stop']}'),
      if (fareFrom != null) _Callout(icon: 'info', label: app.t('Fares from'), value: peso(fareFrom), number: true),
      _Callout(icon: 'check', label: app.t('Free to use'), value: app.t('No sign-up needed')),
    ];
    // Two per row; an odd last one takes the whole row, as on the site.
    final rows = <Widget>[];
    for (var i = 0; i < items.length; i += 2) {
      if (i > 0) rows.add(const SizedBox(height: S.s2));
      rows.add(i + 1 < items.length
          ? IntrinsicHeight(
              child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                Expanded(child: items[i]),
                const SizedBox(width: S.s2),
                Expanded(child: items[i + 1]),
              ]),
            )
          : items[i]);
    }
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: rows);
  }
}

class _Callout extends StatelessWidget {
  const _Callout({required this.icon, required this.label, required this.value, this.number = false});

  final String icon;
  final String label;
  final String value;
  final bool number;

  @override
  Widget build(BuildContext context) {
    final c = Bp.of(context);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: S.s3, vertical: S.s2),
      decoration: BoxDecoration(color: c.surface, border: Border.all(color: c.border), borderRadius: BorderRadius.circular(S.rLg)),
      child: Row(children: [
        Container(
          width: 36,
          height: 36,
          decoration: BoxDecoration(color: c.brandTint, shape: BoxShape.circle),
          alignment: Alignment.center,
          child: BpIcon(icon, size: 20, color: c.brandText),
        ),
        const SizedBox(width: S.s2),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisSize: MainAxisSize.min, children: [
            Text(label, style: TextStyle(color: c.ink2, fontSize: Fs.xs, height: 1.3)),
            Text(value,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: number ? h(Fs.md, height: 1.3, color: c.ink) : TextStyle(fontWeight: FontWeight.w700, height: 1.3, color: c.ink)),
          ]),
        ),
      ]),
    );
  }
}

/// One of the three big shortcuts: a red circle with the icon, then the name.
/// Raised a little, and it sinks in while pressed (the site's soft press).
class _QuickTile extends StatefulWidget {
  const _QuickTile({required this.icon, required this.label, required this.onTap});

  final String icon;
  final String label;
  final VoidCallback onTap;

  @override
  State<_QuickTile> createState() => _QuickTileState();
}

class _QuickTileState extends State<_QuickTile> {
  bool _down = false;

  @override
  Widget build(BuildContext context) {
    final c = Bp.of(context);
    final up = c.dark
        ? const [BoxShadow(color: Color(0x0BFFFFFF), offset: Offset(-3, -3), blurRadius: 9), BoxShadow(color: Color(0x99000000), offset: Offset(5, 6), blurRadius: 12)]
        : const [BoxShadow(color: Color(0xE6FFFFFF), offset: Offset(-3, -3), blurRadius: 8), BoxShadow(color: Color(0x17000000), offset: Offset(4, 5), blurRadius: 12)];
    return Expanded(
      child: Semantics(
        button: true,
        child: GestureDetector(
          onTapDown: (_) => setState(() => _down = true),
          onTapUp: (_) => setState(() => _down = false),
          onTapCancel: () => setState(() => _down = false),
          onTap: widget.onTap,
          child: AnimatedScale(
            scale: _down ? 0.97 : 1,
            duration: const Duration(milliseconds: 140),
            child: AnimatedContainer(
              duration: const Duration(milliseconds: 140),
              padding: const EdgeInsets.symmetric(vertical: S.s4, horizontal: S.s1),
              decoration: BoxDecoration(
                color: c.surface,
                borderRadius: BorderRadius.circular(S.rLg),
                boxShadow: _down ? const [] : up,
              ),
              child: Column(children: [
                Container(
                  width: 52,
                  height: 52,
                  decoration: BoxDecoration(color: c.brand, shape: BoxShape.circle),
                  alignment: Alignment.center,
                  child: BpIcon(widget.icon, size: 26, color: c.brandInk),
                ),
                const SizedBox(height: 6),
                Text(widget.label, textAlign: TextAlign.center, style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14.5, height: 1.2, color: c.ink)),
              ]),
            ),
          ),
        ),
      ),
    );
  }
}

/// The passenger's own stop and its next bus: the site's "next bus" block.
class _YourStop extends StatelessWidget {
  const _YourStop({required this.next});

  final ApiResult? next;

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final c = Bp.of(context);
    final buses = ((next?.data['buses'] as List?) ?? []).cast<Map<String, dynamic>>();
    final stop = (next?.data['stop'] as Map<String, dynamic>?)?['name'] as String?;

    if (stop == null || state.fromId == null) {
      return BpCard(
        onTap: () => state.openTab(1),
        child: Row(children: [
          Expanded(child: Text(state.t('Pick your stop to see the next buses.'), style: h(Fs.lg, height: 1.25, color: c.ink))),
          BpIcon('arrow-right', color: c.brandText),
        ]),
      );
    }
    return BpCard(
      color: c.nextTint,
      borderColor: Colors.transparent,
      radius: 14,
      onTap: () => state.openTab(1),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(state.t('Your stop'), style: TextStyle(color: c.brandText, fontWeight: FontWeight.w700, fontSize: Fs.xs)),
        Text(stop, style: h(Fs.xl, height: 1.15, color: c.ink)),
        const SizedBox(height: S.s2),
        if (buses.isEmpty)
          Text(state.t('No buses on their way yet'), style: TextStyle(color: c.ink2))
        else
          Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
            Expanded(
              child: Text('${state.t('Next bus')}: ${state.t('Bus :number', {'number': '${buses.first['number']}'})}',
                  style: TextStyle(fontWeight: FontWeight.w600, color: c.ink)),
            ),
            Text(buses.first['etaLabel'] as String? ?? '', style: h(Fs.x2l, weight: FontWeight.w800, height: 1.1, color: c.brandText)),
          ]),
      ]),
    );
  }
}
