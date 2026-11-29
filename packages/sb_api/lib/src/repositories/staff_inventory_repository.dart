import 'package:dio/dio.dart';
import 'package:sb_api/src/envelope.dart';
import 'package:sb_api/src/models/inventory.dart';
import 'package:sb_core/sb_core.dart';

/// Barcode lookup, "used in a service", and my commissions for the staff app (ADR-018). Stock and
/// commissions are the server's; permissions are checked there.
class StaffInventoryRepository {
  const new(this._api);

  final Dio _api;

  Future<Result<ScannedProduct>> lookup(String code, {String? branch}) => Result.guard(() async {
    return ScannedProduct.fromJson(envelopeData(await _api.get<dynamic>('/staff/products/lookup', queryParameters: {'code': code, 'branch': ?branch})));
  });

  /// [idempotencyKey] is reused when the same tap is retried (rule 6).
  Future<Result<void>> useInService({required String branch, required String product, required int quantity, required String idempotencyKey}) =>
      Result.guard(() async {
        await _api.post<dynamic>('/staff/inventory/service-use', data: {'branch': branch, 'product': product, 'quantity': quantity}, options: Idempotency.options(idempotencyKey));
      });

  Future<Result<MyCommissions>> myCommissions() => Result.guard(() async {
    return MyCommissions.fromJson(envelopeData(await _api.get<dynamic>('/staff/me/commissions')));
  });

  Future<Result<CommissionStatement>> statement(String id) => Result.guard(() async {
    return CommissionStatement.fromJson(envelopeData(await _api.get<dynamic>('/staff/me/commissions/$id')));
  });
}
