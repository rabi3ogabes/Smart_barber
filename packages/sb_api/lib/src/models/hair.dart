import 'package:freezed_annotation/freezed_annotation.dart';
import 'package:sb_api/src/models/booking.dart';
import 'package:sb_api/src/models/converters.dart';
import 'package:sb_api/src/models/home.dart';
import 'package:sb_api/src/models/localized.dart';
import 'package:sb_api/src/models/money.dart';

part 'hair.freezed.dart';
part 'hair.g.dart';

/// A hair or beard style (salon or platform default).
@freezed
abstract class HairStyle with _$HairStyle {
  const factory({
    required String id,
    @LocalizedConverter() required LocalizedText name,

    /// `hair` or `beard`.
    required String kind,
    required String category,
    @Default(false) bool favourite,
  }) = _HairStyle;

  factory fromJson(Map<String, Object?> json) => _$HairStyleFromJson(json);
}

/// A short-lived signed URL to a private visit photo.
@freezed
abstract class HairPhoto with _$HairPhoto {
  const factory({required int id, required String angle, required String url}) = _HairPhoto;

  factory fromJson(Map<String, Object?> json) => _$HairPhotoFromJson(json);
}

/// What was done on one visit. `notesPrivate` is only ever sent to staff.
@freezed
abstract class HairRecord with _$HairRecord {
  const factory({
    required String id,
    @UtcDateTimeConverter() required DateTime at,
    BookingBarber? barber,
    HairStyle? hairStyle,
    HairStyle? beardStyle,
    @GuardNumbersConverter() @Default({}) Map<String, num> guardNumbers,
    String? lengthNotes,
    @Default([]) List<String> productsUsed,
    String? notesVisible,
    String? notesPrivate,
    @Default([]) List<HairPhoto> photos,
    @Default(0) int photoCount,
    String? booking,
    @Default([]) @LocalizedListConverter() List<LocalizedText> services,
    Money? price,
  }) = _HairRecord;

  factory fromJson(Map<String, Object?> json) => _$HairRecordFromJson(json);
}

/// `{"sides": 1, "top": 4}`; the server sends `{}` (or an empty list) when none were recorded.
class GuardNumbersConverter implements JsonConverter<Map<String, num>, Object?> {
  const new();

  @override
  Map<String, num> fromJson(Object? json) =>
      json is Map ? json.map((k, v) => MapEntry('$k', v is num ? v : num.tryParse('$v') ?? 0)) : const {};

  @override
  Object? toJson(Map<String, num> object) => object;
}

/// A free start time suggested for "Same as last time".
@freezed
abstract class SuggestedSlot with _$SuggestedSlot {
  const factory({@UtcDateTimeConverter() required DateTime startsAt, required String date, required String time, @Default([]) List<String> barbers}) =
      _SuggestedSlot;

  factory fromJson(Map<String, Object?> json) => _$SuggestedSlotFromJson(json);
}

/// "Same as last time": the last visit as a booking draft, plus suggested slots.
@freezed
abstract class SameAsLastTime with _$SameAsLastTime {
  const factory({
    required String booking,
    required String branch,
    required String timezone,
    @UtcDateTimeConverter() required DateTime lastVisitAt,
    BookingBarber? barber,
    @Default([]) List<String> services,
    @Default([]) List<String> addons,
    @Default([]) List<String> bundles,
    @Default([]) @LocalizedListConverter() List<LocalizedText> names,
    @Default(false) bool sameBarberAvailable,
    HairStyle? hairStyle,
    HairStyle? beardStyle,
    @Default([]) List<SuggestedSlot> suggestedSlots,
  }) = _SameAsLastTime;

  factory fromJson(Map<String, Object?> json) => _$SameAsLastTimeFromJson(json);
}

/// The customer's photo consent for one salon.
@freezed
abstract class PhotoConsent with _$PhotoConsent {
  const factory({required bool granted, required String policyVersion}) = _PhotoConsent;

  factory fromJson(Map<String, Object?> json) => _$PhotoConsentFromJson(json);
}
