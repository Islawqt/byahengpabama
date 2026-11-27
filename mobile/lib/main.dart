import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'app_state.dart';
import 'screens/fares_screen.dart';
import 'screens/home_screen.dart';
import 'screens/news_screen.dart';
import 'screens/settings_sheet.dart';
import 'screens/track_screen.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final prefs = await SharedPreferences.getInstance();
  runApp(ByahengPabamaApp(state: AppState(prefs)));
}

const pabamaRed = Color(0xFFB00000);
const pabamaRedDark = Color(0xFFFF7B7B);

ThemeData _theme(Brightness brightness) {
  final dark = brightness == Brightness.dark;
  final scheme = ColorScheme.fromSeed(seedColor: pabamaRed, brightness: brightness).copyWith(
    primary: dark ? pabamaRedDark : pabamaRed,
    onPrimary: dark ? const Color(0xFF1A0000) : Colors.white,
    surface: dark ? const Color(0xFF1C1C1C) : Colors.white,
  );
  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    scaffoldBackgroundColor: dark ? const Color(0xFF121212) : const Color(0xFFF4F3EF),
    cardTheme: CardThemeData(
      elevation: 0,
      margin: EdgeInsets.zero,
      color: scheme.surface,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
    ),
    navigationBarTheme: NavigationBarThemeData(
      backgroundColor: scheme.surface,
      indicatorColor: scheme.primary.withValues(alpha: 0.14),
      surfaceTintColor: Colors.transparent,
      labelTextStyle: WidgetStatePropertyAll(
        TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: scheme.onSurface),
      ),
    ),
  );
}

class ByahengPabamaApp extends StatelessWidget {
  const ByahengPabamaApp({super.key, required this.state});

  final AppState state;

  @override
  Widget build(BuildContext context) {
    return AppScope(
      state: state,
      child: ListenableBuilder(
        listenable: state,
        builder: (context, _) => MaterialApp(
          title: 'ByahengPabama',
          debugShowCheckedModeBanner: false,
          themeMode: state.theme,
          theme: _theme(Brightness.light),
          darkTheme: _theme(Brightness.dark),
          home: const Shell(),
        ),
      ),
    );
  }
}

/// The four tabs stay alive side by side (IndexedStack): switching tabs never
/// reloads a screen, and the bottom bar never moves.
class Shell extends StatelessWidget {
  const Shell({super.key});

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final dark = Theme.of(context).brightness == Brightness.dark;

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: dark ? SystemUiOverlayStyle.light : SystemUiOverlayStyle.dark,
      child: Scaffold(
        appBar: AppBar(
          backgroundColor: Theme.of(context).scaffoldBackgroundColor,
          surfaceTintColor: Colors.transparent,
          centerTitle: false,
          title: Text.rich(TextSpan(children: [
            const TextSpan(text: 'Byaheng', style: TextStyle(fontWeight: FontWeight.w800)),
            TextSpan(
              text: 'Pabama',
              style: TextStyle(fontWeight: FontWeight.w800, color: Theme.of(context).colorScheme.primary),
            ),
          ])),
          actions: [
            IconButton(
              tooltip: app.t('Settings'),
              icon: const Icon(Icons.tune_rounded),
              onPressed: () => showSettings(context),
            ),
          ],
        ),
        body: IndexedStack(
          index: app.tab,
          children: const [HomeScreen(), TrackScreen(), FaresScreen(), NewsScreen()],
        ),
        bottomNavigationBar: NavigationBar(
          selectedIndex: app.tab,
          onDestinationSelected: (i) {
            HapticFeedback.selectionClick();
            app.openTab(i);
          },
          destinations: [
            NavigationDestination(icon: const Icon(Icons.home_outlined), selectedIcon: const Icon(Icons.home_rounded), label: app.t('Home')),
            NavigationDestination(icon: const Icon(Icons.directions_bus_outlined), selectedIcon: const Icon(Icons.directions_bus_rounded), label: app.t('Track a bus')),
            NavigationDestination(icon: const Icon(Icons.calculate_outlined), selectedIcon: const Icon(Icons.calculate_rounded), label: app.t('Fares')),
            NavigationDestination(icon: const Icon(Icons.campaign_outlined), selectedIcon: const Icon(Icons.campaign_rounded), label: app.t('News')),
          ],
        ),
      ),
    );
  }
}
