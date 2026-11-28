import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/app/current_salon.dart';
import 'package:smartbarber_customer/features/booking/booking_draft.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';
import 'package:smartbarber_customer/features/common/display.dart';
import 'package:smartbarber_customer/features/home/home_providers.dart';
import 'package:smartbarber_customer/features/smart/smart_providers.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

/// The walk-in queue: my live place and estimate (updates live and every 30 s), or joining with
/// services (and optionally a barber), with the wait shown before I join. Places and estimates
/// are the server's.
class QueueScreen extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(l.queueTitle)),
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(queueOverviewProvider.future),
        child: AsyncView<QueueOverview>(
          value: ref.watch(queueOverviewProvider),
          onRetry: () => ref.invalidate(queueOverviewProvider),
          loading: const Padding(padding: EdgeInsetsDirectional.all(SbSpace.lg), child: SbSkeletonList()),
          builder: (context, o) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsetsDirectional.all(SbSpace.lg),
            children: [if (o.entry != null && o.entry!.isOpen) _MyPlace(entry: o.entry!) else _Join(branches: o.branches)],
          ),
        ),
      ),
    );
  }
}

class _MyPlace extends ConsumerStatefulWidget {
  const new({required this.entry});

  final QueueEntry entry;

  @override
  ConsumerState<_MyPlace> createState() => _MyPlaceState();
}

class _MyPlaceState extends ConsumerState<_MyPlace> {
  bool _leaving = false;

  Future<void> _leave() async {
    final l = AppLocalizations.of(context);
    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(l.queueLeaveTitle),
        content: Text(l.queueLeaveBody),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(l.queueStay)),
          TextButton(onPressed: () => Navigator.pop(context, true), child: Text(l.queueLeave)),
        ],
      ),
    );
    if (!(ok ?? false) || !mounted) return;
    setState(() => _leaving = true);
    final result = await ref.read(smartRepositoryProvider).leave(ref.read(currentSalonProvider)!.slug, widget.entry.id);
    if (!mounted) return;
    setState(() => _leaving = false);
    switch (result) {
      case Ok():
        ref.invalidate(queueOverviewProvider);
        showMessage(context, l.queueLeft);
      case Err(:final failure):
        showFailure(context, failure);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    final e = widget.entry;
    final tz = ref.watch(activeBranchProvider).value?.timezone ?? 'Asia/Qatar';
    final barber = e.assignedBarber ?? e.preferredBarber;

    final (String title, String body) = switch (e.status) {
      'called' => (l.queueYourTurn, barber == null ? l.queueGoToChair : l.queueGoToBarber(context.tr(barber.name))),
      'in_service' => (l.queueInChair, l.queueEnjoy),
      _ => (
        l.queuePosition(e.position ?? 1),
        e.estimatedStartAt == null
            ? l.queueNoEstimate
            : l.queueEstimate(SbZonedTime.time(e.estimatedStartAt!, tz, context.lang), e.estimatedWaitMinutes ?? 0),
      ),
    };

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        SbCard(
          child: Column(
            children: [
              Icon(e.isWaiting ? Icons.hourglass_top_rounded : Icons.content_cut_rounded, size: SbSpace.xxl, color: c.accent),
              const SizedBox(height: SbSpace.sm),
              Semantics(liveRegion: true, child: Text(title, style: context.sbText.headlineSmall, textAlign: TextAlign.center)),
              const SizedBox(height: SbSpace.xs),
              Text(body, style: context.sbText.bodyLarge, textAlign: TextAlign.center),
              if (e.isWaiting && e.ahead > 0) ...[
                const SizedBox(height: SbSpace.xs),
                Text(l.queueAhead(e.ahead), style: context.sbText.bodySmall?.copyWith(color: c.textSecondary)),
              ],
              const SizedBox(height: SbSpace.md),
              Wrap(
                spacing: SbSpace.xs,
                runSpacing: SbSpace.xs,
                alignment: WrapAlignment.center,
                children: [for (final s in e.services) SbBadge(label: context.tr(s.name))],
              ),
            ],
          ),
        ),
        const SizedBox(height: SbSpace.md),
        Text(l.queueLiveNote, style: context.sbText.bodySmall?.copyWith(color: c.textSecondary), textAlign: TextAlign.center),
        if (!e.inService) ...[
          const SizedBox(height: SbSpace.lg),
          SbButton(label: l.queueLeave, variant: SbButtonVariant.ghost, icon: Icons.logout_rounded, loading: _leaving, onPressed: _leave),
        ],
      ],
    );
  }
}

class _Join extends ConsumerStatefulWidget {
  const new({required this.branches});

  final List<QueueBranch> branches;

  @override
  ConsumerState<_Join> createState() => _JoinState();
}

class _JoinState extends ConsumerState<_Join> {
  String? _branch;
  final Set<String> _services = {};
  String? _barber;
  bool _joining = false;

  /// Created on the first tap of Join and reused for retries of that same tap (rule 6).
  String? _key;

