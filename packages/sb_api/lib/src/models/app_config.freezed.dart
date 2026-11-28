// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'app_config.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;

/// @nodoc
mixin _$AppConfig {

 Map<String, String> get minVersions; bool get maintenance; List<String> get locales; String get defaultLocale; RealtimeConfig? get realtime;
/// Create a copy of AppConfig
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$AppConfigCopyWith<AppConfig> get copyWith => _$AppConfigCopyWithImpl<AppConfig>(this as AppConfig, _$identity);

  /// Serializes this AppConfig to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as AppConfig;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is AppConfig&&const DeepCollectionEquality().equals(other.minVersions, _this.minVersions)&&(identical(other.maintenance, _this.maintenance) || other.maintenance == _this.maintenance)&&const DeepCollectionEquality().equals(other.locales, _this.locales)&&(identical(other.defaultLocale, _this.defaultLocale) || other.defaultLocale == _this.defaultLocale)&&(identical(other.realtime, _this.realtime) || other.realtime == _this.realtime));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as AppConfig;
  return Object.hash(runtimeType,const DeepCollectionEquality().hash(_this.minVersions),_this.maintenance,const DeepCollectionEquality().hash(_this.locales),_this.defaultLocale,_this.realtime);
}

@override
String toString() {
  final _this = this as AppConfig;
  return 'AppConfig(minVersions: ${_this.minVersions}, maintenance: ${_this.maintenance}, locales: ${_this.locales}, defaultLocale: ${_this.defaultLocale}, realtime: ${_this.realtime})';
}


}

/// @nodoc
abstract mixin class $AppConfigCopyWith<$Res>  {
  factory $AppConfigCopyWith(AppConfig value, $Res Function(AppConfig) _then) = _$AppConfigCopyWithImpl;
@useResult
$Res call({
 Map<String, String> minVersions, bool maintenance, List<String> locales, String defaultLocale, RealtimeConfig? realtime
});


$RealtimeConfigCopyWith<$Res>? get realtime;

}
/// @nodoc
class _$AppConfigCopyWithImpl<$Res>
    implements $AppConfigCopyWith<$Res> {
  _$AppConfigCopyWithImpl(this._self, this._then);

  final AppConfig _self;
  final $Res Function(AppConfig) _then;

/// Create a copy of AppConfig
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? minVersions = null,Object? maintenance = null,Object? locales = null,Object? defaultLocale = null,Object? realtime = freezed,}) {
  return _then(AppConfig(
minVersions: null == minVersions ? _self.minVersions : minVersions // ignore: cast_nullable_to_non_nullable
as Map<String, String>,maintenance: null == maintenance ? _self.maintenance : maintenance // ignore: cast_nullable_to_non_nullable
as bool,locales: null == locales ? _self.locales : locales // ignore: cast_nullable_to_non_nullable
as List<String>,defaultLocale: null == defaultLocale ? _self.defaultLocale : defaultLocale // ignore: cast_nullable_to_non_nullable
as String,realtime: freezed == realtime ? _self.realtime : realtime // ignore: cast_nullable_to_non_nullable
as RealtimeConfig?,
  ));
}
/// Create a copy of AppConfig
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$RealtimeConfigCopyWith<$Res>? get realtime {
    if (_self.realtime == null) {
    return null;
  }

  return $RealtimeConfigCopyWith<$Res>(_self.realtime!, (value) {
    return _then(_self.copyWith(realtime: value));
  });
}
}


