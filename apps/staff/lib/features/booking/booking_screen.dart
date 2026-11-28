import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/routes.dart';
import 'package:smartbarber_staff/features/booking/booking_providers.dart';
import 'package:smartbarber_staff/features/booking/history_capture_sheet.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/common/display.dart';
import 'package:smartbarber_staff/features/today/today_providers.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

/// One booking at the chair: arrived → start → (add a service or add-on) → complete → history
/// capture → handoff to the till. Only the actions the server offers are shown; each transition
/// sends an Idempotency-Key, so a retried tap never moves the booking twice.
class BookingScreen extends ConsumerStatefulWidget {
  const new({required this.id, super.key});

  final String id;

  @override
  ConsumerState<BookingScreen> createState() => _BookingScreenState();
}

class _BookingScreenState extends ConsumerState<BookingScreen> {
  bool _busy = false;

  Future<void> _transition(StaffBooking b, String action) async {
    setState(() => _busy = true);
    final result = await ref.read(staffWorkRepositoryProvider).transition(b.id, action, idempotencyKey: Idempotency.newKey());
    if (!mounted) return;
    setState(() => _busy = false);
    switch (result) {
      case Ok():
        ref
          ..invalidate(staffBookingProvider(b.id))
          ..invalidate(todayBookingsProvider);
        if (action == 'complete') await _capture(b);
      case Err(:final failure):
        showFailure(context, failure);
    }
  }

  Future<void> _capture(StaffBooking b) async {
    final saved = await showHistoryCapture(context, booking: b);
    if (!mounted) return;
    if (saved ?? false) SaleRoute(id: b.id).go(context);
  }

  Future<void> _addService(StaffBooking b) async {
    final l = AppLocalizations.of(context);
    final branch = b.branch;
    if (branch == null) return;
    final picked = await showSbSheet<(String, String)>(
      context: context,
      title: l.addServiceTitle,
      builder: (context) => _MenuPicker(branch: branch),
    );
    if (picked == null || !mounted) return;
    setState(() => _busy = true);
    final result = await ref.read(staffWorkRepositoryProvider).addToSale(b.id, type: picked.$1, ref: picked.$2, idempotencyKey: Idempotency.newKey());
    if (!mounted) return;
    setState(() => _busy = false);
    switch (result) {
      case Ok(:final value):
        showMessage(context, l.addedToSale(value.totals.total.formatted));
      case Err(:final failure):
        showFailure(context, failure);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final tz = ref.watch(salonTimezoneProvider);
    return Scaffold(
      appBar: AppBar(title: Text(l.bookingTitle)),
      body: AsyncView<StaffBooking>(
        value: ref.watch(staffBookingProvider(widget.id)),
        onRetry: () => ref.invalidate(staffBookingProvider(widget.id)),
        builder: (context, b) {
          final started = b.status == 'arrived' || b.status == 'in_service' || b.status == 'completed';
          return ListView(
            padding: const EdgeInsetsDirectional.all(SbSpace.md),
            children: [
              SbCard(
                onTap: b.customer == null ? null : () => TodayCustomerRoute(id: b.customer!.id).push<void>(context),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(b.customer?.name ?? l.walkIn, style: context.sbText.titleMedium),
                          if (b.customer != null) Text(b.customer!.phone, style: context.sbText.bodySmall, textDirection: TextDirection.ltr),
                          if (b.customer != null) Text(l.visitsCount(b.customer!.visits), style: context.sbText.bodySmall),
                        ],
                      ),
                    ),
                    statusBadge(l, b.status),
                    if (b.customer != null) const SbDirectionalIcon(Icons.chevron_right_rounded),
                  ],
                ),
              ),
              const SizedBox(height: SbSpace.md),
              SbCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${SbZonedTime.time(b.startsAt, tz, context.lang)} – ${SbZonedTime.time(b.endsAt, tz, context.lang)}',
                      style: context.sbText.titleSmall,
                    ),
                    const SizedBox(height: SbSpace.xs),
                    for (final item in b.items)
                      Padding(
                        padding: const EdgeInsetsDirectional.only(top: SbSpace.xxs),
                        child: Row(
                          children: [
                            Expanded(child: Text(context.tr(item.name))),
                            Text(item.total.formatted, style: context.sbText.labelLarge),
                          ],
                        ),
                      ),
                    const Divider(),
                    Row(
                      children: [
                        Expanded(child: Text(l.total, style: context.sbText.titleSmall)),
                        Text(b.total.formatted, style: context.sbText.titleSmall),
                      ],
                    ),
                    if (b.customerNotes != null) ...[const SizedBox(height: SbSpace.sm), Text(l.customerNote(b.customerNotes!), style: context.sbText.bodySmall)],
                  ],
                ),
              ),
              const SizedBox(height: SbSpace.lg),
              if (b.can('arrive')) SbButton(label: l.actionArrived, icon: Icons.how_to_reg_rounded, expand: true, loading: _busy, onPressed: () => _transition(b, 'arrive')),
              if (b.can('start')) ...[
                const SizedBox(height: SbSpace.sm),
                SbButton(label: l.actionStart, icon: Icons.content_cut_rounded, variant: SbButtonVariant.accent, expand: true, loading: _busy, onPressed: () => _transition(b, 'start')),
              ],
              if (started && b.status != 'completed') ...[
                const SizedBox(height: SbSpace.sm),
                SbButton(label: l.addService, icon: Icons.add_rounded, variant: SbButtonVariant.secondary, expand: true, loading: _busy, onPressed: () => _addService(b)),
              ],
              if (b.can('complete')) ...[
                const SizedBox(height: SbSpace.sm),
                SbButton(label: l.actionComplete, icon: Icons.check_rounded, expand: true, loading: _busy, onPressed: () => _transition(b, 'complete')),
              ],
              if (b.status == 'completed') ...[
                const SizedBox(height: SbSpace.sm),
                SbButton(label: l.recordStyle, icon: Icons.style_outlined, variant: SbButtonVariant.secondary, expand: true, onPressed: () => _capture(b)),
                const SizedBox(height: SbSpace.sm),
                SbButton(label: l.toTheTill, icon: Icons.point_of_sale_rounded, expand: true, onPressed: () => SaleRoute(id: b.id).go(context)),
              ],
            ],
          );
        },
      ),
    );
  }
}

/// The branch menu for adding a service or an add-on; returns (type, id).
class _MenuPicker extends ConsumerWidget {
  const new({required this.branch});

  final String branch;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    return SizedBox(
      height: MediaQuery.sizeOf(context).height * 0.6,
      child: AsyncView<ServiceMenu>(
        value: ref.watch(branchMenuProvider(branch)),
        onRetry: () => ref.invalidate(branchMenuProvider(branch)),
        isEmpty: (m) => m.services.isEmpty,
        builder: (context, menu) => ListView(
          children: [
            for (final s in menu.services) ...[
              ListTile(
                title: Text(context.tr(s.name)),
                subtitle: Text(l.minutes(s.durationMinutes)),
                trailing: Text(s.price?.formatted ?? ''),
                onTap: () => Navigator.pop(context, ('service', s.id)),
              ),
              for (final a in s.addons)
                ListTile(
                  contentPadding: const EdgeInsetsDirectional.only(start: SbSpace.xl, end: SbSpace.md),
                  leading: const Icon(Icons.add_circle_outline_rounded),
                  title: Text(context.tr(a.name)),
                  trailing: Text(a.price.formatted),
                  onTap: () => Navigator.pop(context, ('addon', a.id)),
                ),
            ],
          ],
        ),
      ),
    );
  }
}
