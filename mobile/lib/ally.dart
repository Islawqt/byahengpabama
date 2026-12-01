import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';

import 'api.dart';
import 'app_state.dart';
import 'design.dart';

/// Ally, Pabama's helper, as on the website: a round chat button floating
/// bottom-right above the tab bar. Tapping it springs the chat out of the
/// button like a Messenger chat head; closing shrinks it back in.
/// Ally's words and facts come from the website (/helper/text and
/// /helper/info) and are kept on the phone for weak signal. The bus times,
/// fares, tickets and complaints use the app's own API.
class Ally extends StatefulWidget {
  const Ally({super.key, required this.barHeight});

  /// The tab bar's height, so the button floats just above it.
  final double barHeight;

  @override
  State<Ally> createState() => _AllyState();
}

/// The colours of the chat (the site's --k-* tokens).
class _K {
  const _K(this.dark);

  final bool dark;
  Color get log => dark ? const Color(0xFF141414) : const Color(0xFFF3F3F1);
  Color get head => dark ? const Color(0xFF1B1B1B) : const Color(0xFFB00000);
  Color get bot => dark ? const Color(0xFF1F1F1F) : Colors.white;
  Color get line => dark ? const Color(0xFF333333) : const Color(0xFFDEDCD8);
  Color get me => dark ? const Color(0xFFFF8A80) : const Color(0xFFB00000);
  Color get meInk => dark ? const Color(0xFF2B0805) : Colors.white;
  Color get accent => dark ? const Color(0xFFFF8A80) : const Color(0xFFB00000);
  Color get tint => dark ? const Color(0xFF3A1E1C) : const Color(0xFFFBEAE8);
  Color get steel => dark ? const Color(0xFFABABAB) : const Color(0xFF5E5A55);
  Color get bar => dark ? const Color(0xFF1A1A1A) : Colors.white;
  Color get urgent => dark ? const Color(0xFF4A1414) : const Color(0xFFB00000);
  Color get urgentInk => dark ? const Color(0xFFFFB3AC) : Colors.white;
}

class _Msg {
  _Msg(this.mine, this.child, {this.card = false});

  final bool mine;
  final Widget child;
  final bool card;
  final key = UniqueKey();
}

/// A tappable choice under Ally's message.
class _Chip {
  const _Chip(this.label, this.onTap, {this.urgent = false});

  final String label;
  final VoidCallback onTap;
  final bool urgent;
}

class _AllyState extends State<Ally> with TickerProviderStateMixin {
  late final AnimationController _pop = AnimationController(vsync: this, duration: const Duration(milliseconds: 460), reverseDuration: const Duration(milliseconds: 260));
  late final AnimationController _fab = AnimationController(vsync: this, duration: const Duration(milliseconds: 380), value: 1);
  final _input = TextEditingController();
  final _scroll = ScrollController();
  final _focus = FocusNode();

  Map<String, dynamic>? T; // Ally's words (in the app's language)
  Map<String, dynamic>? info; // stops, fares, contacts, news
  String? _tLang;
  bool _loading = false;

  final List<_Msg> _log = [];
  List<_Chip> _chips = [];
  bool _tiles = false; // the four big topic tiles under the greeting
  bool _typing = false;
  bool _started = false;

  /// While Ally waits for a typed answer (a complaint step, a ticket number).
  void Function(String text)? _waiting;
  bool _waitingOptional = false;
  Future<void> _queue = Future.value();

  AppState get app => AppScope.read(context);
  bool get _open => _pop.status != AnimationStatus.dismissed;

  @override
  void dispose() {
    _pop.dispose();
    _fab.dispose();
    _input.dispose();
    _scroll.dispose();
    _focus.dispose();
    super.dispose();
  }

  // ---------------------------------------------------------------- data

  String s(String key, [Map<String, String> fill = const {}]) {
    var v = T?[key];
    if (v is List && v.isNotEmpty) v = v[math.Random().nextInt(v.length)];
    var text = v is String ? v : key;
    fill.forEach((k, value) => text = text.replaceAll(':$k', value));
    return text;
  }

  Map<String, dynamic> m(String key) => (T?[key] as Map?)?.cast<String, dynamic>() ?? const {};

  List<Map<String, dynamic>> get _routes => ((info?['routes'] as List?) ?? []).cast<Map<String, dynamic>>();

  List<Map<String, dynamic>> _stopsOf(Map<String, dynamic> route) => ((route['stops'] as List?) ?? []).cast<Map<String, dynamic>>();

  Map<String, dynamic> get _contacts => (info?['contacts'] as Map?)?.cast<String, dynamic>() ?? const {};

  Future<bool> _load() async {
    final lang = app.lang;
    if (T != null && info != null && _tLang == lang) return true;
    if (_loading) return false;
    _loading = true;
    final results = await Future.wait([app.api.site('/helper/text/$lang'), app.api.site('/helper/info')]);
    _loading = false;
    if (results[0] != null) {
      T = results[0];
      _tLang = lang;
    }
    if (results[1] != null) info = results[1];
    return T != null && info != null;
  }

  // ---------------------------------------------------------------- opening

