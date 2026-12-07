import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';

/// Material symbol for each stamp icon of the server's fixed catalog (StampIcons).
IconData stampIcon(String key) => switch (key) {
  'razor' => Icons.hardware_rounded,
  'comb' => Icons.brush_rounded,
  'mustache' => Icons.face_retouching_natural_rounded,
  'beard' => Icons.face_rounded,
  'clipper' => Icons.bolt_rounded,
  'pole' => Icons.storefront_rounded,
  'crown' => Icons.workspace_premium_rounded,
  'star' => Icons.star_rounded,
  'diamond' => Icons.diamond_rounded,
  _ => Icons.content_cut_rounded,
};

/// `#RRGGBB` from the salon's card design. The colours are the salon's brand data (like a logo),
/// not UI tokens, so the card looks the same here, on the web card and in Apple / Google Wallet.
Color designColor(String hex, Color fallback) {
  final h = hex.replaceFirst('#', '');
  final v = h.length == 6 ? int.tryParse(h, radix: 16) : null;
  return v == null ? fallback : Color(0xFF000000 | v);
}

/// How many stamps share a row for the salon's layout.
int stampsPerRow(String layout, int required) {
  final n = math.max(1, required);
  return switch (layout) {
    'one_row' => n,
    'rows_5' => math.min(5, n),
    'rows_4' => math.min(4, n),
    _ => (n / 2).ceil(),
  };
}

/// The digital stamp card drawn from the same design JSON as the web card and the wallet passes.
/// Labels come from the salon's design in the app's language.
class StampCard extends StatelessWidget {
  const new({required this.card, required this.visitsLabel, super.key});

  final WalletCardView card;
  final String visitsLabel;

