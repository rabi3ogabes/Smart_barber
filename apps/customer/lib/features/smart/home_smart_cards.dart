import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/app/routes.dart';
import 'package:smartbarber_customer/features/home/home_providers.dart';
import 'package:smartbarber_customer/features/smart/rebook_screen.dart';
import 'package:smartbarber_customer/features/smart/smart_providers.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

/// Home: "Time for a fresh cut?" when the server says a reminder is due (feature `rebooking`).
class RebookingCard extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    return switch (ref.watch(rebookingInsightProvider)) {
      AsyncData(value: final i?) when i.due => SbCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Icon(Icons.event_repeat_rounded, color: c.accent),
                const SizedBox(width: SbSpace.xs),
                Expanded(child: Text(l.rebookTitle, style: context.sbText.titleSmall)),
              ],
            ),
            const SizedBox(height: SbSpace.xs),
            Text(rebookLine(context, i), style: context.sbText.bodyMedium),
            const SizedBox(height: SbSpace.sm),
            SbButton(label: l.bookNow, icon: Icons.event_available_rounded, onPressed: () => const RebookRoute().push<void>(context)),
            const SizedBox(height: SbSpace.xxs),
            SbButton(label: l.remindMeLater, variant: SbButtonVariant.ghost, icon: Icons.snooze_rounded, onPressed: () => remindLater(context, ref)),
          ],
        ),
      ),
      _ => const SizedBox.shrink(),
    };
  }
}

/// Home: the walk-in queue (feature `smart_queue`) — my place, or the wait right now.
class QueueCard extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    final branch = ref.watch(activeBranchProvider).value?.id;
    final (String title, String body) = switch (ref.watch(queueOverviewProvider)) {
      AsyncData(value: QueueOverview(entry: final e?)) when e.isOpen => (
        l.queueTitle,
        switch (e.status) {
          'called' => l.queueYourTurn,
          'in_service' => l.queueInChair,
          _ => l.queuePosition(e.position ?? 1),
        },
      ),
      AsyncData(:final value) => () {
        final b = value.branches.where((x) => x.id == branch).firstOrNull ?? value.branches.firstOrNull;
        return (l.queueWalkIn, b?.waitMinutes == null ? l.queueClosedToday : l.queueWaitNow(b!.waitMinutes!));
      }(),
      _ => (l.queueWalkIn, l.queueJoinBody),
    };
    return SbCard(
      onTap: () => const QueueRoute().push<void>(context),
      child: Row(
        children: [
          CircleAvatar(backgroundColor: c.accentSoft, child: Icon(Icons.people_alt_outlined, color: c.accent)),
          const SizedBox(width: SbSpace.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: context.sbText.titleSmall),
                Text(body, style: context.sbText.bodySmall?.copyWith(color: c.textSecondary)),
              ],
            ),
          ),
          const SbDirectionalIcon(Icons.chevron_right_rounded),
        ],
      ),
    );
  }
}
