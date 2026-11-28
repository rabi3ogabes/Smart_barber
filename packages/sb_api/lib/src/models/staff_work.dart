import 'package:freezed_annotation/freezed_annotation.dart';
import 'package:sb_api/src/models/booking.dart';
import 'package:sb_api/src/models/converters.dart';
import 'package:sb_api/src/models/hair.dart';
import 'package:sb_api/src/models/home.dart';
import 'package:sb_api/src/models/localized.dart';
import 'package:sb_api/src/models/money.dart';

part 'staff_work.freezed.dart';
part 'staff_work.g.dart';

/// A booking as the staff app sees it. `actions` are the transitions this user may make now
/// (confirm, arrive, start, complete, cancel, no_show) — computed by the server.
@freezed
abstract class StaffBooking with _$StaffBooking {
  const factory({
    required String id,
    required String status,
    @UtcDateTimeConverter() required DateTime startsAt,
    @UtcDateTimeConverter() required DateTime endsAt,
    required Money total,
    String? branch,
    BookingBarber? barber,
    StaffBookingCustomer? customer,
    @Default([]) List<BookingItem> items,
    @Default([]) List<String> actions,
    String? customerNotes,
    String? internalNotes,
  }) = _StaffBooking;

  const new _();

  factory fromJson(Map<String, Object?> json) => _$StaffBookingFromJson(json);

  bool can(String action) => actions.contains(action);
}

@freezed
abstract class StaffBookingCustomer with _$StaffBookingCustomer {
  const factory({required String id, required String name, required String phone, @Default(0) int visits, @Default(0) int noShows}) =
      _StaffBookingCustomer;

  factory fromJson(Map<String, Object?> json) => _$StaffBookingCustomerFromJson(json);
}

/// The signed-in barber's own takings today (server-computed).
@freezed
abstract class StaffRevenue with _$StaffRevenue {
  const factory({required String date, required Money sales, required Money tips, @Default(0) int services}) = _StaffRevenue;

  factory fromJson(Map<String, Object?> json) => _$StaffRevenueFromJson(json);
}

/// A customer search hit.
@freezed
abstract class CustomerHit with _$CustomerHit {
  const factory({required String id, required String name, required String phone, @Default(0) int visits, @Default(0) int noShows}) = _CustomerHit;

  factory fromJson(Map<String, Object?> json) => _$CustomerHitFromJson(json);
}

/// The customer card a barber opens before the cut.
@freezed
abstract class CustomerCard with _$CustomerCard {
  const factory({
    required String id,
    required String name,
    required String phone,
    @Default(0) int visits,
    @Default(0) int noShows,
    CardLastVisit? lastVisit,
    HairRecord? lastStyle,
    @Default([]) List<HairStyle> favouriteStyles,
    @LocalizedOrNullConverter() LocalizedText? preferredBarber,
    String? notes,
    @Default([]) List<String> tags,
    Money? balanceOwed,
    @Default(false) bool photoConsent,
  }) = _CustomerCard;

  factory fromJson(Map<String, Object?> json) => _$CustomerCardFromJson(json);
}

@freezed
abstract class CardLastVisit with _$CardLastVisit {
  const factory({
    @UtcDateTimeConverter() required DateTime at,
    required Money total,
    @LocalizedOrNullConverter() LocalizedText? barber,
    @Default([]) @LocalizedListConverter() List<LocalizedText> services,
  }) = _CardLastVisit;

  factory fromJson(Map<String, Object?> json) => _$CardLastVisitFromJson(json);
}

/// The booking's sale at the till (a POS draft) as the barber hands it off.
@freezed
abstract class SaleOrder with _$SaleOrder {
  const factory({
    required String id,
    required String status,
    required SaleTotals totals,
    @Default([]) List<SaleLine> items,
    SaleHandoff? handoff,
  }) = _SaleOrder;

  factory fromJson(Map<String, Object?> json) => _$SaleOrderFromJson(json);
}

@freezed
abstract class SaleLine with _$SaleLine {
  const factory({required int id, required String type, @LocalizedConverter() required LocalizedText name, required Money total, @Default(1) int quantity}) =
      _SaleLine;

  factory fromJson(Map<String, Object?> json) => _$SaleLineFromJson(json);
}

@freezed
abstract class SaleTotals with _$SaleTotals {
  const factory({required Money subtotal, required Money discount, required Money total, required Money due}) = _SaleTotals;

  factory fromJson(Map<String, Object?> json) => _$SaleTotalsFromJson(json);
}

@freezed
abstract class SaleHandoff with _$SaleHandoff {
  const factory({@Default(false) bool canCheckout}) = _SaleHandoff;

  factory fromJson(Map<String, Object?> json) => _$SaleHandoffFromJson(json);
}

/// Working intervals at one branch (UTC instants).
@freezed
abstract class BranchSchedule with _$BranchSchedule {
  const factory({required String branch, @Default([]) List<WorkInterval> intervals}) = _BranchSchedule;

  factory fromJson(Map<String, Object?> json) => _$BranchScheduleFromJson(json);
}

@freezed
abstract class WorkInterval with _$WorkInterval {
  const factory({@UtcDateTimeConverter() required DateTime start, @UtcDateTimeConverter() required DateTime end}) = _WorkInterval;

  factory fromJson(Map<String, Object?> json) => _$WorkIntervalFromJson(json);
}

@freezed
abstract class TimeOffRequest with _$TimeOffRequest {
  const factory({
    required String id,
    @UtcDateTimeConverter() required DateTime startsAt,
    @UtcDateTimeConverter() required DateTime endsAt,
    required String type,
    required String status,
    String? reason,
  }) = _TimeOffRequest;

  factory fromJson(Map<String, Object?> json) => _$TimeOffRequestFromJson(json);
}
