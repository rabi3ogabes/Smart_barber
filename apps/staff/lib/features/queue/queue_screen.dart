import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/session.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/common/display.dart';
import 'package:smartbarber_staff/features/queue/queue_providers.dart';
import 'package:smartbarber_staff/features/today/today_providers.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

/// The walk-in board: today's barbers (free or busy until), the line in serving order with
/// estimates, and the actions this user may take. Barbers call people to their own chair and
/// start or finish their own walk-ins; managers and reception run the whole line. Live.
class QueueScreen extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final session = ref.watch(staffSessionProvider).value;
    final branches = session is StaffSignedInState ? session.me.branches : const <BranchSummary>[];
    final board = ref.watch(queueBoardProvider);
    final branch = ref.watch(queueBranchChoiceProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(l.tabQueue),
        actions: [
          if (branches.length > 1)
            PopupMenuButton<String>(
              tooltip: l.queueBranch,
              icon: const Icon(Icons.place_outlined),
              onSelected: (id) => ref.read(queueBranchChoiceProvider.notifier).selected = id,
              itemBuilder: (context) => [for (final b in branches) CheckedPopupMenuItem(value: b.id, checked: b.id == branch, child: Text(context.tr(b.name)))],
            ),
        ],
      ),
      floatingActionButton: board.value?.can.manage ?? false
          ? FloatingActionButton.extended(
              onPressed: () => _addWalkIn(context, branch!),
              icon: const Icon(Icons.person_add_alt_1_rounded),
              label: Text(l.queueAddWalkIn),
            )
          : null,
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(queueBoardProvider.future),
        child: AsyncView<QueueBoard?>(
          value: board,
          onRetry: () => ref.invalidate(queueBoardProvider),
          loading: const Padding(padding: EdgeInsetsDirectional.all(SbSpace.lg), child: SbSkeletonList()),
          builder: (context, b) => b == null
              ? SbEmptyState(icon: Icons.storefront_outlined, title: l.queueNoBranchTitle, body: l.queueNoBranchBody)
              : _Board(board: b, branch: branch!),
        ),
      ),
    );
  }

  Future<void> _addWalkIn(BuildContext context, String branch) =>
      showSbSheet<void>(context: context, title: AppLocalizations.of(context).queueAddWalkIn, builder: (_) => _WalkInForm(branch: branch));
}

class _Board extends ConsumerWidget {
  const new({required this.board, required this.branch});

  final QueueBoard board;
  final String branch;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    final tz = ref.watch(salonTimezoneProvider);
    final serving = board.entries.where((e) => !e.isWaiting).toList();
    final waiting = board.waiting;

    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsetsDirectional.fromSTEB(SbSpace.lg, SbSpace.lg, SbSpace.lg, SbSpace.xxl * 2),
      children: [
        Text(l.queueBarbers, style: context.sbText.titleMedium),
        const SizedBox(height: SbSpace.xs),
        if (board.barbers.isEmpty) Text(l.queueNoBarbers, style: context.sbText.bodySmall),
        for (final b in board.barbers)
          SbCard(
            padding: const EdgeInsetsDirectional.all(SbSpace.md),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(context.tr(b.name), style: context.sbText.titleSmall),
                      Text(
                        b.busyUntil == null
                            ? l.queueFreeNow
                            : (b.inService ? l.queueInChairUntil(SbZonedTime.time(b.busyUntil!, tz, context.lang)) : l.queueBookedUntil(SbZonedTime.time(b.busyUntil!, tz, context.lang))),
                        style: context.sbText.bodySmall?.copyWith(color: b.busyUntil == null ? c.success : c.textSecondary),
                      ),
                    ],
                  ),
                ),
                if (board.canActFor(b.id))
                  _ActionButton(
                    label: l.queueCallNext,
                    icon: Icons.campaign_outlined,
                    enabled: waiting.isNotEmpty,
                    run: (repo) => repo.callNext(branch: branch, barber: b.id, idempotencyKey: Idempotency.newKey()),
                    nothingMessage: l.queueNobodyForYou,
                  ),
              ],
            ),
          ),
        const SizedBox(height: SbSpace.lg),
        Row(
          children: [
            Expanded(child: Text(l.queueLine, style: context.sbText.titleMedium)),
            SbBadge(label: l.queueWaitingCount(waiting.length), tone: SbTone.accent),
          ],
        ),
        const SizedBox(height: SbSpace.xs),
        if (board.entries.isEmpty) SbEmptyState(icon: Icons.groups_outlined, title: l.queueEmptyTitle, body: l.queueEmptyBody),
        for (final e in [...serving, ...waiting]) _EntryCard(entry: e, board: board),
      ],
    );
  }
}

