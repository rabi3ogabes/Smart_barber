import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/routes.dart';
import 'package:smartbarber_staff/app/session.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/common/display.dart';
import 'package:smartbarber_staff/features/notifications/notifications_screen.dart';
import 'package:smartbarber_staff/features/today/today_providers.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

/// Today: my takings, the customer in the chair, who is next, and the day's timeline. Updates live
/// (Reverb) and on pull-to-refresh. Every figure is the server's.
class TodayScreen extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final tz = ref.watch(salonTimezoneProvider);
    final session = ref.watch(staffSessionProvider).value;
    final salon = session is StaffSignedInState ? session.me.salon : null;
    Future<void> refresh() async {
      ref
        ..invalidate(todayRevenueProvider)
        ..invalidate(todayBookingsProvider);
      await ref.read(todayBookingsProvider.future);
    }

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(l.tabToday),
            if (salon != null) Text(context.tr(salon.name), style: context.sbText.bodySmall),
          ],
        ),
        actions: [
          SbBellButton(
            unread: ref.watch(unreadNotificationsProvider).value ?? 0,
            tooltip: l.notificationsTitle,
            onPressed: () async {
              await const NotificationsRoute().push<void>(context);
              ref.invalidate(unreadNotificationsProvider);
            },
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: refresh,
        child: AsyncView<List<StaffBooking>>(
          value: ref.watch(todayBookingsProvider),
          onRetry: () => ref.invalidate(todayBookingsProvider),
          builder: (context, list) {
            final now = ref.watch(clockProvider)().toUtc();
            final current = currentBooking(list);
            final next = nextBooking(list, now);
            return ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsetsDirectional.all(SbSpace.md),
              children: [
                const _RevenueCard(),
                const SizedBox(height: SbSpace.md),
                if (current != null) ...[
                  _SectionTitle(l.inTheChair),
                  _BookingCard(booking: current, timezone: tz, highlight: true),
                  const SizedBox(height: SbSpace.md),
                ],
                if (next != null) ...[
                  _SectionTitle(l.nextUp),
                  _BookingCard(booking: next, timezone: tz),
                  const SizedBox(height: SbSpace.md),
                ],
                _SectionTitle(l.timelineToday),
                if (list.isEmpty)
                  SbEmptyState(icon: Icons.event_available_outlined, title: l.noBookingsToday, body: l.noBookingsTodayBody)
                else
                  for (final b in list) _TimelineRow(booking: b, timezone: tz),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _SectionTitle extends StatelessWidget {
  const new(this.text);

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsetsDirectional.only(bottom: SbSpace.xs),
    child: Text(text, style: context.sbText.titleSmall),
  );
}

class _RevenueCard extends ConsumerWidget {
  const new();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final revenue = ref.watch(todayRevenueProvider);
    return SbCard(
      child: switch (revenue) {
        AsyncData(:final value) => Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(l.myTakingsToday, style: context.sbText.labelMedium),
                  Text(value.sales.formatted, style: context.sbText.headlineSmall),
                ],
              ),
            ),
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(l.tipsAmount(value.tips.formatted), style: context.sbText.bodySmall),
                Text(l.servicesCount(value.services), style: context.sbText.bodySmall),
              ],
            ),
          ],
        ),
        AsyncError() => Text(l.takingsUnavailable, style: context.sbText.bodySmall),
        _ => const SbSkeleton(height: SbSpace.xxl),
      },
    );
  }
}

class _BookingCard extends StatelessWidget {
  const new({required this.booking, required this.timezone, this.highlight = false});

  final StaffBooking booking;
  final String timezone;
  final bool highlight;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    return SbCard(
      onTap: () => BookingRoute(id: booking.id).go(context),
      child: Row(
        children: [
          CircleAvatar(
            backgroundColor: highlight ? c.accent : c.accentSoft,
            foregroundColor: highlight ? c.onPrimary : c.accent,
            child: Text((booking.customer?.name ?? '?').characters.first),
          ),
          const SizedBox(width: SbSpace.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(booking.customer?.name ?? l.walkIn, style: context.sbText.titleSmall),
                Text(
                  '${SbZonedTime.time(booking.startsAt, timezone, context.lang)} · ${booking.items.map((i) => context.tr(i.name)).join('، ')}',
                  style: context.sbText.bodySmall,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          statusBadge(l, booking.status),
        ],
      ),
    );
  }
}

class _TimelineRow extends StatelessWidget {
  const new({required this.booking, required this.timezone});

  final StaffBooking booking;
  final String timezone;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final done = booking.status == 'completed' || booking.status == 'cancelled' || booking.status == 'no_show';
    return ListTile(
      contentPadding: EdgeInsetsDirectional.zero,
      onTap: () => BookingRoute(id: booking.id).go(context),
      leading: SizedBox(
        width: SbSpace.xxl + SbSpace.sm,
        child: Text(SbZonedTime.time(booking.startsAt, timezone, context.lang), style: context.sbText.labelLarge),
      ),
      title: Text(
        booking.customer?.name ?? l.walkIn,
        style: done ? context.sbText.bodyMedium?.copyWith(color: context.sbColors.textSecondary) : context.sbText.bodyMedium,
      ),
      subtitle: Text(booking.items.map((i) => context.tr(i.name)).join('، '), maxLines: 1, overflow: TextOverflow.ellipsis),
      trailing: statusBadge(l, booking.status),
    );
  }
}
