import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/app/routes.dart';
import 'package:smartbarber_customer/features/ai_studio/ai_studio_providers.dart';
import 'package:smartbarber_customer/features/ai_studio/ai_studio_tab.dart';
import 'package:smartbarber_customer/features/ai_studio/studio_labels.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';
import 'package:smartbarber_customer/features/common/display.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

/// "Which style suits me?": three questions → suggestions from this salon's styles, each with the
/// facts that matched. Always labelled as suggestions (rule 10); the server does the matching.
class StyleQuizScreen extends ConsumerStatefulWidget {
  const new({super.key});

  @override
  ConsumerState<StyleQuizScreen> createState() => _StyleQuizScreenState();
}

class _StyleQuizScreenState extends ConsumerState<StyleQuizScreen> {
  static const _maintenance = ['low', 'medium', 'high'];
  static const _lengths = ['short', 'medium', 'long'];
  static const _vibes = ['classic', 'modern', 'bold', 'natural'];

  String? _m;
  String? _len;
  String? _vibe;
  ({String m, String len, String vibe})? _asked;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final ready = _m != null && _len != null && _vibe != null;
    final asked = _asked;

    Widget question(String title, List<String> codes, String? value, String Function(String) label, ValueChanged<String> set) => Padding(
      padding: const EdgeInsetsDirectional.only(bottom: SbSpace.md),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: context.sbText.titleSmall),
          const SizedBox(height: SbSpace.xs),
          Wrap(
            spacing: SbSpace.xs,
            runSpacing: SbSpace.xs,
            children: [for (final c in codes) SbChip(label: label(c), selected: value == c, onTap: () => setState(() => set(c)))],
          ),
        ],
      ),
    );

    return Scaffold(
      appBar: AppBar(title: Text(l.aiSuitsMeTitle)),
      body: ListView(
        padding: const EdgeInsetsDirectional.all(SbSpace.lg),
        children: [
          question(l.aiQuizMaintenance, _maintenance, _m, l.studioMaintenance, (v) => _m = v),
          question(l.aiQuizLength, _lengths, _len, l.studioLength, (v) => _len = v),
          question(l.aiQuizVibe, _vibes, _vibe, l.studioVibe, (v) => _vibe = v),
          SbButton(
            label: l.aiShowSuggestions,
            icon: Icons.auto_awesome_rounded,
            variant: SbButtonVariant.accent,
            onPressed: ready ? () => setState(() => _asked = (m: _m!, len: _len!, vibe: _vibe!)) : null,
          ),
          if (asked != null) ...[
            const SizedBox(height: SbSpace.lg),
            AsyncView<StyleRecommendation>(
              value: ref.watch(styleRecommendationProvider(asked.m, asked.len, asked.vibe)),
              onRetry: () => ref.invalidate(styleRecommendationProvider(asked.m, asked.len, asked.vibe)),
              loading: const SbSkeletonList(),
              builder: (context, rec) => _Suggestions(rec: rec),
            ),
          ],
        ],
      ),
    );
  }
}

class _Suggestions extends StatelessWidget {
  const new({required this.rec});

  final StyleRecommendation rec;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(Icons.info_outline_rounded, size: SbSpace.md, color: c.textSecondary),
            const SizedBox(width: SbSpace.xs),
            Expanded(child: Text(context.tr(rec.label), style: context.sbText.bodySmall)),
          ],
        ),
        const SizedBox(height: SbSpace.sm),
        if (rec.top == null)
          SbEmptyState(icon: Icons.search_off_rounded, title: l.aiNoSuggestionTitle, body: l.aiNoSuggestionBody)
        else ...[
          _SuggestionCard(s: rec.top!, top: true),
          for (final a in rec.alternatives) ...[const SizedBox(height: SbSpace.sm), _SuggestionCard(s: a, top: false)],
        ],
      ],
    );
  }
}

class _SuggestionCard extends ConsumerWidget {
  const new({required this.s, required this.top});

  final StyleSuggestion s;
  final bool top;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    return SbCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Align(
            alignment: AlignmentDirectional.centerStart,
            child: SbBadge(label: top ? l.aiTopPick : l.aiAlternative, tone: top ? SbTone.accent : SbTone.neutral),
          ),
          const SizedBox(height: SbSpace.xs),
          Text(context.tr(s.style.name), style: context.sbText.titleMedium),
          for (final r in s.reasonsFor(context.lang))
            Padding(
              padding: const EdgeInsetsDirectional.only(top: SbSpace.xxs),
              child: Row(
                children: [
                  Icon(Icons.check_rounded, size: SbSpace.md, color: c.success),
                  const SizedBox(width: SbSpace.xs),
                  Expanded(child: Text(r, style: context.sbText.bodySmall)),
                ],
              ),
            ),
          if (s.booking.barber != null) ...[
            const SizedBox(height: SbSpace.xs),
            Text(l.aiWithBarber(context.tr(s.booking.barber!.name)), style: context.sbText.bodySmall),
          ],
          const SizedBox(height: SbSpace.sm),
          BookStyleButton(booking: s.booking, variant: top ? SbButtonVariant.primary : SbButtonVariant.secondary),
          const SizedBox(height: SbSpace.xs),
          SbButton(
            label: l.aiTryThis,
            icon: Icons.auto_awesome_outlined,
            variant: SbButtonVariant.ghost,
            onPressed: () {
              ref.read(studioFlowProvider.notifier).tryStyle(s.style.id);
              const AiStudioRoute().go(context);
            },
          ),
        ],
      ),
    );
  }
}