  String? get branch => _branch ?? ref.read(activeBranchProvider).value?.id ?? widget.branches.firstOrNull?.id;

  void _changed(VoidCallback change) => setState(() {
    change();
    _key = null;
  });

  Future<void> _join() async {
    final l = AppLocalizations.of(context);
    final b = branch;
    if (b == null || _services.isEmpty) return;
    setState(() => _joining = true);
    _key ??= Idempotency.newKey();
    final result = await ref
        .read(smartRepositoryProvider)
        .join(ref.read(currentSalonProvider)!.slug, branch: b, services: _services.toList(), barber: _barber, idempotencyKey: _key!);
    if (!mounted) return;
    setState(() => _joining = false);
    switch (result) {
      case Ok():
        _key = null;
        ref.invalidate(queueOverviewProvider);
        showMessage(context, l.queueJoined);
      case Err(:final failure):
        if (failure is ApiFailure) _key = null; // the server answered; a new tap is a new request
        showFailure(context, failure);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    final b = branch;
    if (b == null) return SbEmptyState(icon: Icons.storefront_outlined, title: l.noBranchesTitle, body: l.noBranchesBody);
    final summary = widget.branches.where((x) => x.id == b).firstOrNull;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(l.queueJoinTitle, style: context.sbText.titleLarge),
        const SizedBox(height: SbSpace.xs),
        Text(l.queueJoinBody, style: context.sbText.bodyMedium?.copyWith(color: c.textSecondary)),
        if (widget.branches.length > 1) ...[
          const SizedBox(height: SbSpace.lg),
          Text(l.queueBranch, style: context.sbText.labelLarge),
          const SizedBox(height: SbSpace.xs),
          Wrap(
            spacing: SbSpace.xs,
            runSpacing: SbSpace.xs,
            children: [
              for (final x in widget.branches)
                SbChip(
                  label: context.tr(x.name),
                  selected: x.id == b,
                  onTap: () => _changed(() {
                    _branch = x.id;
                    _services.clear();
                    _barber = null;
                  }),
                ),
            ],
          ),
        ],
        if (summary != null) ...[
          const SizedBox(height: SbSpace.sm),
          Text(
            summary.waitMinutes == null ? l.queueClosedToday : l.queueBranchWait(summary.waiting, summary.waitMinutes!),
            style: context.sbText.bodySmall?.copyWith(color: c.textSecondary),
          ),
        ],
        const SizedBox(height: SbSpace.lg),
        Text(l.queueServices, style: context.sbText.labelLarge),
        const SizedBox(height: SbSpace.xs),
        AsyncView<ServiceMenu>(
          value: ref.watch(branchMenuProvider(b)),
          onRetry: () => ref.invalidate(branchMenuProvider(b)),
          loading: const SbSkeleton(height: SbSpace.xxl),
          builder: (context, menu) => Wrap(
            spacing: SbSpace.xs,
            runSpacing: SbSpace.xs,
            children: [
              for (final s in menu.services)
                SbChip(
                  label: context.tr(s.name),
                  selected: _services.contains(s.id),
                  onTap: () => _changed(() => _services.contains(s.id) ? _services.remove(s.id) : _services.add(s.id)),
                ),
            ],
          ),
        ),
        const SizedBox(height: SbSpace.lg),
        Text(l.queueBarber, style: context.sbText.labelLarge),
        const SizedBox(height: SbSpace.xs),
        AsyncView<List<BarberProfile>>(
          value: ref.watch(branchBarbersProvider(b)),
          onRetry: () => ref.invalidate(branchBarbersProvider(b)),
          loading: const SbSkeleton(height: SbSpace.xxl),
          builder: (context, barbers) => Wrap(
            spacing: SbSpace.xs,
            runSpacing: SbSpace.xs,
            children: [
              SbChip(label: l.anyBarber, selected: _barber == null, onTap: () => _changed(() => _barber = null)),
              for (final x in barbers) SbChip(label: context.tr(x.displayName), selected: _barber == x.id, onTap: () => _changed(() => _barber = x.id)),
            ],
          ),
        ),
        const SizedBox(height: SbSpace.lg),
        if (_services.isNotEmpty)
          switch (ref.watch(queueEstimateProvider(b, servicesKey(_services)))) {
            AsyncData(:final value) => Text(
              value.waitMinutes == null ? l.queueClosedToday : l.queueWaitIfJoin(value.waitMinutes!),
              style: context.sbText.titleSmall,
            ),
            AsyncError() => const SizedBox.shrink(),
            _ => const SbSkeleton(height: SbSpace.lg),
          }
        else
          Text(l.queuePickService, style: context.sbText.bodySmall?.copyWith(color: c.textSecondary)),
        const SizedBox(height: SbSpace.md),
        SbButton(label: l.queueJoin, icon: Icons.how_to_reg_rounded, loading: _joining, onPressed: _services.isEmpty ? null : _join),
      ],
    );
  }
}
