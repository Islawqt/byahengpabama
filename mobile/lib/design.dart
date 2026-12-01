import 'package:flutter/material.dart';

/// The website's design, for the app: the tokens in resources/css/tokens.css
/// (light and dark), the type, spacing and corner sizes, and the shared
/// pieces (card, badge, button, switch, select) from components.css.

/// Colours, light and dark, exactly as on the website.
@immutable
class Bp extends ThemeExtension<Bp> {
  const Bp({
    required this.canvas,
    required this.surface,
    required this.surface2,
    required this.ink,
    required this.ink2,
    required this.ink3,
    required this.border,
    required this.borderStrong,
    required this.brand,
    required this.brandInk,
    required this.brandText,
    required this.brandTint,
    required this.focus,
    required this.ok,
    required this.okBg,
    required this.warn,
    required this.warnBg,
    required this.info,
    required this.infoBg,
    required this.neutral,
    required this.neutralBg,
    required this.danger,
    required this.dangerBg,
    required this.dark,
  });

  final Color canvas, surface, surface2, ink, ink2, ink3, border, borderStrong;
  final Color brand, brandInk, brandText, brandTint, focus;
  final Color ok, okBg, warn, warnBg, info, infoBg, neutral, neutralBg, danger, dangerBg;
  final bool dark;

  static const light = Bp(
    canvas: Color(0xFFF4F3EF),
    surface: Color(0xFFFFFFFF),
    surface2: Color(0xFFECEBE7),
    ink: Color(0xFF111111),
    ink2: Color(0xFF4A4A45),
    ink3: Color(0xFF5F5E58),
    border: Color(0xFFD6D4CE),
    borderStrong: Color(0xFF8C8A83),
    brand: Color(0xFFB00000),
    brandInk: Color(0xFFFFFFFF),
    brandText: Color(0xFFB00000),
    brandTint: Color(0xFFFDE7E7),
    focus: Color(0xFF0A55A0),
    ok: Color(0xFF0E6B3F),
    okBg: Color(0xFFE3F3EA),
    warn: Color(0xFF7A4E00),
    warnBg: Color(0xFFFFEFCF),
    info: Color(0xFF0A55A0),
    infoBg: Color(0xFFE3EEFA),
    neutral: Color(0xFF45443F),
    neutralBg: Color(0xFFE9E8E3),
    danger: Color(0xFFA30000),
    dangerBg: Color(0xFFFDE7E7),
    dark: false,
  );

  static const night = Bp(
    canvas: Color(0xFF121212),
    surface: Color(0xFF1C1C1C),
    surface2: Color(0xFF262624),
    ink: Color(0xFFF4F3EF),
    ink2: Color(0xFFC4C2BB),
    ink3: Color(0xFFA8A69F),
    border: Color(0xFF33322F),
    borderStrong: Color(0xFF7A7872),
    brand: Color(0xFFFF7A7A),
    brandInk: Color(0xFF1A0000),
    brandText: Color(0xFFFF7A7A),
    brandTint: Color(0xFF3A1212),
    focus: Color(0xFF8CC4FF),
    ok: Color(0xFF7EDCA8),
    okBg: Color(0xFF10291C),
    warn: Color(0xFFF5C46E),
    warnBg: Color(0xFF2E2208),
    info: Color(0xFF93C8FF),
    infoBg: Color(0xFF0E2238),
    neutral: Color(0xFFCFCDC6),
    neutralBg: Color(0xFF2A2A27),
    danger: Color(0xFFFF9494),
    dangerBg: Color(0xFF3A1212),
    dark: true,
  );

  static Bp of(BuildContext context) => Theme.of(context).extension<Bp>()!;

  /// The next bus's tinted block: 9% brand over the surface, as on the site.
  Color get nextTint => Color.alphaBlend(brand.withValues(alpha: 0.09), surface);