  Future<void> _show() async {
    HapticFeedback.lightImpact();
    _fab.value = 0;
    setState(() {});
    _pop.forward(from: 0);
    final ready = await _load();
    if (!mounted) return;
    if (_tLang != app.lang && _started) {
      // The language changed since the last chat: start over in the new one.
      _log.clear();
      _started = false;
    }
    if (!_started) {
      if (!ready) {
        setState(() => _log.add(_Msg(false, _text(T == null ? app.t('offline') : s('offline')))));
        return;
      }
      _started = true;
      _say(s('hello'));
      _menu(tiles: true);
    }
  }

  Future<void> _hide() async {
    _focus.unfocus();
    await _pop.reverse();
    if (!mounted) return;
    setState(() {});
    _fab.forward(from: 0);
  }

  // ---------------------------------------------------------------- conversation

  /// Ally says something: typing dots first, then the bubble pops in.
  void _say(String text, {Widget? card}) => _sayWidget(card ?? _text(text), card: card != null);

  void _sayWidget(Widget child, {bool card = false}) {
    _queue = _queue.then((_) async {
      if (!mounted) return;
      setState(() => _typing = true);
      _toEnd();
      await Future.delayed(Duration(milliseconds: MediaQuery.of(context).disableAnimations ? 0 : 450));
      if (!mounted) return;
      setState(() {
        _typing = false;
        _log.add(_Msg(false, child, card: card));
      });
      _toEnd();
    });
  }

  void _me(String text) {
    setState(() {
      _log.add(_Msg(true, Text(text, style: TextStyle(color: _K(Bp.of(context).dark).meInk, fontSize: Fs.md, height: 1.45))));
      _chips = [];
      _tiles = false;
    });
    _toEnd();
  }

  void _choices(List<_Chip> chips, {bool tiles = false}) {
    _queue = _queue.then((_) {
      if (!mounted) return;
      setState(() {
        _chips = chips;
        _tiles = tiles;
      });
      _toEnd();
    });
  }

  /// The next steps after an answer, always ending with "All topics".
  void _next([List<_Chip> items = const []]) => _choices([...items, _Chip(s('all'), () => _menu(intro: s('more')))]);

  void _menu({String? intro, bool tiles = false}) {
    if (intro != null) _say(intro);
    final topics = m('topics').entries.where((e) => e.key != 'app');
    _choices([
      for (final e in topics) _Chip(e.value as String, () => _topic(e.key), urgent: e.key == 'urgent'),
    ], tiles: true);
  }

