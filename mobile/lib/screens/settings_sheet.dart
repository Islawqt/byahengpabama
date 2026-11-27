import 'package:flutter/material.dart';

import '../app_state.dart';
import '../strings.dart';

void showSettings(BuildContext context) {
  showModalBottomSheet<void>(
    context: context,
    showDragHandle: true,
    builder: (_) => const _SettingsSheet(),
  );
}

class _SettingsSheet extends StatelessWidget {
  const _SettingsSheet();

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
        child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(app.t('Language'), style: const TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          SegmentedButton<String>(
            showSelectedIcon: false,
            segments: [for (final l in languages.entries) ButtonSegment(value: l.key, label: Text(l.value))],
            selected: {app.lang},
            onSelectionChanged: (s) => app.setLang(s.first),
          ),
          const SizedBox(height: 20),
          Text(app.t('Theme'), style: const TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          SegmentedButton<ThemeMode>(
            showSelectedIcon: false,
            segments: [
              ButtonSegment(value: ThemeMode.system, label: Text(app.t('Same as phone'))),
              ButtonSegment(value: ThemeMode.light, label: Text(app.t('Light'))),
              ButtonSegment(value: ThemeMode.dark, label: Text(app.t('Dark'))),
            ],
            selected: {app.theme},
            onSelectionChanged: (s) => app.setTheme(s.first),
          ),
        ]),
      ),
    );
  }
}