  /// The text and background colours for a badge tone.
  (Color, Color) tone(String tone) => switch (tone) {
        'ok' => (ok, okBg),
        'warn' => (warn, warnBg),
        'info' => (info, infoBg),
        'danger' => (danger, dangerBg),
        'brand' => (brandText, brandTint),
        _ => (neutral, neutralBg),
      };

  @override
  Bp copyWith() => this;

  @override
  Bp lerp(covariant Bp? other, double t) {
    if (other == null) return this;
    Color l(Color a, Color b) => Color.lerp(a, b, t)!;
    return Bp(
      canvas: l(canvas, other.canvas),
      surface: l(surface, other.surface),
      surface2: l(surface2, other.surface2),
      ink: l(ink, other.ink),
      ink2: l(ink2, other.ink2),
      ink3: l(ink3, other.ink3),
      border: l(border, other.border),
      borderStrong: l(borderStrong, other.borderStrong),
      brand: l(brand, other.brand),
      brandInk: l(brandInk, other.brandInk),
      brandText: l(brandText, other.brandText),
      brandTint: l(brandTint, other.brandTint),
      focus: l(focus, other.focus),
      ok: l(ok, other.ok),
      okBg: l(okBg, other.okBg),
      warn: l(warn, other.warn),
      warnBg: l(warnBg, other.warnBg),
      info: l(info, other.info),
      infoBg: l(infoBg, other.infoBg),
      neutral: l(neutral, other.neutral),
      neutralBg: l(neutralBg, other.neutralBg),
      danger: l(danger, other.danger),
      dangerBg: l(dangerBg, other.dangerBg),
      dark: t < 0.5 ? dark : other.dark,
    );
  }
}

/// Spacing (--s-1 … --s-7), corners (--r-*) and touch sizes, in logical pixels.
abstract final class S {
  static const double s1 = 4, s2 = 8, s3 = 12, s4 = 16, s5 = 24, s6 = 32, s7 = 48;
  static const double rSm = 8, rMd = 12, rLg = 16, rPill = 999;
  static const double tap = 48, tapLg = 56, gutter = 16;
}

/// Overpass for headings and the numbers people scan for (bus numbers, times,
/// fares); the phone's own font for everything else, as on the website.
const heading = 'Overpass';

TextStyle h(double size, {FontWeight weight = FontWeight.w700, Color? color, double? height, double? spacing}) => TextStyle(
      fontFamily: heading,
      fontSize: size,
      fontWeight: weight,
      color: color,
      height: height,
      letterSpacing: spacing,
      fontFeatures: const [FontFeature.tabularFigures()],
    );

/// The site's type sizes (--fs-*).
abstract final class Fs {
  static const double xs = 13, sm = 14, md = 16, lg = 18, xl = 20, x2l = 24, x3l = 32;
}

