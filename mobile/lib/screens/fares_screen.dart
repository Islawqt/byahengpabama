import 'package:flutter/material.dart';

import '../api.dart';
import '../app_state.dart';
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
      if (mounted) setState(() {
        _matrix = fresh;
        _failed = false;
      });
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

    return QuietRefresh(
      onRefresh: _load,
      child: ListView(
        physics: pullable,
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        children: [
          Text(app.t('Fares'), style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800)),
          const SizedBox(height: 6),
          Text(app.t('Work out your fare before you ride. Students, senior citizens and PWDs get 20% off.'),
              style: TextStyle(color: Theme.of(context).hintColor)),
          const SizedBox(height: 16),
          if (_matrix!.isSaved) ...[SavedNotice(savedAt: _matrix!.savedAt!), const SizedBox(height: 12)],
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                SectionLabel(app.t('Where will you get on?')),
                StopPicker(value: from, stops: stops, hint: '', onChanged: (id) => setState(() => _from = id)),
                Align(
                  alignment: Alignment.centerRight,
                  child: IconButton.outlined(
                    tooltip: app.t('Swap stops'),
                    icon: const Icon(Icons.swap_vert_rounded),
                    onPressed: () => setState(() {
                      _from = to;
                      _to = from;
                    }),
                  ),
                ),
                SectionLabel(app.t('Where will you get off?')),
                StopPicker(value: to, stops: stops, hint: '', onChanged: (id) => setState(() => _to = id)),
                const SizedBox(height: 16),
                SectionLabel(app.t('Bus type')),
                Choice<String>(
                  value: app.type,
                  options: {'all': app.t('All'), 'aircon': app.t('Aircon'), 'ordinary': app.t('Ordinary')},
                  onChanged: (t) => app.setTrip(type: t),
                ),
              ]),
            ),
          ),
          const SizedBox(height: 16),
          if (from == to || row == null)
            Text(app.t('Choose a stop further along the route.'))
          else ...[
            Text('${name(from)} → ${name(to)} · ${app.t('about :km km', {'km': '${row['km']}'})}',
                style: TextStyle(color: Theme.of(context).hintColor)),
            const SizedBox(height: 10),
            for (final c in classes)
              if (row[c] is List) ...[_FareCard(busClass: c, fares: (row[c] as List).cast<num>()), const SizedBox(height: 10)],
          ],
        ],
      ),
    );
  }
}

class _FareCard extends StatelessWidget {
  const _FareCard({required this.busClass, required this.fares});

  final String busClass;
  final List<num> fares;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final scheme = Theme.of(context).colorScheme;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(children: [
          Row(children: [
            Expanded(
              child: Text(app.t(busClass == 'aircon' ? 'Aircon bus' : 'Ordinary bus'),
                  style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
            ),
            Text(peso(fares[0]), style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: scheme.primary)),
          ]),
          const Divider(height: 24),
          Row(children: [
            Expanded(child: Text(app.t('Student, senior or PWD'))),
            Text(peso(fares[1]), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
          ]),
        ]),
      ),
    );
  }
}
