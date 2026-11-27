import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'app_state.dart';
import 'design.dart';
import 'strings.dart';

/// Scrolling that can be pulled past the top, on Android too.
const pullable = AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics());

/// Pull down to refresh with no spinner: a small tap feel, the data is fetched
/// in the background, and the numbers change in place when it arrives.
class QuietRefresh extends StatefulWidget {
  const QuietRefresh({super.key, required this.onRefresh, required this.child});

  final Future<void> Function() onRefresh;
  final Widget child;

  @override
  State<QuietRefresh> createState() => _QuietRefreshState();
}

class _QuietRefreshState extends State<QuietRefresh> {
  bool _busy = false;

  bool _onScroll(ScrollNotification n) {
    if (!_busy && n is ScrollUpdateNotification && n.dragDetails != null && n.metrics.pixels < -64) {
      _busy = true;
      HapticFeedback.lightImpact();
      widget.onRefresh().whenComplete(() => _busy = false);
    }
    return false;
  }

  @override
  Widget build(BuildContext context) => NotificationListener<ScrollNotification>(onNotification: _onScroll, child: widget.child);
}

/// Room at the bottom of every screen, so the last card can scroll above
/// the tab bar's red circle and Ally's button.
const double screenBottom = 104;

/// The padding of every screen's list: the site's 16px gutter.
const screenPadding = EdgeInsets.fromLTRB(S.gutter, S.s4, S.gutter, screenBottom);

/// A thin line when the screen shows the copy saved on the phone (the site's
/// "info may be old" banner).
class SavedNotice extends StatelessWidget {
  const SavedNotice({super.key, required this.savedAt});

  final DateTime savedAt;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final c = Bp.of(context);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: S.s3, vertical: 10),
      decoration: BoxDecoration(color: c.warnBg, borderRadius: BorderRadius.circular(S.rMd)),
      child: Row(children: [
        BpIcon('wifi-off', size: 18, color: c.warn),
        const SizedBox(width: S.s2),
        Expanded(
          child: Text(
            app.t('No connection. Showing what was saved at :time.', {'time': clock(savedAt)}),
            style: TextStyle(fontSize: Fs.sm, color: c.warn, fontWeight: FontWeight.w600),
          ),
        ),
      ]),
    );
  }
}

/// Shown only when there is nothing saved yet and no connection.
class LoadError extends StatelessWidget {
  const LoadError({super.key, required this.onRetry});

  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final c = Bp.of(context);
    return Padding(
      padding: const EdgeInsets.all(S.s5),
      child: Column(mainAxisSize: MainAxisSize.min, children: [
        BpIcon('wifi-off', size: 40, color: c.ink2),
        const SizedBox(height: S.s3),
        Text(app.t("Can't load this right now. Check your signal."), textAlign: TextAlign.center, style: TextStyle(color: c.ink2)),
        const SizedBox(height: S.s3),
        FilledButton(onPressed: onRetry, child: Text(app.t('Try again'))),
      ]),
    );
  }
}

/// A status badge. "Incoming" is good news, so it is green, not a warning.
class StatusPill extends StatelessWidget {
  const StatusPill({super.key, required this.label, required this.status, required this.tone});

  final String label;
  final String status;
  final String tone;

  @override
  Widget build(BuildContext context) => BpBadge(label: label, tone: status == 'incoming' ? 'ok' : tone);
}

/// A labelled group of choices (direction, bus type): the site's switch.
class Choice<T> extends StatelessWidget {
  const Choice({super.key, required this.value, required this.options, required this.onChanged});

  final T value;
  final Map<T, String> options;
  final ValueChanged<T> onChanged;

  @override
  Widget build(BuildContext context) => BpSegmented<T>(value: value, options: options, onChanged: onChanged);
}

class SectionLabel extends StatelessWidget {
  const SectionLabel(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) => FieldLabel(text);
}

/// A stop list in the site's select box: 1.5px border, 8px corners, 48px tall.
class StopPicker extends StatelessWidget {
  const StopPicker({super.key, required this.value, required this.stops, required this.hint, required this.onChanged});

  final int? value;
  final List<Map<String, dynamic>> stops;
  final String hint;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    final c = Bp.of(context);
    return Container(
      constraints: const BoxConstraints(minHeight: S.tap),
      padding: const EdgeInsets.only(left: S.s3, right: S.s2),
      decoration: BoxDecoration(
        color: c.surface,
        border: Border.all(color: c.borderStrong, width: 1.5),
        borderRadius: BorderRadius.circular(S.rSm),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<int>(
          value: stops.any((s) => s['id'] == value) ? value : null,
          isExpanded: true,
          dropdownColor: c.surface,
          borderRadius: BorderRadius.circular(S.rMd),
          icon: BpIcon('chevron-down', size: 20, color: c.ink2),
          style: TextStyle(color: c.ink, fontSize: Fs.md),
          hint: Text(hint, style: TextStyle(color: c.ink3, fontSize: Fs.md)),
          items: [for (final s in stops) DropdownMenuItem(value: s['id'] as int, child: Text(s['name'] as String))],
          onChanged: (id) {
            if (id != null) onChanged(id);
          },
        ),
      ),
    );
  }
}