ThemeData bpTheme(Brightness brightness) {
  final c = brightness == Brightness.dark ? Bp.night : Bp.light;
  final scheme = ColorScheme(
    brightness: brightness,
    primary: c.brand,
    onPrimary: c.brandInk,
    secondary: c.brandText,
    onSecondary: c.brandInk,
    error: c.danger,
    onError: c.surface,
    surface: c.surface,
    onSurface: c.ink,
    onSurfaceVariant: c.ink2,
    outline: c.borderStrong,
    outlineVariant: c.border,
    secondaryContainer: c.surface2,
    onSecondaryContainer: c.ink,
    surfaceContainerHighest: c.surface2,
  );
  final base = ThemeData(useMaterial3: true, brightness: brightness, colorScheme: scheme);
  final shape8 = RoundedRectangleBorder(borderRadius: BorderRadius.circular(S.rSm));

  return base.copyWith(
    extensions: [c],
    scaffoldBackgroundColor: c.canvas,
    canvasColor: c.canvas,
    dividerColor: c.border,
    hintColor: c.ink2,
    textTheme: base.textTheme.apply(fontFamily: 'Roboto', bodyColor: c.ink, displayColor: c.ink).copyWith(
          bodyMedium: base.textTheme.bodyMedium?.copyWith(fontSize: Fs.md, height: 1.5, color: c.ink),
        ),
    appBarTheme: AppBarTheme(
      backgroundColor: c.surface,
      foregroundColor: c.ink,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      scrolledUnderElevation: 0,
      shape: Border(bottom: BorderSide(color: c.border)),
      titleTextStyle: h(Fs.lg, color: c.ink),
    ),
    cardTheme: CardThemeData(
      elevation: 0,
      margin: EdgeInsets.zero,
      color: c.surface,
      surfaceTintColor: Colors.transparent,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(S.rMd), side: BorderSide(color: c.border)),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: c.brand,
        foregroundColor: c.brandInk,
        minimumSize: const Size(0, S.tap),
        padding: const EdgeInsets.symmetric(horizontal: S.s4),
        shape: shape8,
        textStyle: const TextStyle(fontSize: Fs.md, fontWeight: FontWeight.w600),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        backgroundColor: c.surface,
        foregroundColor: c.ink,
        minimumSize: const Size(0, S.tap),
        padding: const EdgeInsets.symmetric(horizontal: S.s4),
        side: BorderSide(color: c.borderStrong, width: 1.5),
        shape: shape8,
        textStyle: const TextStyle(fontSize: Fs.md, fontWeight: FontWeight.w600),
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(foregroundColor: c.brandText, textStyle: const TextStyle(fontWeight: FontWeight.w700)),
    ),
    bottomSheetTheme: BottomSheetThemeData(
      backgroundColor: c.surface,
      surfaceTintColor: Colors.transparent,
      dragHandleColor: c.borderStrong,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    ),
    progressIndicatorTheme: ProgressIndicatorThemeData(color: c.brand),
    // Opening a news post and going back: a quick fade and rise, not the slow zoom.
    pageTransitionsTheme: const PageTransitionsTheme(builders: {
      TargetPlatform.android: QuickPageTransitions(),
      TargetPlatform.iOS: QuickPageTransitions(),
    }),
    dropdownMenuTheme: DropdownMenuThemeData(textStyle: TextStyle(color: c.ink, fontSize: Fs.md)),
  );
}

/// One of the website's icons (PulsoIcon, rendered to assets/icons), tinted.
class BpIcon extends StatelessWidget {
  const BpIcon(this.name, {super.key, this.size = 22, this.color});

  final String name;
  final double size;
  final Color? color;

  @override
  Widget build(BuildContext context) =>
      ImageIcon(AssetImage('assets/icons/$name.png'), size: size, color: color ?? IconTheme.of(context).color);
}

/// .card: white (or dark) surface, 1px border, 12px corners, 16px padding.
class BpCard extends StatelessWidget {
  const BpCard({super.key, required this.child, this.padding = const EdgeInsets.all(S.s4), this.color, this.onTap, this.radius = S.rMd, this.borderColor});

  final Widget child;
  final EdgeInsetsGeometry padding;
  final Color? color;
  final Color? borderColor;
  final VoidCallback? onTap;
  final double radius;

  @override
  Widget build(BuildContext context) {
    final c = Bp.of(context);
    final shape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(radius), side: BorderSide(color: borderColor ?? c.border));
    return Material(
      color: color ?? c.surface,
      shape: shape,
      clipBehavior: Clip.antiAlias,
      child: onTap == null ? Padding(padding: padding, child: child) : InkWell(onTap: onTap, child: Padding(padding: padding, child: child)),
    );
  }
}

/// .card-title
class CardTitle extends StatelessWidget {
  const CardTitle(this.text, {super.key, this.trailing});

  final String text;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: S.s3),
        child: Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
          Expanded(child: Text(text, style: h(Fs.lg, height: 1.2, color: Bp.of(context).ink))),
          if (trailing != null) trailing!,
        ]),
      );
}

