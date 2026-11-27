import 'package:flutter/material.dart';

import '../api.dart';
import '../app_state.dart';
import '../design.dart';
import '../widgets.dart';

/// News from Pabama: pinned posts first, filtered by category.
class NewsScreen extends StatefulWidget {
  const NewsScreen({super.key});

  @override
  State<NewsScreen> createState() => _NewsScreenState();
}

class _NewsScreenState extends State<NewsScreen> {
  ApiResult? _news;
  bool _failed = false;
  String? _category;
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
    final query = {'category': _category};
    final kept = app.api.saved('/news', query);
    if (kept != null) setState(() => _news = kept);
    try {
      final fresh = await app.api.get('/news', query);
      if (mounted && query['category'] == _category) {
        setState(() {
          _news = fresh;
          _failed = false;
        });
      }
    } on ApiException {
      if (mounted && _news == null) setState(() => _failed = true);
    }
  }

  @override
  Widget build(BuildContext context) {
    AppScope.of(context);
    if (_failed) return Center(child: LoadError(onRetry: _load));
    if (_news == null) return const Center(child: CircularProgressIndicator());

    final categories = ((_news!.data['categories'] as List?) ?? []).cast<Map<String, dynamic>>();
    final posts = ((_news!.data['posts'] as List?) ?? []).cast<Map<String, dynamic>>();

    final c = Bp.of(context);
    final pinned = posts.where((p) => p['pinned'] == true).toList();
    final rest = posts.where((p) => p['pinned'] != true).toList();
    return QuietRefresh(
      onRefresh: _load,
      child: ListView(
        physics: pullable,
        padding: screenPadding,
        children: [
          PageHead(title: app.t('News'), lede: app.t('Advisories, schedule changes and news from Pabama.')),
          // One scrolling row of filters, so posts start near the top.
          SizedBox(
            height: 40,
            child: ListView(scrollDirection: Axis.horizontal, children: [
              _filter(null, app.t('All')),
              for (final cat in categories) _filter(cat['name'] as String, cat['label'] as String),
            ]),
          ),
          const SizedBox(height: S.s4),
          if (_news!.isSaved) ...[SavedNotice(savedAt: _news!.savedAt!), const SizedBox(height: S.s3)],
          if (posts.isEmpty) Text(app.t('No news right now.'), style: TextStyle(color: c.ink2)),
          if (pinned.isNotEmpty) ...[
            _section(context, 'pushpin', app.t('Pinned')),
            for (final p in pinned) ...[_PostCard(post: p), const SizedBox(height: S.s3)],
            if (rest.isNotEmpty) ...[const SizedBox(height: S.s3), _section(context, 'megaphone', app.t('Latest'))],
          ],
          for (final p in rest) ...[_PostCard(post: p), const SizedBox(height: S.s3)],
        ],
      ),
    );
  }

  /// "Pinned" / "Latest" above their posts (the site's .post-section).
  Widget _section(BuildContext context, String icon, String label) {
    final c = Bp.of(context);
    return Padding(
      padding: const EdgeInsets.only(bottom: S.s3),
      child: Row(children: [
        BpIcon(icon, size: 16, color: c.ink2),
        const SizedBox(width: 6),
        Text(label, style: TextStyle(color: c.ink2, fontSize: Fs.sm, fontWeight: FontWeight.w700)),
      ]),
    );
  }

  /// The site's .chip: outlined pill; the chosen one is solid ink.
  Widget _filter(String? value, String label) {
    final c = Bp.of(context);
    final on = _category == value;
    return Padding(
      padding: const EdgeInsets.only(right: S.s2),
      child: Material(
        color: on ? c.ink : c.surface,
        shape: StadiumBorder(side: BorderSide(color: on ? c.ink : c.borderStrong, width: 1.5)),
        child: InkWell(
          customBorder: const StadiumBorder(),
          onTap: () {
            setState(() {
              _category = value;
              _news = null;
            });
            _load();
          },
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: S.s3),
            child: Center(
              child: Text(label, style: TextStyle(color: on ? c.canvas : c.ink, fontSize: Fs.sm, fontWeight: FontWeight.w600)),
            ),
          ),
        ),
      ),
    );
  }
}

/// A post card: category badge and date, title, a short excerpt.
class _PostCard extends StatelessWidget {
  const _PostCard({required this.post});

  final Map<String, dynamic> post;

  @override
  Widget build(BuildContext context) {
    final c = Bp.of(context);
    final date = DateTime.tryParse(post['publishedAt'] as String? ?? '')?.toLocal();
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return BpCard(
      onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => PostScreen(id: post['id'] as int, title: post['title'] as String))),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Wrap(spacing: S.s2, runSpacing: S.s1, crossAxisAlignment: WrapCrossAlignment.center, children: [
          BpBadge(label: post['categoryLabel'] as String? ?? '', tone: post['tone'] as String? ?? ''),
          if (date != null) Text('${months[date.month - 1]} ${date.day}, ${date.year}', style: TextStyle(fontSize: Fs.sm, color: c.ink2)),
        ]),
        const SizedBox(height: S.s2),
        Text(post['title'] as String, style: h(Fs.lg, height: 1.2, color: c.ink)),
        const SizedBox(height: S.s2),
        Text(post['excerpt'] as String? ?? '', maxLines: 3, overflow: TextOverflow.ellipsis, style: TextStyle(color: c.ink2)),
      ]),
    );
  }
}

class PostScreen extends StatefulWidget {
  const PostScreen({super.key, required this.id, required this.title});

  final int id;
  final String title;

  @override
  State<PostScreen> createState() => _PostScreenState();
}

class _PostScreenState extends State<PostScreen> {
  ApiResult? _post;
  bool _failed = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    final api = AppScope.read(context).api;
    final kept = api.saved('/news/${widget.id}');
    if (kept != null) setState(() => _post = kept);
    try {
      final fresh = await api.get('/news/${widget.id}');
      if (mounted) setState(() => _post = fresh);
    } on ApiException {
      if (mounted && _post == null) setState(() => _failed = true);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.title, maxLines: 1, overflow: TextOverflow.ellipsis)),
      body: _failed
          ? Center(child: LoadError(onRetry: _load))
          : _post == null
              ? const Center(child: CircularProgressIndicator())
              : ListView(padding: const EdgeInsets.fromLTRB(S.gutter, S.s5, S.gutter, S.s6), children: [
                  Text(_post!.data['title'] as String, style: h(Fs.x2l, height: 1.2, color: Bp.of(context).ink)),
                  const SizedBox(height: S.s4),
                  SelectableText(_post!.data['body'] as String? ?? '', style: TextStyle(fontSize: Fs.lg, height: 1.6, color: Bp.of(context).ink)),
                ]),
    );
  }
}