/// Adds pattern-matching-related methods to [AppConfig].
extension AppConfigPatterns on AppConfig {
/// A variant of `map` that fallback to returning `orElse`.
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case final Subclass value:
///     return ...;
///   case _:
///     return orElse();
/// }
/// ```

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _AppConfig value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _AppConfig() when $default != null:
return $default(_that);case _:
  return orElse();

}
}
/// A `switch`-like method, using callbacks.
///
/// Callbacks receives the raw object, upcasted.
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case final Subclass value:
///     return ...;
///   case final Subclass2 value:
///     return ...;
/// }
/// ```

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _AppConfig value)  $default,){
final _that = this;
switch (_that) {
case _AppConfig():
return $default(_that);case _:
  throw StateError('Unexpected subclass');

}
}
/// A variant of `map` that fallback to returning `null`.
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case final Subclass value:
///     return ...;
///   case _:
///     return null;
/// }
/// ```

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _AppConfig value)?  $default,){
final _that = this;
switch (_that) {
case _AppConfig() when $default != null:
return $default(_that);case _:
  return null;

}
}
/// A variant of `when` that fallback to an `orElse` callback.
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case Subclass(:final field):
///     return ...;
///   case _:
///     return orElse();
/// }
/// ```

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( Map<String, String> minVersions,  bool maintenance,  List<String> locales,  String defaultLocale,  RealtimeConfig? realtime)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _AppConfig() when $default != null:
return $default(_that.minVersions,_that.maintenance,_that.locales,_that.defaultLocale,_that.realtime);case _:
  return orElse();

}
}
/// A `switch`-like method, using callbacks.
///
/// As opposed to `map`, this offers destructuring.
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case Subclass(:final field):
///     return ...;
///   case Subclass2(:final field2):
///     return ...;
/// }
/// ```

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( Map<String, String> minVersions,  bool maintenance,  List<String> locales,  String defaultLocale,  RealtimeConfig? realtime)  $default,) {final _that = this;
switch (_that) {
case _AppConfig():
return $default(_that.minVersions,_that.maintenance,_that.locales,_that.defaultLocale,_that.realtime);case _:
  throw StateError('Unexpected subclass');

}
}
/// A variant of `when` that fallback to returning `null`
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case Subclass(:final field):
///     return ...;
///   case _:
///     return null;
/// }
/// ```

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( Map<String, String> minVersions,  bool maintenance,  List<String> locales,  String defaultLocale,  RealtimeConfig? realtime)?  $default,) {final _that = this;
switch (_that) {
case _AppConfig() when $default != null:
return $default(_that.minVersions,_that.maintenance,_that.locales,_that.defaultLocale,_that.realtime);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _AppConfig implements AppConfig {
  const _AppConfig({required  Map<String, String> minVersions, required this.maintenance, required  List<String> locales, required this.defaultLocale, this.realtime}): _minVersions = minVersions,_locales = locales;
  factory _AppConfig.fromJson(Map<String, dynamic> json) => _$AppConfigFromJson(json);

 final  Map<String, String> _minVersions;
@override Map<String, String> get minVersions {
  if (_minVersions is EqualUnmodifiableMapView) return _minVersions;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_minVersions);
}

@override final  bool maintenance;
 final  List<String> _locales;
@override List<String> get locales {
  if (_locales is EqualUnmodifiableListView) return _locales;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_locales);
}

@override final  String defaultLocale;
@override final  RealtimeConfig? realtime;

/// Create a copy of AppConfig
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$AppConfigCopyWith<_AppConfig> get copyWith => __$AppConfigCopyWithImpl<_AppConfig>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$AppConfigToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _AppConfig&&const DeepCollectionEquality().equals(other.minVersions, _minVersions)&&(identical(other.maintenance, maintenance) || other.maintenance == maintenance)&&const DeepCollectionEquality().equals(other.locales, _locales)&&(identical(other.defaultLocale, defaultLocale) || other.defaultLocale == defaultLocale)&&(identical(other.realtime, realtime) || other.realtime == realtime));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,const DeepCollectionEquality().hash(_minVersions),maintenance,const DeepCollectionEquality().hash(_locales),defaultLocale,realtime);
}

@override
String toString() {
    return 'AppConfig(minVersions: $minVersions, maintenance: $maintenance, locales: $locales, defaultLocale: $defaultLocale, realtime: $realtime)';
}


}

