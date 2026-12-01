import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'app_state.dart';
import 'design.dart';
import 'strings.dart';

/// The website's header controls, 1:1: the language pill with its small menu,
/// and the light/dark switch (the red knob rolls across as the sun turns
/// into the moon, clouds by day, stars by night, and a little bus drives
/// across with its lights on).

/// Language: a pill (red globe, the language's name, a chevron) that opens a
/// short menu of full names with their codes (EN, TL, BIS).
class LanguagePill extends StatelessWidget {
  const LanguagePill({super.key});

  static const _codes = {'en': 'EN', 'fil': 'TL', 'ceb': 'BIS'};

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final c = Bp.of(context);
    return PopupMenuButton<String>(
      tooltip: app.t('Language'),
      position: PopupMenuPosition.under,
      offset: const Offset(0, 8),
      color: c.surface,
      surfaceTintColor: Colors.transparent,
      elevation: 8,
      shadowColor: const Color(0x2E000000),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(S.rMd), side: BorderSide(color: c.border)),
      constraints: const BoxConstraints(minWidth: 236),
      onSelected: (code) {
        HapticFeedback.selectionClick();
        app.setLang(code);
      },
      itemBuilder: (context) => [
        PopupMenuItem<String>(
          enabled: false,
          height: 28,
          child: Text(app.t('Language'), style: TextStyle(color: c.ink2, fontSize: Fs.xs, fontWeight: FontWeight.w600)),
        ),
        for (final l in languages.entries)
          PopupMenuItem<String>(
            value: l.key,
            height: 44,
            child: Row(children: [
              Container(
                constraints: const BoxConstraints(minWidth: 36),
                height: 26,
                padding: const EdgeInsets.symmetric(horizontal: 5),
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: l.key == app.lang ? c.brand : c.surface2,
                  borderRadius: BorderRadius.circular(7),
                ),
                child: Text(_codes[l.key]!,
                    style: TextStyle(
                        fontSize: 11, fontWeight: FontWeight.w800, letterSpacing: 0.55, color: l.key == app.lang ? c.brandInk : c.ink2)),
              ),
              const SizedBox(width: 10),
              Expanded(child: Text(l.value, style: TextStyle(color: c.ink, fontSize: Fs.md, fontWeight: FontWeight.w600))),
              if (l.key == app.lang) BpIcon('check', size: 18, color: c.brandText),
            ]),
          ),
      ],
      child: Container(
        constraints: const BoxConstraints(minHeight: 40),
        padding: const EdgeInsets.fromLTRB(3, 3, 10, 3),
        decoration: BoxDecoration(
          color: c.surface2,
          borderRadius: BorderRadius.circular(S.rPill),
          border: Border.all(color: c.border),
        ),
        child: Row(mainAxisSize: MainAxisSize.min, children: [
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(color: c.brand, shape: BoxShape.circle),
            alignment: Alignment.center,
            child: BpIcon('globe', size: 18, color: c.brandInk),
          ),
          const SizedBox(width: 6),
          Text(languages[app.lang] ?? 'English', style: TextStyle(color: c.ink, fontSize: Fs.sm, fontWeight: FontWeight.w700)),
          const SizedBox(width: 6),
          BpIcon('chevron-down', size: 16, color: c.ink2),
        ]),
      ),
    );
  }
}

/// Light / dark: one tap. Each time the app opens it starts like the phone;
/// a tap lasts until the app is closed (as on the website).
class ThemeSwitch extends StatelessWidget {
  const ThemeSwitch({super.key});

  static const _knobCurve = Cubic(0.5, 1.6, 0.4, 1);
  static const _busCurve = Cubic(0.45, 0, 0.3, 1);

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    // The switch moves the moment it is tapped, in the new theme's colours
    // straight away, as on the website.
    final dark = app.isDark(context);
    final c = dark ? Bp.night : Bp.light;

