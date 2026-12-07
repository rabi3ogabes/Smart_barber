import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show NumberFormat;
import 'package:material_ui/material_ui.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';
import 'package:smartbarber_customer/features/common/display.dart';
import 'package:smartbarber_customer/features/wallet/nearby_geofence.dart';
import 'package:smartbarber_customer/features/wallet/stamp_card.dart';
import 'package:smartbarber_customer/features/wallet/wallet_providers.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

/// "My digital card": the salon's stamp card (stamps, haircuts so far, rewards), adding it to
/// Apple Wallet / Google Wallet or opening the web card, the QR the desk scans, and the nearby
/// welcome opt-in. Every number is the server's; stamps only change at the salon.
class WalletScreen extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final opener = ref.watch(walletLinkOpenerProvider);
    return Scaffold(
      appBar: AppBar(title: Text(l.walletTitle)),
      body: AsyncView<CustomerWallet>(
        value: ref.watch(customerWalletProvider),
        onRetry: () => ref.invalidate(customerWalletProvider),
        isEmpty: (w) => !w.available && w.card == null,
        empty: SbEmptyState(icon: Icons.wallet_rounded, title: l.walletUnavailableTitle, body: l.walletUnavailableBody),
        builder: (context, w) => RefreshIndicator(
          onRefresh: () {
            ref.invalidate(nearbyProvider);
            return ref.refresh(customerWalletProvider.future);
          },
          child: ListView(
            padding: const EdgeInsetsDirectional.all(SbSpace.md),
            children: [
              if (w.card == null) const _GetCard() else ..._cardSections(context, w.card!, w.links, opener),
              const SizedBox(height: SbSpace.lg),
              const NearbyOptIn(),
            ],
          ),
        ),
      ),
    );
  }

  static List<Widget> _cardSections(BuildContext context, WalletCardView card, WalletLinks? links, WalletLinkOpener opener) {
    final l = AppLocalizations.of(context);
    final number = NumberFormat.decimalPattern(context.lang);
    return [
      if (!card.active) ...[
        _Notice(icon: Icons.pause_circle_outline_rounded, text: l.walletInactive, tone: SbTone.warning),
        const SizedBox(height: SbSpace.md),
      ],
      StampCard(card: card, visitsLabel: l.walletVisitsLabel),
      const SizedBox(height: SbSpace.lg),
      SbCard(
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(l.walletHaircuts(card.visits), style: context.sbText.titleMedium),
                  const SizedBox(height: SbSpace.xxs),
                  Text(
                    card.rewardReady ? l.walletRewardReadyBody(card.rewards.length) : l.walletStampsLeft(card.left),
                    style: context.sbText.bodySmall?.copyWith(color: context.sbColors.textSecondary),
                  ),
                ],
              ),
            ),
            if (card.rewardReady) SbBadge(label: l.walletRewardReady(number.format(card.rewards.length)), tone: SbTone.accent, dot: true),
          ],
        ),
      ),
      const SizedBox(height: SbSpace.md),
      if (links != null) _AddToWallet(card: card, links: links, opener: opener),
      const SizedBox(height: SbSpace.md),
      _ShowAtDesk(card: card),
      if (card.terms != null && card.terms!.isNotEmpty) ...[
        const SizedBox(height: SbSpace.md),
        Text(card.terms!, style: context.sbText.bodySmall?.copyWith(color: context.sbColors.textSecondary)),
      ],
    ];
  }
}

/// First visit to the screen: what the card is, and one tap to get it.
class _GetCard extends ConsumerWidget {
  const new();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final issue = ref.watch(walletIssueProvider);
    ref.listen(walletIssueProvider, (_, next) {
      if (next case AsyncError(:final error)) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(failureMessage(SbLocalizations.of(context), AppFailure.from(error)))));
      }
    });
    return SbCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(Icons.wallet_rounded, color: context.sbColors.accent, size: SbSpace.xl),
          const SizedBox(height: SbSpace.sm),
          Text(l.walletGetTitle, style: context.sbText.titleLarge),
          const SizedBox(height: SbSpace.xs),
          Text(l.walletGetBody, style: context.sbText.bodyMedium?.copyWith(color: context.sbColors.textSecondary)),
          const SizedBox(height: SbSpace.md),
          for (final point in [l.walletGetPointStamps, l.walletGetPointWallet, l.walletGetPointPhones])
            Padding(
              padding: const EdgeInsetsDirectional.only(bottom: SbSpace.xs),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(Icons.check_circle_rounded, size: SbSpace.md + SbSpace.xxs, color: context.sbColors.success),
                  const SizedBox(width: SbSpace.xs),
                  Expanded(child: Text(point, style: context.sbText.bodyMedium)),
                ],
              ),
            ),
          const SizedBox(height: SbSpace.sm),
          SbButton(
            label: l.walletGetCta,
            icon: Icons.add_card_rounded,
            variant: SbButtonVariant.accent,
            expand: true,
            loading: issue.isLoading,
            onPressed: () => unawaited(ref.read(walletIssueProvider.notifier).issue()),
          ),
        ],
      ),
    );
  }
}

