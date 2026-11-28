import 'package:dio/dio.dart';
import 'package:sb_api/src/envelope.dart';
import 'package:sb_api/src/models/hair.dart';
import 'package:sb_core/sb_core.dart';

/// The customer's haircut history at a salon, favourite styles, photo consent and
/// "Same as last time" (read from the server; nothing is computed here).
class HairRepository {
  const new(this._api);

  final Dio _api;

  Future<Result<List<HairRecord>>> history(String salon) => Result.guard(() async {
    return envelopeList(await _api.get<dynamic>('/customer/hair-history', queryParameters: {'salon': salon})).map(HairRecord.fromJson).toList();
  });

  Future<Result<HairRecord>> record(String salon, String id) => Result.guard(() async {
    return HairRecord.fromJson(envelopeData(await _api.get<dynamic>('/customer/hair-history/$id', queryParameters: {'salon': salon})));
  });

  Future<Result<List<HairStyle>>> styles(String salon) => Result.guard(() async {
    return envelopeList(await _api.get<dynamic>('/customer/haircut-styles', queryParameters: {'salon': salon})).map(HairStyle.fromJson).toList();
  });

  Future<Result<void>> setFavourite(String salon, String style, {required bool favourite}) => Result.guard(() async {
    final path = '/customer/favourite-styles/$style';
    final query = {'salon': salon};
    if (favourite) {
      await _api.put<dynamic>(path, queryParameters: query);
    } else {
      await _api.delete<dynamic>(path, queryParameters: query);
    }
  });

  Future<Result<PhotoConsent>> consent(String salon) => Result.guard(() async {
    return PhotoConsent.fromJson(envelopeData(await _api.get<dynamic>('/customer/photo-consent', queryParameters: {'salon': salon})));
  });

  Future<Result<PhotoConsent>> setConsent(String salon, {required bool granted}) => Result.guard(() async {
    return PhotoConsent.fromJson(envelopeData(await _api.put<dynamic>('/customer/photo-consent', data: {'salon': salon, 'granted': granted})));
  });

  Future<Result<SameAsLastTime>> sameAsLastTime(String salon) => Result.guard(() async {
    return SameAsLastTime.fromJson(envelopeData(await _api.get<dynamic>('/customer/same-as-last-time', queryParameters: {'salon': salon})));
  });
}
