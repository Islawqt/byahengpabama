import 'package:flutter/material.dart';

import '../api.dart';
import '../app_state.dart';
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
      if (mounted && query['category'] == _category) setState(() {
        _news = fresh;
        _failed = false;
      });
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

    return QuietRefresh(
      onRefresh: _load,
      child: ListView(
        physics: pullable,
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        children: [
          Text(app.t('News'), style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800)),
          const SizedBox(height: 6),
          Text(app.t('Advisories, schedule changes and news from Pabama.'), style: TextStyle(color: Theme.of(context).hintColor)),
          const SizedBox(height: 12),
          // One scrolling row of filters, so posts start near the top.
          SizedBox(
            height: 40,
            child: ListView(scrollDirection: Axis.horizontal, children: [
              _filter(null, app.t('All')),
              for (final c in categories) _filter(c['name'] as String, c['label'] as String),
            ]),
          ),
          const SizedBox(height: 12),
          if (_news!.isSaved) ...[SavedNotice(savedAt: _news!.savedAt!), const SizedBox(height: 12)],
          if (posts.isEmpty) Text(app.t('No news right now.')),
          for (final p in posts) ...[_PostCard(post: p), const SizedBox(height: 10)],
        ],
      ),
    );
  }

  Widget _filter(String? value, String label) => Padding(
        padding: const EdgeInsets.only(right: 8),
        child: ChoiceChip(
          label: Text(label),
          selected: _category == value,
          onSelected: (_) {
            setState(() {
              _category = value;
              _news = null;
            });
            _load();
          },
        ),
      );
}

class _PostCard extends StatelessWidget {
  const _PostCard({required this.post});

  final Map<String, dynamic> post;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final date = DateTime.tryParse(post['publishedAt'] as String? ?? '')?.toLocal();
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => PostScreen(id: post['id'] as int, title: post['title'] as String))),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Wrap(spacing: 8, crossAxisAlignment: WrapCrossAlignment.center, children: [
              StatusPill(label: post['categoryLabel'] as String? ?? '', status: '', tone: post['tone'] as String? ?? ''),
              if (post['pinned'] == true) Text(app.t('Pinned'), style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
              if (date != null) Text('${date.year}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}',
                  style: TextStyle(fontSize: 12.5, color: Theme.of(context).hintColor)),
            ]),
            const SizedBox(height: 8),
            Text(post['title'] as String, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
            const SizedBox(height: 6),
            Text(post['excerpt'] as String? ?? '', maxLines: 3, overflow: TextOverflow.ellipsis),
          ]),
        ),
      ),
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
              : ListView(padding: const EdgeInsets.all(20), children: [
                  Text(_post!.data['title'] as String, style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 14),
                  SelectableText(_post!.data['body'] as String? ?? '', style: const TextStyle(fontSize: 16, height: 1.5)),
                ]),
    );
  }
}