/// .eyebrow: small capitals above a title.
class Eyebrow extends StatelessWidget {
  const Eyebrow(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) => Text(
        text.toUpperCase(),
        style: TextStyle(color: Bp.of(context).ink2, fontSize: Fs.xs, fontWeight: FontWeight.w600, letterSpacing: 0.8),
      );
}

/// A page heading with its lede, as at the top of the site's pages.
class PageHead extends StatelessWidget {
  const PageHead({super.key, required this.title, this.lede});

  final String title;
  final String? lede;

  @override
  Widget build(BuildContext context) {
    final c = Bp.of(context);
    return Padding(
      padding: const EdgeInsets.only(bottom: S.s4),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(title, style: h(28, height: 1.15, spacing: -0.4, color: c.ink)),
        if (lede != null) ...[
          const SizedBox(height: S.s2),
          Text(lede!, style: TextStyle(color: c.ink2, fontSize: Fs.md, height: 1.5)),
        ],
      ]),
    );
  }
}

/// .badge: a pill with a small shape before the words. Each tone has its own
/// shape (dot, triangle, ring, dash, diamond), so status never depends on
/// colour alone.
class BpBadge extends StatelessWidget {
  const BpBadge({super.key, required this.label, required this.tone});

  final String label;
  final String tone;

  @override
  Widget build(BuildContext context) {
    final (fg, bg) = Bp.of(context).tone(tone);
    return Container(
      padding: EdgeInsets.fromLTRB(tone == 'brand' ? 10 : 8, 2, 10, 2),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(S.rPill)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        if (tone != 'brand') ...[CustomPaint(size: const Size(9, 9), painter: _Mark(tone, fg)), const SizedBox(width: 6)],
        Text(label, style: TextStyle(color: fg, fontSize: Fs.xs, fontWeight: FontWeight.w600, height: 1.5)),
      ]),
    );
  }
}

class _Mark extends CustomPainter {
  _Mark(this.tone, this.color);

  final String tone;
  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final p = Paint()..color = color;
    final c = size.center(Offset.zero);
    switch (tone) {
      case 'ok':
        canvas.drawCircle(c, 4, p);
      case 'warn':
        canvas.drawPath(Path()..moveTo(c.dx, 0)..lineTo(size.width, size.height)..lineTo(0, size.height)..close(), p);
      case 'info':
        canvas.drawCircle(c, 3.2, p..style = PaintingStyle.stroke..strokeWidth = 2);
      case 'danger':
        canvas.save();
        canvas.translate(c.dx, c.dy);
        canvas.rotate(0.785398);
        canvas.drawRect(const Rect.fromLTWH(-3.5, -3.5, 7, 7), p);
        canvas.restore();
      default:
        canvas.drawRRect(RRect.fromRectAndRadius(Rect.fromCenter(center: c, width: 8, height: 2), const Radius.circular(1)), p);
    }
  }

  @override
  bool shouldRepaint(_Mark old) => old.tone != tone || old.color != color;
}

/// .segmented: a grey track with the chosen option as a raised white tile
/// that slides between options.
class BpSegmented<T> extends StatelessWidget {
  const BpSegmented({super.key, required this.value, required this.options, required this.onChanged});

  final T value;
  final Map<T, String> options;
  final ValueChanged<T> onChanged;

