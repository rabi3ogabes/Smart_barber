import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/app/current_salon.dart';
import 'package:smartbarber_customer/app/providers.dart';
import 'package:smartbarber_customer/app/routes.dart';
import 'package:smartbarber_customer/app/session.dart';
import 'package:smartbarber_customer/features/appointments/appointments_screen.dart';
import 'package:smartbarber_customer/features/appointments/rate_visit_sheet.dart';
import 'package:smartbarber_customer/features/booking/booking_draft.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';
import 'package:smartbarber_customer/features/common/display.dart';
import 'package:smartbarber_customer/features/home/home_providers.dart';
import 'package:smartbarber_customer/features/notifications/notifications_screen.dart';
import 'package:smartbarber_customer/features/salon/branch_picker.dart';
import 'package:smartbarber_customer/features/smart/home_smart_cards.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

/// Greeting, next appointment, "Book again", popular services, and placeholders for features the
/// salon has (AI Studio, loyalty) — everything as computed by the server.
class HomeScreen extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final salon = ref.watch(currentSalonProvider);
    final home = ref.watch(homeProvider);
    final session = ref.watch(customerSessionProvider).value;
    final name = session is SignedIn ? session.account.name : null;
    final hour = ref.watch(clockProvider)().hour;
    final greeting = hour < 12 ? l.greetingMorning : (hour < 17 ? l.greetingAfternoon : l.greetingEvening);

    return Scaffold(
      appBar: AppBar(
        title: Text(context.tr(salon?.name)),
        actions: [
          SbBellButton(
            unread: ref.watch(unreadNotificationsProvider).value ?? 0,
            tooltip: l.notificationsTitle,
            onPressed: () async {
              await const NotificationsRoute().push<void>(context);
              ref.invalidate(unreadNotificationsProvider);
            },
          ),
          if ((salon?.branchesCount ?? 0) > 1)
            IconButton(tooltip: l.branchPickerTitle, icon: const Icon(Icons.place_outlined), onPressed: () => showBranchPicker(context, salon!)),
          IconButton(tooltip: l.switchSalon, icon: const Icon(Icons.storefront_outlined), onPressed: () => const SalonEntryRoute().push<void>(context)),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () {
          ref.invalidate(unreadNotificationsProvider);
          return ref.refresh(homeProvider.future);
        },
        child: ListView(
          padding: const EdgeInsetsDirectional.all(SbSpace.lg),
          children: [
            Text(name == null || name.isEmpty ? greeting : l.greetingWithName(greeting, name), style: context.sbText.headlineSmall),
            const SizedBox(height: SbSpace.lg),
            AsyncView<CustomerHome>(
              value: home,
              onRetry: () => ref.invalidate(homeProvider),
              loading: const SbSkeletonList(lines: 6),
              builder: (context, h) => _HomeContent(home: h),
            ),
          ],
        ),
      ),
    );
  }
}

class _HomeContent extends ConsumerWidget {
  const new({required this.home});