/// Apple Wallet on iOS, Google Wallet on Android, and the web card on every phone.
class _AddToWallet extends StatelessWidget {
  const new({required this.card, required this.links, required this.opener});

  final WalletCardView card;
  final WalletLinks links;
  final WalletLinkOpener opener;

  Future<void> _open(BuildContext context, String url) async {
    final messenger = ScaffoldMessenger.of(context);
    final l = AppLocalizations.of(context);
    final uri = Uri.tryParse(url);
    final ok = uri != null && uri.scheme == 'https' && await opener(uri);
    if (!ok) messenger.showSnackBar(SnackBar(content: Text(l.walletOpenFailed)));
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final ios = defaultTargetPlatform == TargetPlatform.iOS;
    final native = ios ? links.apple : links.google;
    final added = ios ? card.appleAdded : card.googleAdded;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (native != null)
          SbButton(
            label: added ? (ios ? l.walletInApple : l.walletInGoogle) : (ios ? l.walletAddApple : l.walletAddGoogle),
            icon: added ? Icons.check_rounded : Icons.wallet_rounded,
            variant: added ? SbButtonVariant.secondary : SbButtonVariant.primary,
            expand: true,
            onPressed: () => unawaited(_open(context, native)),
          ),
        if (native != null) const SizedBox(height: SbSpace.xs),
        SbButton(
          label: l.walletOpenWeb,
          icon: Icons.open_in_new_rounded,
          variant: native == null ? SbButtonVariant.primary : SbButtonVariant.ghost,
          expand: true,
          onPressed: () => unawaited(_open(context, links.web)),
        ),
        if (native == null) ...[
          const SizedBox(height: SbSpace.xs),
          Text(l.walletWebHint, style: context.sbText.bodySmall?.copyWith(color: context.sbColors.textSecondary), textAlign: TextAlign.center),
        ],
      ],
    );
  }
}

/// The QR the reception scans (and the short code to read out if the camera can't).
class _ShowAtDesk extends StatelessWidget {
  const new({required this.card});

  final WalletCardView card;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    return SbCard(
      child: Column(
        children: [
          Text(l.walletShowAtDesk, style: context.sbText.titleSmall),
          const SizedBox(height: SbSpace.md),
          Semantics(
            label: l.walletQrLabel,
            image: true,
            child: DecoratedBox(
              // A QR needs a light quiet zone in dark mode too.
              decoration: BoxDecoration(color: SbColors.light.surface, borderRadius: BorderRadius.circular(SbRadius.card)),
              child: Padding(
                padding: const EdgeInsetsDirectional.all(SbSpace.sm),
                child: QrImageView(
                  data: card.url,
                  size: SbSpace.xxl * 4,
                  eyeStyle: QrEyeStyle(eyeShape: QrEyeShape.square, color: SbColors.light.textPrimary),
                  dataModuleStyle: QrDataModuleStyle(dataModuleShape: QrDataModuleShape.square, color: SbColors.light.textPrimary),
                ),
              ),
            ),
          ),
          const SizedBox(height: SbSpace.md),
          Text(l.walletDeskCode, style: context.sbText.labelMedium?.copyWith(color: c.textSecondary)),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Text(card.code, style: context.sbText.titleLarge?.copyWith(letterSpacing: 2), textDirection: TextDirection.ltr),
              IconButton(
                tooltip: l.walletCopyCode,
                icon: const Icon(Icons.content_copy_rounded),
                onPressed: () async {
                  final messenger = ScaffoldMessenger.of(context);
                  await Clipboard.setData(ClipboardData(text: card.code));
                  messenger.showSnackBar(SnackBar(content: Text(l.walletCodeCopied)));
                },
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _Notice extends StatelessWidget {
  const new({required this.icon, required this.text, required this.tone});

  final IconData icon;
  final String text;
  final SbTone tone;

  @override
  Widget build(BuildContext context) {
    final c = context.sbColors;
    final (bg, fg) = switch (tone) {
      SbTone.warning => (c.warningSoft, c.warning),
      SbTone.error => (c.errorSoft, c.error),
      SbTone.success => (c.successSoft, c.success),
      _ => (c.infoSoft, c.info),
    };
    return DecoratedBox(
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(SbRadius.card)),
      child: Padding(
        padding: const EdgeInsetsDirectional.all(SbSpace.sm),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, color: fg),
            const SizedBox(width: SbSpace.xs),
            Expanded(child: Text(text, style: context.sbText.bodySmall)),
          ],
        ),
      ),
    );
  }
}

/// "Welcome me when I pass by": opt-in with a clear explanation before the OS prompt, the state of
/// the location permission, and one tap to turn it off. Hidden when the salon doesn't offer it.
class NearbyOptIn extends ConsumerStatefulWidget {
  const new({super.key});

