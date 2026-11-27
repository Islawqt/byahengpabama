import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'app_state.dart';
import 'design.dart';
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
          theme: bpTheme(Brightness.light),
          darkTheme: bpTheme(Brightness.dark),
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

  static const tabs = [('home', 'Home'), ('bus', 'Track a bus'), ('calculator', 'Fares'), ('megaphone', 'News')];

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final c = Bp.of(context);

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: (c.dark ? SystemUiOverlayStyle.light : SystemUiOverlayStyle.dark).copyWith(
        statusBarColor: c.surface,
        systemNavigationBarColor: c.surface,
        systemNavigationBarIconBrightness: c.dark ? Brightness.light : Brightness.dark,
      ),
      child: Scaffold(
        appBar: AppBar(
          toolbarHeight: 56,
          titleSpacing: S.s4,
          centerTitle: false,
          // The site's header: the Pabama logo and "Byaheng" + red "Pabama".
          title: Row(mainAxisSize: MainAxisSize.min, children: [
            Image.asset(
              c.dark ? 'assets/images/pabama-logo-small-dark.png' : 'assets/images/pabama-logo-small.png',
              height: 30,
              semanticLabel: 'Pabama',
            ),
            const SizedBox(width: S.s2),
            Text.rich(
              TextSpan(children: [
                const TextSpan(text: 'Byaheng'),
                TextSpan(text: 'Pabama', style: TextStyle(color: c.brandText)),
              ]),
              style: TextStyle(fontSize: Fs.lg, fontWeight: FontWeight.w700, letterSpacing: -0.2, color: c.ink),
            ),
          ]),
          actions: [
            IconButton(
              tooltip: app.t('Settings'),
              icon: BpIcon('theme', color: c.ink),
              onPressed: () => showSettings(context),
            ),
            const SizedBox(width: S.s1),
          ],
        ),
        body: IndexedStack(
          index: app.tab,
          children: const [HomeScreen(), TrackScreen(), FaresScreen(), NewsScreen()],
        ),
        bottomNavigationBar: TabBarMeniscus(
          index: app.tab,
          items: [for (final (icon, label) in tabs) (icon, app.t(label))],
          onTap: (i) {
            if (i == app.tab) return;
            HapticFeedback.selectionClick();
            app.openTab(i);
          },
        ),
      ),
    );
  }
}

/// The phone tab bar from the website: the current tab sits in a red circle
/// in a round dip of the bar, and both glide to the tab that is tapped. The
/// tabs never reload, so here the glide always runs to the end.
class TabBarMeniscus extends StatelessWidget {
  const TabBarMeniscus({super.key, required this.index, required this.items, required this.onTap});

  final int index;
  final List<(String, String)> items;
  final ValueChanged<int> onTap;

  static const double _dip = 35; // radius of the dip; the circle is 52 across
  static const double _bead = 52;

  @override
  Widget build(BuildContext context) {
    final c = Bp.of(context);
    final bottom = MediaQuery.paddingOf(context).bottom;

    return TweenAnimationBuilder<double>(
      tween: Tween(end: index.toDouble()),
      duration: const Duration(milliseconds: 320),
      curve: Curves.easeOutCubic,
      builder: (context, at, _) {
        return LayoutBuilder(builder: (context, box) {
          final slot = box.maxWidth / items.length;
          final x = (at + 0.5) * slot;
          return SizedBox(
            height: 12 + 58 + bottom,
            child: Stack(clipBehavior: Clip.none, children: [
              Positioned.fill(child: CustomPaint(painter: _BarPainter(x: x, dip: _dip, fill: c.surface, line: c.border))),
              // The tabs: icon over label; the current one's icon moves into the circle.
              Positioned(
                left: 0,
                right: 0,
                top: 12,
                bottom: bottom,
                child: Row(children: [
                  for (var i = 0; i < items.length; i++)
                    Expanded(
                      child: Semantics(
                        selected: i == index,
                        button: true,
                        label: items[i].$2,
                        excludeSemantics: true,
                        child: InkResponse(
                          onTap: () => onTap(i),
                          radius: 40,
                          child: Column(mainAxisAlignment: MainAxisAlignment.end, children: [
                            Opacity(
                              opacity: (1 - (at - i).abs()).clamp(0.0, 1.0) > 0.5 ? 0 : 1,
                              child: BpIcon(items[i].$1, size: 22, color: c.ink2),
                            ),
                            const SizedBox(height: 2),
                            Padding(
                              padding: const EdgeInsets.only(bottom: 6),
                              child: Text(
                                items[i].$2,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: Fs.xs,
                                  height: 1.2,
                                  fontWeight: i == index ? FontWeight.w700 : FontWeight.w600,
                                  color: i == index ? c.brandText : c.ink2,
                                ),
                              ),
                            ),
                          ]),
                        ),
                      ),
                    ),
                ]),
              ),
              // The red circle, centred on the bar's top edge.
              Positioned(
                left: x - _bead / 2,
                top: -_bead / 2,
                child: IgnorePointer(
                  child: Container(
                    width: _bead,
                    height: _bead,
                    decoration: BoxDecoration(
                      color: c.brand,
                      shape: BoxShape.circle,
                      boxShadow: const [BoxShadow(color: Color(0x33000000), blurRadius: 8, offset: Offset(0, 3))],
                    ),
                    alignment: Alignment.center,
                    child: AnimatedSwitcher(
                      duration: const Duration(milliseconds: 180),
                      transitionBuilder: (child, a) => FadeTransition(opacity: a, child: ScaleTransition(scale: Tween(begin: 0.6, end: 1.0).animate(a), child: child)),
                      child: BpIcon(items[index].$1, key: ValueKey(index), size: 24, color: c.brandInk),
                    ),
                  ),
                ),
              ),
            ]),
          );
        });
      },
    );
  }
}

/// The bar's background with a round dip cut out under the current tab.
class _BarPainter extends CustomPainter {
  _BarPainter({required this.x, required this.dip, required this.fill, required this.line});

  final double x;
  final double dip;
  final Color fill;
  final Color line;

  @override
  void paint(Canvas canvas, Size size) {
    final bar = Path()..addRect(Offset.zero & size);
    final hole = Path()..addOval(Rect.fromCircle(center: Offset(x, 0), radius: dip));
    canvas.drawPath(Path.combine(PathOperation.difference, bar, hole), Paint()..color = fill);
    // The top border, broken where the dip is.
    final p = Paint()
      ..color = line
      ..strokeWidth = 1;
    canvas.drawLine(Offset.zero, Offset((x - dip).clamp(0.0, size.width), 0), p);
    canvas.drawLine(Offset((x + dip).clamp(0.0, size.width), 0), Offset(size.width, 0), p);
  }

  @override
  bool shouldRepaint(_BarPainter old) => old.x != x || old.fill != fill || old.line != line;
}
