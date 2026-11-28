// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'hair.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

_HairStyle _$HairStyleFromJson(Map<String, dynamic> json) => _HairStyle(
  id: json['id'] as String,
  name: const LocalizedConverter().fromJson(json['name']),
  kind: json['kind'] as String,
  category: json['category'] as String,
  favourite: json['favourite'] as bool? ?? false,
);

Map<String, dynamic> _$HairStyleToJson(_HairStyle instance) =>
    <String, dynamic>{
      'id': instance.id,
      'name': const LocalizedConverter().toJson(instance.name),
      'kind': instance.kind,
      'category': instance.category,
      'favourite': instance.favourite,
    };

_HairPhoto _$HairPhotoFromJson(Map<String, dynamic> json) => _HairPhoto(
  id: (json['id'] as num).toInt(),
  angle: json['angle'] as String,
  url: json['url'] as String,
);

Map<String, dynamic> _$HairPhotoToJson(_HairPhoto instance) =>
    <String, dynamic>{
      'id': instance.id,
      'angle': instance.angle,
      'url': instance.url,
    };

_HairRecord _$HairRecordFromJson(Map<String, dynamic> json) => _HairRecord(
  id: json['id'] as String,
  at: const UtcDateTimeConverter().fromJson(json['at'] as String),
  barber: json['barber'] == null
      ? null
      : BookingBarber.fromJson(json['barber'] as Map<String, dynamic>),
  hairStyle: json['hair_style'] == null
      ? null
      : HairStyle.fromJson(json['hair_style'] as Map<String, dynamic>),
  beardStyle: json['beard_style'] == null
      ? null
      : HairStyle.fromJson(json['beard_style'] as Map<String, dynamic>),
  guardNumbers: json['guard_numbers'] == null
      ? const {}
      : const GuardNumbersConverter().fromJson(json['guard_numbers']),
  lengthNotes: json['length_notes'] as String?,
  productsUsed:
      (json['products_used'] as List<dynamic>?)
          ?.map((e) => e as String)
          .toList() ??
      const [],
  notesVisible: json['notes_visible'] as String?,
  notesPrivate: json['notes_private'] as String?,
  photos:
      (json['photos'] as List<dynamic>?)
          ?.map((e) => HairPhoto.fromJson(e as Map<String, dynamic>))
          .toList() ??
      const [],
  photoCount: (json['photo_count'] as num?)?.toInt() ?? 0,
  booking: json['booking'] as String?,
  services: json['services'] == null
      ? const []
      : const LocalizedListConverter().fromJson(json['services']),
  price: json['price'] == null
      ? null
      : Money.fromJson(json['price'] as Map<String, dynamic>),
);

Map<String, dynamic> _$HairRecordToJson(
  _HairRecord instance,
) => <String, dynamic>{
  'id': instance.id,
  'at': const UtcDateTimeConverter().toJson(instance.at),
  'barber': instance.barber?.toJson(),
  'hair_style': instance.hairStyle?.toJson(),
  'beard_style': instance.beardStyle?.toJson(),
  'guard_numbers': const GuardNumbersConverter().toJson(instance.guardNumbers),
  'length_notes': instance.lengthNotes,
  'products_used': instance.productsUsed,
  'notes_visible': instance.notesVisible,
  'notes_private': instance.notesPrivate,
  'photos': instance.photos.map((e) => e.toJson()).toList(),
  'photo_count': instance.photoCount,
  'booking': instance.booking,
  'services': const LocalizedListConverter().toJson(instance.services),
  'price': instance.price?.toJson(),
};

_SuggestedSlot _$SuggestedSlotFromJson(
  Map<String, dynamic> json,
) => _SuggestedSlot(
  startsAt: const UtcDateTimeConverter().fromJson(json['starts_at'] as String),
  date: json['date'] as String,
  time: json['time'] as String,
  barbers:
      (json['barbers'] as List<dynamic>?)?.map((e) => e as String).toList() ??
      const [],
);

Map<String, dynamic> _$SuggestedSlotToJson(_SuggestedSlot instance) =>
    <String, dynamic>{
      'starts_at': const UtcDateTimeConverter().toJson(instance.startsAt),
      'date': instance.date,
      'time': instance.time,
      'barbers': instance.barbers,
    };

_SameAsLastTime _$SameAsLastTimeFromJson(
  Map<String, dynamic> json,
) => _SameAsLastTime(
  booking: json['booking'] as String,
  branch: json['branch'] as String,
  timezone: json['timezone'] as String,
  lastVisitAt: const UtcDateTimeConverter().fromJson(
    json['last_visit_at'] as String,
  ),
  barber: json['barber'] == null
      ? null
      : BookingBarber.fromJson(json['barber'] as Map<String, dynamic>),
  services:
      (json['services'] as List<dynamic>?)?.map((e) => e as String).toList() ??
      const [],
  addons:
      (json['addons'] as List<dynamic>?)?.map((e) => e as String).toList() ??
      const [],
  bundles:
      (json['bundles'] as List<dynamic>?)?.map((e) => e as String).toList() ??
      const [],
  names: json['names'] == null
      ? const []
      : const LocalizedListConverter().fromJson(json['names']),
  sameBarberAvailable: json['same_barber_available'] as bool? ?? false,
  hairStyle: json['hair_style'] == null
      ? null
      : HairStyle.fromJson(json['hair_style'] as Map<String, dynamic>),
  beardStyle: json['beard_style'] == null
      ? null
      : HairStyle.fromJson(json['beard_style'] as Map<String, dynamic>),
  suggestedSlots:
      (json['suggested_slots'] as List<dynamic>?)
          ?.map((e) => SuggestedSlot.fromJson(e as Map<String, dynamic>))
          .toList() ??
      const [],
);

Map<String, dynamic> _$SameAsLastTimeToJson(
  _SameAsLastTime instance,
) => <String, dynamic>{
  'booking': instance.booking,
  'branch': instance.branch,
  'timezone': instance.timezone,
  'last_visit_at': const UtcDateTimeConverter().toJson(instance.lastVisitAt),
  'barber': instance.barber?.toJson(),
  'services': instance.services,
  'addons': instance.addons,
  'bundles': instance.bundles,
  'names': const LocalizedListConverter().toJson(instance.names),
  'same_barber_available': instance.sameBarberAvailable,
  'hair_style': instance.hairStyle?.toJson(),
  'beard_style': instance.beardStyle?.toJson(),
  'suggested_slots': instance.suggestedSlots.map((e) => e.toJson()).toList(),
};

_PhotoConsent _$PhotoConsentFromJson(Map<String, dynamic> json) =>
    _PhotoConsent(
      granted: json['granted'] as bool,
      policyVersion: json['policy_version'] as String,
    );

Map<String, dynamic> _$PhotoConsentToJson(_PhotoConsent instance) =>
    <String, dynamic>{
      'granted': instance.granted,
      'policy_version': instance.policyVersion,
    };
