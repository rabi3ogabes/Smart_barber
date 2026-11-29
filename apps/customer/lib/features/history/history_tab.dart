import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/app/routes.dart';
import 'package:smartbarber_customer/features/booking/booking_draft.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';
import 'package:smartbarber_customer/features/common/display.dart';
import 'package:smartbarber_customer/features/history/history_providers.dart';
import 'package:smartbarber_customer/features/home/home_providers.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

/// "History": "Same as last time" with suggested times, my visit timeline (date, style, barber,
/// price) and my photo consent for this salon.
class HistoryTab extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final tz = ref.watch(activeBranchProvider).value?.timezone ?? 'Asia/Qatar';
    return RefreshIndicator(
      onRefresh: () async {
        ref
          ..invalidate(sameAsLastTimeProvider)
          ..invalidate(photoConsentSettingProvider)
          ..invalidate(hairHistoryProvider);
        await ref.read(hairHistoryProvider.future);
      },
      child: AsyncView<List<HairRecord>>(
        value: ref.watch(hairHistoryProvider),
        onRetry: () => ref.invalidate(hairHistoryProvider),
        loading: const Padding(padding: EdgeInsetsDirectional.all(SbSpace.lg), child: SbSkeletonList()),
        builder: (context, list) => ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsetsDirectional.all(SbSpace.lg),
          children: [
            const SameAsLastTimeCard(),
            const SizedBox(height: SbSpace.lg),
            if (list.isEmpty)
              SbEmptyState(icon: Icons.content_cut_rounded, title: l.historyEmptyTitle, body: l.historyEmptyBody)
            else
              for (final r in list) ...[
                SbCard(
                  onTap: () => HairRecordRoute(id: r.id).push<void>(context),
                  child: Row(
                    children: [
                      _Thumb(record: r),
                      const SizedBox(width: SbSpace.md),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(SbZonedTime.day(r.at, tz, context.lang), style: context.sbText.labelLarge),
                            Text(styleLine(context, r) ?? r.services.map(context.tr).join(' + '), style: context.sbText.titleSmall),
                            Text(
                              [if (r.barber != null) context.tr(r.barber!.name), if (r.price != null) r.price!.formatted].join(' · '),
                              style: context.sbText.bodySmall,
                            ),
                          ],
                        ),
                      ),
                      const SbDirectionalIcon(Icons.chevron_right_rounded),
                    ],
                  ),
                ),
                const SizedBox(height: SbSpace.sm),
              ],
            const SizedBox(height: SbSpace.md),
            const PhotoConsentTile(),
          ],
        ),
      ),
    );
  }
}

/// "Low fade · Stubble", or null when no style was recorded.
String? styleLine(BuildContext context, HairRecord r) {
  final parts = [if (r.hairStyle != null) context.tr(r.hairStyle!.name), if (r.beardStyle != null) context.tr(r.beardStyle!.name)];
  return parts.isEmpty ? null : parts.join(' · ');
}

class _Thumb extends StatelessWidget {
  const new({required this.record});

  final HairRecord record;

  @override
  Widget build(BuildContext context) {
    final c = context.sbColors;
    const size = SbSpace.xxl + SbSpace.xs;
    return ClipRRect(
      borderRadius: BorderRadius.circular(SbRadius.input),
      child: record.photos.isEmpty
          ? Container(width: size, height: size, color: c.accentSoft, child: Icon(Icons.content_cut_rounded, color: c.accent))
          : Image.network(
              record.photos.first.url,
              width: size,
              height: size,
              fit: BoxFit.cover,
              // Decode at display size, not the stored 1024 px (Phase 15 audit, MOB-05: memory on long sessions).
              cacheWidth: (size * MediaQuery.devicePixelRatioOf(context)).round(),
              errorBuilder: (_, _, _) => Container(width: size, height: size, color: c.surfaceMuted),
            ),
    );
  }
}

/// "Same as last time": the last visit's services and barber with the next free times.
class SameAsLastTimeCard extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    return switch (ref.watch(sameAsLastTimeProvider)) {
      AsyncData(value: final last?) => SbCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(Icons.replay_rounded, color: c.accent),
                const SizedBox(width: SbSpace.xs),
                Expanded(child: Text(l.sameAsLastTime, style: context.sbText.titleSmall)),
              ],
            ),
            const SizedBox(height: SbSpace.xs),
            Text(
              [last.names.map(context.tr).join(' + '), if (last.barber != null) l.withBarber(context.tr(last.barber!.name))].join(' · '),
              style: context.sbText.bodyMedium,
            ),
            if (last.barber != null && !last.sameBarberAvailable) Text(l.barberBusySoon, style: context.sbText.bodySmall),
            const SizedBox(height: SbSpace.sm),
            if (last.suggestedSlots.isEmpty)
              Text(l.noTimesSoon, style: context.sbText.bodySmall)
            else
              Wrap(
                spacing: SbSpace.xs,
                runSpacing: SbSpace.xs,
                children: [
                  for (final s in last.suggestedSlots.take(4))
                    SbChip(
                      label: '${SbZonedTime.day(s.startsAt, last.timezone, context.lang)} ${s.time}',
                      onTap: () {
                        ref.read(bookingDraftProvider.notifier).repeat(last, slot: s);
                        const BookRoute().go(context);
                      },
                    ),
                ],
              ),
            const SizedBox(height: SbSpace.sm),
            SbButton(
              label: l.chooseAnotherTime,
              variant: SbButtonVariant.secondary,
              onPressed: () {
                ref.read(bookingDraftProvider.notifier).repeat(last);
                const BookRoute().go(context);
              },
            ),
          ],
        ),
      ),
      AsyncError() => const SizedBox.shrink(),
      AsyncData() => const SizedBox.shrink(),
      _ => const SbSkeleton(height: SbSpace.xxl * 2),
    };
  }
}

/// My photo consent at this salon (photos are private; withdrawing removes them).
class PhotoConsentTile extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final consent = ref.watch(photoConsentSettingProvider);
    Future<void> set(bool v) async {
      if (!v) {
        final ok = await showDialog<bool>(
          context: context,
          builder: (context) => AlertDialog(
            title: Text(l.withdrawPhotosTitle),
            content: Text(l.withdrawPhotosBody),
            actions: [
              TextButton(onPressed: () => Navigator.pop(context, false), child: Text(SbLocalizations.of(context).cancel)),
              TextButton(onPressed: () => Navigator.pop(context, true), child: Text(l.withdraw)),
            ],
          ),
        );
        if (!(ok ?? false)) return;
      }
      final failure = await ref.read(photoConsentSettingProvider.notifier).set(granted: v);
      if (failure != null && context.mounted) showFailure(context, failure);
    }

    return SwitchListTile(
      contentPadding: EdgeInsetsDirectional.zero,
      value: consent.value?.granted ?? false,
      onChanged: consent.hasValue ? set : null,
      title: Text(l.photoConsentTitle),
      subtitle: Text(l.photoConsentBody),
    );
  }
}
