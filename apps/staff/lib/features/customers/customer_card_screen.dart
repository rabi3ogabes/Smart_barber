import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/session.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/common/display.dart';
import 'package:smartbarber_staff/features/today/today_providers.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

part 'customer_card_screen.g.dart';

@riverpod
Future<CustomerCard> customerCard(Ref ref, String id) async => (await ref.watch(staffWorkRepositoryProvider).customerCard(id)).orThrow;

@riverpod
Future<List<HairRecord>> customerHairHistory(Ref ref, String id) async => (await ref.watch(staffWorkRepositoryProvider).hairHistory(id)).orThrow;

@riverpod
Future<List<LoyaltyProgramCard>> customerLoyalty(Ref ref, String id) async => (await ref.watch(staffWorkRepositoryProvider).customerLoyalty(id)).orThrow;

/// The customer card before the cut: visits, last visit and style (with consented photos), favourite
/// styles, preferences, notes, loyalty, and the visit history. Contact, notes and photos follow the
/// viewer's permissions on the server.
class CustomerCardScreen extends ConsumerWidget {
  const new({required this.id, super.key});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final session = ref.watch(staffSessionProvider).value;
    final loyaltyOn = session is StaffSignedInState && session.me.features.contains('loyalty') && session.me.can('loyalty.view');
    final tz = ref.watch(salonTimezoneProvider);
    return Scaffold(
      appBar: AppBar(title: Text(l.customerCardTitle)),
      body: AsyncView<CustomerCard>(
        value: ref.watch(customerCardProvider(id)),
        onRetry: () => ref.invalidate(customerCardProvider(id)),
        builder: (context, c) => RefreshIndicator(
          onRefresh: () async {
            ref
              ..invalidate(customerCardProvider(id))
              ..invalidate(customerHairHistoryProvider(id));
          },
          child: ListView(
            padding: const EdgeInsetsDirectional.all(SbSpace.md),
            children: [
              SbCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(c.name, style: context.sbText.titleLarge),
                    Text(c.phone, style: context.sbText.bodySmall, textDirection: TextDirection.ltr),
                    const SizedBox(height: SbSpace.sm),
                    Wrap(
                      spacing: SbSpace.xs,
                      runSpacing: SbSpace.xs,
                      children: [
                        SbBadge(label: l.visitsCount(c.visits), tone: SbTone.accent),
                        if (c.noShows > 0) SbBadge(label: l.noShowsCount(c.noShows), tone: SbTone.warning),
                        if (c.balanceOwed != null && c.balanceOwed!.amount > 0) SbBadge(label: l.owes(c.balanceOwed!.formatted), tone: SbTone.error),
                        SbBadge(label: c.photoConsent ? l.photosAllowed : l.photosNotAllowed, tone: c.photoConsent ? SbTone.success : SbTone.neutral),
                        for (final t in c.tags) SbBadge(label: t),
                      ],
                    ),
                    if (c.preferredBarber != null) ...[const SizedBox(height: SbSpace.sm), Text(l.prefersBarber(context.tr(c.preferredBarber)), style: context.sbText.bodySmall)],
                    if (c.notes != null && c.notes!.isNotEmpty) ...[const SizedBox(height: SbSpace.sm), Text(l.notesLabel(c.notes!), style: context.sbText.bodySmall)],
                  ],
                ),
              ),
              if (c.lastStyle != null) ...[
                const SizedBox(height: SbSpace.md),
                Text(l.lastStyle, style: context.sbText.titleSmall),
                const SizedBox(height: SbSpace.xs),
                HairRecordCard(record: c.lastStyle!, timezone: tz),
              ] else if (c.lastVisit != null) ...[
                const SizedBox(height: SbSpace.md),
                SbCard(child: Text(l.lastVisitOn(SbZonedTime.day(c.lastVisit!.at, tz, context.lang), c.lastVisit!.services.map(context.tr).join('، ')))),
              ],
              if (c.favouriteStyles.isNotEmpty) ...[
                const SizedBox(height: SbSpace.md),
                Text(l.favouriteStyles, style: context.sbText.titleSmall),
                const SizedBox(height: SbSpace.xs),
                Wrap(spacing: SbSpace.xs, runSpacing: SbSpace.xs, children: [for (final s in c.favouriteStyles) SbChip(label: context.tr(s.name), selected: true)]),
              ],
              if (loyaltyOn) _LoyaltyStatus(id: id),
              const SizedBox(height: SbSpace.md),
              Text(l.visitHistory, style: context.sbText.titleSmall),
              const SizedBox(height: SbSpace.xs),
              _History(id: id, timezone: tz),
            ],
          ),
        ),
      ),
    );
  }
}

