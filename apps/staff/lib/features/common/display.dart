import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

extension StaffDisplay on BuildContext {
  String get lang => Localizations.localeOf(this).languageCode;

  String tr(LocalizedText? text) => localize(text, lang);
}

/// A booking status as a badge (server statuses only).
SbBadge statusBadge(AppLocalizations l, String status) {
  final (label, tone) = switch (status) {
    'pending' => (l.statusPending, SbTone.warning),
    'confirmed' => (l.statusConfirmed, SbTone.info),
    'arrived' => (l.statusArrived, SbTone.accent),
    'in_service' => (l.statusInService, SbTone.success),
    'completed' => (l.statusCompleted, SbTone.neutral),
    'cancelled' => (l.statusCancelled, SbTone.error),
    'no_show' => (l.statusNoShow, SbTone.error),
    _ => (status, SbTone.neutral),
  };
  return SbBadge(label: label, tone: tone);
}
