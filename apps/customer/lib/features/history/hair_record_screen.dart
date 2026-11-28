import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/app/routes.dart';
import 'package:smartbarber_customer/features/booking/booking_draft.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';
import 'package:smartbarber_customer/features/common/display.dart';
import 'package:smartbarber_customer/features/history/history_providers.dart';
import 'package:smartbarber_customer/features/history/history_tab.dart';
import 'package:smartbarber_customer/features/home/home_providers.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

/// One visit: photos (private, signed), styles with a favourite heart, guard numbers, products,
/// the barber's note for me, and "Same as last time".
class HairRecordScreen extends ConsumerWidget {
  const new({required this.id, super.key});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final tz = ref.watch(activeBranchProvider).value?.timezone ?? 'Asia/Qatar';
    final favourites = {for (final s in ref.watch(styleFavouritesProvider).value ?? const <HairStyle>[]) if (s.favourite) s.id};
    return Scaffold(
      appBar: AppBar(title: Text(l.visitDetail)),
      body: AsyncView<HairRecord>(
        value: ref.watch(hairRecordProvider(id)),
        onRetry: () => ref.invalidate(hairRecordProvider(id)),
        builder: (context, r) => ListView(
          padding: const EdgeInsetsDirectional.all(SbSpace.lg),
          children: [
            if (r.photos.isNotEmpty)
              SizedBox(
                height: SbSpace.xxl * 5,
                child: PageView(
                  children: [
                    for (final p in r.photos)
                      ClipRRect(
                        borderRadius: BorderRadius.circular(SbRadius.card),
                        child: Image.network(
                          p.url,
                          fit: BoxFit.cover,
                          semanticLabel: l.photoOf(p.angle),
                          errorBuilder: (_, _, _) => ColoredBox(color: context.sbColors.surfaceMuted, child: const Icon(Icons.image_not_supported_outlined)),
                        ),
                      ),
                  ],
                ),
              ),
            const SizedBox(height: SbSpace.md),
            Text(SbZonedTime.longDay(r.at, tz, context.lang), style: context.sbText.titleMedium),
            Text(
              [if (r.barber != null) context.tr(r.barber!.name), if (r.price != null) r.price!.formatted].join(' · '),
              style: context.sbText.bodySmall,
            ),
            const SizedBox(height: SbSpace.md),
            for (final style in [r.hairStyle, r.beardStyle].whereType<HairStyle>())
              ListTile(
                contentPadding: EdgeInsetsDirectional.zero,
                title: Text(context.tr(style.name)),
                subtitle: Text(style.kind == 'beard' ? l.beard : l.hair),
                trailing: IconButton(
                  tooltip: favourites.contains(style.id) ? l.removeFavourite : l.addFavourite,
                  icon: Icon(favourites.contains(style.id) ? Icons.favorite_rounded : Icons.favorite_border_rounded, color: context.sbColors.accent),
                  onPressed: () async {
                    final failure = await ref.read(styleFavouritesProvider.notifier).toggle(style.id, favourite: !favourites.contains(style.id));
                    if (failure != null && context.mounted) showFailure(context, failure);
                  },
                ),
              ),
            if (r.services.isNotEmpty) _Line(label: l.servicesLabel, value: r.services.map(context.tr).join(' + ')),
            if (r.guardNumbers.isNotEmpty)
              _Line(label: l.guardNumbersLabel, value: r.guardNumbers.entries.map((e) => '${_guard(l, e.key)} ${e.value}').join(' · ')),
            if (r.productsUsed.isNotEmpty) _Line(label: l.productsLabel, value: r.productsUsed.join('، ')),
            if (r.notesVisible != null) ...[
              const SizedBox(height: SbSpace.sm),
              SbCard(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(Icons.format_quote_rounded, color: context.sbColors.accent),
                    const SizedBox(width: SbSpace.sm),
                    Expanded(child: Text(r.notesVisible!, style: context.sbText.bodyMedium)),
                  ],
                ),
              ),
            ],
            const SizedBox(height: SbSpace.lg),
            if (styleLine(context, r) == null && r.photos.isEmpty) Text(l.nothingRecorded, style: context.sbText.bodySmall),
            SbButton(
              label: l.sameAsLastTime,
              icon: Icons.replay_rounded,
              expand: true,
              onPressed: () async {
                final last = await ref.read(sameAsLastTimeProvider.future);
                if (!context.mounted) return;
                if (last == null) {
                  showMessage(context, l.nothingToRepeat);
                  return;
                }
                ref.read(bookingDraftProvider.notifier).repeat(last);
                const BookRoute().go(context);
              },
            ),
          ],
        ),
      ),
    );
  }

  static String _guard(AppLocalizations l, String key) => switch (key) {
    'sides' => l.guardSides,
    'top' => l.guardTop,
    'back' => l.guardBack,
    _ => key,
  };
}

class _Line extends StatelessWidget {
  const new({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsetsDirectional.only(bottom: SbSpace.xs),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(width: SbSpace.xxl * 2, child: Text(label, style: context.sbText.labelMedium)),
        Expanded(child: Text(value, style: context.sbText.bodyMedium)),
      ],
    ),
  );
}