/// @nodoc
abstract mixin class _$AppConfigCopyWith<$Res> implements $AppConfigCopyWith<$Res> {
  factory _$AppConfigCopyWith(_AppConfig value, $Res Function(_AppConfig) _then) = __$AppConfigCopyWithImpl;
@override @useResult
$Res call({
 Map<String, String> minVersions, bool maintenance, List<String> locales, String defaultLocale, RealtimeConfig? realtime
});


@override $RealtimeConfigCopyWith<$Res>? get realtime;

}
/// @nodoc
class __$AppConfigCopyWithImpl<$Res>
    implements _$AppConfigCopyWith<$Res> {
  __$AppConfigCopyWithImpl(this._self, this._then);

  final _AppConfig _self;
  final $Res Function(_AppConfig) _then;

/// Create a copy of AppConfig
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? minVersions = null,Object? maintenance = null,Object? locales = null,Object? defaultLocale = null,Object? realtime = freezed,}) {
  return _then(_AppConfig(
minVersions: null == minVersions ? _self._minVersions : minVersions // ignore: cast_nullable_to_non_nullable
as Map<String, String>,maintenance: null == maintenance ? _self.maintenance : maintenance // ignore: cast_nullable_to_non_nullable
as bool,locales: null == locales ? _self._locales : locales // ignore: cast_nullable_to_non_nullable
as List<String>,defaultLocale: null == defaultLocale ? _self.defaultLocale : defaultLocale // ignore: cast_nullable_to_non_nullable
as String,realtime: freezed == realtime ? _self.realtime : realtime // ignore: cast_nullable_to_non_nullable
as RealtimeConfig?,
  ));
}

/// Create a copy of AppConfig
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$RealtimeConfigCopyWith<$Res>? get realtime {
    if (_self.realtime == null) {
    return null;
  }

  return $RealtimeConfigCopyWith<$Res>(_self.realtime!, (value) {
    return _then(_self.copyWith(realtime: value));
  });
}
}


/// @nodoc
mixin _$RealtimeConfig {

 String get key; String get host; int get port; String get scheme;
/// Create a copy of RealtimeConfig
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$RealtimeConfigCopyWith<RealtimeConfig> get copyWith => _$RealtimeConfigCopyWithImpl<RealtimeConfig>(this as RealtimeConfig, _$identity);

  /// Serializes this RealtimeConfig to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as RealtimeConfig;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is RealtimeConfig&&(identical(other.key, _this.key) || other.key == _this.key)&&(identical(other.host, _this.host) || other.host == _this.host)&&(identical(other.port, _this.port) || other.port == _this.port)&&(identical(other.scheme, _this.scheme) || other.scheme == _this.scheme));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as RealtimeConfig;
  return Object.hash(runtimeType,_this.key,_this.host,_this.port,_this.scheme);
}

@override
String toString() {
  final _this = this as RealtimeConfig;
  return 'RealtimeConfig(key: ${_this.key}, host: ${_this.host}, port: ${_this.port}, scheme: ${_this.scheme})';
}


}

/// @nodoc
abstract mixin class $RealtimeConfigCopyWith<$Res>  {
  factory $RealtimeConfigCopyWith(RealtimeConfig value, $Res Function(RealtimeConfig) _then) = _$RealtimeConfigCopyWithImpl;
@useResult
$Res call({
 String key, String host, int port, String scheme
});




}
/// @nodoc
class _$RealtimeConfigCopyWithImpl<$Res>
    implements $RealtimeConfigCopyWith<$Res> {
  _$RealtimeConfigCopyWithImpl(this._self, this._then);

  final RealtimeConfig _self;
  final $Res Function(RealtimeConfig) _then;

/// Create a copy of RealtimeConfig
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? key = null,Object? host = null,Object? port = null,Object? scheme = null,}) {
  return _then(RealtimeConfig(
key: null == key ? _self.key : key // ignore: cast_nullable_to_non_nullable
as String,host: null == host ? _self.host : host // ignore: cast_nullable_to_non_nullable
as String,port: null == port ? _self.port : port // ignore: cast_nullable_to_non_nullable
as int,scheme: null == scheme ? _self.scheme : scheme // ignore: cast_nullable_to_non_nullable
as String,
  ));
}

}


