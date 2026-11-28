import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/features/booking/booking_providers.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/common/display.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

/// Opens the history capture for a finished cut; true when it was saved.
Future<bool?> showHistoryCapture(BuildContext context, {required StaffBooking booking}) => showSbSheet<bool>(
  context: context,
  title: AppLocalizations.of(context).captureTitle,
  builder: (context) => HistoryCaptureSheet(booking: booking),
);

/// What was done: hair and beard style chips, guard numbers, products, notes (visible to the
/// customer or private to staff) and photos. The camera opens only under the customer's photo
/// consent for this salon — the server checks it again for every upload.
class HistoryCaptureSheet extends ConsumerStatefulWidget {
  const new({required this.booking, super.key});

  final StaffBooking booking;

  @override
  ConsumerState<HistoryCaptureSheet> createState() => _HistoryCaptureSheetState();
}

class _HistoryCaptureSheetState extends ConsumerState<HistoryCaptureSheet> {
  static const _guards = ['sides', 'top', 'back'];
  String? _hair;
  String? _beard;
  final Map<String, num> _guard = {};
  final _products = TextEditingController();
  final _visible = TextEditingController();
  final _private = TextEditingController();
  bool _saving = false;
  bool? _consent;
  HairRecord? _record;
  int _photos = 0;

  @override
  void initState() {
    super.initState();
    final customer = widget.booking.customer;
    if (customer != null) unawaited(_loadConsent(customer.id));
  }

  Future<void> _loadConsent(String customer) async {
    final result = await ref.read(staffWorkRepositoryProvider).customerCard(customer);
    if (!mounted) return;
    setState(() => _consent = switch (result) {
      Ok(:final value) => value.photoConsent,
      Err() => false,
    });
  }

  @override
  void dispose() {
    _products.dispose();
    _visible.dispose();
    _private.dispose();
    super.dispose();
  }

  Map<String, Object?> get _body => {
    'hair_style': _hair,
    'beard_style': _beard,
    'guard_numbers': _guard,
    'products_used': _products.text.split(RegExp('[,،]')).map((s) => s.trim()).where((s) => s.isNotEmpty).toList(),
    'notes_visible': _visible.text.trim().isEmpty ? null : _visible.text.trim(),
    'notes_private': _private.text.trim().isEmpty ? null : _private.text.trim(),
  };

  Future<HairRecord?> _save() async {
    setState(() => _saving = true);
    final result = await ref.read(staffWorkRepositoryProvider).recordHistory(widget.booking.id, _body, idempotencyKey: Idempotency.newKey());
    if (!mounted) return null;
    setState(() => _saving = false);
    switch (result) {
      case Ok(:final value):
        _record = value;
        return value;
      case Err(:final failure):
        showFailure(context, failure);
        return null;
    }
  }

