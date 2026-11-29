import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/routes.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/common/display.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

part 'my_commissions_screen.g.dart';

@riverpod
Future<MyCommissions> myCommissions(Ref ref) async => (await ref.watch(staffInventoryRepositoryProvider).myCommissions()).orThrow;

@riverpod
Future<CommissionStatement> commissionStatement(Ref ref, String id) async => (await ref.watch(staffInventoryRepositoryProvider).statement(id)).orThrow;

String periodLabel(BuildContext context, CommissionPeriod p) {
  final fmt = DateFormat.yMMMd(context.lang == 'ar' ? 'ar' : 'en_GB');
  return '${fmt.format(DateTime.parse(p.from))} – ${fmt.format(DateTime.parse(p.to))}';
}

/// My commissions (ADR-018): this month so far, and my statements. Everything is the server's.
class MyCommissionsScreen extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(l.commissionsTitle)),
      body: AsyncView<MyCommissions>(
        value: ref.watch(myCommissionsProvider),
        onRetry: () => ref.invalidate(myCommissionsProvider),
        builder: (context, data) => RefreshIndicator(
          onRefresh: () => ref.refresh(myCommissionsProvider.future),
          child: ListView(
            padding: const EdgeInsetsDirectional.all(SbSpace.lg),
            children: [
              SbCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l.commissionsThisMonth, style: context.sbText.labelLarge?.copyWith(color: context.sbColors.textSecondary)),
                    const SizedBox(height: SbSpace.xs),
                    Text(data.thisMonth.total.formatted, textDirection: TextDirection.ltr, style: context.sbText.headlineMedium),
                    const SizedBox(height: SbSpace.sm),
                    _Split(services: data.thisMonth.services, products: data.thisMonth.products, tips: data.thisMonth.tips),
                    const SizedBox(height: SbSpace.xs),
                    Text(l.commissionsThisMonthHint, style: context.sbText.bodySmall?.copyWith(color: context.sbColors.textSecondary)),
                  ],
                ),
              ),
              const SizedBox(height: SbSpace.lg),
              Text(l.commissionsStatements, style: context.sbText.titleMedium),
              const SizedBox(height: SbSpace.sm),
              if (data.statements.isEmpty)
                SbEmptyState(icon: Icons.receipt_long_outlined, title: l.commissionsEmptyTitle, body: l.commissionsEmptyBody)
              else
                SbCard(
                  padding: EdgeInsetsDirectional.zero,
                  child: Column(
                    children: [
                      for (final (i, s) in data.statements.indexed) ...[
                        if (i > 0) const Divider(height: 1),
                        ListTile(
                          title: Text(periodLabel(context, s.period)),
                          subtitle: Text(s.locked ? l.commissionsApproved : l.commissionsDraft),
                          leading: Icon(s.locked ? Icons.lock_outline_rounded : Icons.edit_note_rounded, color: context.sbColors.textSecondary),
                          trailing: Text(s.total.formatted, textDirection: TextDirection.ltr, style: context.sbText.titleSmall),
                          onTap: () => CommissionStatementRoute(id: s.id).push<void>(context),
                        ),
                      ],
                    ],
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Split extends StatelessWidget {
  const new({required this.services, required this.products, required this.tips});

  final Money services;
  final Money products;
  final Money tips;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    Widget item(String label, Money m) => Expanded(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: context.sbText.labelSmall?.copyWith(color: context.sbColors.textSecondary)),
          Text(m.formatted, textDirection: TextDirection.ltr, style: context.sbText.bodyMedium),
        ],
      ),
    );
    return Row(children: [item(l.commissionsServices, services), item(l.commissionsProducts, products), item(l.commissionsTips, tips)]);
  }
}

/// One statement: totals, deductions and every line behind them.
class CommissionStatementScreen extends ConsumerWidget {
  const new({required this.id, super.key});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(l.commissionsStatement)),
      body: AsyncView<CommissionStatement>(
        value: ref.watch(commissionStatementProvider(id)),
        onRetry: () => ref.invalidate(commissionStatementProvider(id)),
        builder: (context, s) {
          final date = DateFormat.MMMd(context.lang == 'ar' ? 'ar' : 'en_GB');
          return ListView(
            padding: const EdgeInsetsDirectional.all(SbSpace.lg),
            children: [
              SbCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(child: Text(periodLabel(context, s.period), style: context.sbText.titleSmall)),
                        SbBadge(label: s.locked ? l.commissionsApproved : l.commissionsDraft, tone: s.locked ? SbTone.success : SbTone.neutral),
                      ],
                    ),
                    const SizedBox(height: SbSpace.sm),
                    Text(s.total.formatted, textDirection: TextDirection.ltr, style: context.sbText.headlineMedium),
                    const SizedBox(height: SbSpace.sm),
                    _Split(services: s.services, products: s.products, tips: s.tips),
                    if (s.deductionItems.isNotEmpty) ...[
                      const Divider(height: SbSpace.xl),
                      Text(l.commissionsDeductions, style: context.sbText.labelLarge),
                      for (final d in s.deductionItems)
                        Padding(
                          padding: const EdgeInsetsDirectional.only(top: SbSpace.xs),
                          child: Row(
                            children: [
                              Expanded(child: Text(d.reason)),
                              Text(l.commissionsMinus(d.amount.formatted), textDirection: TextDirection.ltr),
                            ],
                          ),
                        ),
                    ],
                  ],
                ),
              ),
              const SizedBox(height: SbSpace.lg),
              if (s.lines.isEmpty)
                SbEmptyState(icon: Icons.receipt_long_outlined, title: l.commissionsNoLines)
              else
                SbCard(
                  padding: EdgeInsetsDirectional.zero,
                  child: Column(
                    children: [
                      for (final (i, line) in s.lines.indexed) ...[
                        if (i > 0) const Divider(height: 1),
                        ListTile(
                          dense: true,
                          title: Text(line.item == null ? _kind(l, line.kind) : context.tr(line.item)),
                          subtitle: Text([
                            _kind(l, line.kind),
                            if (line.at != null) date.format(line.at!.toLocal()),
                            if (line.type == 'reverse') l.commissionsRefund,
                          ].join(' · ')),
                          trailing: Text(
                            line.commission.formatted,
                            textDirection: TextDirection.ltr,
                            style: context.sbText.bodyMedium?.copyWith(color: line.commission.amount < 0 ? context.sbColors.error : null),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              const SizedBox(height: SbSpace.sm),
              if (s.locked) Text(l.commissionsLockedNote, style: context.sbText.bodySmall?.copyWith(color: context.sbColors.textSecondary)),
            ],
          );
        },
      ),
    );
  }

  String _kind(AppLocalizations l, String kind) => switch (kind) {
    'service' => l.commissionsServices,
    'product' => l.commissionsProducts,
    'tip' => l.commissionsTips,
    _ => kind,
  };
}