/// Adds pattern-matching-related methods to [RealtimeConfig].
extension RealtimeConfigPatterns on RealtimeConfig {
/// A variant of `map` that fallback to returning `orElse`.
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case final Subclass value:
///     return ...;
///   case _:
///     return orElse();
/// }
/// ```

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _RealtimeConfig value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _RealtimeConfig() when $default != null:
return $default(_that);case _:
  return orElse();

}
}
/// A `switch`-like method, using callbacks.
///
/// Callbacks receives the raw object, upcasted.
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case final Subclass value:
///     return ...;
///   case final Subclass2 value:
///     return ...;
/// }
/// ```

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _RealtimeConfig value)  $default,){
final _that = this;
switch (_that) {
case _RealtimeConfig():
return $default(_that);case _:
  throw StateError('Unexpected subclass');

}
}
/// A variant of `map` that fallback to returning `null`.
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case final Subclass value:
///     return ...;
///   case _:
///     return null;
/// }
/// ```

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _RealtimeConfig value)?  $default,){
final _that = this;
switch (_that) {
case _RealtimeConfig() when $default != null:
return $default(_that);case _:
  return null;

}
}
/// A variant of `when` that fallback to an `orElse` callback.
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case Subclass(:final field):
///     return ...;
///   case _:
///     return orElse();
/// }
/// ```

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String key,  String host,  int port,  String scheme)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _RealtimeConfig() when $default != null:
return $default(_that.key,_that.host,_that.port,_that.scheme);case _:
  return orElse();

}
}
/// A `switch`-like method, using callbacks.
///
/// As opposed to `map`, this offers destructuring.
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case Subclass(:final field):
///     return ...;
///   case Subclass2(:final field2):
///     return ...;
/// }
/// ```

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String key,  String host,  int port,  String scheme)  $default,) {final _that = this;
switch (_that) {
case _RealtimeConfig():
return $default(_that.key,_that.host,_that.port,_that.scheme);case _:
  throw StateError('Unexpected subclass');

}
}
/// A variant of `when` that fallback to returning `null`
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case Subclass(:final field):
///     return ...;
///   case _:
///     return null;
/// }
/// ```

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String key,  String host,  int port,  String scheme)?  $default,) {final _that = this;
switch (_that) {
case _RealtimeConfig() when $default != null:
return $default(_that.key,_that.host,_that.port,_that.scheme);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _RealtimeConfig implements RealtimeConfig {
  const _RealtimeConfig({required this.key, required this.host, required this.port, required this.scheme});
  factory _RealtimeConfig.fromJson(Map<String, dynamic> json) => _$RealtimeConfigFromJson(json);

@override final  String key;
@override final  String host;
@override final  int port;
@override final  String scheme;

/// Create a copy of RealtimeConfig
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$RealtimeConfigCopyWith<_RealtimeConfig> get copyWith => __$RealtimeConfigCopyWithImpl<_RealtimeConfig>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$RealtimeConfigToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _RealtimeConfig&&(identical(other.key, key) || other.key == key)&&(identical(other.host, host) || other.host == host)&&(identical(other.port, port) || other.port == port)&&(identical(other.scheme, scheme) || other.scheme == scheme));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,key,host,port,scheme);
}

@override
String toString() {
    return 'RealtimeConfig(key: $key, host: $host, port: $port, scheme: $scheme)';
}


}

/// @nodoc
abstract mixin class _$RealtimeConfigCopyWith<$Res> implements $RealtimeConfigCopyWith<$Res> {
  factory _$RealtimeConfigCopyWith(_RealtimeConfig value, $Res Function(_RealtimeConfig) _then) = __$RealtimeConfigCopyWithImpl;
@override @useResult
$Res call({
 String key, String host, int port, String scheme
});




}
/// @nodoc
class __$RealtimeConfigCopyWithImpl<$Res>
    implements _$RealtimeConfigCopyWith<$Res> {
  __$RealtimeConfigCopyWithImpl(this._self, this._then);

  final _RealtimeConfig _self;
  final $Res Function(_RealtimeConfig) _then;

/// Create a copy of RealtimeConfig
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? key = null,Object? host = null,Object? port = null,Object? scheme = null,}) {
  return _then(_RealtimeConfig(
key: null == key ? _self.key : key // ignore: cast_nullable_to_non_nullable
as String,host: null == host ? _self.host : host // ignore: cast_nullable_to_non_nullable
as String,port: null == port ? _self.port : port // ignore: cast_nullable_to_non_nullable
as int,scheme: null == scheme ? _self.scheme : scheme // ignore: cast_nullable_to_non_nullable
as String,
  ));
}


}

// dart format on