    return Semantics(
      toggled: dark,
      label: app.t('Dark theme'),
      button: true,
      child: GestureDetector(
        onTap: () {
          HapticFeedback.lightImpact();
          app.setTheme(dark ? ThemeMode.light : ThemeMode.dark);
        },
        child: Container(
          width: 76,
          height: 36,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(S.rPill),
            gradient: LinearGradient(
              colors: dark ? const [Color(0xFF1C2340), Color(0xFF2C1D3F)] : const [Color(0xFFFFE9B8), Color(0xFFCFE6FF)],
            ),
            border: Border.all(color: c.border),
          ),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(S.rPill),
            child: Stack(clipBehavior: Clip.hardEdge, children: [
              // Two small stars at night.
              AnimatedOpacity(
                opacity: dark ? 0.9 : 0,
                duration: const Duration(milliseconds: 400),
                child: const CustomPaint(size: Size(76, 36), painter: _Stars()),
              ),
              // Two small clouds by day; they drift off at night.
              AnimatedPositioned(
                duration: const Duration(milliseconds: 500),
                top: 3,
                right: dark ? 0 : 6,
                child: AnimatedOpacity(
                  opacity: dark ? 0 : 0.95,
                  duration: const Duration(milliseconds: 400),
                  child: const CustomPaint(size: Size(18, 8), painter: _Cloud()),
                ),
              ),
              // The little Pabama bus: parked right by day, drives left at night with its lights on.
              AnimatedPositioned(
                duration: const Duration(milliseconds: 600),
                curve: _busCurve,
                left: dark ? 3 : 30,
                bottom: 3,
                child: SizedBox(
                  width: 40,
                  height: 16,
                  child: AnimatedCrossFade(
                    duration: const Duration(milliseconds: 400),
                    firstChild: Image.asset('assets/images/switch-bus-day.png', width: 40, height: 16),
                    secondChild: Image.asset('assets/images/switch-bus-night.png', width: 40, height: 16),
                    crossFadeState: dark ? CrossFadeState.showSecond : CrossFadeState.showFirst,
                  ),
                ),
              ),
              // The red knob rolls right and turns once; the sun becomes the moon.
              AnimatedPositioned(
                duration: const Duration(milliseconds: 520),
                curve: _knobCurve,
                left: dark ? 43 : 3,
                top: 3,
                child: AnimatedRotation(
                  turns: dark ? 1 : 0,
                  duration: const Duration(milliseconds: 520),
                  curve: _knobCurve,
                  child: Container(
                    width: 28,
                    height: 28,
                    decoration: BoxDecoration(
                      color: c.brand,
                      shape: BoxShape.circle,
                      boxShadow: const [BoxShadow(color: Color(0x40000000), blurRadius: 6, offset: Offset(0, 2))],
                    ),
                    alignment: Alignment.center,
                    child: AnimatedSwitcher(
                      duration: const Duration(milliseconds: 300),
                      transitionBuilder: (child, a) => FadeTransition(
                        opacity: a,
                        child: RotationTransition(turns: Tween(begin: -0.25, end: 0.0).animate(a), child: ScaleTransition(scale: a, child: child)),
                      ),
                      child: BpIcon(dark ? 'moon' : 'sun', key: ValueKey(dark), size: 17, color: c.brandInk),
                    ),
                  ),
                ),
              ),
            ]),
          ),
        ),
      ),
    );
  }
}

class _Stars extends CustomPainter {
  const _Stars();

  @override
  void paint(Canvas canvas, Size size) {
    final p = Paint()..color = Colors.white;
    canvas.drawCircle(const Offset(11.5, 7.5), 1.5, p);
    canvas.drawCircle(const Offset(20.5, 10.5), 1.2, p);
    canvas.drawCircle(const Offset(31.5, 6.5), 1, p);
    canvas.drawCircle(const Offset(39.5, 11.5), 1, p);
  }

  @override
  bool shouldRepaint(_Stars old) => false;
}

class _Cloud extends CustomPainter {
  const _Cloud();

  @override
  void paint(Canvas canvas, Size size) {
    // The site's cloud: an 11×5 pill with two smaller bumps on top.
    final p = Paint()..color = Colors.white;
    canvas.drawRRect(RRect.fromLTRBR(6, 3, 17, 8, const Radius.circular(2.5)), p);
    canvas.drawRRect(RRect.fromLTRBR(2, 2, 11, 5, const Radius.circular(1.5)), p);
    canvas.drawRRect(RRect.fromLTRBR(10.5, 2.5, 18.5, 4.5, const Radius.circular(1)), p);
  }

  @override
  bool shouldRepaint(_Cloud old) => false;
}
