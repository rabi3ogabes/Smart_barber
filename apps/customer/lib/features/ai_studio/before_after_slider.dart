import 'package:material_ui/material_ui.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

/// Before / After comparison: "Before" on the start side, "After" on the end side, with a drag
/// handle between them. Works the same way round in Arabic (RTL) and English (LTR), and can be
/// moved with a screen reader's increase / decrease actions.
class BeforeAfterSlider extends StatefulWidget {
  const new({required this.before, required this.after, super.key, this.initial = 0.5, this.aspectRatio = 4 / 5});

  final Widget before;
  final Widget after;

  /// Share of the width showing "Before", from the start side.
  final double initial;
  final double aspectRatio;

  @override
  State<BeforeAfterSlider> createState() => _BeforeAfterSliderState();
}

class _BeforeAfterSliderState extends State<BeforeAfterSlider> {
  static const _step = 0.1;
  late double _position = widget.initial.clamp(0, 1);

  void _set(double v) => setState(() => _position = v.clamp(0.0, 1.0));

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    final rtl = Directionality.of(context) == TextDirection.rtl;

    return AspectRatio(
      aspectRatio: widget.aspectRatio,
      child: LayoutBuilder(
        builder: (context, box) {
          final width = box.maxWidth;
          double fromStart(double dx) => (rtl ? width - dx : dx) / width;
          return Semantics(
            slider: true,
            label: '${l.aiBefore} / ${l.aiAfter}. ${l.aiCompareHint}',
            value: '${(_position * 100).round()}%',
            increasedValue: '${((_position + _step).clamp(0, 1) * 100).round()}%',
            decreasedValue: '${((_position - _step).clamp(0, 1) * 100).round()}%',
            onIncrease: () => _set(_position + _step),
            onDecrease: () => _set(_position - _step),
            child: GestureDetector(
              behavior: HitTestBehavior.opaque,
              onTapDown: (d) => _set(fromStart(d.localPosition.dx)),
              onHorizontalDragUpdate: (d) => _set(_position + (rtl ? -d.delta.dx : d.delta.dx) / width),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(SbRadius.card),
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    widget.after,
                    ClipRect(
                      clipper: _StartClip(fraction: _position, rtl: rtl),
                      child: widget.before,
                    ),
                    PositionedDirectional(
                      start: _position * width - 1,
                      top: 0,
                      bottom: 0,
                      child: Container(width: 2, color: c.surface),
                    ),
                    PositionedDirectional(
                      start: _position * width - SbLayout.touchTarget / 2,
                      top: 0,
                      bottom: 0,
                      child: Center(
                        child: Container(
                          key: const ValueKey('before-after-handle'),
                          width: SbLayout.touchTarget,
                          height: SbLayout.touchTarget,
                          decoration: BoxDecoration(
                            color: c.surface,
                            shape: BoxShape.circle,
                            border: Border.all(color: c.border),
                          ),
                          child: Icon(Icons.compare_arrows_rounded, color: c.primary),
                        ),
                      ),
                    ),
                    PositionedDirectional(top: SbSpace.sm, start: SbSpace.sm, child: _Label(l.aiBefore)),
                    PositionedDirectional(top: SbSpace.sm, end: SbSpace.sm, child: _Label(l.aiAfter)),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}

class _Label extends StatelessWidget {
  const new(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    final c = context.sbColors;
    return ExcludeSemantics(
      child: DecoratedBox(
        decoration: BoxDecoration(color: c.surface, borderRadius: BorderRadius.circular(SbRadius.pill)),
        child: Padding(
          padding: const EdgeInsetsDirectional.symmetric(horizontal: SbSpace.sm, vertical: SbSpace.xxs),
          child: Text(text, style: context.sbText.labelMedium?.copyWith(color: c.textPrimary)),
        ),
      ),
    );
  }
}

/// Keeps the [fraction] of the width nearest the start side.
class _StartClip extends CustomClipper<Rect> {
  const new({required this.fraction, required this.rtl});

  final double fraction;
  final bool rtl;

  @override
  Rect getClip(Size size) {
    final w = size.width * fraction;
    return rtl ? Rect.fromLTWH(size.width - w, 0, w, size.height) : Rect.fromLTWH(0, 0, w, size.height);
  }

  @override
  bool shouldReclip(_StartClip old) => old.fraction != fraction || old.rtl != rtl;
}
