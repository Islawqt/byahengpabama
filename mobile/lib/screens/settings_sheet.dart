import 'package:flutter/material.dart';

import '../app_state.dart';
import '../design.dart';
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
        child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          FieldLabel(app.t('Language')),
          BpSegmented<String>(value: app.lang, options: languages, onChanged: app.setLang),
          const SizedBox(height: S.s5),
          FieldLabel(app.t('Theme')),
          BpSegmented<ThemeMode>(
            value: app.theme,
            options: {ThemeMode.system: app.t('Same as phone'), ThemeMode.light: app.t('Light'), ThemeMode.dark: app.t('Dark')},
            onChanged: app.setTheme,
          ),
        ]),
      ),
    );
  }
}
