// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'ai_studio.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

_StudioUsage _$StudioUsageFromJson(Map<String, dynamic> json) => _StudioUsage(
  dailyLimit: (json['daily_limit'] as num?)?.toInt() ?? 0,
  dailyUsed: (json['daily_used'] as num?)?.toInt() ?? 0,
  salonQuotaReached: json['salon_quota_reached'] as bool? ?? false,
);

Map<String, dynamic> _$StudioUsageToJson(_StudioUsage instance) =>
    <String, dynamic>{
      'daily_limit': instance.dailyLimit,
      'daily_used': instance.dailyUsed,
      'salon_quota_reached': instance.salonQuotaReached,
    };

_StudioSession _$StudioSessionFromJson(Map<String, dynamic> json) =>
    _StudioSession(
      id: json['id'] as String,
      status: json['status'] as String,
      deleteAfter: const UtcDateTimeConverter().fromJson(
        json['delete_after'] as String,
      ),
      createdAt: const UtcDateTimeConverter().fromJson(
        json['created_at'] as String,
      ),
      originalUrl: json['original_url'] as String?,
    );

Map<String, dynamic> _$StudioSessionToJson(_StudioSession instance) =>
    <String, dynamic>{
      'id': instance.id,
      'status': instance.status,
      'delete_after': const UtcDateTimeConverter().toJson(instance.deleteAfter),
      'created_at': const UtcDateTimeConverter().toJson(instance.createdAt),
      'original_url': instance.originalUrl,
    };

_StyleBooking _$StyleBookingFromJson(Map<String, dynamic> json) =>
    _StyleBooking(
      service: json['service'] == null
          ? null
          : BookingBarber.fromJson(json['service'] as Map<String, dynamic>),
      barber: json['barber'] == null
          ? null
          : BookingBarber.fromJson(json['barber'] as Map<String, dynamic>),
    );

Map<String, dynamic> _$StyleBookingToJson(_StyleBooking instance) =>
    <String, dynamic>{
      'service': instance.service?.toJson(),
      'barber': instance.barber?.toJson(),
    };

_GenerationError _$GenerationErrorFromJson(Map<String, dynamic> json) =>
    _GenerationError(
      message: json['message'] as String,
      code: json['code'] as String?,
    );

Map<String, dynamic> _$GenerationErrorToJson(_GenerationError instance) =>
    <String, dynamic>{'message': instance.message, 'code': instance.code};

_Generation _$GenerationFromJson(Map<String, dynamic> json) => _Generation(
  id: json['id'] as String,
  status: json['status'] as String,
  createdAt: const UtcDateTimeConverter().fromJson(
    json['created_at'] as String,
  ),
  session: json['session'] as String?,
  params: json['params'] as Map<String, dynamic>? ?? const {},
  style: json['style'] == null
      ? null
      : HairStyle.fromJson(json['style'] as Map<String, dynamic>),
  resultUrl: json['result_url'] as String?,
  originalUrl: json['original_url'] as String?,
  error: json['error'] == null
      ? null
      : GenerationError.fromJson(json['error'] as Map<String, dynamic>),
  attempts: (json['attempts'] as num?)?.toInt() ?? 0,
  saved: json['saved'] as bool? ?? false,
  booking: json['booking'] == null
      ? const StyleBooking()
      : StyleBooking.fromJson(json['booking'] as Map<String, dynamic>),
);

Map<String, dynamic> _$GenerationToJson(_Generation instance) =>
    <String, dynamic>{
      'id': instance.id,
      'status': instance.status,
      'created_at': const UtcDateTimeConverter().toJson(instance.createdAt),
      'session': instance.session,
      'params': instance.params,
      'style': instance.style?.toJson(),
      'result_url': instance.resultUrl,
      'original_url': instance.originalUrl,
      'error': instance.error?.toJson(),
      'attempts': instance.attempts,
      'saved': instance.saved,
      'booking': instance.booking.toJson(),
    };

