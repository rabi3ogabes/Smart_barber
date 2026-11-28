import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/common/display.dart';
import 'package:smartbarber_staff/features/today/today_providers.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

part 'schedule_screen.g.dart';

/// The next two weeks of working times (from the server's schedule: hours, breaks, days off).
@riverpod
Future<List<BranchSchedule>> mySchedule(Ref ref) async {
  final tz = ref.watch(salonTimezoneProvider);
  final now = ref.watch(clockProvider)().toUtc();
  final from = SbZonedTime.today(now, tz);
  final to = SbZonedTime.today(now.add(const Duration(days: 13)), tz);
  return (await ref.watch(staffWorkRepositoryProvider).schedule(from: from, to: to)).orThrow;
}

@riverpod
Future<List<TimeOffRequest>> myTimeOff(Ref ref) async => (await ref.watch(staffWorkRepositoryProvider).timeOff()).orThrow;

class ScheduleScreen extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final tz = ref.watch(salonTimezoneProvider);
    return Scaffold(
      appBar: AppBar(title: Text(l.mySchedule)),
      body: AsyncView<List<BranchSchedule>>(
        value: ref.watch(myScheduleProvider),
        onRetry: () => ref.invalidate(myScheduleProvider),
        isEmpty: (list) => list.every((b) => b.intervals.isEmpty),
        empty: SbEmptyState(icon: Icons.event_busy_outlined, title: l.noShifts, body: l.noShiftsBody),
        builder: (context, branches) {
          final intervals = [for (final b in branches) ...b.intervals]..sort((a, b) => a.start.compareTo(b.start));
          final byDay = <String, List<WorkInterval>>{};
          for (final i in intervals) {
            byDay.putIfAbsent(SbZonedTime.isoDate(SbZonedTime.wallClock(i.start, tz)), () => []).add(i);
          }
          return ListView(
            padding: const EdgeInsetsDirectional.all(SbSpace.md),
            children: [
              for (final MapEntry(key: day, value: list) in byDay.entries)
                ListTile(
                  contentPadding: EdgeInsetsDirectional.zero,
                  title: Text(SbZonedTime.day(list.first.start, tz, context.lang)),
                  subtitle: Text(list.map((i) => '${SbZonedTime.time(i.start, tz, context.lang)}–${SbZonedTime.time(i.end, tz, context.lang)}').join('  ·  ')),
                  key: ValueKey(day),
                ),
            ],
          );
        },
      ),
    );
  }
}

class TimeOffScreen extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final tz = ref.watch(salonTimezoneProvider);
    return Scaffold(
      appBar: AppBar(title: Text(l.timeOff)),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () async {
          final created = await showSbSheet<bool>(context: context, title: l.requestTimeOff, builder: (_) => const _TimeOffForm());
          if (created ?? false) ref.invalidate(myTimeOffProvider);
        },
        icon: const Icon(Icons.add_rounded),
        label: Text(l.requestTimeOff),
      ),
      body: AsyncView<List<TimeOffRequest>>(
        value: ref.watch(myTimeOffProvider),
        onRetry: () => ref.invalidate(myTimeOffProvider),
        isEmpty: (list) => list.isEmpty,
        empty: SbEmptyState(icon: Icons.beach_access_outlined, title: l.noTimeOff, body: l.noTimeOffBody),
        builder: (context, list) => ListView.separated(
          padding: const EdgeInsetsDirectional.only(bottom: SbSpace.xxl * 2),
          itemCount: list.length,
          separatorBuilder: (_, _) => const Divider(height: 1),
          itemBuilder: (context, i) {
            final r = list[i];
            final last = r.endsAt.subtract(const Duration(minutes: 1));
            return ListTile(
              title: Text('${SbZonedTime.day(r.startsAt, tz, context.lang)} – ${SbZonedTime.day(last, tz, context.lang)}'),
              subtitle: Text([_type(l, r.type), if (r.reason != null) r.reason!].join(' · ')),
              trailing: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  _status(l, r.status),
                  if (r.status == 'pending')
                    IconButton(
                      tooltip: l.cancelRequest,
                      icon: const Icon(Icons.close_rounded),
                      onPressed: () async {
                        final result = await ref.read(staffWorkRepositoryProvider).cancelTimeOff(r.id);
                        if (!context.mounted) return;
                        if (result case Err(:final failure)) showFailure(context, failure);
                        ref.invalidate(myTimeOffProvider);
                      },
                    ),
                ],
              ),
            );
          },
        ),
      ),
    );
  }

  static String _type(AppLocalizations l, String t) => switch (t) {
    'annual' => l.timeOffAnnual,
    'sick' => l.timeOffSick,
    'personal' => l.timeOffPersonal,
    _ => l.timeOffOther,
  };

  static SbBadge _status(AppLocalizations l, String s) => switch (s) {
    'approved' => SbBadge(label: l.timeOffApproved, tone: SbTone.success),
    'rejected' => SbBadge(label: l.timeOffRejected, tone: SbTone.error),
    'cancelled' => SbBadge(label: l.timeOffCancelled),
    _ => SbBadge(label: l.timeOffPending, tone: SbTone.warning),
  };
}

