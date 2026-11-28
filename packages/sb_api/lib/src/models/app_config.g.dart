// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'app_config.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

_AppConfig _$AppConfigFromJson(Map<String, dynamic> json) => _AppConfig(
  minVersions: Map<String, String>.from(json['min_versions'] as Map),
  maintenance: json['maintenance'] as bool,
  locales: (json['locales'] as List<dynamic>).map((e) => e as String).toList(),
  defaultLocale: json['default_locale'] as String,
  realtime: json['realtime'] == null
      ? null
      : RealtimeConfig.fromJson(json['realtime'] as Map<String, dynamic>),
);

Map<String, dynamic> _$AppConfigToJson(_AppConfig instance) =>
    <String, dynamic>{
      'min_versions': instance.minVersions,
      'maintenance': instance.maintenance,
      'locales': instance.locales,
      'default_locale': instance.defaultLocale,
      'realtime': instance.realtime?.toJson(),
    };

_RealtimeConfig _$RealtimeConfigFromJson(Map<String, dynamic> json) =>
    _RealtimeConfig(
      key: json['key'] as String,
      host: json['host'] as String,
      port: (json['port'] as num).toInt(),
      scheme: json['scheme'] as String,
    );

Map<String, dynamic> _$RealtimeConfigToJson(_RealtimeConfig instance) =>
    <String, dynamic>{
      'key': instance.key,
      'host': instance.host,
      'port': instance.port,
      'scheme': instance.scheme,
    };