  Future<void> _askConsent() async {
    final l = AppLocalizations.of(context);
    final sb = SbLocalizations.of(context);
    final customer = widget.booking.customer;
    if (customer == null) return;
    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(l.consentTitle),
        content: Text(l.consentBody(customer.name)),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(sb.cancel)),
          TextButton(onPressed: () => Navigator.pop(context, true), child: Text(l.consentAgreed)),
        ],
      ),
    );
    if (!(ok ?? false) || !mounted) return;
    final result = await ref.read(staffWorkRepositoryProvider).recordConsent(customer.id, granted: true);
    if (!mounted) return;
    switch (result) {
      case Ok(:final value):
        setState(() => _consent = value);
      case Err(:final failure):
        showFailure(context, failure);
    }
  }

  Future<void> _takePhoto() async {
    final record = _record ?? await _save();
    if (record == null || !mounted) return;
    final bytes = await ref.read(photoTakerProvider)();
    if (bytes == null || !mounted) return;
    setState(() => _saving = true);
    final angle = const ['front', 'left', 'right', 'back', 'top'][_photos % 5];
    final result = await ref.read(staffWorkRepositoryProvider).addPhoto(record.id, bytes, angle: angle, idempotencyKey: Idempotency.newKey());
    if (!mounted) return;
    setState(() => _saving = false);
    switch (result) {
      case Ok(:final value):
        setState(() => _photos = value.photoCount);
      case Err(:final failure):
        if (failure is ApiFailure && failure.code == ApiErrorCode.photoConsentRequired) setState(() => _consent = false);
        showFailure(context, failure);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final styles = ref.watch(hairStylesProvider);
    Widget chips(String kind, String? selected, ValueChanged<String?> pick) => switch (styles) {
      AsyncData(:final value) => Wrap(
        spacing: SbSpace.xs,
        runSpacing: SbSpace.xs,
        children: [
          for (final s in value.where((s) => s.kind == kind))
            SbChip(label: context.tr(s.name), selected: selected == s.id, onTap: () => pick(selected == s.id ? null : s.id)),
        ],
      ),
      AsyncError() => Text(l.stylesUnavailable, style: context.sbText.bodySmall),
      _ => const SbSkeleton(height: SbSpace.xl),
    };

    return SingleChildScrollView(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(l.hairStyle, style: context.sbText.titleSmall),
          const SizedBox(height: SbSpace.xs),
          chips('hair', _hair, (v) => setState(() => _hair = v)),
          const SizedBox(height: SbSpace.md),
          Text(l.beardStyle, style: context.sbText.titleSmall),
          const SizedBox(height: SbSpace.xs),
          chips('beard', _beard, (v) => setState(() => _beard = v)),
          const SizedBox(height: SbSpace.md),
          Text(l.guardNumbers, style: context.sbText.titleSmall),
          for (final key in _guards)
            Row(
              children: [
                Expanded(child: Text(_guardLabel(l, key))),
                IconButton(
                  tooltip: l.decrease,
                  onPressed: (_guard[key] ?? 0) <= 0 ? null : () => setState(() => _guard[key] = ((_guard[key] ?? 0) - 0.5).clamp(0, 8)),
                  icon: const Icon(Icons.remove_rounded),
                ),
                SizedBox(width: SbSpace.xl, child: Text(_guard.containsKey(key) ? '${_guard[key]}' : '–', textAlign: TextAlign.center, style: context.sbText.titleSmall)),
                IconButton(
                  tooltip: l.increase,
                  onPressed: (_guard[key] ?? 0) >= 8 ? null : () => setState(() => _guard[key] = ((_guard[key] ?? 0) + 0.5).clamp(0, 8)),
                  icon: const Icon(Icons.add_rounded),
                ),
              ],
            ),
          const SizedBox(height: SbSpace.sm),
          SbTextField(label: l.productsUsed, hint: l.productsHint, controller: _products),
          const SizedBox(height: SbSpace.sm),
          SbTextField(label: l.noteForCustomer, helper: l.noteForCustomerHint, controller: _visible),
          const SizedBox(height: SbSpace.sm),
          SbTextField(label: l.privateNote, helper: l.privateNoteHint, controller: _private),
          const SizedBox(height: SbSpace.md),
          if (widget.booking.customer != null)
            switch (_consent) {
              null => const SbSkeleton(height: SbSpace.xxl),
              true => SbButton(
                label: _photos == 0 ? l.takePhoto : l.takeAnotherPhoto(_photos),
                icon: Icons.photo_camera_outlined,
                variant: SbButtonVariant.secondary,
                loading: _saving,
                onPressed: _photos >= 6 ? null : _takePhoto,
              ),
              false => Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(l.noPhotoConsent, style: context.sbText.bodySmall),
                  const SizedBox(height: SbSpace.xs),
                  SbButton(label: l.askPhotoConsent, icon: Icons.privacy_tip_outlined, variant: SbButtonVariant.ghost, onPressed: _askConsent),
                ],
              ),
            },
          const SizedBox(height: SbSpace.md),
          SbButton(
            label: l.saveAndContinue,
            expand: true,
            loading: _saving,
            onPressed: () async {
              final saved = await _save();
              if (saved != null && context.mounted) Navigator.pop(context, true);
            },
          ),
        ],
      ),
    );
  }

  static String _guardLabel(AppLocalizations l, String key) => switch (key) {
    'sides' => l.guardSides,
    'top' => l.guardTop,
    _ => l.guardBack,
  };
}