class _TimeOffForm extends ConsumerStatefulWidget {
  const new();

  @override
  ConsumerState<_TimeOffForm> createState() => _TimeOffFormState();
}

class _TimeOffFormState extends ConsumerState<_TimeOffForm> {
  DateTime? _from;
  DateTime? _to;
  String _type = 'annual';
  final _reason = TextEditingController();
  bool _saving = false;
  String? _error;

  @override
  void dispose() {
    _reason.dispose();
    super.dispose();
  }

  Future<void> _pick(bool start) async {
    final now = ref.read(clockProvider)();
    final picked = await showDatePicker(
      context: context,
      firstDate: DateTime(now.year, now.month, now.day),
      lastDate: now.add(const Duration(days: 365)),
      initialDate: (start ? _from : _to) ?? _from ?? now,
    );
    if (picked != null) setState(() => start ? _from = picked : _to = picked);
  }

  Future<void> _submit() async {
    final l = AppLocalizations.of(context);
    if (_from == null || _to == null || _to!.isBefore(_from!)) {
      setState(() => _error = l.pickValidDates);
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    final fmt = DateFormat('yyyy-MM-dd');
    final result = await ref
        .read(staffWorkRepositoryProvider)
        .requestTimeOff(startsOn: fmt.format(_from!), endsOn: fmt.format(_to!), type: _type, reason: _reason.text.trim().isEmpty ? null : _reason.text.trim(), idempotencyKey: Idempotency.newKey());
    if (!mounted) return;
    setState(() => _saving = false);
    switch (result) {
      case Ok():
        Navigator.pop(context, true);
      case Err(:final failure):
        showFailure(context, failure);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final fmt = DateFormat.yMMMd(context.lang == 'ar' ? 'ar' : 'en_GB');
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      mainAxisSize: MainAxisSize.min,
      children: [
        Row(
          children: [
            Expanded(child: SbButton(label: _from == null ? l.fromDate : fmt.format(_from!), variant: SbButtonVariant.secondary, onPressed: () => _pick(true))),
            const SizedBox(width: SbSpace.sm),
            Expanded(child: SbButton(label: _to == null ? l.toDate : fmt.format(_to!), variant: SbButtonVariant.secondary, onPressed: () => _pick(false))),
          ],
        ),
        const SizedBox(height: SbSpace.sm),
        Wrap(
          spacing: SbSpace.xs,
          children: [
            for (final t in ['annual', 'sick', 'personal', 'other']) SbChip(label: TimeOffScreen._type(l, t), selected: _type == t, onTap: () => setState(() => _type = t)),
          ],
        ),
        const SizedBox(height: SbSpace.sm),
        SbTextField(label: l.reasonOptional, controller: _reason, maxLength: 500),
        if (_error != null) Text(_error!, style: context.sbText.bodySmall?.copyWith(color: context.sbColors.error)),
        const SizedBox(height: SbSpace.sm),
        SbButton(label: l.sendRequest, loading: _saving, onPressed: _submit),
      ],
    );
  }
}
