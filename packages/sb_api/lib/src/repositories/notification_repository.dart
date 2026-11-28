import 'package:dio/dio.dart';
import 'package:sb_api/src/envelope.dart';
import 'package:sb_api/src/models/notifications.dart';
import 'package:sb_core/sb_core.dart';

/// A notification centre: `/customer/…` (with the salon) in the customer app, `/staff/…` in the
/// staff app. What is sent, and to whom, is decided by the server.
class NotificationRepository {
  const new(this._api, this._scope);

  /// For the customer app; every call names the salon.
  factory customer(Dio api) => NotificationRepository(api, 'customer');

  /// For the staff app; the salon comes from the staff token.
  factory staff(Dio api) => NotificationRepository(api, 'staff');

  final Dio _api;
  final String _scope;

  Map<String, Object?> _q(String? salon, [Map<String, Object?> extra = const {}]) => {'salon': ?salon, ...extra};

  Future<Result<NotificationPage>> list({String? salon, String? cursor}) => Result.guard(() async {
    final res = await _api.get<dynamic>('/$_scope/notifications', queryParameters: _q(salon, {'cursor': ?cursor}));
    final meta = (res.data is Map ? (res.data as Map)['meta'] : null) as Map<dynamic, dynamic>?;
    return NotificationPage(
      items: envelopeList(res).map(AppNotification.fromJson).toList(),
      nextCursor: meta?['next_cursor'] as String?,
      unread: (meta?['unread'] as num?)?.toInt() ?? 0,
    );
  });

  Future<Result<int>> unread({String? salon}) => Result.guard(() async {
    final data = envelopeData(await _api.get<dynamic>('/$_scope/notifications/unread', queryParameters: _q(salon)));
    return (data['unread'] as num?)?.toInt() ?? 0;
  });

  Future<Result<AppNotification>> markRead(String id, {String? salon}) => Result.guard(() async {
    return AppNotification.fromJson(envelopeData(await _api.post<dynamic>('/$_scope/notifications/$id/read', queryParameters: _q(salon))));
  });

  Future<Result<void>> markAllRead({String? salon}) => Result.guard(() async {
    await _api.post<dynamic>('/$_scope/notifications/read-all', queryParameters: _q(salon));
  });
}

/// The customer's WhatsApp / SMS opt-ins at a salon.
class ConsentRepository {
  const new(this._api);

  final Dio _api;

  Future<Result<CommunicationConsents>> get(String salon) => Result.guard(() async {
    return CommunicationConsents.fromJson(envelopeData(await _api.get<dynamic>('/customer/communication-consents', queryParameters: {'salon': salon})));
  });

  Future<Result<CommunicationConsents>> save(String salon, CommunicationConsents c) => Result.guard(() async {
    final res = await _api.put<dynamic>(
      '/customer/communication-consents',
      queryParameters: {'salon': salon},
      data: {'whatsapp_updates': c.whatsappUpdates, 'whatsapp_offers': c.whatsappOffers, 'sms_offers': c.smsOffers},
    );
    return CommunicationConsents.fromJson(envelopeData(res));
  });
}