  @override
  ConsumerState<NearbyOptIn> createState() => _NearbyOptInState();
}

class _NearbyOptInState extends ConsumerState<NearbyOptIn> {
  bool _busy = false;

  Future<void> _toggle(bool on) async {
    final l = AppLocalizations.of(context);
    final sb = SbLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final notifier = ref.read(nearbyProvider.notifier);
    setState(() => _busy = true);
    try {
      if (on) {
        final outcome = await notifier.enable();
        if (outcome.failure != null) {
          messenger.showSnackBar(SnackBar(content: Text(failureMessage(sb, outcome.failure!))));
        } else if (outcome.permission == NearbyPermission.denied || outcome.permission == NearbyPermission.blocked) {
          messenger.showSnackBar(SnackBar(content: Text(l.nearbyPermissionNeeded)));
        } else {
          messenger.showSnackBar(SnackBar(content: Text(l.nearbyOnToast)));
        }
      } else {
        final failure = await notifier.disable();
        messenger.showSnackBar(SnackBar(content: Text(failure == null ? l.nearbyOffToast : failureMessage(sb, failure))));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    final value = ref.watch(nearbyProvider);
    final view = value.value;
    if (view == null) {
      // Loading or failed quietly: the card itself is the main content of this screen.
      return value.hasError
          ? Center(child: TextButton.icon(onPressed: () => ref.invalidate(nearbyProvider), icon: const Icon(Icons.refresh_rounded), label: Text(l.nearbyRetry)))
          : const SizedBox.shrink();
    }
    if (!view.status.available && !view.status.consent) return const SizedBox.shrink();
    final on = view.status.consent;
    final p = view.permission;
    return SbCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.near_me_rounded, color: c.accent),
              const SizedBox(width: SbSpace.sm),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l.nearbyTitle, style: context.sbText.titleSmall),
                    const SizedBox(height: SbSpace.xxs),
                    Text(l.nearbyBody, style: context.sbText.bodySmall?.copyWith(color: c.textSecondary)),
                  ],
                ),
              ),
              Semantics(
                label: l.nearbyTitle,
                toggled: on,
                child: Switch.adaptive(value: on, onChanged: _busy ? null : (v) => unawaited(_toggle(v))),
              ),
            ],
          ),
          const SizedBox(height: SbSpace.sm),
          Text(l.nearbyPrivacy, style: context.sbText.bodySmall?.copyWith(color: c.textSecondary)),
          if (on && p != NearbyPermission.always) ...[
            const SizedBox(height: SbSpace.sm),
            _Notice(icon: Icons.location_off_rounded, text: p == NearbyPermission.whileInUse ? l.nearbyNeedsAlways : l.nearbyPermissionNeeded, tone: SbTone.warning),
            Align(
              alignment: AlignmentDirectional.centerEnd,
              child: TextButton(onPressed: () => unawaited(ref.read(nearbyProvider.notifier).openSettings()), child: Text(l.nearbyOpenSettings)),
            ),
          ],
        ],
      ),
    );
  }
}
