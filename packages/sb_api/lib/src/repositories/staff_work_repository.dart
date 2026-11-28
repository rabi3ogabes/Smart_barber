import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:sb_api/src/envelope.dart';
import 'package:sb_api/src/models/hair.dart';
import 'package:sb_api/src/models/loyalty.dart';
import 'package:sb_api/src/models/staff_work.dart';
import 'package:sb_core/sb_core.dart';

/// The staff app's working day: bookings and their transitions, the booking's sale (handoff to the
/// till), customer cards and hair history, consented photos, schedule and time off. Every business
/// rule (who may do what, prices, limits) is the server's; this only calls it.
class StaffWorkRepository {
  const new(this._api);

  final Dio _api;

  Future<Result<List<StaffBooking>>> bookings({required String date, String? branch}) => Result.guard(() async {
    return envelopeList(await _api.get<dynamic>('/staff/bookings', queryParameters: {'date': date, 'branch': ?branch})).map(StaffBooking.fromJson).toList();
  });

  Future<Result<StaffBooking>> booking(String id) => Result.guard(() async {
    return StaffBooking.fromJson(envelopeData(await _api.get<dynamic>('/staff/bookings/$id')));
  });

  /// `arrive`, `start`, `complete`, `confirm` or `no-show`.
  Future<Result<StaffBooking>> transition(String id, String action, {required String idempotencyKey}) => Result.guard(() async {
    return StaffBooking.fromJson(
      envelopeData(await _api.post<dynamic>('/staff/bookings/$id/$action', options: Idempotency.options(idempotencyKey))),
    );
  });

  Future<Result<StaffRevenue>> revenue() => Result.guard(() async => StaffRevenue.fromJson(envelopeData(await _api.get<dynamic>('/staff/me/revenue'))));

  Future<Result<SaleOrder>> openSale(String booking) => Result.guard(() async {
    return SaleOrder.fromJson(envelopeData(await _api.post<dynamic>('/staff/bookings/$booking/sale')));
  });

  /// [type] is `service` or `addon`; the server prices it.
  Future<Result<SaleOrder>> addToSale(String booking, {required String type, required String ref, required String idempotencyKey}) => Result.guard(() async {
    return SaleOrder.fromJson(
      envelopeData(await _api.post<dynamic>('/staff/bookings/$booking/sale/items', data: {'type': type, 'ref': ref}, options: Idempotency.options(idempotencyKey))),
    );
  });

  Future<Result<List<CustomerHit>>> searchCustomers(String q) => Result.guard(() async {
    return envelopeList(await _api.get<dynamic>('/staff/customers', queryParameters: {'q': q})).map(CustomerHit.fromJson).toList();
  });

  Future<Result<CustomerCard>> customerCard(String customer) => Result.guard(() async {
    return CustomerCard.fromJson(envelopeData(await _api.get<dynamic>('/staff/customers/$customer/card')));
  });

  Future<Result<List<HairRecord>>> hairHistory(String customer) => Result.guard(() async {
    return envelopeList(await _api.get<dynamic>('/staff/customers/$customer/hair-history')).map(HairRecord.fromJson).toList();
  });

  Future<Result<List<LoyaltyProgramCard>>> customerLoyalty(String customer) => Result.guard(() async {
    return envelopeList(await _api.get<dynamic>('/staff/customers/$customer/loyalty')).map(LoyaltyProgramCard.fromJson).toList();
  });

  Future<Result<List<HairStyle>>> styles() => Result.guard(() async {
    return envelopeList(await _api.get<dynamic>('/staff/haircut-styles')).map(HairStyle.fromJson).toList();
  });

  Future<Result<HairRecord>> recordHistory(String booking, Map<String, Object?> body, {required String idempotencyKey}) => Result.guard(() async {
    return HairRecord.fromJson(
      envelopeData(await _api.post<dynamic>('/staff/bookings/$booking/hair-history', data: body, options: Idempotency.options(idempotencyKey))),
    );
  });

  Future<Result<HairRecord>> addPhoto(String history, Uint8List bytes, {required String angle, required String idempotencyKey}) => Result.guard(() async {
    final form = FormData.fromMap({'angle': angle, 'photo': MultipartFile.fromBytes(bytes, filename: '$angle.jpg')});
    return HairRecord.fromJson(
      envelopeData(await _api.post<dynamic>('/staff/hair-history/$history/photos', data: form, options: Idempotency.options(idempotencyKey))),
    );
  });

  /// Consent given (or withdrawn) in person, on this device.
  Future<Result<bool>> recordConsent(String customer, {required bool granted}) => Result.guard(() async {
    final data = envelopeData(await _api.post<dynamic>('/staff/customers/$customer/photo-consent', data: {'granted': granted}));
    return data['granted'] == true;
  });

  Future<Result<List<BranchSchedule>>> schedule({required String from, required String to}) => Result.guard(() async {
    return envelopeList(await _api.get<dynamic>('/staff/schedule', queryParameters: {'from': from, 'to': to})).map(BranchSchedule.fromJson).toList();
  });

  Future<Result<List<TimeOffRequest>>> timeOff() => Result.guard(() async {
    return envelopeList(await _api.get<dynamic>('/staff/time-off')).map(TimeOffRequest.fromJson).toList();
  });

  Future<Result<TimeOffRequest>> requestTimeOff({required String startsOn, required String endsOn, required String type, required String idempotencyKey, String? reason}) =>
      Result.guard(() async {
        return TimeOffRequest.fromJson(
          envelopeData(
            await _api.post<dynamic>(
              '/staff/time-off',
              data: {'starts_on': startsOn, 'ends_on': endsOn, 'type': type, 'reason': ?reason},
              options: Idempotency.options(idempotencyKey),
            ),
          ),
        );
      });

  Future<Result<TimeOffRequest>> cancelTimeOff(String id) => Result.guard(() async {
    return TimeOffRequest.fromJson(envelopeData(await _api.post<dynamic>('/staff/time-off/$id/cancel')));
  });
}