  final CustomerHome home;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    final next = home.nextAppointment;
    final again = home.bookAgain;
    final prompt = home.reviewPrompt;
    // A suspended salon (ADR-019) keeps history and rewards but takes no new bookings.
    final open = home.salon.acceptingBookings;
    final sb = SbLocalizations.of(context);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (!open) ...[
          SbCard(
            key: const Key('salon-unavailable'),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(Icons.pause_circle_outline_rounded, color: c.warning),
                const SizedBox(width: SbSpace.sm),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(sb.salonUnavailableTitle, style: context.sbText.titleSmall),
                      const SizedBox(height: SbSpace.xs),
                      Text(sb.salonUnavailableBody, style: context.sbText.bodyMedium?.copyWith(color: c.textSecondary)),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: SbSpace.lg),
        ],
        if (prompt != null) ...[
          SbCard(
            onTap: () async {
              final done = await showSbSheet<bool>(context: context, title: l.rateVisitTitle, builder: (_) => RateVisitForm(bookingId: prompt.booking));
              if (done ?? false) ref.invalidate(homeProvider);
            },
            child: Row(
              children: [
                Icon(Icons.star_rounded, color: c.accent),
                const SizedBox(width: SbSpace.sm),
                Expanded(child: Text(prompt.barber == null ? l.rateLastVisit : l.rateLastVisitWith(context.tr(prompt.barber)), style: context.sbText.titleSmall)),
                SbDirectionalIcon(Icons.chevron_right_rounded, color: c.textSecondary),
              ],
            ),
          ),
          const SizedBox(height: SbSpace.lg),
        ],
        Text(l.nextAppointment, style: context.sbText.titleMedium),
        const SizedBox(height: SbSpace.sm),
        if (next == null)
          SbCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(l.noNextAppointment, style: context.sbText.bodyMedium),
                if (open) ...[
                  const SizedBox(height: SbSpace.sm),
                  SbButton(label: l.bookNow, icon: Icons.add_rounded, onPressed: () => const BookRoute().go(context)),
                ],
              ],
            ),
          )
        else
          BookingCard(
            booking: next,
            onTap: () => BookingDetailRoute(id: next.id).push<void>(context),
            trailing: next.canChange
                ? Row(
                    children: [
                      Expanded(
                        child: SbButton(label: l.reschedule, variant: SbButtonVariant.secondary, onPressed: () => RescheduleRoute(id: next.id).push<void>(context)),
                      ),
                      const SizedBox(width: SbSpace.sm),
                      Expanded(
                        child: SbButton(label: sb.cancel, variant: SbButtonVariant.ghost, onPressed: () => BookingDetailRoute(id: next.id).push<void>(context)),
                      ),
                    ],
                  )
                : null,
          ),
        if (open && home.features.rebooking) ...[const SizedBox(height: SbSpace.lg), const RebookingCard()],
        if (open && home.features.smartQueue) ...[const SizedBox(height: SbSpace.lg), const QueueCard()],
        if (open && again != null) ...[
          const SizedBox(height: SbSpace.lg),
          Align(
            alignment: AlignmentDirectional.centerStart,
            child: ActionChip(
              avatar: const Icon(Icons.replay_rounded, size: 18),
              label: Text(l.bookAgain(again.names.map(context.tr).join(' + '))),
              onPressed: () {
                ref.read(bookingDraftProvider.notifier).prefill(again);
                const BookRoute().go(context);
              },
            ),
          ),
        ],
        if (home.popularServices.isNotEmpty) ...[
          const SizedBox(height: SbSpace.xl),
          Text(l.popularServices, style: context.sbText.titleMedium),
          const SizedBox(height: SbSpace.sm),
          SizedBox(
            // Grows with the user's text size (Phase 15 accessibility sweep: 200% text overflowed).
            height: 72 + MediaQuery.textScalerOf(context).scale(60),
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: home.popularServices.length,
              separatorBuilder: (_, _) => const SizedBox(width: SbSpace.sm),
              itemBuilder: (context, i) {
                final s = home.popularServices[i];
                return SizedBox(
                  width: 120 + MediaQuery.textScalerOf(context).scale(48),
                  child: SbCard(
                    padding: const EdgeInsetsDirectional.all(SbSpace.md),
                    onTap: home.branch == null || !open
                        ? null
                        : () {
                            ref.read(bookingDraftProvider.notifier).startWith(home.branch!, s.id);
                            const BookRoute().go(context);
                          },
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(Icons.content_cut_rounded, color: c.accent),
                        const Spacer(),
                        Text(context.tr(s.name), style: context.sbText.titleSmall, maxLines: 2, overflow: TextOverflow.ellipsis),
                        Text(
                          [if (s.price != null) s.price!.formatted, durationLabel(l, s.durationMinutes)].join(' · '),
                          style: context.sbText.bodySmall?.copyWith(color: c.textSecondary),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ),
        ],
        if (home.features.aiStudio) ...[
          const SizedBox(height: SbSpace.lg),
          _StudioCard(title: l.aiPromoTitle, body: l.aiPromoBody),
        ],
        if (home.features.loyalty) ...[
          const SizedBox(height: SbSpace.lg),
          SbCard(
            onTap: () => const LoyaltyRoute().go(context),
            child: Row(
              children: [
                CircleAvatar(backgroundColor: c.accentSoft, child: Icon(Icons.card_giftcard_rounded, color: c.accent)),
                const SizedBox(width: SbSpace.md),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(l.loyaltyTitle, style: context.sbText.titleSmall),
                      Text(l.loyaltyHomeBody, style: context.sbText.bodySmall?.copyWith(color: c.textSecondary)),
                    ],
                  ),
                ),
                const SbDirectionalIcon(Icons.chevron_right_rounded),
              ],
            ),
          ),
        ],
      ],
    );
  }
}

/// AI Hair Studio, when the salon offers it.
class _StudioCard extends StatelessWidget {
  const new({required this.title, required this.body});

  final String title;
  final String body;

  @override
  Widget build(BuildContext context) => SbCard(
    onTap: () => const AiStudioRoute().go(context),
    child: Row(
      children: [
        CircleAvatar(backgroundColor: context.sbColors.accentSoft, child: Icon(Icons.auto_awesome_outlined, color: context.sbColors.accent)),
        const SizedBox(width: SbSpace.md),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title, style: context.sbText.titleSmall),
              Text(body, style: context.sbText.bodySmall?.copyWith(color: context.sbColors.textSecondary)),
            ],
          ),
        ),
        const SbDirectionalIcon(Icons.chevron_right_rounded),
      ],
    ),
  );
}
