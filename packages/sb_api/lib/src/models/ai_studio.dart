import 'package:freezed_annotation/freezed_annotation.dart';
import 'package:sb_api/src/models/booking.dart';
import 'package:sb_api/src/models/converters.dart';
import 'package:sb_api/src/models/hair.dart';
import 'package:sb_api/src/models/localized.dart';

part 'ai_studio.freezed.dart';
part 'ai_studio.g.dart';

/// The customer's own try-on allowance today. The salon's monthly volume is never sent; only
/// whether its quota is used up.
@freezed
abstract class StudioUsage with _$StudioUsage {
  const factory({@Default(0) int dailyLimit, @Default(0) int dailyUsed, @Default(false) bool salonQuotaReached}) = _StudioUsage;

  const new _();

  factory fromJson(Map<String, Object?> json) => _$StudioUsageFromJson(json);

  /// 0 = no daily limit.
  int? get remainingToday => dailyLimit == 0 ? null : (dailyLimit - dailyUsed).clamp(0, dailyLimit);

  bool get canTry => !salonQuotaReached && (remainingToday ?? 1) > 0;
}

/// One uploaded photo. The original is stored once (EXIF removed) and never changed.
@freezed
abstract class StudioSession with _$StudioSession {
  const factory({
    required String id,
    required String status,
    @UtcDateTimeConverter() required DateTime deleteAfter,
    @UtcDateTimeConverter() required DateTime createdAt,
    String? originalUrl,
  }) = _StudioSession;

  factory fromJson(Map<String, Object?> json) => _$StudioSessionFromJson(json);
}

/// "Book this style": the salon service and a barber who lists the matching specialty (each an
/// id and a translated name).
@freezed
abstract class StyleBooking with _$StyleBooking {
  const factory({BookingBarber? service, BookingBarber? barber}) = _StyleBooking;

  factory fromJson(Map<String, Object?> json) => _$StyleBookingFromJson(json);
}

@freezed
abstract class GenerationError with _$GenerationError {
  const factory({required String message, String? code}) = _GenerationError;

  factory fromJson(Map<String, Object?> json) => _$GenerationErrorFromJson(json);
}

/// One try-on. `queued` → `processing` → `succeeded` | `failed`.
@freezed
abstract class Generation with _$Generation {
  const factory({
    required String id,
    required String status,
    @UtcDateTimeConverter() required DateTime createdAt,
    String? session,
    @Default({}) Map<String, Object?> params,
    HairStyle? style,
    String? resultUrl,
    String? originalUrl,
    GenerationError? error,
    @Default(0) int attempts,
    @Default(false) bool saved,
    @Default(StyleBooking()) StyleBooking booking,
  }) = _Generation;

  const new _();

  factory fromJson(Map<String, Object?> json) => _$GenerationFromJson(json);

  bool get isPending => status == 'queued' || status == 'processing';
  bool get succeeded => status == 'succeeded' && resultUrl != null;
  bool get failed => status == 'failed';
}

@freezed
abstract class StudioOverview with _$StudioOverview {
  const factory({
    StudioUsage? usage,
    @Default(30) int retentionDays,
    @Default([]) List<StudioSession> sessions,
    @Default([]) List<Generation> saved,
  }) = _StudioOverview;

  factory fromJson(Map<String, Object?> json) => _$StudioOverviewFromJson(json);
}

/// What can be tried: the salon's styles and the length / fade / colour choices (codes; the app
/// translates them).
@freezed
abstract class StudioOptions with _$StudioOptions {
  const factory({
    @Default([]) List<HairStyle> hair,
    @Default([]) List<HairStyle> beard,
    @Default([]) List<String> lengths,
    @Default([]) List<String> fades,
    @Default([]) List<String> colours,
  }) = _StudioOptions;

  factory fromJson(Map<String, Object?> json) => _$StudioOptionsFromJson(json);
}

/// The choices sent for one try-on (null = leave as is).
class TryOnRequest {
  const new({this.hairstyle, this.beard, this.length, this.fade, this.colour});

  final String? hairstyle;
  final String? beard;
  final String? length;
  final String? fade;
  final String? colour;

  bool get isEmpty => hairstyle == null && beard == null && length == null && fade == null && colour == null;

  Map<String, Object?> toJson() => {
    'hairstyle': ?hairstyle,
    'beard': ?beard,
    'length': ?length,
    'fade': ?fade,
    'colour': ?colour,
  };
}

/// One suggested style with the facts that matched (worded as suggestions, rule 10).
@freezed
abstract class StyleSuggestion with _$StyleSuggestion {
  const factory({
    required HairStyle style,
    @Default(0) int score,
    @Default({}) Map<String, List<String>> reasons,
    @Default(StyleBooking()) StyleBooking booking,
  }) = _StyleSuggestion;

  const new _();

  factory fromJson(Map<String, Object?> json) => _$StyleSuggestionFromJson(json);

  List<String> reasonsFor(String languageCode) => reasons[languageCode] ?? reasons['en'] ?? const [];
}

@freezed
abstract class StyleRecommendation with _$StyleRecommendation {
  const factory({
    @LocalizedConverter() required LocalizedText label,
    StyleSuggestion? top,
    @Default([]) List<StyleSuggestion> alternatives,
  }) = _StyleRecommendation;

  factory fromJson(Map<String, Object?> json) => _$StyleRecommendationFromJson(json);
}

/// "Which style suits me?" answers.
class StyleQuestionnaire {
  const new({required this.maintenance, required this.length, required this.vibe});

  /// low, medium, high
  final String maintenance;

  /// short, medium, long
  final String length;

  /// classic, modern, bold, natural
  final String vibe;

  Map<String, Object?> toJson() => {'maintenance': maintenance, 'length': length, 'vibe': vibe};
}