  @override
  Widget build(BuildContext context) {
    final c = Bp.of(context);
    final keys = options.keys.toList();
    final at = keys.indexOf(value).clamp(0, keys.length - 1);
    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: c.surface2,
        border: Border.all(color: c.border),
        borderRadius: BorderRadius.circular(S.rSm + 4),
      ),
      child: LayoutBuilder(builder: (context, box) {
        final w = (box.maxWidth - (keys.length - 1) * 4) / keys.length;
        return Stack(children: [
          AnimatedPositioned(
            duration: const Duration(milliseconds: 220),
            curve: const Cubic(0.3, 0.9, 0.3, 1),
            left: at * (w + 4),
            top: 0,
            bottom: 0,
            width: w,
            child: DecoratedBox(
              decoration: BoxDecoration(
                color: c.surface,
                borderRadius: BorderRadius.circular(S.rSm),
                border: Border.all(color: c.borderStrong, width: 1.5),
              ),
            ),
          ),
          Row(children: [
            for (var i = 0; i < keys.length; i++) ...[
              if (i > 0) const SizedBox(width: 4),
              Expanded(
                child: Semantics(
                  selected: i == at,
                  button: true,
                  child: InkWell(
                    borderRadius: BorderRadius.circular(S.rSm),
                    onTap: () => onChanged(keys[i]),
                    child: ConstrainedBox(
                      constraints: const BoxConstraints(minHeight: 44),
                      child: Center(
                        child: Padding(
                          padding: const EdgeInsets.symmetric(horizontal: S.s2, vertical: S.s1),
                          child: AnimatedDefaultTextStyle(
                            duration: const Duration(milliseconds: 150),
                            style: TextStyle(color: i == at ? c.ink : c.ink2, fontWeight: FontWeight.w600, fontSize: Fs.md, height: 1.25),
                            child: Text(options[keys[i]]!, textAlign: TextAlign.center),
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ]),
        ]);
      }),
    );
  }
}

/// .field-label
class FieldLabel extends StatelessWidget {
  const FieldLabel(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: 6),
        child: Text(text, style: TextStyle(color: Bp.of(context).ink, fontSize: Fs.sm, fontWeight: FontWeight.w600)),
      );
}


/// Pages open with a short fade and a small rise (about 0.2 s), and close the
/// same way backwards. Android's back swipe still works.
class QuickPageTransitions extends PageTransitionsBuilder {
  const QuickPageTransitions();

  @override
  Duration get transitionDuration => const Duration(milliseconds: 220);

  @override
  Duration get reverseTransitionDuration => const Duration(milliseconds: 180);

  @override
  Widget buildTransitions<T>(PageRoute<T> route, BuildContext context, Animation<double> animation, Animation<double> secondaryAnimation, Widget child) {
    final curved = CurvedAnimation(parent: animation, curve: Curves.easeOutCubic, reverseCurve: Curves.easeInCubic);
    return FadeTransition(
      opacity: curved,
      child: SlideTransition(position: Tween(begin: const Offset(0, 0.03), end: Offset.zero).animate(curved), child: child),
    );
  }
}

/// The tabs, all kept alive (nothing reloads, scroll places stay). The tab
/// that opens fades in and rises a little, quickly (about 0.2 s).
class FadeIndexedStack extends StatefulWidget {
  const FadeIndexedStack({super.key, required this.index, required this.children});

  final int index;
  final List<Widget> children;

  @override
  State<FadeIndexedStack> createState() => _FadeIndexedStackState();
}

class _FadeIndexedStackState extends State<FadeIndexedStack> with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(vsync: this, duration: const Duration(milliseconds: 200), value: 1);
  late final Animation<double> _a = CurvedAnimation(parent: _c, curve: Curves.easeOutCubic);

  @override
  void didUpdateWidget(FadeIndexedStack old) {
    super.didUpdateWidget(old);
    if (old.index != widget.index) _c.forward(from: 0);
  }

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Stack(fit: StackFit.expand, children: [
      for (var i = 0; i < widget.children.length; i++)
        Offstage(
          offstage: i != widget.index,
          child: TickerMode(
            enabled: i == widget.index,
            // The same wrappers on every tab, so no tab's state is ever rebuilt.
            child: FadeTransition(
              opacity: i == widget.index ? _a : kAlwaysCompleteAnimation,
              child: SlideTransition(
                position: Tween(begin: const Offset(0, 0.015), end: Offset.zero).animate(i == widget.index ? _a : kAlwaysCompleteAnimation),
                child: widget.children[i],
              ),
            ),
          ),
        ),
    ]);
  }
}
