import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/stock/stock_check_screen.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

part 'wallet_stamp_screen.g.dart';

@riverpod
StaffWalletRepository staffWalletRepository(Ref ref) => StaffWalletRepository(ref.watch(apiDioProvider));

/// Scan the customer's digital stamp card (QR, or the desk code read out) and stamp today's visit
/// (ADR-021). Stamps from a POS sale are added automatically; this is for visits paid elsewhere.
/// The server enforces one stamp per day and every limit; the app only shows the result.
class WalletStampScreen extends ConsumerStatefulWidget {
  const new({super.key});

  @override
  ConsumerState<WalletStampScreen> createState() => _WalletStampScreenState();
}

class _WalletStampScreenState extends ConsumerState<WalletStampScreen> {
  final _code = TextEditingController();
  AsyncValue<WalletCardView>? _result;
  bool _stamping = false;
  bool _stampedNow = false;
  String? _stampKey;

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _lookup([String? scanned]) async {
    final code = (scanned ?? _code.text).trim();
    if (code.isEmpty) return;
    _code.text = code;
    setState(() {
      _result = const AsyncLoading();
      _stampedNow = false;
      _stampKey = null;
    });
    final res = await ref.read(staffWalletRepositoryProvider).scan(code);
    if (!mounted) return;
    setState(() => _result = switch (res) {
      Ok(:final value) => AsyncData(value),
      Err(:final failure) => AsyncError(failure, StackTrace.current),
    });
  }

  Future<void> _scan() async {
    final code = await ref.read(scanLauncherProvider)(context);
    if (code != null && mounted) await _lookup(code);
  }

  Future<void> _stamp(WalletCardView card) async {
    final l = AppLocalizations.of(context);
    // One key per card until it succeeds: a retried tap after a timeout is applied once.
    _stampKey ??= Idempotency.newKey();
    setState(() => _stamping = true);
    final res = await ref.read(staffWalletRepositoryProvider).stamp(card.id, idempotencyKey: _stampKey!);
    if (!mounted) return;
    setState(() => _stamping = false);
    switch (res) {
      case Ok(:final value):
        _stampKey = null;
        setState(() {
          _result = AsyncData(value);
          _stampedNow = true;
        });
        showMessage(context, value.rewardReady ? l.walletStampedReward : l.walletStamped);
      case Err(failure: ApiFailure(code: 'WALLET_ALREADY_STAMPED')):
        _stampKey = null;
        showMessage(context, l.walletAlreadyStamped);
      case Err(:final failure):
        showFailure(context, failure);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(l.walletStampTitle)),
      body: ListView(
        padding: const EdgeInsetsDirectional.all(SbSpace.lg),
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Expanded(
                child: SbTextField(
                  controller: _code,
                  label: l.walletCode,
                  hint: l.walletCodeHint,
                  textInputAction: TextInputAction.search,
                  onSubmitted: (_) => _lookup(),
                ),
              ),
              const SizedBox(width: SbSpace.sm),
              IconButton.filledTonal(tooltip: l.walletScan, onPressed: _scan, icon: const Icon(Icons.qr_code_scanner_rounded)),
            ],
          ),
          const SizedBox(height: SbSpace.sm),
          SbButton(label: l.walletFind, variant: SbButtonVariant.secondary, onPressed: _lookup),
          const SizedBox(height: SbSpace.lg),
          if (_result == null)
            SbEmptyState(icon: Icons.wallet_rounded, title: l.walletEmptyTitle, body: l.walletEmptyBody)
          else
            AsyncView<WalletCardView>(
              value: _result!,
              onRetry: _lookup,
              builder: (context, card) => _CardResult(card: card, stamping: _stamping, stampedNow: _stampedNow, onStamp: () => unawaited(_stamp(card))),
            ),
        ],
      ),
    );
  }
}

class _CardResult extends StatelessWidget {
  const new({required this.card, required this.stamping, required this.stampedNow, required this.onStamp});

  final WalletCardView card;
  final bool stamping;
  final bool stampedNow;
  final VoidCallback onStamp;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    final required = card.requiredCount <= 0 ? 1 : card.requiredCount;
    return SbCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text(card.customer.name, style: context.sbText.titleLarge)),
              if (card.rewardReady) SbBadge(label: l.walletRewardReady, tone: SbTone.accent, dot: true),
              if (!card.active) SbBadge(label: l.walletPaused, tone: SbTone.warning),
            ],
          ),
          Text(card.program.name, style: context.sbText.bodySmall?.copyWith(color: c.textSecondary)),
          const SizedBox(height: SbSpace.md),
          Row(
            children: [
              Expanded(child: _Fact(label: l.walletStamps, value: '${card.stamps}/$required')),
              Expanded(child: _Fact(label: l.walletVisits, value: '${card.visits}')),
            ],
          ),
          const SizedBox(height: SbSpace.sm),
          Semantics(
            label: l.walletStampsOf(card.stamps, required),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(SbRadius.pill),
              child: LinearProgressIndicator(value: (card.stamps / required).clamp(0.0, 1.0), minHeight: SbSpace.xs, color: c.accent, backgroundColor: c.surfaceMuted),
            ),
          ),
          if (card.rewardReady && card.rewardLabel.isNotEmpty) ...[
            const SizedBox(height: SbSpace.sm),
            Text(l.walletRewardIs(card.rewardLabel), style: context.sbText.bodyMedium),
          ],
          const SizedBox(height: SbSpace.lg),
          if (stampedNow)
            Row(
              children: [
                Icon(Icons.check_circle_rounded, color: c.success),
                const SizedBox(width: SbSpace.xs),
                Expanded(child: Text(l.walletStamped, style: context.sbText.bodyMedium)),
              ],
            )
          else
            SbButton(
              label: l.walletStampVisit,
              icon: Icons.approval_rounded,
              expand: true,
              loading: stamping,
              onPressed: card.active ? onStamp : null,
            ),
        ],
      ),
    );
  }
}

class _Fact extends StatelessWidget {
  const new({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(label, style: context.sbText.labelSmall?.copyWith(color: context.sbColors.textSecondary)),
      Text(value, textDirection: TextDirection.ltr, style: context.sbText.headlineSmall),
    ],
  );
}