  @override
  Widget build(BuildContext context) {
    final d = card.design;
    final c = context.sbColors;
    final lang = Localizations.localeOf(context).languageCode;
    final bg = designColor(d.background, c.primary);
    final fg = designColor(d.text, c.onPrimary);
    final accent = designColor(d.accent, c.accent);
    final stamp = designColor(d.stamp, c.accent);
    final empty = designColor(d.empty, c.onPrimary);
    final text = context.sbText;
    final required = math.max(1, card.requiredCount);
    final perRow = stampsPerRow(d.layout, required);
    final caps = text.labelSmall?.copyWith(color: accent, letterSpacing: 1.6);

    return Semantics(
      container: true,
      label: '${card.salon} · ${card.program.name} · ${card.stamps} / $required',
      child: DecoratedBox(
        decoration: BoxDecoration(
          color: bg,
          borderRadius: BorderRadius.circular(SbRadius.sheet),
          gradient: RadialGradient(
            center: AlignmentDirectional.topEnd.resolve(Directionality.of(context)),
            radius: 1.4,
            colors: [Color.alphaBlend(fg.withValues(alpha: 0.12), bg), bg],
            stops: const [0, 0.55],
          ),
          boxShadow: [BoxShadow(color: c.overlay, blurRadius: SbSpace.lg, offset: const Offset(0, SbSpace.xs))],
        ),
        child: Padding(
          padding: const EdgeInsetsDirectional.all(SbSpace.lg),
          child: DefaultTextStyle.merge(
            style: TextStyle(color: fg),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(d.wordmark?.isNotEmpty == true ? d.wordmark! : card.salon, style: text.titleMedium?.copyWith(color: fg, letterSpacing: 0.6), maxLines: 1, overflow: TextOverflow.ellipsis),
                          Text(card.program.name, style: text.bodySmall?.copyWith(color: fg.withValues(alpha: 0.7)), maxLines: 1, overflow: TextOverflow.ellipsis),
                        ],
                      ),
                    ),
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        if ((d.labelStamps[lang] ?? '').isNotEmpty) Text(d.labelStamps[lang]!.toUpperCase(), style: caps),
                        Text('${card.stamps}/$required', style: text.headlineSmall?.copyWith(color: fg, fontFeatures: const [FontFeature.tabularFigures()]), textDirection: TextDirection.ltr),
                      ],
                    ),
                  ],
                ),
                const SizedBox(height: SbSpace.lg),
                ExcludeSemantics(
                  child: Column(
                    children: [
                      for (var start = 1; start <= required; start += perRow)
                        Padding(
                          padding: const EdgeInsetsDirectional.only(bottom: SbSpace.sm),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              for (var n = start; n < math.min(start + perRow, required + 1); n++)
                                Flexible(
                                  child: Padding(
                                    padding: const EdgeInsetsDirectional.symmetric(horizontal: SbSpace.xxs),
                                    child: _Slot(
                                      on: n <= card.stamps,
                                      goal: n == required && n > card.stamps,
                                      icon: stampIcon(n == required && n > card.stamps ? 'star' : d.icon),
                                      frame: d.frame,
                                      emptyStyle: d.emptyStyle,
                                      bg: bg,
                                      stamp: stamp,
                                      empty: empty,
                                      accent: accent,
                                    ),
                                  ),
                                ),
                            ],
                          ),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: SbSpace.xs),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if ((d.labelName[lang] ?? '').isNotEmpty) Text(d.labelName[lang]!.toUpperCase(), style: caps),
                          Text(card.customer.name, style: text.bodyMedium?.copyWith(color: fg), maxLines: 1, overflow: TextOverflow.ellipsis),
                        ],
                      ),
                    ),
                    if (d.showVisits)
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(visitsLabel.toUpperCase(), style: caps),
                          Text('${card.visits}', style: text.bodyMedium?.copyWith(color: fg), textDirection: TextDirection.ltr),
                        ],
                      ),
                  ],
                ),
                if (d.showReward && card.rewardLabel.isNotEmpty) ...[
                  const SizedBox(height: SbSpace.sm),
                  Text('★ ${card.rewardLabel}', style: text.bodySmall?.copyWith(color: fg.withValues(alpha: 0.85)), maxLines: 2, overflow: TextOverflow.ellipsis),
                ],
                const SizedBox(height: SbSpace.sm),
                ClipRRect(
                  borderRadius: BorderRadius.circular(SbRadius.pill),
                  child: LinearProgressIndicator(
                    value: (card.stamps / required).clamp(0.0, 1.0),
                    minHeight: SbSpace.xxs,
                    color: accent,
                    backgroundColor: fg.withValues(alpha: 0.15),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _Slot extends StatelessWidget {
  const new({
    required this.on,
    required this.goal,
    required this.icon,
    required this.frame,
    required this.emptyStyle,
    required this.bg,
    required this.stamp,
    required this.empty,
    required this.accent,
  });

  final bool on;
  final bool goal;
  final IconData icon;
  final String frame;
  final String emptyStyle;
  final Color bg;
  final Color stamp;
  final Color empty;
  final Color accent;

  @override
  Widget build(BuildContext context) {
    final noFrame = frame == 'none';
    final radius = frame == 'square' ? BorderRadius.circular(SbRadius.card) : BorderRadius.circular(SbRadius.pill);
    final Color fill;
    final Color border;
    final Color glyph;
    if (on) {
      fill = noFrame ? Colors.transparent : stamp;
      border = noFrame ? Colors.transparent : stamp;
      glyph = noFrame ? stamp : bg;
    } else if (goal) {
      fill = Colors.transparent;
      border = accent;
      glyph = accent;
    } else {
      fill = emptyStyle == 'solid' ? empty.withValues(alpha: 0.12) : Colors.transparent;
      border = noFrame || emptyStyle != 'outline' ? Colors.transparent : empty.withValues(alpha: 0.45);
      glyph = empty.withValues(alpha: emptyStyle == 'faded' ? 0.22 : 0.4);
    }
    return ConstrainedBox(
      constraints: const BoxConstraints(maxWidth: SbSpace.xxl - SbSpace.xxs),
      child: AspectRatio(
        aspectRatio: 1,
        child: AnimatedContainer(
          duration: SbMotion.slow,
          curve: SbMotion.curve,
          decoration: BoxDecoration(color: fill, borderRadius: radius, border: Border.all(color: border, width: 2)),
          child: FractionallySizedBox(widthFactor: 0.58, heightFactor: 0.58, child: FittedBox(child: Icon(icon, color: glyph))),
        ),
      ),
    );
  }
}