class _EntryCard extends ConsumerWidget {
  const new({required this.entry, required this.board});

  final QueueEntry entry;
  final QueueBoard board;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    final tz = ref.watch(salonTimezoneProvider);
    final e = entry;
    final who = e.assignedBarber ?? e.preferredBarber ?? e.likelyBarber;
    final whoLine = who == null
        ? null
        : (e.assignedBarber != null ? l.queueWith(context.tr(who.name)) : (e.preferredBarber != null ? l.queueAskedFor(context.tr(who.name)) : l.queueLikely(context.tr(who.name))));
    final canChair = board.canActFor(e.assignedBarber?.id);

    return Padding(
      padding: const EdgeInsetsDirectional.only(bottom: SbSpace.xs),
      child: SbCard(
        padding: const EdgeInsetsDirectional.all(SbSpace.md),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                CircleAvatar(
                  radius: 18,
                  backgroundColor: c.surfaceMuted,
                  child: e.position == null ? Icon(Icons.content_cut_rounded, size: SbSpace.md, color: c.accent) : Text('${e.position}', style: context.sbText.labelLarge),
                ),
                const SizedBox(width: SbSpace.sm),
                Expanded(child: Text(e.customer?.name ?? '', style: context.sbText.titleSmall)),
                if (e.priority != 'normal') SbBadge(label: e.priority == 'vip' ? l.queueVip : l.queueHasAppointment, tone: SbTone.accent),
                if (!e.isWaiting) ...[
                  const SizedBox(width: SbSpace.xxs),
                  SbBadge(label: e.inService ? l.queueInChair : l.queueCalled, tone: e.inService ? SbTone.success : SbTone.warning, dot: true),
                ],
              ],
            ),
            const SizedBox(height: SbSpace.xs),
            Text(e.services.map((s) => context.tr(s.name)).join(' + '), style: context.sbText.bodyMedium),
            Text(
              [
                if (e.isWaiting && e.estimatedStartAt == null)
                  l.queueNoEstimate
                else if (e.isWaiting)
                  l.queueEstimate(SbZonedTime.time(e.estimatedStartAt!, tz, context.lang), e.estimatedWaitMinutes ?? 0),
                ?whoLine,
              ].join(' · '),
              style: context.sbText.bodySmall?.copyWith(color: c.textSecondary),
            ),
            if (e.reorderReason != null) Text(l.queueMovedBecause(e.reorderReason!), style: context.sbText.bodySmall?.copyWith(color: c.textSecondary)),
            const SizedBox(height: SbSpace.xs),
            Wrap(
              spacing: SbSpace.xs,
              runSpacing: SbSpace.xs,
              children: [
                if (e.isWaiting && board.can.manage) ...[
                  for (final b in board.barbers)
                    _ActionButton(label: l.queueCallTo(context.tr(b.name)), icon: Icons.campaign_outlined, compact: true, run: (repo) => repo.call(e.id, barber: b.id)),
                ],
                if (e.isWaiting && !board.can.manage && board.can.ownBarber != null)
                  _ActionButton(label: l.queueCallToMe, icon: Icons.campaign_outlined, compact: true, run: (repo) => repo.call(e.id)),
                if (!e.inService && e.assignedBarber != null && canChair)
                  _ActionButton(label: l.queueStart, icon: Icons.play_arrow_rounded, compact: true, run: (repo) => repo.start(e.id)),
                if (e.inService && canChair) _ActionButton(label: l.queueFinish, icon: Icons.done_all_rounded, compact: true, run: (repo) => repo.finish(e.id)),
                if (e.isWaiting && board.can.manage && (e.position ?? 1) > 1)
                  SbChip(label: l.queueMove, onTap: () => _move(context, e)),
                if (!e.inService && board.can.manage)
                  _ActionButton(label: l.queueLeft, icon: Icons.person_off_outlined, compact: true, run: (repo) => repo.markLeft(e.id)),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _move(BuildContext context, QueueEntry e) => showSbSheet<void>(
    context: context,
    title: AppLocalizations.of(context).queueMoveTitle(e.customer?.name ?? ''),
    builder: (_) => _MoveForm(entry: e, waiting: board.waiting.length),
  );
}

/// Runs one queue action, shows the server's message on failure, refreshes the board.
class _ActionButton extends ConsumerStatefulWidget {
  const new({required this.label, required this.icon, required this.run, this.enabled = true, this.compact = false, this.nothingMessage});

  final String label;
  final IconData icon;
  final Future<Result<Object?>> Function(StaffQueueRepository repo) run;
  final bool enabled;
  final bool compact;

  /// Shown when the action found nobody to call.
  final String? nothingMessage;

  @override
  ConsumerState<_ActionButton> createState() => _ActionButtonState();
}

class _ActionButtonState extends ConsumerState<_ActionButton> {
  bool _busy = false;

  Future<void> _go() async {
    setState(() => _busy = true);
    final result = await widget.run(ref.read(staffQueueRepositoryProvider));
    if (!mounted) return;
    setState(() => _busy = false);
    switch (result) {
      case Ok(:final value):
        if (value == null && widget.nothingMessage != null) showMessage(context, widget.nothingMessage!);
        ref.invalidate(queueBoardProvider);
      case Err(:final failure):
        showFailure(context, failure);
    }
  }

  @override
  Widget build(BuildContext context) => widget.compact
      ? ActionChip(avatar: _busy ? const SizedBox.square(dimension: SbSpace.md, child: CircularProgressIndicator(strokeWidth: 2)) : Icon(widget.icon, size: 18), label: Text(widget.label), onPressed: widget.enabled && !_busy ? _go : null)
      : SbButton(label: widget.label, icon: widget.icon, variant: SbButtonVariant.secondary, loading: _busy, onPressed: widget.enabled ? _go : null);
}

class _MoveForm extends ConsumerStatefulWidget {
  const new({required this.entry, required this.waiting});

  final QueueEntry entry;
  final int waiting;

  @override
  ConsumerState<_MoveForm> createState() => _MoveFormState();
}

class _MoveFormState extends ConsumerState<_MoveForm> {
  late int _position = ((widget.entry.position ?? 2) - 1).clamp(1, widget.waiting);
  final _reason = TextEditingController();
  bool _saving = false;
  String? _error;

  @override
  void dispose() {
    _reason.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    final l = AppLocalizations.of(context);
    if (_reason.text.trim().length < 3) {
      setState(() => _error = l.queueReasonRequired);
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    final result = await ref.read(staffQueueRepositoryProvider).reorder(widget.entry.id, position: _position, reason: _reason.text.trim());
    if (!mounted) return;
    setState(() => _saving = false);
    switch (result) {
      case Ok():
        ref.invalidate(queueBoardProvider);
        Navigator.pop(context);
      case Err(:final failure):
        setState(() => _error = failureMessage(SbLocalizations.of(context), failure));
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(l.queueNewPlace, style: context.sbText.labelLarge),
        const SizedBox(height: SbSpace.xs),
        Wrap(
          spacing: SbSpace.xs,
          runSpacing: SbSpace.xs,
          children: [
            for (var p = 1; p <= widget.waiting; p++)
              if (p != widget.entry.position) SbChip(label: '\u2066$p\u2069', selected: p == _position, onTap: () => setState(() => _position = p)),
          ],
        ),
        const SizedBox(height: SbSpace.md),
        SbTextField(label: l.queueReason, controller: _reason, helper: l.queueReasonHint, maxLength: 190, error: _error),
        const SizedBox(height: SbSpace.sm),
        SbButton(label: l.queueMove, loading: _saving, onPressed: _save),
      ],
    );
  }
}

class _WalkInForm extends ConsumerStatefulWidget {
  const new({required this.branch});

  final String branch;

  @override
  ConsumerState<_WalkInForm> createState() => _WalkInFormState();
}

class _WalkInFormState extends ConsumerState<_WalkInForm> {
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final Set<String> _services = {};
  String? _barber;
  String _priority = 'normal';
  bool _saving = false;
  String? _key;
  Map<String, String> _errors = const {};

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    final l = AppLocalizations.of(context);
    setState(() => _saving = true);
    _key ??= Idempotency.newKey();
    final result = await ref.read(staffQueueRepositoryProvider).addWalkIn(
      branch: widget.branch,
      name: _name.text.trim(),
      phone: _phone.text.trim(),
      services: _services.toList(),
      barber: _barber,
      priority: _priority,
      idempotencyKey: _key!,
    );
    if (!mounted) return;
    setState(() => _saving = false);
    switch (result) {
      case Ok():
        ref.invalidate(queueBoardProvider);
        Navigator.pop(context);
        showMessage(context, l.queueAdded);
      case Err(:final failure):
        if (failure is ApiFailure) _key = null;
        if (failure is ApiFailure && failure.fieldErrors.isNotEmpty) {
          setState(() => _errors = {for (final f in failure.fieldErrors.entries) f.key: f.value.first});
        } else {
          showFailure(context, failure);
        }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final board = ref.watch(queueBoardProvider).value;
    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        SbTextField(label: l.queueName, controller: _name, error: _errors['name'], textInputAction: TextInputAction.next),
        const SizedBox(height: SbSpace.sm),
        SbTextField(label: l.queuePhone, controller: _phone, error: _errors['phone'], keyboardType: TextInputType.phone, ltr: true),
        const SizedBox(height: SbSpace.md),
        Text(l.queueServices, style: context.sbText.labelLarge),
        const SizedBox(height: SbSpace.xs),
        AsyncView<ServiceMenu>(
          value: ref.watch(queueMenuProvider(widget.branch)),
          onRetry: () => ref.invalidate(queueMenuProvider(widget.branch)),
          loading: const SbSkeleton(height: SbSpace.xxl),
          builder: (context, menu) => Wrap(
            spacing: SbSpace.xs,
            runSpacing: SbSpace.xs,
            children: [
              for (final s in menu.services)
                SbChip(
                  label: context.tr(s.name),
                  selected: _services.contains(s.id),
                  onTap: () => setState(() => _services.contains(s.id) ? _services.remove(s.id) : _services.add(s.id)),
                ),
            ],
          ),
        ),
        const SizedBox(height: SbSpace.md),
        Text(l.queueBarber, style: context.sbText.labelLarge),
        const SizedBox(height: SbSpace.xs),
        Wrap(
          spacing: SbSpace.xs,
          runSpacing: SbSpace.xs,
          children: [
            SbChip(label: l.queueAnyBarber, selected: _barber == null, onTap: () => setState(() => _barber = null)),
            for (final b in board?.barbers ?? const <QueueBarber>[]) SbChip(label: context.tr(b.name), selected: _barber == b.id, onTap: () => setState(() => _barber = b.id)),
          ],
        ),
        const SizedBox(height: SbSpace.md),
        Text(l.queuePriority, style: context.sbText.labelLarge),
        const SizedBox(height: SbSpace.xs),
        Wrap(
          spacing: SbSpace.xs,
          children: [
            for (final (p, label) in [('normal', l.queueNormal), ('vip', l.queueVip), ('appointment', l.queueHasAppointment)])
              SbChip(label: label, selected: _priority == p, onTap: () => setState(() => _priority = p)),
          ],
        ),
        const SizedBox(height: SbSpace.md),
        ListenableBuilder(
          listenable: Listenable.merge([_name, _phone]),
          builder: (context, _) => SbButton(
            label: l.queueAdd,
            loading: _saving,
            onPressed: _name.text.trim().isNotEmpty && _phone.text.trim().isNotEmpty && _services.isNotEmpty ? _save : null,
          ),
        ),
      ],
    );
  }
}
