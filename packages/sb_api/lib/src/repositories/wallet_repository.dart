import 'package:dio/dio.dart';
import 'package:sb_api/src/envelope.dart';
import 'package:sb_api/src/models/wallet.dart';
import 'package:sb_core/sb_core.dart';

/// The customer's digital stamp card (ADR-021). The card is created on first use; stamps and
/// rewards only ever change at the salon (POS sale or desk scan).
class WalletRepository {
  const new(this._api);

  final Dio _api;

  Future<Result<CustomerWallet>> show(String salon) => Result.guard(() async {
    return CustomerWallet.fromJson(envelopeData(await _api.get<dynamic>('/customer/wallet', queryParameters: {'salon': salon})));
  });

  /// Idempotent on the server too (one card per program and customer).
  Future<Result<CustomerWallet>> issue(String salon, {required String idempotencyKey}) => Result.guard(() async {
    return CustomerWallet.fromJson(
      envelopeData(await _api.post<dynamic>('/customer/wallet', queryParameters: {'salon': salon}, options: Idempotency.options(idempotencyKey))),
    );
  });
}

/// Staff app → find a customer's card by its QR or desk code, and stamp today's visit.
class StaffWalletRepository {
  const new(this._api);

  final Dio _api;

  Future<Result<WalletCardView>> scan(String code) => Result.guard(() async {
    return WalletCardView.fromJson(envelopeData(await _api.post<dynamic>('/staff/wallet/scan', data: {'code': code})));
  });

  Future<Result<WalletCardView>> stamp(String card, {required String idempotencyKey}) => Result.guard(() async {
    return WalletCardView.fromJson(envelopeData(await _api.post<dynamic>('/staff/wallet/passes/$card/stamp', options: Idempotency.options(idempotencyKey))));
  });
}

/// Nearby alerts: opt-in and geofence entries. The app reports an entry; the server decides.
class NearbyRepository {
  const new(this._api);

  final Dio _api;

  Future<Result<NearbyStatus>> status(String salon) => Result.guard(() async {
    return NearbyStatus.fromJson(envelopeData(await _api.get<dynamic>('/customer/nearby', queryParameters: {'salon': salon})));
  });

  Future<Result<NearbyStatus>> setConsent(String salon, {required bool granted, String? platform}) => Result.guard(() async {
    return NearbyStatus.fromJson(
      envelopeData(await _api.put<dynamic>('/customer/nearby/consent', queryParameters: {'salon': salon}, data: {'granted': granted, 'platform': ?platform})),
    );
  });

  /// [eventId] is unique per OS geofence event, so a retried report is counted once.
  Future<Result<NearbyEntryResult>> reportEntry(String salon, {required String zone, required String eventId, double? lat, double? lng}) => Result.guard(() async {
    return NearbyEntryResult.fromJson(
      envelopeData(
        await _api.post<dynamic>('/customer/nearby/entries', queryParameters: {'salon': salon}, data: {'zone': zone, 'event_id': eventId, 'lat': ?lat, 'lng': ?lng}),
      ),
    );
  });

  Future<Result<void>> opened(String salon, String event) => Result.guard(() async {
    await _api.post<dynamic>('/customer/nearby/events/$event/opened', queryParameters: {'salon': salon});
  });
}
