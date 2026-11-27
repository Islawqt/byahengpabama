import 'package:flutter/material.dart';

import '../api.dart';
import '../app_state.dart';
import '../design.dart';
import '../strings.dart';
import '../widgets.dart';

/// The fare calculator. The whole fare table is kept on the phone, so fares
/// show at once and work with no signal; it is refreshed when the tab opens.
class FaresScreen extends StatefulWidget {
  const FaresScreen({super.key});

  @override
  State<FaresScreen> createState() => _FaresScreenState();
}

class _FaresScreenState extends State<FaresScreen> {
  ApiResult? _matrix;
  bool _failed = false;
  int? _from;
  int? _to;
  String? _lang;

  AppState get app => AppScope.read(context);

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final lang = AppScope.of(context).lang;
    if (_lang != lang) {
      _lang = lang;
      Future.microtask(_load);
    }
  }

  Future<void> _load() async {
    if (!mounted) return;
    final kept = app.api.saved('/fares/matrix');
    if (kept != null && _matrix == null) setState(() => _matrix = kept);
    try {
      final fresh = await app.api.get('/fares/matrix');
      if (mounted) {
        setState(() {
          _matrix = fresh;
          _failed = false;
        });
      }
    } on ApiException {
      if (mounted && _matrix == null) setState(() => _failed = true);
    }
  }

  List<Map<String, dynamic>> get _routes => ((_matrix?.data['routes'] as List?) ?? []).cast<Map<String, dynamic>>();

  /// Stops in the order of the first route (CDO → Kibawe).
  List<Map<String, dynamic>> get _stops =>
      _routes.isEmpty ? [] : ((_routes.first['stops'] as List?) ?? []).cast<Map<String, dynamic>>();

  /// The fare row for a trip, in whichever direction runs from → to.
  Map<String, dynamic>? _row(int from, int to) {
    for (final r in _routes) {
      final row = (r['fares'] as Map<String, dynamic>?)?['$from-$to'];
      if (row is Map<String, dynamic>) return row;
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    AppScope.of(context);
    if (_failed) return Center(child: LoadError(onRetry: _load));
    if (_matrix == null) return const Center(child: CircularProgressIndicator());

    final stops = _stops;
    final from = _from ?? (stops.isEmpty ? null : stops.first['id'] as int);
    final to = _to ?? (stops.isEmpty ? null : stops.last['id'] as int);
    final row = from != null && to != null ? _row(from, to) : null;
    final classes = ((_matrix!.data['classes'] as List?) ?? []).cast<String>()
        .where((c) => app.type == 'all' || app.type == c)
        .toList();
    String name(int? id) => stops.firstWhere((s) => s['id'] == id, orElse: () => {'name': ''})['name'] as String;

    final c = Bp.of(context);
    return QuietRefresh(
      onRefresh: _load,
      child: ListView(
        physics: pullable,
        padding: screenPadding,
        children: [
          PageHead(
            title: app.t('Fares'),
            lede: app.t('Work out your fare before you ride. Students, senior citizens and PWDs get 20% off.'),
          ),
          if (_matrix!.isSaved) ...[SavedNotice(savedAt: _matrix!.savedAt!), const SizedBox(height: S.s3)],
          BpCard(
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              CardTitle(app.t('Fare calculator')),
              // The two stops with the round swap button between them, as on the site.
              Stack(clipBehavior: Clip.none, children: [
                Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  SectionLabel(app.t('Where will you get on?')),
                  StopPicker(value: from, stops: stops, hint: '', onChanged: (id) => setState(() => _from = id)),
                  const SizedBox(height: S.s3),
                  SectionLabel(app.t('Where will you get off?')),
                  StopPicker(value: to, stops: stops, hint: '', onChanged: (id) => setState(() => _to = id)),
                ]),
                Positioned(
                  right: 44,
                  top: 0,
                  bottom: 0,
                  child: Center(
                    child: Material(
                      color: c.surface,
                      shape: CircleBorder(side: BorderSide(color: c.borderStrong, width: 1.5)),
                      elevation: 2,
                      shadowColor: const Color(0x33000000),
                      child: InkWell(
                        customBorder: const CircleBorder(),
                        onTap: () => setState(() {
                          _from = to;
                          _to = from;
                        }),
                        child: Tooltip(
                          message: app.t('Swap stops'),
                          child: SizedBox(width: 44, height: 44, child: Icon(Icons.swap_vert_rounded, color: c.brandText)),
                        ),
                      ),
                    ),
                  ),
                ),
              ]),
              const SizedBox(height: S.s4),
              SectionLabel(app.t('Bus type')),
              Choice<String>(
                value: app.type,
                options: {'all': app.t('All'), 'aircon': app.t('Aircon'), 'ordinary': app.t('Ordinary')},
                onChanged: (t) => app.setTrip(type: t),
              ),
              const SizedBox(height: S.s4),
              if (from == to || row == null)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: S.s4, vertical: S.s3),
                  decoration: BoxDecoration(color: c.warnBg, borderRadius: BorderRadius.circular(S.rMd)),
                  child: Text(app.t('Choose a stop further along the route.'), style: TextStyle(color: c.warn, fontWeight: FontWeight.w600)),
                )
              else ...[
                Text('${name(from)} → ${name(to)} · ${app.t('about :km km', {'km': '${row['km']}'})}',
                    style: TextStyle(color: c.ink2, fontSize: Fs.sm)),
                const SizedBox(height: S.s3),
                for (final cl in classes)
                  if (row[cl] is List) ...[_FareCard(busClass: cl, fares: (row[cl] as List).cast<num>()), const SizedBox(height: S.s3)],
              ],
            ]),
          ),
        ],
      ),
    );
  }
}

/// One bus type's fare (the site's .fare-calc-row): the regular fare in red,
/// then the student, senior or PWD fare under a dashed line.
class _FareCard extends StatelessWidget {
  const _FareCard({required this.busClass, required this.fares});

  final String busClass;
  final List<num> fares;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final c = Bp.of(context);
    return Container(
      padding: const EdgeInsets.all(S.s4),
      decoration: BoxDecoration(color: c.surface2, borderRadius: BorderRadius.circular(S.rMd)),
      child: Column(children: [
        Row(crossAxisAlignment: CrossAxisAlignment.baseline, textBaseline: TextBaseline.alphabetic, children: [
          Expanded(
            child: Text(app.t(busClass == 'aircon' ? 'Aircon bus' : 'Ordinary bus'),
                style: TextStyle(fontSize: Fs.lg, fontWeight: FontWeight.w700, color: c.ink)),
          ),
          Text(peso(fares[0]), style: h(Fs.x2l, weight: FontWeight.w800, color: c.brandText)),
        ]),
        const SizedBox(height: S.s2),
        CustomPaint(size: const Size(double.infinity, 1), painter: _Dashed(c.borderStrong)),
        const SizedBox(height: S.s2),
        Row(crossAxisAlignment: CrossAxisAlignment.baseline, textBaseline: TextBaseline.alphabetic, children: [
          Expanded(child: Text(app.t('Student, senior or PWD'), style: TextStyle(color: c.ink))),
          Text(peso(fares[1]), style: h(Fs.xl, weight: FontWeight.w800, color: c.ink)),
        ]),
      ]),
    );
  }
}

class _Dashed extends CustomPainter {
  _Dashed(this.color);

  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final p = Paint()
      ..color = color
      ..strokeWidth = 1;
    for (double x = 0; x < size.width; x += 6) {
      canvas.drawLine(Offset(x, 0), Offset(x + 3, 0), p);
    }
  }

  @override
  bool shouldRepaint(_Dashed old) => old.color != color;
}