  void _toEnd() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scroll.hasClients) {
        _scroll.animateTo(_scroll.position.maxScrollExtent, duration: const Duration(milliseconds: 260), curve: Curves.easeOut);
      }
    });
  }

  void _tap(String label, VoidCallback then) {
    _me(label);
    _waiting = null;
    then();
  }

  void _topic(String key) {
    switch (key) {
      case 'bus':
        _askBus();
      case 'fare':
        _askFare();
      case 'news':
        _showNews();
      case 'complaint':
        _startComplaint();
      case 'lost':
        _say(s('lostText'));
        _contactCard();
        _next([_Chip(m('topics')['contact'] as String? ?? 'Contacts', () => _topic('contact'))]);
      case 'discount':
        _say(s('discountText'));
        _next([_Chip(m('tiles')['fare']?[0] as String? ?? 'Fare', () => _topic('fare'))]);
      case 'contact':
        _contactCard();
        _next();
      case 'ticket':
        _say(s('askTicket'));
        _await(false, _checkTicket);
        _next();
      case 'urgent':
        _showUrgent();
      default:
        _menu(intro: s('notGot'));
    }
  }

  // ---------------------------------------------------------------- next bus

  void _pickDirection(void Function(Map<String, dynamic> route) then) {
    if (_routes.length == 1) return then(_routes.first);
    _say(s('direction'));
    _choices([for (final r in _routes) _Chip(s('goingTo', {'stop': '${r['to']}'}), () => then(r))]);
  }

  void _askBus() {
    _pickDirection((route) {
      final stops = _stopsOf(route);
      _say(s('waiting'));
      _choices([
        // The last stop has no buses coming to it from further along.
        for (final st in stops.take(stops.length - 1)) _Chip(st['name'] as String, () => _showBuses(route, st)),
      ]);
    });
  }

  Future<void> _showBuses(Map<String, dynamic> route, Map<String, dynamic> stop) async {
    ApiResult result;
    try {
      result = await app.api.get('/buses', {'route': '${route['id']}', 'from': '${stop['id']}', 'type': 'all'});
    } on ApiException {
      _say(s('offline'));
      _next([_Chip(s('anotherStop'), _askBus)]);
      return;
    }
    if (!mounted) return;
    final buses = ((result.data['buses'] as List?) ?? []).cast<Map<String, dynamic>>();
    final goTrack = _Chip(s('track'), () {
      app.setTrip(route: route['id'] as int, from: stop['id'] as int, clearTo: true);
      app.openTab(1);
      _hide();
    });
    if (buses.isEmpty) {
      _say(s('noBuses', {'stop': '${stop['name']}'}));
      _next([_Chip(s('anotherStop'), _askBus), goTrack]);
      return;
    }
    final k = _K(Bp.of(context).dark);
    _say('', card: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      _cardTitle(s('busesTo', {'stop': '${stop['name']}'})),
      for (final (i, b) in buses.take(4).indexed) ...[
        if (i > 0) Divider(height: 18, color: k.line),
        Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(app.t('Bus :number', {'number': '${b['number']}'}), style: TextStyle(fontWeight: FontWeight.w800, fontSize: Fs.md, color: Bp.of(context).ink)),
              Text(
                [
                  '${b['classLabel'] ?? ''}',
                  if (b['lastSeen'] != null) s('seenAgo', {'ago': '${(b['lastSeen'] as Map)['ago']}'}),
                ].where((v) => v.isNotEmpty).join(' · '),
                style: TextStyle(color: k.steel, fontSize: Fs.xs),
              ),
            ]),
          ),
          const SizedBox(width: S.s2),
          Text('${b['etaLabel'] ?? ''}', style: h(Fs.md, weight: FontWeight.w800, color: k.accent)),
        ]),
      ],
    ]));
    _next([goTrack, _Chip(s('anotherStop'), _askBus)]);
  }

  // ---------------------------------------------------------------- fare

  void _askFare() {
    _pickDirection((route) {
      final stops = _stopsOf(route);
      _say(_routes.length > 1 ? s('getOnTo', {'stop': '${route['to']}'}) : s('getOn'));
      _choices([
        for (final (i, from) in stops.take(stops.length - 1).indexed)
          _Chip(from['name'] as String, () {
            _say(s('getOff'));
            _choices([for (final to in stops.skip(i + 1)) _Chip(to['name'] as String, () => _showFare(route, from, to))]);
          }),
      ]);
    });
  }

  Future<void> _showFare(Map<String, dynamic> route, Map<String, dynamic> from, Map<String, dynamic> to) async {
    ApiResult result;
    try {
      result = await app.api.get('/fares', {'route': '${route['id']}', 'from': '${from['id']}', 'to': '${to['id']}'});
    } on ApiException {
      _say(s('offline'));
      _next([_Chip(s('anotherTrip'), _askFare)]);
      return;
    }
    if (!mounted) return;
    final d = result.data;
    final k = _K(Bp.of(context).dark);
    final c = Bp.of(context);
    String money(num v) => '₱${v.toStringAsFixed(2)}';
    final fares = ((d['fares'] as List?) ?? []).cast<Map<String, dynamic>>();
    _say('', card: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      _cardTitle(s('fareFor', {'from': '${d['from']}', 'to': '${d['to']}'})),
      if (d['km'] != null) Text(s('aboutKm', {'km': '${d['km']}'}), style: TextStyle(color: k.steel, fontSize: Fs.xs)),
      for (final f in fares) ...[
        const SizedBox(height: S.s2),
        Container(
          padding: const EdgeInsets.all(S.s3),
          decoration: BoxDecoration(color: k.log, borderRadius: BorderRadius.circular(12)),
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Text('${m('classes')[f['class']] ?? f['classLabel']}', style: TextStyle(fontWeight: FontWeight.w700, color: c.ink, fontSize: Fs.sm)),
            const SizedBox(height: 4),
            Row(children: [
              Expanded(child: Text(s('regular'), style: TextStyle(color: k.steel, fontSize: Fs.sm))),
              Text(money(f['regular'] as num), style: h(Fs.lg, weight: FontWeight.w800, color: c.ink)),
            ]),
            Row(children: [
              Expanded(child: Text(s('discountLabel'), style: TextStyle(color: k.steel, fontSize: Fs.sm))),
              Text(money(f['discounted'] as num), style: h(Fs.md, weight: FontWeight.w700, color: k.accent)),
            ]),
          ]),
        ),
      ],
      const SizedBox(height: S.s2),
      Text(s('roundNote'), style: TextStyle(color: k.steel, fontSize: Fs.xs, height: 1.4)),
    ]));
    _next([
      _Chip(s('fullMatrix'), () {
        app.openTab(2);
        _hide();
      }),
      _Chip(s('anotherTrip'), _askFare),
    ]);
  }

  // ---------------------------------------------------------------- news, contacts

  void _showNews() {
    final posts = ((info?['posts'] as List?) ?? []).cast<Map<String, dynamic>>();
    final allNews = _Chip(s('allPosts'), () {
      app.openTab(3);
      _hide();
    });
    if (posts.isEmpty) {
      _say(s('noPosts'));
      _next([allNews]);
      return;
    }
    final c = Bp.of(context);
    _say('', card: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      _cardTitle(s('latest')),
      for (final p in posts)
        Padding(
          padding: const EdgeInsets.only(top: 6),
          child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Padding(padding: const EdgeInsets.only(top: 7, right: 8), child: CircleAvatar(radius: 3, backgroundColor: _K(c.dark).accent)),
            Expanded(child: Text('${p['title']}', style: TextStyle(color: c.ink, fontSize: Fs.sm, fontWeight: FontWeight.w600, height: 1.4))),
          ]),
        ),
    ]));
    _next([allNews]);
  }

  void _contactCard() {
    final c = _contacts;
    if (!c.values.any((v) => v != null && '$v'.isNotEmpty)) {
      _say(s('noContacts'));
      return;
    }
    final k = _K(Bp.of(context).dark);
    final ink = Bp.of(context).ink;
    _say('', card: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      for (final e in m('labels').entries)
        if (c[e.key] != null && '${c[e.key]}'.isNotEmpty)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 4),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('${e.value}', style: TextStyle(color: k.steel, fontSize: Fs.xs, fontWeight: FontWeight.w600)),
              if (e.key == 'hotline' || e.key == 'email')
                GestureDetector(
                  onTap: () => _launch(e.key == 'hotline' ? 'tel:${_tel(c[e.key])}' : 'mailto:${c[e.key]}'),
                  child: Text('${c[e.key]}', style: TextStyle(color: k.accent, fontWeight: FontWeight.w700, fontSize: Fs.md)),
                )
              else
                Text('${c[e.key]}', style: TextStyle(color: ink, fontSize: Fs.sm, height: 1.4)),
            ]),
          ),
    ]));
  }

  String _tel(Object? n) => '$n'.replaceAll(RegExp(r'[^0-9+]'), '');

  Future<void> _launch(String url) async {
    try {
      await launchUrl(Uri.parse(url));
    } catch (_) {
      // No phone or mail app: nothing to open.
    }
  }

  // ---------------------------------------------------------------- emergency

  void _showUrgent() {
    final k = _K(Bp.of(context).dark);
    Widget call(String label, String number) => Padding(
          padding: const EdgeInsets.only(top: 6),
          child: FilledButton.icon(
            style: FilledButton.styleFrom(backgroundColor: k.urgent, foregroundColor: k.urgentInk, minimumSize: const Size.fromHeight(44)),
            onPressed: () => _launch('tel:$number'),
            icon: BpIcon('phone', size: 18, color: k.urgentInk),
            label: Text(label),
          ),
        );
    final hotline = _contacts['hotline'];
    _say('', card: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Text(s('urgentOnly'), style: TextStyle(fontWeight: FontWeight.w700, color: Bp.of(context).ink, height: 1.4)),
      call(s('call911'), '911'),
      if (hotline != null && '$hotline'.isNotEmpty) call(s('callHotline'), _tel(hotline)),
      call(s('callRedCross'), '143'),
    ]));
    final stops = <String, Map<String, dynamic>>{};
    for (final r in _routes) {
      for (final st in _stopsOf(r)) {
        stops['${st['id']}'] = st;
      }
    }
    if (!stops.values.any((st) => ((st['hotlines'] as Map?) ?? {}).isNotEmpty)) {
      _next();
      return;
    }
    _say(s('whereAccident'));
    _choices([for (final st in stops.values) _Chip(st['name'] as String, () => _localHotlines(st))]);
  }

  void _localHotlines(Map<String, dynamic> stop) {
    final lines = (stop['hotlines'] as Map?)?.cast<String, dynamic>() ?? {};
    final kinds = m('hotlineKinds').entries.where((e) => lines[e.key] != null && '${lines[e.key]}'.isNotEmpty).toList();
    if (kinds.isEmpty) {
      _say(s('noLocalHotlines', {'stop': '${stop['name']}'}));
      _next();
      return;
    }
    final k = _K(Bp.of(context).dark);
    _say('', card: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      _cardTitle(s('localHotlines', {'stop': '${stop['name']}'})),
      for (final e in kinds)
        InkWell(
          onTap: () => _launch('tel:${_tel(lines[e.key])}'),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 6),
            child: Row(children: [
              BpIcon('phone', size: 16, color: k.accent),
              const SizedBox(width: 8),
              Expanded(child: Text('${e.value}', style: TextStyle(color: Bp.of(context).ink, fontSize: Fs.sm))),
              Text('${lines[e.key]}', style: TextStyle(color: k.accent, fontWeight: FontWeight.w700)),
            ]),
          ),
        ),
    ]));
    _next();
  }

  // ---------------------------------------------------------------- complaints and tickets

  void _await(bool optional, void Function(String) done) {
    _queue = _queue.then((_) {
      _waiting = done;
      _waitingOptional = optional;
    });
  }

  void _startComplaint() {
    _say(s('whatHappened'));
    _choices([for (final e in m('categories').entries) _Chip(e.value as String, () => _complaintStep({'category': e.key}, 0))]);
  }

  static const _steps = [('bus_number', 'busNumber', true, 0), ('when', 'when', true, 0), ('details', 'details', false, 5), ('contact', 'contact', true, 0)];

  void _complaintStep(Map<String, String?> c, int i) {
    if (i >= _steps.length) {
      _sendComplaint(c);
      return;
    }
    final (field, question, optional, min) = _steps[i];
    _say(s(question));
    void answer(String text) {
      if (text.length < min) {
        _say(s('tooShort'));
        _await(optional, answer);
        return;
      }
      _complaintStep({...c, field: text.isEmpty ? null : text}, i + 1);
    }

    _await(optional, answer);
    _choices([
      if (optional) _Chip(s('skip'), () => _complaintStep({...c, field: null}, i + 1)),
      _Chip(s('cancel'), () => _menu(intro: s('more'))),
    ]);
  }

  Future<void> _sendComplaint(Map<String, String?> c) async {
    try {
      final r = await app.api.post('/complaints', c);
      if (!mounted) return;
      final k = _K(Bp.of(context).dark);
      _say('', card: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Row(children: [
          BpIcon('check-circle', size: 20, color: Bp.of(context).ok),
          const SizedBox(width: 6),
          Text(s('sent'), style: TextStyle(fontWeight: FontWeight.w800, color: Bp.of(context).ink)),
        ]),
        const SizedBox(height: S.s2),
        Text(s('ticketLabel'), style: TextStyle(color: k.steel, fontSize: Fs.xs)),
        SelectableText('${r['ticket']}', style: h(Fs.xl, weight: FontWeight.w800, color: k.accent)),
        const SizedBox(height: 4),
        Text(s('keep'), style: TextStyle(color: k.steel, fontSize: Fs.sm)),
      ]));
      _next();
    } on ApiException {
      _say(s('failed'));
      _next();
    }
  }

  Future<void> _checkTicket(String text) async {
    final found = RegExp(r'bp-\d{4}-[a-z0-9]{1,6}', caseSensitive: false).firstMatch(text)?.group(0) ?? text;
    final ticket = found.trim().toUpperCase();
    try {
      final r = await app.api.get('/complaints/$ticket');
      final at = DateTime.tryParse('${r.data['filedAt']}')?.toLocal();
      final when = at == null ? '' : MaterialLocalizations.of(context).formatShortDate(at);
      _say(s('ticketStatus', {'ticket': ticket, 'status': '${r.data['statusLabel']}', 'time': when}));
    } on ApiException catch (e) {
      _say(e.status == 404 ? s('noTicket') : s('offline'));
    }
    _next([_Chip(m('topics')['ticket'] as String? ?? 'Ticket', () => _topic('ticket'))]);
  }

  // ---------------------------------------------------------------- typed questions

  static const _keywords = <(String, List<String>)>[
    ('urgent', ['911', 'emergency', 'emerhensya', 'emergensya', 'accident', 'aksidente', 'naaksidente', 'injured', 'nasamdan', 'samad', 'sugat', 'dugo', 'blood', 'fire', 'sunog', 'saklolo', 'holdap', 'hold-up', 'holdup', 'robbery', 'tulisan', 'harass', 'gihasi', 'danger', 'delikado kaayo']),
    ('ticket', ['bp-', 'ticket', 'tiket', 'status sa', 'status ng']),
    ('complaint', ['complaint', 'complain', 'reklamo', 'ireklamo', 'overcharg', 'sobra ang', 'sobra og', 'rude', 'bastos', 'reckless', 'kusog kaayo', 'wala mohunong', 'hindi huminto', 'did not stop', "didn't stop", 'abusado']),
    ('lost', ['lost', 'nawala', 'nawad-an', 'nabilin', 'naiwan', 'wallet', 'pitaka', 'bag ', 'cellphone', 'naiwala']),
    ('whoMade', ['who made', 'who created', 'who built', 'who developed', 'sino gumawa', 'sino ang gumawa', 'kinsa naghimo', 'kinsay naghimo', 'capstone']),
    ('whatIs', ['what is byahengpabama', 'what is this', "what's this", 'ano ito', 'ano ba ito', 'ano ang byahengpabama', 'unsa ni', 'unsa ning', 'unsa ang byahengpabama']),
    ('privacy', ['privacy', 'my data', 'personal info', 'track me', 'tracking me', 'datos', 'impormasyon ko', 'akong impormasyon', 'safe ba']),
    ('free', ['free', 'libre', 'walay bayad', 'walang bayad', 'account', 'sign up', 'signup', 'register']),
    ('howWorks', ['how does it work', 'how does this work', 'how do you know', 'paano gumagana', 'paano mo nalalaman', 'paano mo alam', 'unsaon pagtrabaho', 'unsaon nimo pagkahibalo', 'accurate', 'tama ba', 'sakto ba', 'gps']),
    ('fare', ['fare', 'plete', 'pliti', 'pamasahe', 'price', 'magkano', 'tagpila', 'pila ang', 'pila akong', 'how much', 'bayad']),
    ('discount', ['discount', 'diskwento', 'student', 'estudyante', 'senior', 'pwd', 'tigulang']),
    ('bus', ['next bus', 'sunod nga bus', 'susunod na bus', 'asa na', 'nasaan', 'where is', 'kanus-a', 'kailan', 'when', 'arrive', 'moabot', 'abot', 'darating', 'dating', 'unsa oras', 'anong oras', 'what time', 'eta', 'track', 'bus']),
    ('news', ['announcement', 'news', 'balita', 'pahibalo', 'anunsyo', 'advisory', 'abiso', 'schedule']),
    ('contact', ['hotline', 'contact', 'number', 'numero', 'office', 'opisina', 'hours', 'oras', 'email', 'call', 'tawag', 'address']),
    ('thanks', ['thank', 'salamat', 'tenkyu', 'thx', ' ty ']),
    ('about', ['who are you', 'what are you', 'sino ka', 'ano ka', 'kinsa ka', 'unsa ka', 'what can you do', 'ano kaya mo', 'ano ang kaya', 'unsa imong mahimo', 'unsay imong mahimo', 'your name', 'pangalan mo', 'imong ngalan', 'robot', 'bot ka', 'tao ka', 'tawo ka', 'real person']),
    ('howareyou', ['how are you', 'kumusta ka', 'kamusta ka', 'musta ka', 'kumusta ikaw', 'kamusta ikaw', 'okay ka lang', 'ok ra ka']),
    ('hello', ['hello', 'hi ', 'hey', 'kumusta', 'kamusta', 'maayong', 'magandang', 'kuya', 'ate ally']),
  ];

  /// Questions about the app itself: which tab, the language or light/dark.
  static const _places = <(String, int?, List<String>)>[
    ('track', 1, ['bus tracking', 'track a bus', 'tracking', 'track the bus', 'i-track', 'tracker']),
    ('route', 1, ['route map', 'mapa', ' map ']),
    ('fare', 2, ['fare calculator', 'calculator', 'calculate', 'kalkulator']),
    ('matrix', 2, ['fare matrix', 'matrix', 'fare table', 'fare list']),
    ('news', 3, ['announcement page', 'announcements page', 'news page', 'where are the announcements', 'asa ang pahibalo', 'nasaan ang anunsyo']),
    ('lang', null, ['language', 'lengguahe', 'lenguahe', 'linggwahe', 'wika', 'pinulongan', 'tagalog', 'bisaya', 'cebuano', 'english', 'translate', 'filipino']),
    ('theme', null, ['dark mode', 'light mode', 'night mode', 'dark theme', 'light theme', 'theme', 'tema']),
  ];

  static const _restricted = ['admin', 'dashboard', 'log in', 'login', 'mag login', 'sign in', 'inspector', 'password', 'staff page', 'staff account', 'complaints list', 'backend'];

  void _send() {
    final text = _input.text.trim();
    if (text.isEmpty || T == null) return;
    _input.clear();
    _me(text);
    final waiting = _waiting;
    if (waiting != null) {
      _waiting = null;
      waiting(text);
      return;
    }
    final t = ' ${text.toLowerCase()} ';
    if (_restricted.any(t.contains)) {
      _say(s('restricted'));
      _next();
      return;
    }
    for (final (key, tab, words) in _places) {
      if (words.any(t.contains)) return _guide(key, tab);
    }
    final hit = _keywords.where((k) => k.$2.any(t.contains)).firstOrNull?.$1;
    switch (hit) {
      case 'whoMade' || 'whatIs' || 'privacy' || 'free' || 'howWorks' || 'about':
        _say(s(hit!));
        _next();
      case 'thanks':
        _say(s('thanks'));
        _next();
      case 'howareyou':
        _say(s('howAreYou'));
        _menu(intro: s('more'));
      case 'hello':
        _say(s('hello'));
        _menu(tiles: true);
      case null:
        _menu(intro: s('notGot'));
      default:
        _topic(hit!);
    }
  }

  void _guide(String key, int? tab) {
    final place = (m('places')[key] as List?)?.cast<String>();
    if (place != null) _say(place[1]);
    if (key == 'lang') {
      _choices([
        for (final e in m('langs').entries)
          if (e.key != app.lang)
            _Chip(e.value as String, () {
              app.setLang(e.key);
              _hide();
            }),
        _Chip(s('all'), () => _menu(intro: s('more'))),
      ]);
      return;
    }
    if (key == 'theme') {
      final dark = app.isDark(context);
      _next([
        _Chip(s(dark ? 'light' : 'dark'), () {
          app.setTheme(dark ? ThemeMode.light : ThemeMode.dark);
          _say(s(dark ? 'nowLight' : 'nowDark'));
          _next();
        }),
      ]);
      return;
    }
    _next([
      if (tab != null)
        _Chip(s('showMe'), () {
          app.openTab(tab);
          _hide();
        }),
    ]);
  }

  // ---------------------------------------------------------------- drawing

  Widget _text(String text) => Builder(builder: (context) => Text(text, style: TextStyle(color: Bp.of(context).ink, fontSize: Fs.md, height: 1.45)));

  Widget _cardTitle(String text) => Builder(
        builder: (context) => Padding(
          padding: const EdgeInsets.only(bottom: 6),
          child: Text(text, style: TextStyle(fontWeight: FontWeight.w800, color: Bp.of(context).ink, fontSize: Fs.md)),
        ),
      );

  @override
  Widget build(BuildContext context) {
    AppScope.of(context); // redraw on theme or language change
    final c = Bp.of(context);
    final k = _K(c.dark);
    final mq = MediaQuery.of(context);
    final fabBottom = widget.barHeight + 14;

    return LayoutBuilder(builder: (context, box) {
      final panelH = math.min(box.maxHeight * 0.88, 700.0) - 0;
      // Where the button sits inside the panel, so the chat grows out of it.
      final fabCenter = Offset(box.maxWidth - 14 - 28, panelH - (fabBottom + 28 - mq.viewInsets.bottom).clamp(0, panelH));
      final origin = Alignment(fabCenter.dx / box.maxWidth * 2 - 1, fabCenter.dy / panelH * 2 - 1);

      return Stack(children: [
        // Tapping outside the chat closes it.
        if (_open)
          Positioned.fill(
            child: FadeTransition(
              opacity: _pop.drive(CurveTween(curve: const Interval(0, 0.5))),
              child: GestureDetector(onTap: _hide, child: Container(color: const Color(0x52000000))),
            ),
          ),
        // The chat button: round, red, above the tab bar.
        if (!_open || _pop.status == AnimationStatus.reverse)
          Positioned(
            right: 14,
            bottom: fabBottom,
            child: ScaleTransition(
              scale: _fab.drive(CurveTween(curve: const Cubic(0.3, 1.5, 0.5, 1))),
              child: Semantics(
                button: true,
                label: app.t('Ask Ally'),
                child: Material(
                  color: c.brand,
                  shape: const CircleBorder(),
                  elevation: 6,
                  shadowColor: const Color(0x66000000),
                  child: InkWell(
                    customBorder: const CircleBorder(),
                    onTap: _show,
                    child: SizedBox(width: 56, height: 56, child: Center(child: BpIcon('chat', size: 24, color: c.brandInk))),
                  ),
                ),
              ),
            ),
          ),
        if (_open)
          Positioned(
            left: 0,
            right: 0,
            bottom: mq.viewInsets.bottom,
            height: math.min(panelH, box.maxHeight - mq.viewInsets.bottom - mq.padding.top - 12),
            child: AnimatedBuilder(
              animation: _pop,
              builder: (context, child) {
                final forward = _pop.status != AnimationStatus.reverse;
                final t = forward ? const Cubic(0.3, 1.25, 0.5, 1).transform(_pop.value) : Curves.easeInCubic.transform(_pop.value);
                return Opacity(
                  opacity: (_pop.value * 3).clamp(0.0, 1.0),
                  child: Transform.scale(scale: 0.08 + 0.92 * t, alignment: origin, child: child),
                );
              },
              child: _panel(c, k, mq),
            ),
          ),
      ]);
    });
  }

  Widget _panel(Bp c, _K k, MediaQueryData mq) {
    return Material(
      color: k.log,
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(borderRadius: const BorderRadius.vertical(top: Radius.circular(20)), side: BorderSide(color: k.line)),
      elevation: 12,
      shadowColor: const Color(0x66000000),
      child: Column(children: [
        // Header: the logo on white, Ally's name, and buttons for all topics and close.
        Container(
          color: k.head,
          padding: const EdgeInsets.fromLTRB(14, 12, 8, 12),
          child: Row(children: [
            _avatar(42, k),
            const SizedBox(width: 10),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(T?['title'] as String? ?? 'Ally', style: const TextStyle(color: Colors.white, fontSize: Fs.lg, fontWeight: FontWeight.w800, height: 1.15)),
                Text(T?['bot'] as String? ?? '', style: const TextStyle(color: Color(0xB8FFFFFF), fontSize: Fs.xs)),
              ]),
            ),
            IconButton(
              tooltip: T?['home'] as String?,
              onPressed: T == null ? null : () => _menu(intro: s('more')),
              icon: const BpIcon('home', size: 22, color: Colors.white),
            ),
            IconButton(tooltip: T?['close'] as String?, onPressed: _hide, icon: const BpIcon('x', size: 22, color: Colors.white)),
          ]),
        ),
        if (c.dark) Container(height: 1, color: k.line),
        Expanded(
          child: ListView(
            controller: _scroll,
            padding: const EdgeInsets.fromLTRB(14, 16, 14, 18),
            children: [
              for (final (i, msg) in _log.indexed) _bubble(msg, i, k, c),
              if (_typing) const _Typing(),
              if (_chips.isNotEmpty && !_typing) ...[
                const SizedBox(height: 6),
                if (_tiles) _tileGrid(k, c),
                Padding(
                  padding: const EdgeInsets.only(left: 38),
                  child: Wrap(spacing: 6, runSpacing: 6, children: [for (final ch in _chips) _chip(ch, k)]),
                ),
              ],
            ],
          ),
        ),
        // The typing box.
        Container(
          decoration: BoxDecoration(color: k.bar, border: Border(top: BorderSide(color: k.line))),
          padding: EdgeInsets.fromLTRB(12, 8, 8, 8 + (mq.viewInsets.bottom > 0 ? 0 : mq.padding.bottom)),
          child: Row(children: [
            Expanded(
              child: TextField(
                controller: _input,
                focusNode: _focus,
                enabled: T != null,
                textInputAction: TextInputAction.send,
                onSubmitted: (_) => _send(),
                style: TextStyle(color: c.ink, fontSize: Fs.md),
                decoration: InputDecoration(
                  hintText: _waiting != null && _waitingOptional ? '${T?['placeholder'] ?? ''}' : T?['placeholder'] as String?,
                  isDense: true,
                  filled: true,
                  fillColor: k.log,
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(999), borderSide: BorderSide(color: k.line)),
                  enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(999), borderSide: BorderSide(color: k.line)),
                  focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(999), borderSide: BorderSide(color: k.accent, width: 1.5)),
                ),
              ),
            ),
            const SizedBox(width: 6),
            Material(
              color: k.me,
              shape: const CircleBorder(),
              child: InkWell(
                customBorder: const CircleBorder(),
                onTap: _send,
                child: SizedBox(width: 44, height: 44, child: Center(child: BpIcon('arrow-right', size: 20, color: k.meInk))),
              ),
            ),
          ]),
        ),
      ]),
    );
  }

  Widget _avatar(double size, _K k) => Container(
        width: size,
        height: size,
        padding: EdgeInsets.all(size * 0.17),
        decoration: BoxDecoration(color: Colors.white, shape: BoxShape.circle, border: Border.all(color: k.line)),
        child: Image.asset('assets/images/pabama-logo-small.png'),
      );

  Widget _bubble(_Msg msg, int i, _K k, Bp c) {
    final prev = i > 0 ? _log[i - 1] : null;
    final first = !msg.mine && (prev == null || prev.mine);
    final r = msg.mine
        ? const BorderRadius.only(topLeft: Radius.circular(18), topRight: Radius.circular(18), bottomLeft: Radius.circular(18), bottomRight: Radius.circular(6))
        : BorderRadius.only(topLeft: Radius.circular(first ? 6 : 18), topRight: const Radius.circular(18), bottomLeft: const Radius.circular(18), bottomRight: const Radius.circular(18));
    final bubble = Container(
      padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 10),
      decoration: BoxDecoration(
        color: msg.mine ? k.me : k.bot,
        borderRadius: r,
        border: msg.mine ? null : Border.all(color: k.line),
      ),
      child: msg.child,
    );
    final row = Row(
      mainAxisAlignment: msg.mine ? MainAxisAlignment.end : MainAxisAlignment.start,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (!msg.mine) first ? Padding(padding: const EdgeInsets.only(right: 8), child: _avatar(30, k)) : const SizedBox(width: 38),
        if (msg.card) Expanded(child: bubble) else Flexible(child: FractionallySizedBox(widthFactor: null, child: bubble)),
        if (msg.mine) const SizedBox(width: 0),
      ],
    );
    return Padding(
      key: msg.key,
      padding: EdgeInsets.only(top: msg.mine || first ? 10 : 6, left: msg.mine ? 40 : 0, right: msg.mine ? 0 : (msg.card ? 0 : 30)),
      // New messages pop in from their own side, like chat bubbles.
      child: TweenAnimationBuilder<double>(
        tween: Tween(begin: 0, end: 1),
        duration: const Duration(milliseconds: 340),
        curve: const Cubic(0.3, 1.4, 0.5, 1),
        builder: (context, v, child) => Opacity(
          opacity: v.clamp(0.0, 1.0),
          child: Transform.scale(scale: 0.6 + 0.4 * v, alignment: msg.mine ? Alignment.bottomRight : Alignment.bottomLeft, child: child),
        ),
        child: row,
      ),
    );
  }

  Widget _tileGrid(_K k, Bp c) {
    const icons = {'bus': 'bus', 'fare': 'calculator', 'news': 'megaphone', 'complaint': 'chat'};
    final tiles = m('tiles').entries.toList();
    return Padding(
      padding: const EdgeInsets.only(left: 38, bottom: 8),
      child: GridView.count(
        crossAxisCount: 2,
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        mainAxisSpacing: 8,
        crossAxisSpacing: 8,
        childAspectRatio: 1.25,
        children: [
          for (final e in tiles)
            Material(
              color: k.bot,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14), side: BorderSide(color: k.line)),
              child: InkWell(
                borderRadius: BorderRadius.circular(14),
                onTap: () => _tap((e.value as List)[0] as String, () => _topic(e.key)),
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Container(
                      width: 36,
                      height: 36,
                      decoration: BoxDecoration(color: k.tint, borderRadius: BorderRadius.circular(10)),
                      child: Center(child: BpIcon(icons[e.key] ?? 'info', size: 20, color: k.accent)),
                    ),
                    const Spacer(),
                    Text('${(e.value as List)[0]}', style: TextStyle(fontWeight: FontWeight.w800, color: c.ink, fontSize: Fs.sm)),
                    Text('${(e.value as List)[1]}', maxLines: 2, overflow: TextOverflow.ellipsis, style: TextStyle(color: k.steel, fontSize: Fs.xs, height: 1.3)),
                  ]),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _chip(_Chip ch, _K k) {
    final urgent = ch.urgent;
    return Material(
      color: urgent ? k.urgent : k.bot,
      shape: StadiumBorder(side: BorderSide(color: urgent ? k.urgent : k.line)),
      child: InkWell(
        customBorder: const StadiumBorder(),
        onTap: () => _tap(ch.label, ch.onTap),
        child: ConstrainedBox(
          constraints: const BoxConstraints(minHeight: 40),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
            child: Text(ch.label, style: TextStyle(color: urgent ? k.urgentInk : k.accent, fontWeight: FontWeight.w700, fontSize: Fs.sm)),
          ),
        ),
      ),
    );
  }
}

