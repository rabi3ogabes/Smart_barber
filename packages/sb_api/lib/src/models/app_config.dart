import 'package:freezed_annotation/freezed_annotation.dart';

part 'app_config.freezed.dart';
part 'app_config.g.dart';

@freezed
abstract class AppConfig with _$AppConfig {
  const factory({
    required Map<String, String> minVersions,
    required bool maintenance,
    required List<String> locales,
    required String defaultLocale,
    RealtimeConfig? realtime,
  }) = _AppConfig;

  factory fromJson(Map<String, Object?> json) => _$AppConfigFromJson(json);
}

/// Public Reverb settings for live updates (null when the server has no realtime driver).
@freezed
abstract class RealtimeConfig with _$RealtimeConfig {
  const factory({required String key, required String host, required int port, required String scheme}) = _RealtimeConfig;

  factory fromJson(Map<String, Object?> json) => _$RealtimeConfigFromJson(json);
}
