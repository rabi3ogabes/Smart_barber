import 'package:freezed_annotation/freezed_annotation.dart';
import 'package:sb_api/src/models/booking.dart';
import 'package:sb_api/src/models/converters.dart';
import 'package:sb_api/src/models/localized.dart';

part 'smart.freezed.dart';
part 'smart.g.dart';

/// "Time for your next cut?": my usual gap between visits and when the salon expects me back,
/// worked out by the server from my completed visits.
@freezed
abstract class RebookingInsight with _$RebookingInsight {
  const factory({
    required int typicalIntervalDays,
    required String lastVisitOn,
    required String predictedNextVisitOn,
    @Default(0) int visitsCounted,
    String? snoozedUntil,
    @Default(false) bool hasUpcomingBooking,
    @Default(false) bool due,
  }) = _RebookingInsight;

  factory fromJson(Map<String, Object?> json) => _$RebookingInsightFromJson(json);
}

/// A barber suggested for a booking: a match from 0 to 100 and the reasons that weighed most
/// (in both languages). A suggestion only — never a measurement.
@freezed
abstract class BarberMatch with _$BarberMatch {
  const factory({
    required BookingBarber barber,
    required int score,
    @Default({}) Map<String, List<String>> reasons,
    @UtcDateTimeOrNullConverter() DateTime? nextFree,
  }) = _BarberMatch;

  const new _();

  factory fromJson(Map<String, Object?> json) => _$BarberMatchFromJson(json);

  List<String> reasonsFor(String languageCode) => reasons[languageCode] ?? reasons['en'] ?? const [];
}

@freezed
abstract class QueueService with _$QueueService {
  const factory({required String id, @LocalizedConverter() required LocalizedText name}) = _QueueService;

  factory fromJson(Map<String, Object?> json) => _$QueueServiceFromJson(json);
}

/// One walk-in in the line. `waiting` → `called` → `in_service` → `done`, or `left`.
@freezed
abstract class QueueEntry with _$QueueEntry {
  const factory({
    required String id,
    required String status,
    @Default('normal') String priority,
    int? position,
    @Default(0) int ahead,
    @UtcDateTimeOrNullConverter() DateTime? estimatedStartAt,
    int? estimatedWaitMinutes,
    @Default(0) int durationMinutes,
    @Default([]) List<QueueService> services,
    BookingBarber? preferredBarber,
    BookingBarber? assignedBarber,
    BookingBarber? likelyBarber,
    QueueCustomer? customer,
    String? reorderReason,
    String? booking,
    @UtcDateTimeOrNullConverter() DateTime? calledAt,
  }) = _QueueEntry;

  const new _();

  factory fromJson(Map<String, Object?> json) => _$QueueEntryFromJson(json);

  bool get isWaiting => status == 'waiting';
  bool get isCalled => status == 'called';
  bool get inService => status == 'in_service';
  bool get isOpen => isWaiting || isCalled || inService;
}

/// Who is waiting (staff only).
@freezed
abstract class QueueCustomer with _$QueueCustomer {
  const factory({required String id, required String name, String? phone}) = _QueueCustomer;

  factory fromJson(Map<String, Object?> json) => _$QueueCustomerFromJson(json);
}

/// A branch's line as the customer sees it before joining.
@freezed
abstract class QueueBranch with _$QueueBranch {
  const factory({required String id, @LocalizedConverter() required LocalizedText name, @Default(0) int waiting, int? waitMinutes}) = _QueueBranch;

  factory fromJson(Map<String, Object?> json) => _$QueueBranchFromJson(json);
}

/// My entry (if I'm in a line) and the wait at each branch.
@freezed
abstract class QueueOverview with _$QueueOverview {
  const factory({QueueEntry? entry, @Default([]) List<QueueBranch> branches}) = _QueueOverview;

  factory fromJson(Map<String, Object?> json) => _$QueueOverviewFromJson(json);
}

@freezed
abstract class QueueEstimate with _$QueueEstimate {
  const factory({int? waitMinutes, @Default(0) int waiting}) = _QueueEstimate;

  factory fromJson(Map<String, Object?> json) => _$QueueEstimateFromJson(json);
}

/// A barber on the board: free now, or busy until a time.
@freezed
abstract class QueueBarber with _$QueueBarber {
  const factory({
    required String id,
    @LocalizedConverter() required LocalizedText name,
    @UtcDateTimeOrNullConverter() DateTime? busyUntil,
    @Default(false) bool inService,
  }) = _QueueBarber;

  factory fromJson(Map<String, Object?> json) => _$QueueBarberFromJson(json);
}

@freezed
abstract class QueuePermissions with _$QueuePermissions {
  const factory({@Default(false) bool manage, String? ownBarber}) = _QueuePermissions;

  factory fromJson(Map<String, Object?> json) => _$QueuePermissionsFromJson(json);
}

/// The staff board: the line in serving order, today's barbers, and what I may do.
@freezed
abstract class QueueBoard with _$QueueBoard {
  const factory({
    @Default([]) List<QueueEntry> entries,
    @Default([]) List<QueueBarber> barbers,
    @Default(QueuePermissions()) QueuePermissions can,
  }) = _QueueBoard;

  const new _();

  factory fromJson(Map<String, Object?> json) => _$QueueBoardFromJson(json);

  List<QueueEntry> get waiting => entries.where((e) => e.isWaiting).toList();

  /// May I act for this barber's chair (managers: anyone; barbers: themselves)?
  bool canActFor(String? barberId) => can.manage || (barberId != null && barberId == can.ownBarber);
}
