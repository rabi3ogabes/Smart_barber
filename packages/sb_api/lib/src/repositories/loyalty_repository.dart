import 'package:dio/dio.dart';
import 'package:sb_api/src/envelope.dart';
import 'package:sb_api/src/models/loyalty.dart';
import 'package:sb_core/sb_core.dart';

/// The customer's loyalty card and memberships at a salon (read-only; earning and spending happen
/// at the salon's POS).
class LoyaltyRepository {
  const new(this._api);

  final Dio _api;

  Future<Result<LoyaltyCard>> card(String salon) => Result.guard(() async {
    return LoyaltyCard.fromJson(envelopeData(await _api.get<dynamic>('/customer/loyalty', queryParameters: {'salon': salon})));
  });

  Future<Result<MembershipList>> memberships(String salon) => Result.guard(() async {
    return MembershipList.fromJson(envelopeData(await _api.get<dynamic>('/customer/memberships', queryParameters: {'salon': salon})));
  });
}
