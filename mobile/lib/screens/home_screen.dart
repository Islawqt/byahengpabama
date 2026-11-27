import 'package:flutter/material.dart';

import '../api.dart';
import '../app_state.dart';
import '../widgets.dart';

/// Home: a greeting, the passenger's own stop with its next bus, shortcuts
/// and the latest news. Everything here opens from what the phone kept.
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  ApiResult? _next;
  ApiResult? _news;
  ApiResult? _app;
  String? _key;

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
      if (app.fromId != null) _next = api.saved('/buses', trip);
    });
    final results = await Future.wait([
      safe(api.get('/news')),
      safe(api.get('/app')),
      if (app.fromId != null && app.routeId != null) safe(api.get('/buses', trip)),
    ]);
    if (!mounted) return;
    setState(() {
      _news = results[0] ?? _news;
      _app = results[1] ?? _app;
      if (results.length > 2) _next = results[2] ?? _next;
    });
  }

  String get _greeting {
    final h = DateTime.now().hour;
    return app.t(h < 12 ? 'Good morning!' : (h < 18 ? 'Good afternoon!' : 'Good evening!'));
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final scheme = Theme.of(context).colorScheme;
    final posts = ((_news?.data['posts'] as List?) ?? []).cast<Map<String, dynamic>>();
    final next = ((_next?.data['buses'] as List?) ?? []).cast<Map<String, dynamic>>();
    final stop = (_next?.data['stop'] as Map<String, dynamic>?)?['name'] as String?;

    return QuietRefresh(
      onRefresh: _load,
      child: ListView(
        physics: pullable,
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        children: [
          Text('$_greeting ${state.t('Where are you headed today?')}',
              style: TextStyle(color: scheme.primary, fontWeight: FontWeight.w700)),
          const SizedBox(height: 16),
          if (_app?.data['demo'] == true) ...[
            Text(state.t('Demo data: bus times are samples.'), style: TextStyle(fontSize: 12.5, color: Theme.of(context).hintColor)),
            const SizedBox(height: 12),
          ],
          // The passenger's own stop: the answer they open the app for.
          Card(
            color: scheme.primary.withValues(alpha: 0.10),
            clipBehavior: Clip.antiAlias,
            child: InkWell(
              onTap: () => state.openTab(1),
              child: Padding(
                padding: const EdgeInsets.all(18),
                child: stop == null || state.fromId == null
                    ? Row(children: [
                        Expanded(child: Text(state.t('Pick your stop to see the next buses.'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700))),
                        Icon(Icons.arrow_forward_rounded, color: scheme.primary),
                      ])
                    : Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        Text(state.t('Your stop'), style: TextStyle(color: scheme.primary, fontWeight: FontWeight.w800, fontSize: 12.5)),
                        Text(stop, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 8),
                        if (next.isEmpty)
                          Text(state.t('No buses on their way yet'))
                        else
                          Row(children: [
                            Expanded(child: Text('${state.t('Next bus')}: Bus ${next.first['number']}', style: const TextStyle(fontWeight: FontWeight.w600))),
                            Text(next.first['etaLabel'] as String? ?? '', style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: scheme.primary)),
                          ]),
                      ]),
              ),
            ),
          ),
          const SizedBox(height: 12),
          Row(children: [
            _shortcut(Icons.directions_bus_rounded, state.t('Track a bus'), () => state.openTab(1)),
            const SizedBox(width: 10),
            _shortcut(Icons.calculate_rounded, state.t('Fares'), () => state.openTab(2)),
            const SizedBox(width: 10),
            _shortcut(Icons.campaign_rounded, state.t('News'), () => state.openTab(3)),
          ]),
          if (posts.isNotEmpty) ...[
            const SizedBox(height: 20),
            Text(state.t('Latest'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
            const SizedBox(height: 8),
            for (final p in posts.take(2))
              Card(
                margin: const EdgeInsets.only(bottom: 10),
                child: ListTile(
                  title: Text(p['title'] as String, style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text(p['excerpt'] as String? ?? '', maxLines: 2, overflow: TextOverflow.ellipsis),
                  onTap: () => state.openTab(3),
                ),
              ),
          ],
        ],
      ),
    );
  }

  Widget _shortcut(IconData icon, String label, VoidCallback onTap) => Expanded(
        child: Card(
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: onTap,
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 6),
              child: Column(children: [
                Icon(icon, color: Theme.of(context).colorScheme.primary),
                const SizedBox(height: 6),
                Text(label, textAlign: TextAlign.center, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
              ]),
            ),
          ),
        ),
      );
}
