import 'dart:math' as math;

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat, NumberFormat;
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/app/routes.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';
import 'package:smartbarber_customer/features/common/display.dart';
import 'package:smartbarber_customer/features/home/home_providers.dart';
import 'package:smartbarber_customer/features/loyalty/loyalty_providers.dart';
import 'package:smartbarber_customer/features/wallet/wallet_providers.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

/// "My rewards": the salon's loyalty programs (punch card progress ring or points balance, a ready
/// reward badge, history) and the customer's memberships. Read-only — rewards are used at the
/// salon's till. Loading, error with retry, empty and content states via [AsyncView].
class LoyaltyScreen extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final tz = ref.watch(activeBranchProvider).value?.timezone ?? 'Asia/Qatar';
    return Scaffold(
      appBar: AppBar(title: Text(l.loyaltyTitle)),
      body: AsyncView<({LoyaltyCard card, MembershipList memberships})>(
        value: ref.watch(loyaltyOverviewProvider),
        onRetry: () => ref.invalidate(loyaltyOverviewProvider),
        isEmpty: (d) => d.card.programs.isEmpty && d.memberships.memberships.isEmpty,
        empty: SbEmptyState(icon: Icons.card_giftcard_rounded, title: l.loyaltyEmptyTitle, body: l.loyaltyEmptyBody),
        builder: (context, d) => RefreshIndicator(
          onRefresh: () => ref.refresh(loyaltyOverviewProvider.future),
          child: ListView(
            padding: const EdgeInsetsDirectional.all(SbSpace.md),
            children: [
              const _WalletEntry(),
              for (final p in d.card.programs) ...[_ProgramCard(program: p, timezone: tz), const SizedBox(height: SbSpace.md)],
              if (d.memberships.memberships.isNotEmpty) ...[
                Padding(
                  padding: const EdgeInsetsDirectional.symmetric(vertical: SbSpace.xs),
                  child: Text(l.membershipsTitle, style: context.sbText.titleMedium),
                ),
                for (final m in d.memberships.memberships) ...[_MembershipCard(membership: m), const SizedBox(height: SbSpace.md)],
              ],
              Text(l.loyaltyFootnote, style: context.sbText.bodySmall, textAlign: TextAlign.center),
            ],
          ),
        ),
      ),
    );
  }
}

/// Shown only when the salon offers digital stamp cards (ADR-021).
class _WalletEntry extends ConsumerWidget {
  const new();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final wallet = ref.watch(customerWalletProvider).value;
    if (wallet == null || (!wallet.available && wallet.card == null)) return const SizedBox.shrink();
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    return Padding(
      padding: const EdgeInsetsDirectional.only(bottom: SbSpace.md),
      child: SbCard(
        onTap: () => const WalletRoute().go(context),
        child: Row(
          children: [
            Icon(Icons.wallet_rounded, color: c.accent),
            const SizedBox(width: SbSpace.sm),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(l.walletEntryTitle, style: context.sbText.titleSmall),
                  Text(l.walletEntryBody, style: context.sbText.bodySmall?.copyWith(color: c.textSecondary)),
                ],
              ),
            ),
            const SbDirectionalIcon(Icons.chevron_right_rounded),
          ],
        ),
      ),
    );
  }
}

class _ProgramCard extends StatelessWidget {
  const new({required this.program, required this.timezone});

  final LoyaltyProgramCard program;
  final String timezone;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    final number = NumberFormat.decimalPattern(context.lang);
    final p = program;
    return SbCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text(context.tr(p.name), style: context.sbText.titleSmall)),
              if (p.rewardReady) SbBadge(label: l.loyaltyRewardReady, tone: SbTone.accent, dot: true),
            ],
          ),
          const SizedBox(height: SbSpace.md),
          if (p.isPunchCard)
            Row(
              children: [
                ProgressRing(value: p.punches ?? 0, total: p.requiredCount ?? 1, label: l.loyaltyPunchesOf(number.format(p.punches ?? 0), number.format(p.requiredCount ?? 0))),
                const SizedBox(width: SbSpace.md),
                Expanded(
                  child: Text(
                    p.rewardReady ? l.loyaltyRewardReadyBody : l.loyaltyVisitsToGo(math.max(0, (p.requiredCount ?? 0) - (p.punches ?? 0))),
                    style: context.sbText.bodyMedium,
                  ),
                ),
              ],
            )
          else
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(l.loyaltyPoints(number.format(p.points ?? 0)), style: context.sbText.headlineSmall),
                if (p.pointsValue != null) Text(l.loyaltyPointsWorth(p.pointsValue!.formatted), style: context.sbText.bodySmall?.copyWith(color: c.textSecondary)),
              ],
            ),
          if (p.history.isNotEmpty) ...[
            const SizedBox(height: SbSpace.md),
            Text(l.loyaltyHistory, style: context.sbText.labelLarge),
            for (final h in p.history.take(10))
              Padding(
                padding: const EdgeInsetsDirectional.only(top: SbSpace.xs),
                child: Row(
                  children: [
                    Expanded(child: Text('${_entryLabel(l, h.type)} · ${SbZonedTime.day(h.at, timezone, context.lang)}', style: context.sbText.bodySmall)),
                    Text(_signed(number, p.isPunchCard ? h.punches : h.points), style: context.sbText.labelLarge, textDirection: TextDirection.ltr),
                  ],
                ),
              ),
          ],
        ],
      ),
    );
  }

  static String _signed(NumberFormat f, int n) => n > 0 ? '+${f.format(n)}' : f.format(n);

  static String _entryLabel(AppLocalizations l, String type) => switch (type) {
    'earn' => l.loyaltyEntryEarn,
    'redeem' => l.loyaltyEntryRedeem,
    'expire' => l.loyaltyEntryExpire,
    'reverse' => l.loyaltyEntryReverse,
    _ => l.loyaltyEntryAdjust,
  };
}