/// Ally's typing dots.
class _Typing extends StatefulWidget {
  const _Typing();

  @override
  State<_Typing> createState() => _TypingState();
}

class _TypingState extends State<_Typing> with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(vsync: this, duration: const Duration(milliseconds: 1000))..repeat();

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final k = _K(Bp.of(context).dark);
    return Align(
      alignment: Alignment.centerLeft,
      child: Container(
        margin: const EdgeInsets.only(left: 38, top: 6),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(color: k.bot, borderRadius: BorderRadius.circular(18), border: Border.all(color: k.line)),
        child: AnimatedBuilder(
          animation: _c,
          builder: (context, _) => Row(mainAxisSize: MainAxisSize.min, children: [
            for (var i = 0; i < 3; i++)
              Builder(builder: (context) {
                final t = ((_c.value - i * 0.15) % 1);
                final up = t < 0.3 ? math.sin(t / 0.3 * math.pi) : 0.0;
                return Container(
                  width: 7,
                  height: 7,
                  margin: EdgeInsets.only(left: i == 0 ? 0 : 4),
                  transform: Matrix4.translationValues(0, -3 * up, 0),
                  decoration: BoxDecoration(color: k.steel.withValues(alpha: 0.4 + 0.6 * up), shape: BoxShape.circle),
                );
              }),
          ]),
        ),
      ),
    );
  }
}