_StudioOverview _$StudioOverviewFromJson(Map<String, dynamic> json) =>
    _StudioOverview(
      usage: json['usage'] == null
          ? null
          : StudioUsage.fromJson(json['usage'] as Map<String, dynamic>),
      retentionDays: (json['retention_days'] as num?)?.toInt() ?? 30,
      sessions:
          (json['sessions'] as List<dynamic>?)
              ?.map((e) => StudioSession.fromJson(e as Map<String, dynamic>))
              .toList() ??
          const [],
      saved:
          (json['saved'] as List<dynamic>?)
              ?.map((e) => Generation.fromJson(e as Map<String, dynamic>))
              .toList() ??
          const [],
    );

Map<String, dynamic> _$StudioOverviewToJson(_StudioOverview instance) =>
    <String, dynamic>{
      'usage': instance.usage?.toJson(),
      'retention_days': instance.retentionDays,
      'sessions': instance.sessions.map((e) => e.toJson()).toList(),
      'saved': instance.saved.map((e) => e.toJson()).toList(),
    };

_StudioOptions _$StudioOptionsFromJson(
  Map<String, dynamic> json,
) => _StudioOptions(
  hair:
      (json['hair'] as List<dynamic>?)
          ?.map((e) => HairStyle.fromJson(e as Map<String, dynamic>))
          .toList() ??
      const [],
  beard:
      (json['beard'] as List<dynamic>?)
          ?.map((e) => HairStyle.fromJson(e as Map<String, dynamic>))
          .toList() ??
      const [],
  lengths:
      (json['lengths'] as List<dynamic>?)?.map((e) => e as String).toList() ??
      const [],
  fades:
      (json['fades'] as List<dynamic>?)?.map((e) => e as String).toList() ??
      const [],
  colours:
      (json['colours'] as List<dynamic>?)?.map((e) => e as String).toList() ??
      const [],
);

Map<String, dynamic> _$StudioOptionsToJson(_StudioOptions instance) =>
    <String, dynamic>{
      'hair': instance.hair.map((e) => e.toJson()).toList(),
      'beard': instance.beard.map((e) => e.toJson()).toList(),
      'lengths': instance.lengths,
      'fades': instance.fades,
      'colours': instance.colours,
    };

_StyleSuggestion _$StyleSuggestionFromJson(Map<String, dynamic> json) =>
    _StyleSuggestion(
      style: HairStyle.fromJson(json['style'] as Map<String, dynamic>),
      score: (json['score'] as num?)?.toInt() ?? 0,
      reasons:
          (json['reasons'] as Map<String, dynamic>?)?.map(
            (k, e) => MapEntry(
              k,
              (e as List<dynamic>).map((e) => e as String).toList(),
            ),
          ) ??
          const {},
      booking: json['booking'] == null
          ? const StyleBooking()
          : StyleBooking.fromJson(json['booking'] as Map<String, dynamic>),
    );

Map<String, dynamic> _$StyleSuggestionToJson(_StyleSuggestion instance) =>
    <String, dynamic>{
      'style': instance.style.toJson(),
      'score': instance.score,
      'reasons': instance.reasons,
      'booking': instance.booking.toJson(),
    };

_StyleRecommendation _$StyleRecommendationFromJson(Map<String, dynamic> json) =>
    _StyleRecommendation(
      label: const LocalizedConverter().fromJson(json['label']),
      top: json['top'] == null
          ? null
          : StyleSuggestion.fromJson(json['top'] as Map<String, dynamic>),
      alternatives:
          (json['alternatives'] as List<dynamic>?)
              ?.map((e) => StyleSuggestion.fromJson(e as Map<String, dynamic>))
              .toList() ??
          const [],
    );

Map<String, dynamic> _$StyleRecommendationToJson(
  _StyleRecommendation instance,
) => <String, dynamic>{
  'label': const LocalizedConverter().toJson(instance.label),
  'top': instance.top?.toJson(),
  'alternatives': instance.alternatives.map((e) => e.toJson()).toList(),
};