/// A ring showing punch-card progress ("4 / 5"), drawn with the theme's accent and border tokens.
class ProgressRing extends StatelessWidget {
  const new({required this.value, required this.total, required this.label, super.key});

  final int value;
  final int total;
  final String label;

  @override
  Widget build(BuildContext context) {
    final c = context.sbColors;
    final fraction = total <= 0 ? 0.0 : (value / total).clamp(0.0, 1.0);
    return Semantics(
      label: label,
      child: SizedBox.square(
        dimension: SbSpace.xxl * 2,
        child: CustomPaint(
          painter: _RingPainter(fraction: fraction, track: c.border, fill: c.accent, stroke: SbSpace.xs),
          child: Center(child: Text(label, style: context.sbText.titleMedium, textDirection: TextDirection.ltr)),
        ),
      ),
    );
  }
}

class _RingPainter extends CustomPainter {
  const new({required this.fraction, required this.track, required this.fill, required this.stroke});

  final double fraction;
  final Color track;
  final Color fill;
  final double stroke;

  @override
  void paint(Canvas canvas, Size size) {
    final rect = Offset.zero & size;
    final inner = rect.deflate(stroke / 2);
    final base = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = stroke
      ..color = track;
    canvas.drawArc(inner, 0, math.pi * 2, false, base);
    if (fraction > 0) {
      canvas.drawArc(inner, -math.pi / 2, math.pi * 2 * fraction, false, base
        ..color = fill
        ..strokeCap = StrokeCap.round);
    }
  }

  @override
  bool shouldRepaint(_RingPainter old) => old.fraction != fraction || old.track != track || old.fill != fill;
}

class _MembershipCard extends StatelessWidget {
  const new({required this.membership});

  final MembershipCard membership;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final m = membership;
    final date = DateFormat.yMMMd(context.lang == 'ar' ? 'ar' : 'en_GB');
    String day(String iso) => date.format(DateTime.parse(iso));
    final (tone, status) = switch (m.status) {
      'active' => (SbTone.success, l.membershipActive),
      'paused' => (SbTone.warning, l.membershipPaused),
      'cancelled' => (SbTone.neutral, l.membershipCancelled),
      _ => (SbTone.error, l.membershipExpired),
    };
    return SbCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text(context.tr(m.plan.name), style: context.sbText.titleSmall)),
              SbBadge(label: status, tone: tone),
            ],
          ),
          const SizedBox(height: SbSpace.xs),
          Text(
            m.pausedUntil != null
                ? l.membershipPausedUntil(day(m.pausedUntil!))
                : m.cancelling || m.status != 'active'
                ? l.membershipEndsOn(day(m.endsOn))
                : l.membershipRenewsOn(day(m.renewAt)),
            style: context.sbText.bodySmall,
          ),
          for (final s in m.services) ...[
            const SizedBox(height: SbSpace.sm),
            Row(
              children: [
                Expanded(child: Text(context.tr(s.name), style: context.sbText.bodyMedium)),
                Text(l.membershipUsedOf(s.used, s.allowance), style: context.sbText.labelLarge),
              ],
            ),
            const SizedBox(height: SbSpace.xxs),
            ClipRRect(
              borderRadius: BorderRadius.circular(SbRadius.pill),
              child: LinearProgressIndicator(value: s.allowance == 0 ? 0 : (s.used / s.allowance).clamp(0, 1), minHeight: SbSpace.xs),
            ),
          ],
        ],
      ),
    );
  }
}