class _LoyaltyStatus extends ConsumerWidget {
  const new({required this.id});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    return switch (ref.watch(customerLoyaltyProvider(id))) {
      AsyncData(:final value) when value.isNotEmpty => Padding(
        padding: const EdgeInsetsDirectional.only(top: SbSpace.md),
        child: SbCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(l.loyalty, style: context.sbText.titleSmall),
              for (final p in value)
                Padding(
                  padding: const EdgeInsetsDirectional.only(top: SbSpace.xs),
                  child: Row(
                    children: [
                      Expanded(child: Text(context.tr(p.name))),
                      if (p.rewardReady) Padding(padding: const EdgeInsetsDirectional.only(end: SbSpace.xs), child: SbBadge(label: l.rewardReady, tone: SbTone.accent, dot: true)),
                      Text(p.isPunchCard ? '\u2066${p.punches ?? 0} / ${p.requiredCount ?? 0}\u2069' : l.pointsCount(p.points ?? 0)),
                    ],
                  ),
                ),
            ],
          ),
        ),
      ),
      _ => const SizedBox.shrink(),
    };
  }
}

class _History extends ConsumerWidget {
  const new({required this.id, required this.timezone});

  final String id;
  final String timezone;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    return AsyncView<List<HairRecord>>(
      value: ref.watch(customerHairHistoryProvider(id)),
      onRetry: () => ref.invalidate(customerHairHistoryProvider(id)),
      isEmpty: (list) => list.isEmpty,
      empty: Text(l.noHistoryYet, style: context.sbText.bodySmall),
      builder: (context, list) => Column(
        children: [
          for (final r in list) Padding(padding: const EdgeInsetsDirectional.only(bottom: SbSpace.sm), child: HairRecordCard(record: r, timezone: timezone)),
        ],
      ),
    );
  }
}

/// One visit record: date, barber, styles, guards, notes and photos (signed URLs).
class HairRecordCard extends StatelessWidget {
  const new({required this.record, required this.timezone, super.key});

  final HairRecord record;
  final String timezone;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final r = record;
    final styles = [if (r.hairStyle != null) context.tr(r.hairStyle!.name), if (r.beardStyle != null) context.tr(r.beardStyle!.name)];
    return SbCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text(SbZonedTime.day(r.at, timezone, context.lang), style: context.sbText.labelLarge)),
              if (r.barber != null) Text(context.tr(r.barber!.name), style: context.sbText.bodySmall),
            ],
          ),
          if (styles.isNotEmpty) Text(styles.join(' · '), style: context.sbText.titleSmall),
          if (r.guardNumbers.isNotEmpty)
            Text(
              r.guardNumbers.entries.map((e) => '${_guard(l, e.key)} ${e.value}').join(' · '),
              style: context.sbText.bodySmall,
            ),
          if (r.productsUsed.isNotEmpty) Text(l.productsLine(r.productsUsed.join('، ')), style: context.sbText.bodySmall),
          if (r.notesVisible != null) Text(r.notesVisible!, style: context.sbText.bodySmall),
          if (r.notesPrivate != null) Text(l.privateNoteLine(r.notesPrivate!), style: context.sbText.bodySmall?.copyWith(color: context.sbColors.textSecondary)),
          if (r.photos.isNotEmpty) ...[
            const SizedBox(height: SbSpace.xs),
            SizedBox(
              height: SbSpace.xxl * 2,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: r.photos.length,
                separatorBuilder: (_, _) => const SizedBox(width: SbSpace.xs),
                itemBuilder: (context, i) => ClipRRect(
                  borderRadius: BorderRadius.circular(SbRadius.input),
                  child: Image.network(
                    r.photos[i].url,
                    width: SbSpace.xxl * 2,
                    height: SbSpace.xxl * 2,
                    fit: BoxFit.cover,
                    semanticLabel: l.photoAngle(r.photos[i].angle),
                    errorBuilder: (_, _, _) => Container(width: SbSpace.xxl * 2, color: context.sbColors.surfaceMuted, child: const Icon(Icons.image_not_supported_outlined)),
                  ),
                ),
              ),
            ),
          ],
        ],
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
