import 'package:freezed_annotation/freezed_annotation.dart';
import 'package:sb_api/src/models/converters.dart';

part 'notifications.freezed.dart';
part 'notifications.g.dart';

/// One entry in a notification centre. Title and body are already rendered by the server in
/// the recipient's language; [link] is an app deep link (e.g. `smartbarber://bookings/…`).
@freezed
abstract class AppNotification with _$AppNotification {
  const factory({
    required String id,
    required String event,
    required String title,
    required String body,
    String? link,
    @Default(false) bool read,
    @UtcDateTimeOrNullConverter() DateTime? createdAt,
  }) = _AppNotification;

  factory fromJson(Map<String, Object?> json) => _$AppNotificationFromJson(json);
}

@freezed
abstract class NotificationPage with _$NotificationPage {
  const factory({required List<AppNotification> items, String? nextCursor, @Default(0) int unread}) = _NotificationPage;
}

/// My messaging choices at one salon. WhatsApp and SMS only reach me after I opt in here; the
/// ledger of choices lives on the server (ADR-016).
@freezed
abstract class CommunicationConsents with _$CommunicationConsents {
  const factory({
    @Default(false) bool whatsappAvailable,
    @Default(false) bool whatsappUpdates,
    @Default(false) bool whatsappOffers,
    @Default(false) bool smsOffers,
  }) = _CommunicationConsents;

  factory fromJson(Map<String, Object?> json) => _$CommunicationConsentsFromJson(json);
}
