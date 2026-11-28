import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/routes.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/common/display.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

part 'sale_screen.g.dart';

/// Opens (or returns) the booking's sale at the till.
@riverpod
Future<SaleOrder> bookingSale(Ref ref, String booking) async => (await ref.watch(staffWorkRepositoryProvider).openSale(booking)).orThrow;

/// The handoff: the booking's sale with the server's lines and totals. Payment is taken at the till
/// (the dashboard POS) — or here later, by staff allowed to take payment (Phase 8 shows who can).
class SaleScreen extends ConsumerWidget {
  const new({required this.booking, super.key});

  final String booking;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(l.saleTitle)),
      body: AsyncView<SaleOrder>(
        value: ref.watch(bookingSaleProvider(booking)),
        onRetry: () => ref.invalidate(bookingSaleProvider(booking)),
        builder: (context, sale) => ListView(
          padding: const EdgeInsetsDirectional.all(SbSpace.md),
          children: [
            SbCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  for (final line in sale.items)
                    Padding(
                      padding: const EdgeInsetsDirectional.symmetric(vertical: SbSpace.xxs),
                      child: Row(
                        children: [
                          Expanded(child: Text(line.quantity > 1 ? '${line.quantity} × ${context.tr(line.name)}' : context.tr(line.name))),
                          Text(line.total.formatted, style: context.sbText.labelLarge),
                        ],
                      ),
                    ),
                  const Divider(),
                  if (sale.totals.discount.amount > 0)
                    Row(children: [Expanded(child: Text(l.discount)), Text('−${sale.totals.discount.formatted}')]),
                  Row(
                    children: [
                      Expanded(child: Text(l.total, style: context.sbText.titleMedium)),
                      Text(sale.totals.total.formatted, style: context.sbText.titleMedium),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: SbSpace.lg),
            SbCard(
              child: Row(
                children: [
                  Icon(sale.status == 'draft' ? Icons.point_of_sale_rounded : Icons.check_circle_rounded, color: context.sbColors.accent),
                  const SizedBox(width: SbSpace.md),
                  Expanded(
                    child: Text(
                      sale.status != 'draft'
                          ? l.salePaid
                          : (sale.handoff?.canCheckout ?? false)
                          ? l.saleReadyForYou
                          : l.saleSentToReception,
                      style: context.sbText.bodyMedium,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: SbSpace.lg),
            SbButton(label: l.backToToday, variant: SbButtonVariant.secondary, expand: true, onPressed: () => const TodayRoute().go(context)),
          ],
        ),
      ),
    );
  }
}
