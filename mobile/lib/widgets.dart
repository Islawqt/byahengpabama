import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'app_state.dart';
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

/// A thin line when the screen shows the copy saved on the phone.
class SavedNotice extends StatelessWidget {
  const SavedNotice({super.key, required this.savedAt});

  final DateTime savedAt;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final scheme = Theme.of(context).colorScheme;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(color: scheme.secondaryContainer, borderRadius: BorderRadius.circular(12)),
      child: Row(children: [
        Icon(Icons.wifi_off_rounded, size: 18, color: scheme.onSecondaryContainer),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            app.t('No connection. Showing what was saved at :time.', {'time': clock(savedAt)}),
            style: TextStyle(fontSize: 13, color: scheme.onSecondaryContainer),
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
    return Padding(
      padding: const EdgeInsets.all(24),
      child: Column(mainAxisSize: MainAxisSize.min, children: [
        const Icon(Icons.signal_wifi_connected_no_internet_4_rounded, size: 40),
        const SizedBox(height: 12),
        Text(app.t("Can't load this right now. Check your signal."), textAlign: TextAlign.center),
        const SizedBox(height: 12),
        FilledButton(onPressed: onRetry, child: Text(app.t('Try again'))),
      ]),
    );
  }
}

/// A status pill. "Incoming" is good news, so it is green, not a warning.
class StatusPill extends StatelessWidget {
  const StatusPill({super.key, required this.label, required this.status, required this.tone});

  final String label;
  final String status;
  final String tone;

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final effective = status == 'incoming' ? 'ok' : tone;
    final (bg, fg) = switch (effective) {
      'ok' => dark ? (const Color(0xFF13351F), const Color(0xFF7FD69B)) : (const Color(0xFFE3F4E8), const Color(0xFF1E6B3A)),
      'danger' => dark ? (const Color(0xFF3D1414), const Color(0xFFFF9B9B)) : (const Color(0xFFFDE3E1), const Color(0xFFA30000)),
      'info' => dark ? (const Color(0xFF14273D), const Color(0xFF9CC7FF)) : (const Color(0xFFE2EEFC), const Color(0xFF1D4F91)),
      _ => dark ? (const Color(0xFF2A2A2A), const Color(0xFFCFCFCF)) : (const Color(0xFFEEECE6), const Color(0xFF4A4945)),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(99)),
      child: Text(label, style: TextStyle(color: fg, fontSize: 12.5, fontWeight: FontWeight.w700)),
    );
  }
}

/// A labelled group of choices (direction, bus type).
class Choice<T> extends StatelessWidget {
  const Choice({super.key, required this.value, required this.options, required this.onChanged});

  final T value;
  final Map<T, String> options;
  final ValueChanged<T> onChanged;

  @override
  Widget build(BuildContext context) {
    return SegmentedButton<T>(
      showSelectedIcon: false,
      style: const ButtonStyle(visualDensity: VisualDensity.standard),
      segments: [
        for (final entry in options.entries)
          ButtonSegment<T>(value: entry.key, label: Text(entry.value, textAlign: TextAlign.center)),
      ],
      selected: {value},
      onSelectionChanged: (s) => onChanged(s.first),
    );
  }
}

class SectionLabel extends StatelessWidget {
  const SectionLabel(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: 8),
        child: Text(text, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
      );
}

/// A stop dropdown in a rounded box.
class StopPicker extends StatelessWidget {
  const StopPicker({super.key, required this.value, required this.stops, required this.hint, required this.onChanged});

  final int? value;
  final List<Map<String, dynamic>> stops;
  final String hint;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14),
      decoration: BoxDecoration(
        border: Border.all(color: Theme.of(context).colorScheme.outline),
        borderRadius: BorderRadius.circular(12),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<int>(
          value: stops.any((s) => s['id'] == value) ? value : null,
          isExpanded: true,
          hint: Text(hint),
          items: [for (final s in stops) DropdownMenuItem(value: s['id'] as int, child: Text(s['name'] as String))],
          onChanged: (id) {
            if (id != null) onChanged(id);
          },
        ),
      ),
    );
  }
}
