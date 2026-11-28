// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'ai_studio.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;

/// @nodoc
mixin _$StudioUsage {

 int get dailyLimit; int get dailyUsed; bool get salonQuotaReached;
/// Create a copy of StudioUsage
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$StudioUsageCopyWith<StudioUsage> get copyWith => _$StudioUsageCopyWithImpl<StudioUsage>(this as StudioUsage, _$identity);

  /// Serializes this StudioUsage to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as StudioUsage;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is StudioUsage&&(identical(other.dailyLimit, _this.dailyLimit) || other.dailyLimit == _this.dailyLimit)&&(identical(other.dailyUsed, _this.dailyUsed) || other.dailyUsed == _this.dailyUsed)&&(identical(other.salonQuotaReached, _this.salonQuotaReached) || other.salonQuotaReached == _this.salonQuotaReached));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as StudioUsage;
  return Object.hash(runtimeType,_this.dailyLimit,_this.dailyUsed,_this.salonQuotaReached);
}

@override
String toString() {
  final _this = this as StudioUsage;
  return 'StudioUsage(dailyLimit: ${_this.dailyLimit}, dailyUsed: ${_this.dailyUsed}, salonQuotaReached: ${_this.salonQuotaReached})';
}


}

/// @nodoc
abstract mixin class $StudioUsageCopyWith<$Res>  {
  factory $StudioUsageCopyWith(StudioUsage value, $Res Function(StudioUsage) _then) = _$StudioUsageCopyWithImpl;
@useResult
$Res call({
 int dailyLimit, int dailyUsed, bool salonQuotaReached
});




}
/// @nodoc
class _$StudioUsageCopyWithImpl<$Res>
    implements $StudioUsageCopyWith<$Res> {
  _$StudioUsageCopyWithImpl(this._self, this._then);

  final StudioUsage _self;
  final $Res Function(StudioUsage) _then;

/// Create a copy of StudioUsage
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? dailyLimit = null,Object? dailyUsed = null,Object? salonQuotaReached = null,}) {
  return _then(StudioUsage(
dailyLimit: null == dailyLimit ? _self.dailyLimit : dailyLimit // ignore: cast_nullable_to_non_nullable
as int,dailyUsed: null == dailyUsed ? _self.dailyUsed : dailyUsed // ignore: cast_nullable_to_non_nullable
as int,salonQuotaReached: null == salonQuotaReached ? _self.salonQuotaReached : salonQuotaReached // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

}


/// Adds pattern-matching-related methods to [StudioUsage].
extension StudioUsagePatterns on StudioUsage {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _StudioUsage value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _StudioUsage() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _StudioUsage value)  $default,){
final _that = this;
switch (_that) {
case _StudioUsage():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _StudioUsage value)?  $default,){
final _that = this;
switch (_that) {
case _StudioUsage() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( int dailyLimit,  int dailyUsed,  bool salonQuotaReached)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _StudioUsage() when $default != null:
return $default(_that.dailyLimit,_that.dailyUsed,_that.salonQuotaReached);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( int dailyLimit,  int dailyUsed,  bool salonQuotaReached)  $default,) {final _that = this;
switch (_that) {
case _StudioUsage():
return $default(_that.dailyLimit,_that.dailyUsed,_that.salonQuotaReached);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( int dailyLimit,  int dailyUsed,  bool salonQuotaReached)?  $default,) {final _that = this;
switch (_that) {
case _StudioUsage() when $default != null:
return $default(_that.dailyLimit,_that.dailyUsed,_that.salonQuotaReached);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _StudioUsage extends StudioUsage {
  const _StudioUsage({this.dailyLimit = 0, this.dailyUsed = 0, this.salonQuotaReached = false}): super._();
  factory _StudioUsage.fromJson(Map<String, dynamic> json) => _$StudioUsageFromJson(json);

@override@JsonKey() final  int dailyLimit;
@override@JsonKey() final  int dailyUsed;
@override@JsonKey() final  bool salonQuotaReached;

/// Create a copy of StudioUsage
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$StudioUsageCopyWith<_StudioUsage> get copyWith => __$StudioUsageCopyWithImpl<_StudioUsage>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$StudioUsageToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _StudioUsage&&(identical(other.dailyLimit, dailyLimit) || other.dailyLimit == dailyLimit)&&(identical(other.dailyUsed, dailyUsed) || other.dailyUsed == dailyUsed)&&(identical(other.salonQuotaReached, salonQuotaReached) || other.salonQuotaReached == salonQuotaReached));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,dailyLimit,dailyUsed,salonQuotaReached);
}

@override
String toString() {
    return 'StudioUsage(dailyLimit: $dailyLimit, dailyUsed: $dailyUsed, salonQuotaReached: $salonQuotaReached)';
}


}

/// @nodoc
abstract mixin class _$StudioUsageCopyWith<$Res> implements $StudioUsageCopyWith<$Res> {
  factory _$StudioUsageCopyWith(_StudioUsage value, $Res Function(_StudioUsage) _then) = __$StudioUsageCopyWithImpl;
@override @useResult
$Res call({
 int dailyLimit, int dailyUsed, bool salonQuotaReached
});




}
/// @nodoc
class __$StudioUsageCopyWithImpl<$Res>
    implements _$StudioUsageCopyWith<$Res> {
  __$StudioUsageCopyWithImpl(this._self, this._then);

  final _StudioUsage _self;
  final $Res Function(_StudioUsage) _then;

/// Create a copy of StudioUsage
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? dailyLimit = null,Object? dailyUsed = null,Object? salonQuotaReached = null,}) {
  return _then(_StudioUsage(
dailyLimit: null == dailyLimit ? _self.dailyLimit : dailyLimit // ignore: cast_nullable_to_non_nullable
as int,dailyUsed: null == dailyUsed ? _self.dailyUsed : dailyUsed // ignore: cast_nullable_to_non_nullable
as int,salonQuotaReached: null == salonQuotaReached ? _self.salonQuotaReached : salonQuotaReached // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}


}


/// @nodoc
mixin _$StudioSession {

 String get id; String get status;@UtcDateTimeConverter() DateTime get deleteAfter;@UtcDateTimeConverter() DateTime get createdAt; String? get originalUrl;
/// Create a copy of StudioSession
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$StudioSessionCopyWith<StudioSession> get copyWith => _$StudioSessionCopyWithImpl<StudioSession>(this as StudioSession, _$identity);

  /// Serializes this StudioSession to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as StudioSession;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is StudioSession&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.status, _this.status) || other.status == _this.status)&&(identical(other.deleteAfter, _this.deleteAfter) || other.deleteAfter == _this.deleteAfter)&&(identical(other.createdAt, _this.createdAt) || other.createdAt == _this.createdAt)&&(identical(other.originalUrl, _this.originalUrl) || other.originalUrl == _this.originalUrl));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as StudioSession;
  return Object.hash(runtimeType,_this.id,_this.status,_this.deleteAfter,_this.createdAt,_this.originalUrl);
}

@override
String toString() {
  final _this = this as StudioSession;
  return 'StudioSession(id: ${_this.id}, status: ${_this.status}, deleteAfter: ${_this.deleteAfter}, createdAt: ${_this.createdAt}, originalUrl: ${_this.originalUrl})';
}


}

/// @nodoc
abstract mixin class $StudioSessionCopyWith<$Res>  {
  factory $StudioSessionCopyWith(StudioSession value, $Res Function(StudioSession) _then) = _$StudioSessionCopyWithImpl;
@useResult
$Res call({
 String id, String status,@UtcDateTimeConverter() DateTime deleteAfter,@UtcDateTimeConverter() DateTime createdAt, String? originalUrl
});




}
/// @nodoc
class _$StudioSessionCopyWithImpl<$Res>
    implements $StudioSessionCopyWith<$Res> {
  _$StudioSessionCopyWithImpl(this._self, this._then);

  final StudioSession _self;
  final $Res Function(StudioSession) _then;

/// Create a copy of StudioSession
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? status = null,Object? deleteAfter = null,Object? createdAt = null,Object? originalUrl = freezed,}) {
  return _then(StudioSession(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,deleteAfter: null == deleteAfter ? _self.deleteAfter : deleteAfter // ignore: cast_nullable_to_non_nullable
as DateTime,createdAt: null == createdAt ? _self.createdAt : createdAt // ignore: cast_nullable_to_non_nullable
as DateTime,originalUrl: freezed == originalUrl ? _self.originalUrl : originalUrl // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}

}


/// Adds pattern-matching-related methods to [StudioSession].
extension StudioSessionPatterns on StudioSession {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _StudioSession value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _StudioSession() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _StudioSession value)  $default,){
final _that = this;
switch (_that) {
case _StudioSession():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _StudioSession value)?  $default,){
final _that = this;
switch (_that) {
case _StudioSession() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String status, @UtcDateTimeConverter()  DateTime deleteAfter, @UtcDateTimeConverter()  DateTime createdAt,  String? originalUrl)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _StudioSession() when $default != null:
return $default(_that.id,_that.status,_that.deleteAfter,_that.createdAt,_that.originalUrl);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String status, @UtcDateTimeConverter()  DateTime deleteAfter, @UtcDateTimeConverter()  DateTime createdAt,  String? originalUrl)  $default,) {final _that = this;
switch (_that) {
case _StudioSession():
return $default(_that.id,_that.status,_that.deleteAfter,_that.createdAt,_that.originalUrl);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String status, @UtcDateTimeConverter()  DateTime deleteAfter, @UtcDateTimeConverter()  DateTime createdAt,  String? originalUrl)?  $default,) {final _that = this;
switch (_that) {
case _StudioSession() when $default != null:
return $default(_that.id,_that.status,_that.deleteAfter,_that.createdAt,_that.originalUrl);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _StudioSession implements StudioSession {
  const _StudioSession({required this.id, required this.status, @UtcDateTimeConverter() required this.deleteAfter, @UtcDateTimeConverter() required this.createdAt, this.originalUrl});
  factory _StudioSession.fromJson(Map<String, dynamic> json) => _$StudioSessionFromJson(json);

@override final  String id;
@override final  String status;
@override@UtcDateTimeConverter() final  DateTime deleteAfter;
@override@UtcDateTimeConverter() final  DateTime createdAt;
@override final  String? originalUrl;

/// Create a copy of StudioSession
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$StudioSessionCopyWith<_StudioSession> get copyWith => __$StudioSessionCopyWithImpl<_StudioSession>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$StudioSessionToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _StudioSession&&(identical(other.id, id) || other.id == id)&&(identical(other.status, status) || other.status == status)&&(identical(other.deleteAfter, deleteAfter) || other.deleteAfter == deleteAfter)&&(identical(other.createdAt, createdAt) || other.createdAt == createdAt)&&(identical(other.originalUrl, originalUrl) || other.originalUrl == originalUrl));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,status,deleteAfter,createdAt,originalUrl);
}

@override
String toString() {
    return 'StudioSession(id: $id, status: $status, deleteAfter: $deleteAfter, createdAt: $createdAt, originalUrl: $originalUrl)';
}


}

/// @nodoc
abstract mixin class _$StudioSessionCopyWith<$Res> implements $StudioSessionCopyWith<$Res> {
  factory _$StudioSessionCopyWith(_StudioSession value, $Res Function(_StudioSession) _then) = __$StudioSessionCopyWithImpl;
@override @useResult
$Res call({
 String id, String status,@UtcDateTimeConverter() DateTime deleteAfter,@UtcDateTimeConverter() DateTime createdAt, String? originalUrl
});




}
/// @nodoc
class __$StudioSessionCopyWithImpl<$Res>
    implements _$StudioSessionCopyWith<$Res> {
  __$StudioSessionCopyWithImpl(this._self, this._then);

  final _StudioSession _self;
  final $Res Function(_StudioSession) _then;

/// Create a copy of StudioSession
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? status = null,Object? deleteAfter = null,Object? createdAt = null,Object? originalUrl = freezed,}) {
  return _then(_StudioSession(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,deleteAfter: null == deleteAfter ? _self.deleteAfter : deleteAfter // ignore: cast_nullable_to_non_nullable
as DateTime,createdAt: null == createdAt ? _self.createdAt : createdAt // ignore: cast_nullable_to_non_nullable
as DateTime,originalUrl: freezed == originalUrl ? _self.originalUrl : originalUrl // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}


}


/// @nodoc
mixin _$StyleBooking {

 BookingBarber? get service; BookingBarber? get barber;
/// Create a copy of StyleBooking
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$StyleBookingCopyWith<StyleBooking> get copyWith => _$StyleBookingCopyWithImpl<StyleBooking>(this as StyleBooking, _$identity);

  /// Serializes this StyleBooking to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as StyleBooking;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is StyleBooking&&(identical(other.service, _this.service) || other.service == _this.service)&&(identical(other.barber, _this.barber) || other.barber == _this.barber));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as StyleBooking;
  return Object.hash(runtimeType,_this.service,_this.barber);
}

@override
String toString() {
  final _this = this as StyleBooking;
  return 'StyleBooking(service: ${_this.service}, barber: ${_this.barber})';
}


}

/// @nodoc
abstract mixin class $StyleBookingCopyWith<$Res>  {
  factory $StyleBookingCopyWith(StyleBooking value, $Res Function(StyleBooking) _then) = _$StyleBookingCopyWithImpl;
@useResult
$Res call({
 BookingBarber? service, BookingBarber? barber
});


$BookingBarberCopyWith<$Res>? get service;$BookingBarberCopyWith<$Res>? get barber;

}
/// @nodoc
class _$StyleBookingCopyWithImpl<$Res>
    implements $StyleBookingCopyWith<$Res> {
  _$StyleBookingCopyWithImpl(this._self, this._then);

  final StyleBooking _self;
  final $Res Function(StyleBooking) _then;

/// Create a copy of StyleBooking
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? service = freezed,Object? barber = freezed,}) {
  return _then(StyleBooking(
service: freezed == service ? _self.service : service // ignore: cast_nullable_to_non_nullable
as BookingBarber?,barber: freezed == barber ? _self.barber : barber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,
  ));
}
/// Create a copy of StyleBooking
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$BookingBarberCopyWith<$Res>? get service {
    if (_self.service == null) {
    return null;
  }

  return $BookingBarberCopyWith<$Res>(_self.service!, (value) {
    return _then(_self.copyWith(service: value));
  });
}/// Create a copy of StyleBooking
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$BookingBarberCopyWith<$Res>? get barber {
    if (_self.barber == null) {
    return null;
  }

  return $BookingBarberCopyWith<$Res>(_self.barber!, (value) {
    return _then(_self.copyWith(barber: value));
  });
}
}


/// Adds pattern-matching-related methods to [StyleBooking].
extension StyleBookingPatterns on StyleBooking {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _StyleBooking value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _StyleBooking() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _StyleBooking value)  $default,){
final _that = this;
switch (_that) {
case _StyleBooking():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _StyleBooking value)?  $default,){
final _that = this;
switch (_that) {
case _StyleBooking() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( BookingBarber? service,  BookingBarber? barber)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _StyleBooking() when $default != null:
return $default(_that.service,_that.barber);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( BookingBarber? service,  BookingBarber? barber)  $default,) {final _that = this;
switch (_that) {
case _StyleBooking():
return $default(_that.service,_that.barber);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( BookingBarber? service,  BookingBarber? barber)?  $default,) {final _that = this;
switch (_that) {
case _StyleBooking() when $default != null:
return $default(_that.service,_that.barber);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _StyleBooking implements StyleBooking {
  const _StyleBooking({this.service, this.barber});
  factory _StyleBooking.fromJson(Map<String, dynamic> json) => _$StyleBookingFromJson(json);

@override final  BookingBarber? service;
@override final  BookingBarber? barber;

/// Create a copy of StyleBooking
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$StyleBookingCopyWith<_StyleBooking> get copyWith => __$StyleBookingCopyWithImpl<_StyleBooking>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$StyleBookingToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _StyleBooking&&(identical(other.service, service) || other.service == service)&&(identical(other.barber, barber) || other.barber == barber));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,service,barber);
}

@override
String toString() {
    return 'StyleBooking(service: $service, barber: $barber)';
}


}

/// @nodoc
abstract mixin class _$StyleBookingCopyWith<$Res> implements $StyleBookingCopyWith<$Res> {
  factory _$StyleBookingCopyWith(_StyleBooking value, $Res Function(_StyleBooking) _then) = __$StyleBookingCopyWithImpl;
@override @useResult
$Res call({
 BookingBarber? service, BookingBarber? barber
});


@override $BookingBarberCopyWith<$Res>? get service;@override $BookingBarberCopyWith<$Res>? get barber;

}
/// @nodoc
class __$StyleBookingCopyWithImpl<$Res>
    implements _$StyleBookingCopyWith<$Res> {
  __$StyleBookingCopyWithImpl(this._self, this._then);

  final _StyleBooking _self;
  final $Res Function(_StyleBooking) _then;

/// Create a copy of StyleBooking
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? service = freezed,Object? barber = freezed,}) {
  return _then(_StyleBooking(
service: freezed == service ? _self.service : service // ignore: cast_nullable_to_non_nullable
as BookingBarber?,barber: freezed == barber ? _self.barber : barber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,
  ));
}

/// Create a copy of StyleBooking
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$BookingBarberCopyWith<$Res>? get service {
    if (_self.service == null) {
    return null;
  }

  return $BookingBarberCopyWith<$Res>(_self.service!, (value) {
    return _then(_self.copyWith(service: value));
  });
}/// Create a copy of StyleBooking
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$BookingBarberCopyWith<$Res>? get barber {
    if (_self.barber == null) {
    return null;
  }

  return $BookingBarberCopyWith<$Res>(_self.barber!, (value) {
    return _then(_self.copyWith(barber: value));
  });
}
}


/// @nodoc
mixin _$GenerationError {

 String get message; String? get code;
/// Create a copy of GenerationError
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$GenerationErrorCopyWith<GenerationError> get copyWith => _$GenerationErrorCopyWithImpl<GenerationError>(this as GenerationError, _$identity);

  /// Serializes this GenerationError to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as GenerationError;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is GenerationError&&(identical(other.message, _this.message) || other.message == _this.message)&&(identical(other.code, _this.code) || other.code == _this.code));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as GenerationError;
  return Object.hash(runtimeType,_this.message,_this.code);
}

@override
String toString() {
  final _this = this as GenerationError;
  return 'GenerationError(message: ${_this.message}, code: ${_this.code})';
}


}

/// @nodoc
abstract mixin class $GenerationErrorCopyWith<$Res>  {
  factory $GenerationErrorCopyWith(GenerationError value, $Res Function(GenerationError) _then) = _$GenerationErrorCopyWithImpl;
@useResult
$Res call({
 String message, String? code
});




}
/// @nodoc
class _$GenerationErrorCopyWithImpl<$Res>
    implements $GenerationErrorCopyWith<$Res> {
  _$GenerationErrorCopyWithImpl(this._self, this._then);

  final GenerationError _self;
  final $Res Function(GenerationError) _then;

/// Create a copy of GenerationError
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? message = null,Object? code = freezed,}) {
  return _then(GenerationError(
message: null == message ? _self.message : message // ignore: cast_nullable_to_non_nullable
as String,code: freezed == code ? _self.code : code // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}

}


/// Adds pattern-matching-related methods to [GenerationError].
extension GenerationErrorPatterns on GenerationError {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _GenerationError value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _GenerationError() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _GenerationError value)  $default,){
final _that = this;
switch (_that) {
case _GenerationError():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _GenerationError value)?  $default,){
final _that = this;
switch (_that) {
case _GenerationError() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String message,  String? code)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _GenerationError() when $default != null:
return $default(_that.message,_that.code);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String message,  String? code)  $default,) {final _that = this;
switch (_that) {
case _GenerationError():
return $default(_that.message,_that.code);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String message,  String? code)?  $default,) {final _that = this;
switch (_that) {
case _GenerationError() when $default != null:
return $default(_that.message,_that.code);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _GenerationError implements GenerationError {
  const _GenerationError({required this.message, this.code});
  factory _GenerationError.fromJson(Map<String, dynamic> json) => _$GenerationErrorFromJson(json);

@override final  String message;
@override final  String? code;

/// Create a copy of GenerationError
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$GenerationErrorCopyWith<_GenerationError> get copyWith => __$GenerationErrorCopyWithImpl<_GenerationError>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$GenerationErrorToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _GenerationError&&(identical(other.message, message) || other.message == message)&&(identical(other.code, code) || other.code == code));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,message,code);
}

@override
String toString() {
    return 'GenerationError(message: $message, code: $code)';
}


}

/// @nodoc
abstract mixin class _$GenerationErrorCopyWith<$Res> implements $GenerationErrorCopyWith<$Res> {
  factory _$GenerationErrorCopyWith(_GenerationError value, $Res Function(_GenerationError) _then) = __$GenerationErrorCopyWithImpl;
@override @useResult
$Res call({
 String message, String? code
});




}
/// @nodoc
class __$GenerationErrorCopyWithImpl<$Res>
    implements _$GenerationErrorCopyWith<$Res> {
  __$GenerationErrorCopyWithImpl(this._self, this._then);

  final _GenerationError _self;
  final $Res Function(_GenerationError) _then;

/// Create a copy of GenerationError
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? message = null,Object? code = freezed,}) {
  return _then(_GenerationError(
message: null == message ? _self.message : message // ignore: cast_nullable_to_non_nullable
as String,code: freezed == code ? _self.code : code // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}


}


/// @nodoc
mixin _$Generation {

 String get id; String get status;@UtcDateTimeConverter() DateTime get createdAt; String? get session; Map<String, Object?> get params; HairStyle? get style; String? get resultUrl; String? get originalUrl; GenerationError? get error; int get attempts; bool get saved; StyleBooking get booking;
/// Create a copy of Generation
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$GenerationCopyWith<Generation> get copyWith => _$GenerationCopyWithImpl<Generation>(this as Generation, _$identity);

  /// Serializes this Generation to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as Generation;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is Generation&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.status, _this.status) || other.status == _this.status)&&(identical(other.createdAt, _this.createdAt) || other.createdAt == _this.createdAt)&&(identical(other.session, _this.session) || other.session == _this.session)&&const DeepCollectionEquality().equals(other.params, _this.params)&&(identical(other.style, _this.style) || other.style == _this.style)&&(identical(other.resultUrl, _this.resultUrl) || other.resultUrl == _this.resultUrl)&&(identical(other.originalUrl, _this.originalUrl) || other.originalUrl == _this.originalUrl)&&(identical(other.error, _this.error) || other.error == _this.error)&&(identical(other.attempts, _this.attempts) || other.attempts == _this.attempts)&&(identical(other.saved, _this.saved) || other.saved == _this.saved)&&(identical(other.booking, _this.booking) || other.booking == _this.booking));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as Generation;
  return Object.hash(runtimeType,_this.id,_this.status,_this.createdAt,_this.session,const DeepCollectionEquality().hash(_this.params),_this.style,_this.resultUrl,_this.originalUrl,_this.error,_this.attempts,_this.saved,_this.booking);
}

@override
String toString() {
  final _this = this as Generation;
  return 'Generation(id: ${_this.id}, status: ${_this.status}, createdAt: ${_this.createdAt}, session: ${_this.session}, params: ${_this.params}, style: ${_this.style}, resultUrl: ${_this.resultUrl}, originalUrl: ${_this.originalUrl}, error: ${_this.error}, attempts: ${_this.attempts}, saved: ${_this.saved}, booking: ${_this.booking})';
}


}

/// @nodoc
abstract mixin class $GenerationCopyWith<$Res>  {
  factory $GenerationCopyWith(Generation value, $Res Function(Generation) _then) = _$GenerationCopyWithImpl;
@useResult
$Res call({
 String id, String status,@UtcDateTimeConverter() DateTime createdAt, String? session, Map<String, Object?> params, HairStyle? style, String? resultUrl, String? originalUrl, GenerationError? error, int attempts, bool saved, StyleBooking booking
});


$HairStyleCopyWith<$Res>? get style;$GenerationErrorCopyWith<$Res>? get error;$StyleBookingCopyWith<$Res> get booking;

}
/// @nodoc
class _$GenerationCopyWithImpl<$Res>
    implements $GenerationCopyWith<$Res> {
  _$GenerationCopyWithImpl(this._self, this._then);

  final Generation _self;
  final $Res Function(Generation) _then;

/// Create a copy of Generation
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? status = null,Object? createdAt = null,Object? session = freezed,Object? params = null,Object? style = freezed,Object? resultUrl = freezed,Object? originalUrl = freezed,Object? error = freezed,Object? attempts = null,Object? saved = null,Object? booking = null,}) {
  return _then(Generation(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,createdAt: null == createdAt ? _self.createdAt : createdAt // ignore: cast_nullable_to_non_nullable
as DateTime,session: freezed == session ? _self.session : session // ignore: cast_nullable_to_non_nullable
as String?,params: null == params ? _self.params : params // ignore: cast_nullable_to_non_nullable
as Map<String, Object?>,style: freezed == style ? _self.style : style // ignore: cast_nullable_to_non_nullable
as HairStyle?,resultUrl: freezed == resultUrl ? _self.resultUrl : resultUrl // ignore: cast_nullable_to_non_nullable
as String?,originalUrl: freezed == originalUrl ? _self.originalUrl : originalUrl // ignore: cast_nullable_to_non_nullable
as String?,error: freezed == error ? _self.error : error // ignore: cast_nullable_to_non_nullable
as GenerationError?,attempts: null == attempts ? _self.attempts : attempts // ignore: cast_nullable_to_non_nullable
as int,saved: null == saved ? _self.saved : saved // ignore: cast_nullable_to_non_nullable
as bool,booking: null == booking ? _self.booking : booking // ignore: cast_nullable_to_non_nullable
as StyleBooking,
  ));
}
/// Create a copy of Generation
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairStyleCopyWith<$Res>? get style {
    if (_self.style == null) {
    return null;
  }

  return $HairStyleCopyWith<$Res>(_self.style!, (value) {
    return _then(_self.copyWith(style: value));
  });
}/// Create a copy of Generation
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$GenerationErrorCopyWith<$Res>? get error {
    if (_self.error == null) {
    return null;
  }

  return $GenerationErrorCopyWith<$Res>(_self.error!, (value) {
    return _then(_self.copyWith(error: value));
  });
}/// Create a copy of Generation
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$StyleBookingCopyWith<$Res> get booking {
  
  return $StyleBookingCopyWith<$Res>(_self.booking, (value) {
    return _then(_self.copyWith(booking: value));
  });
}
}


/// Adds pattern-matching-related methods to [Generation].
extension GenerationPatterns on Generation {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _Generation value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _Generation() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _Generation value)  $default,){
final _that = this;
switch (_that) {
case _Generation():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _Generation value)?  $default,){
final _that = this;
switch (_that) {
case _Generation() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String status, @UtcDateTimeConverter()  DateTime createdAt,  String? session,  Map<String, Object?> params,  HairStyle? style,  String? resultUrl,  String? originalUrl,  GenerationError? error,  int attempts,  bool saved,  StyleBooking booking)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _Generation() when $default != null:
return $default(_that.id,_that.status,_that.createdAt,_that.session,_that.params,_that.style,_that.resultUrl,_that.originalUrl,_that.error,_that.attempts,_that.saved,_that.booking);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String status, @UtcDateTimeConverter()  DateTime createdAt,  String? session,  Map<String, Object?> params,  HairStyle? style,  String? resultUrl,  String? originalUrl,  GenerationError? error,  int attempts,  bool saved,  StyleBooking booking)  $default,) {final _that = this;
switch (_that) {
case _Generation():
return $default(_that.id,_that.status,_that.createdAt,_that.session,_that.params,_that.style,_that.resultUrl,_that.originalUrl,_that.error,_that.attempts,_that.saved,_that.booking);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String status, @UtcDateTimeConverter()  DateTime createdAt,  String? session,  Map<String, Object?> params,  HairStyle? style,  String? resultUrl,  String? originalUrl,  GenerationError? error,  int attempts,  bool saved,  StyleBooking booking)?  $default,) {final _that = this;
switch (_that) {
case _Generation() when $default != null:
return $default(_that.id,_that.status,_that.createdAt,_that.session,_that.params,_that.style,_that.resultUrl,_that.originalUrl,_that.error,_that.attempts,_that.saved,_that.booking);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _Generation extends Generation {
  const _Generation({required this.id, required this.status, @UtcDateTimeConverter() required this.createdAt, this.session,  Map<String, Object?> params = const {}, this.style, this.resultUrl, this.originalUrl, this.error, this.attempts = 0, this.saved = false, this.booking = const StyleBooking()}): _params = params,super._();
  factory _Generation.fromJson(Map<String, dynamic> json) => _$GenerationFromJson(json);

@override final  String id;
@override final  String status;
@override@UtcDateTimeConverter() final  DateTime createdAt;
@override final  String? session;
 final  Map<String, Object?> _params;
@override@JsonKey() Map<String, Object?> get params {
  if (_params is EqualUnmodifiableMapView) return _params;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_params);
}

@override final  HairStyle? style;
@override final  String? resultUrl;
@override final  String? originalUrl;
@override final  GenerationError? error;
@override@JsonKey() final  int attempts;
@override@JsonKey() final  bool saved;
@override@JsonKey() final  StyleBooking booking;

/// Create a copy of Generation
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$GenerationCopyWith<_Generation> get copyWith => __$GenerationCopyWithImpl<_Generation>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$GenerationToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _Generation&&(identical(other.id, id) || other.id == id)&&(identical(other.status, status) || other.status == status)&&(identical(other.createdAt, createdAt) || other.createdAt == createdAt)&&(identical(other.session, session) || other.session == session)&&const DeepCollectionEquality().equals(other.params, _params)&&(identical(other.style, style) || other.style == style)&&(identical(other.resultUrl, resultUrl) || other.resultUrl == resultUrl)&&(identical(other.originalUrl, originalUrl) || other.originalUrl == originalUrl)&&(identical(other.error, error) || other.error == error)&&(identical(other.attempts, attempts) || other.attempts == attempts)&&(identical(other.saved, saved) || other.saved == saved)&&(identical(other.booking, booking) || other.booking == booking));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,status,createdAt,session,const DeepCollectionEquality().hash(_params),style,resultUrl,originalUrl,error,attempts,saved,booking);
}

@override
String toString() {
    return 'Generation(id: $id, status: $status, createdAt: $createdAt, session: $session, params: $params, style: $style, resultUrl: $resultUrl, originalUrl: $originalUrl, error: $error, attempts: $attempts, saved: $saved, booking: $booking)';
}


}

/// @nodoc
abstract mixin class _$GenerationCopyWith<$Res> implements $GenerationCopyWith<$Res> {
  factory _$GenerationCopyWith(_Generation value, $Res Function(_Generation) _then) = __$GenerationCopyWithImpl;
@override @useResult
$Res call({
 String id, String status,@UtcDateTimeConverter() DateTime createdAt, String? session, Map<String, Object?> params, HairStyle? style, String? resultUrl, String? originalUrl, GenerationError? error, int attempts, bool saved, StyleBooking booking
});


@override $HairStyleCopyWith<$Res>? get style;@override $GenerationErrorCopyWith<$Res>? get error;@override $StyleBookingCopyWith<$Res> get booking;

}
/// @nodoc
class __$GenerationCopyWithImpl<$Res>
    implements _$GenerationCopyWith<$Res> {
  __$GenerationCopyWithImpl(this._self, this._then);

  final _Generation _self;
  final $Res Function(_Generation) _then;

/// Create a copy of Generation
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? status = null,Object? createdAt = null,Object? session = freezed,Object? params = null,Object? style = freezed,Object? resultUrl = freezed,Object? originalUrl = freezed,Object? error = freezed,Object? attempts = null,Object? saved = null,Object? booking = null,}) {
  return _then(_Generation(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,createdAt: null == createdAt ? _self.createdAt : createdAt // ignore: cast_nullable_to_non_nullable
as DateTime,session: freezed == session ? _self.session : session // ignore: cast_nullable_to_non_nullable
as String?,params: null == params ? _self._params : params // ignore: cast_nullable_to_non_nullable
as Map<String, Object?>,style: freezed == style ? _self.style : style // ignore: cast_nullable_to_non_nullable
as HairStyle?,resultUrl: freezed == resultUrl ? _self.resultUrl : resultUrl // ignore: cast_nullable_to_non_nullable
as String?,originalUrl: freezed == originalUrl ? _self.originalUrl : originalUrl // ignore: cast_nullable_to_non_nullable
as String?,error: freezed == error ? _self.error : error // ignore: cast_nullable_to_non_nullable
as GenerationError?,attempts: null == attempts ? _self.attempts : attempts // ignore: cast_nullable_to_non_nullable
as int,saved: null == saved ? _self.saved : saved // ignore: cast_nullable_to_non_nullable
as bool,booking: null == booking ? _self.booking : booking // ignore: cast_nullable_to_non_nullable
as StyleBooking,
  ));
}

/// Create a copy of Generation
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairStyleCopyWith<$Res>? get style {
    if (_self.style == null) {
    return null;
  }

  return $HairStyleCopyWith<$Res>(_self.style!, (value) {
    return _then(_self.copyWith(style: value));
  });
}/// Create a copy of Generation
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$GenerationErrorCopyWith<$Res>? get error {
    if (_self.error == null) {
    return null;
  }

  return $GenerationErrorCopyWith<$Res>(_self.error!, (value) {
    return _then(_self.copyWith(error: value));
  });
}/// Create a copy of Generation
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$StyleBookingCopyWith<$Res> get booking {
  
  return $StyleBookingCopyWith<$Res>(_self.booking, (value) {
    return _then(_self.copyWith(booking: value));
  });
}
}


/// @nodoc
mixin _$StudioOverview {

 StudioUsage? get usage; int get retentionDays; List<StudioSession> get sessions; List<Generation> get saved;
/// Create a copy of StudioOverview
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$StudioOverviewCopyWith<StudioOverview> get copyWith => _$StudioOverviewCopyWithImpl<StudioOverview>(this as StudioOverview, _$identity);

  /// Serializes this StudioOverview to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as StudioOverview;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is StudioOverview&&(identical(other.usage, _this.usage) || other.usage == _this.usage)&&(identical(other.retentionDays, _this.retentionDays) || other.retentionDays == _this.retentionDays)&&const DeepCollectionEquality().equals(other.sessions, _this.sessions)&&const DeepCollectionEquality().equals(other.saved, _this.saved));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as StudioOverview;
  return Object.hash(runtimeType,_this.usage,_this.retentionDays,const DeepCollectionEquality().hash(_this.sessions),const DeepCollectionEquality().hash(_this.saved));
}

@override
String toString() {
  final _this = this as StudioOverview;
  return 'StudioOverview(usage: ${_this.usage}, retentionDays: ${_this.retentionDays}, sessions: ${_this.sessions}, saved: ${_this.saved})';
}


}

/// @nodoc
abstract mixin class $StudioOverviewCopyWith<$Res>  {
  factory $StudioOverviewCopyWith(StudioOverview value, $Res Function(StudioOverview) _then) = _$StudioOverviewCopyWithImpl;
@useResult
$Res call({
 StudioUsage? usage, int retentionDays, List<StudioSession> sessions, List<Generation> saved
});


$StudioUsageCopyWith<$Res>? get usage;

}
/// @nodoc
class _$StudioOverviewCopyWithImpl<$Res>
    implements $StudioOverviewCopyWith<$Res> {
  _$StudioOverviewCopyWithImpl(this._self, this._then);

  final StudioOverview _self;
  final $Res Function(StudioOverview) _then;

/// Create a copy of StudioOverview
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? usage = freezed,Object? retentionDays = null,Object? sessions = null,Object? saved = null,}) {
  return _then(StudioOverview(
usage: freezed == usage ? _self.usage : usage // ignore: cast_nullable_to_non_nullable
as StudioUsage?,retentionDays: null == retentionDays ? _self.retentionDays : retentionDays // ignore: cast_nullable_to_non_nullable
as int,sessions: null == sessions ? _self.sessions : sessions // ignore: cast_nullable_to_non_nullable
as List<StudioSession>,saved: null == saved ? _self.saved : saved // ignore: cast_nullable_to_non_nullable
as List<Generation>,
  ));
}
/// Create a copy of StudioOverview
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$StudioUsageCopyWith<$Res>? get usage {
    if (_self.usage == null) {
    return null;
  }

  return $StudioUsageCopyWith<$Res>(_self.usage!, (value) {
    return _then(_self.copyWith(usage: value));
  });
}
}


/// Adds pattern-matching-related methods to [StudioOverview].
extension StudioOverviewPatterns on StudioOverview {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _StudioOverview value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _StudioOverview() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _StudioOverview value)  $default,){
final _that = this;
switch (_that) {
case _StudioOverview():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _StudioOverview value)?  $default,){
final _that = this;
switch (_that) {
case _StudioOverview() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( StudioUsage? usage,  int retentionDays,  List<StudioSession> sessions,  List<Generation> saved)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _StudioOverview() when $default != null:
return $default(_that.usage,_that.retentionDays,_that.sessions,_that.saved);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( StudioUsage? usage,  int retentionDays,  List<StudioSession> sessions,  List<Generation> saved)  $default,) {final _that = this;
switch (_that) {
case _StudioOverview():
return $default(_that.usage,_that.retentionDays,_that.sessions,_that.saved);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( StudioUsage? usage,  int retentionDays,  List<StudioSession> sessions,  List<Generation> saved)?  $default,) {final _that = this;
switch (_that) {
case _StudioOverview() when $default != null:
return $default(_that.usage,_that.retentionDays,_that.sessions,_that.saved);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _StudioOverview implements StudioOverview {
  const _StudioOverview({this.usage, this.retentionDays = 30,  List<StudioSession> sessions = const [],  List<Generation> saved = const []}): _sessions = sessions,_saved = saved;
  factory _StudioOverview.fromJson(Map<String, dynamic> json) => _$StudioOverviewFromJson(json);

@override final  StudioUsage? usage;
@override@JsonKey() final  int retentionDays;
 final  List<StudioSession> _sessions;
@override@JsonKey() List<StudioSession> get sessions {
  if (_sessions is EqualUnmodifiableListView) return _sessions;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_sessions);
}

 final  List<Generation> _saved;
@override@JsonKey() List<Generation> get saved {
  if (_saved is EqualUnmodifiableListView) return _saved;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_saved);
}


/// Create a copy of StudioOverview
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$StudioOverviewCopyWith<_StudioOverview> get copyWith => __$StudioOverviewCopyWithImpl<_StudioOverview>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$StudioOverviewToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _StudioOverview&&(identical(other.usage, usage) || other.usage == usage)&&(identical(other.retentionDays, retentionDays) || other.retentionDays == retentionDays)&&const DeepCollectionEquality().equals(other.sessions, _sessions)&&const DeepCollectionEquality().equals(other.saved, _saved));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,usage,retentionDays,const DeepCollectionEquality().hash(_sessions),const DeepCollectionEquality().hash(_saved));
}

@override
String toString() {
    return 'StudioOverview(usage: $usage, retentionDays: $retentionDays, sessions: $sessions, saved: $saved)';
}


}

/// @nodoc
abstract mixin class _$StudioOverviewCopyWith<$Res> implements $StudioOverviewCopyWith<$Res> {
  factory _$StudioOverviewCopyWith(_StudioOverview value, $Res Function(_StudioOverview) _then) = __$StudioOverviewCopyWithImpl;
@override @useResult
$Res call({
 StudioUsage? usage, int retentionDays, List<StudioSession> sessions, List<Generation> saved
});


@override $StudioUsageCopyWith<$Res>? get usage;

}
/// @nodoc
class __$StudioOverviewCopyWithImpl<$Res>
    implements _$StudioOverviewCopyWith<$Res> {
  __$StudioOverviewCopyWithImpl(this._self, this._then);

  final _StudioOverview _self;
  final $Res Function(_StudioOverview) _then;

/// Create a copy of StudioOverview
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? usage = freezed,Object? retentionDays = null,Object? sessions = null,Object? saved = null,}) {
  return _then(_StudioOverview(
usage: freezed == usage ? _self.usage : usage // ignore: cast_nullable_to_non_nullable
as StudioUsage?,retentionDays: null == retentionDays ? _self.retentionDays : retentionDays // ignore: cast_nullable_to_non_nullable
as int,sessions: null == sessions ? _self._sessions : sessions // ignore: cast_nullable_to_non_nullable
as List<StudioSession>,saved: null == saved ? _self._saved : saved // ignore: cast_nullable_to_non_nullable
as List<Generation>,
  ));
}

/// Create a copy of StudioOverview
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$StudioUsageCopyWith<$Res>? get usage {
    if (_self.usage == null) {
    return null;
  }

  return $StudioUsageCopyWith<$Res>(_self.usage!, (value) {
    return _then(_self.copyWith(usage: value));
  });
}
}


/// @nodoc
mixin _$StudioOptions {

 List<HairStyle> get hair; List<HairStyle> get beard; List<String> get lengths; List<String> get fades; List<String> get colours;
/// Create a copy of StudioOptions
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$StudioOptionsCopyWith<StudioOptions> get copyWith => _$StudioOptionsCopyWithImpl<StudioOptions>(this as StudioOptions, _$identity);

  /// Serializes this StudioOptions to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as StudioOptions;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is StudioOptions&&const DeepCollectionEquality().equals(other.hair, _this.hair)&&const DeepCollectionEquality().equals(other.beard, _this.beard)&&const DeepCollectionEquality().equals(other.lengths, _this.lengths)&&const DeepCollectionEquality().equals(other.fades, _this.fades)&&const DeepCollectionEquality().equals(other.colours, _this.colours));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as StudioOptions;
  return Object.hash(runtimeType,const DeepCollectionEquality().hash(_this.hair),const DeepCollectionEquality().hash(_this.beard),const DeepCollectionEquality().hash(_this.lengths),const DeepCollectionEquality().hash(_this.fades),const DeepCollectionEquality().hash(_this.colours));
}

@override
String toString() {
  final _this = this as StudioOptions;
  return 'StudioOptions(hair: ${_this.hair}, beard: ${_this.beard}, lengths: ${_this.lengths}, fades: ${_this.fades}, colours: ${_this.colours})';
}


}

/// @nodoc
abstract mixin class $StudioOptionsCopyWith<$Res>  {
  factory $StudioOptionsCopyWith(StudioOptions value, $Res Function(StudioOptions) _then) = _$StudioOptionsCopyWithImpl;
@useResult
$Res call({
 List<HairStyle> hair, List<HairStyle> beard, List<String> lengths, List<String> fades, List<String> colours
});




}
/// @nodoc
class _$StudioOptionsCopyWithImpl<$Res>
    implements $StudioOptionsCopyWith<$Res> {
  _$StudioOptionsCopyWithImpl(this._self, this._then);

  final StudioOptions _self;
  final $Res Function(StudioOptions) _then;

/// Create a copy of StudioOptions
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? hair = null,Object? beard = null,Object? lengths = null,Object? fades = null,Object? colours = null,}) {
  return _then(StudioOptions(
hair: null == hair ? _self.hair : hair // ignore: cast_nullable_to_non_nullable
as List<HairStyle>,beard: null == beard ? _self.beard : beard // ignore: cast_nullable_to_non_nullable
as List<HairStyle>,lengths: null == lengths ? _self.lengths : lengths // ignore: cast_nullable_to_non_nullable
as List<String>,fades: null == fades ? _self.fades : fades // ignore: cast_nullable_to_non_nullable
as List<String>,colours: null == colours ? _self.colours : colours // ignore: cast_nullable_to_non_nullable
as List<String>,
  ));
}

}


/// Adds pattern-matching-related methods to [StudioOptions].
extension StudioOptionsPatterns on StudioOptions {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _StudioOptions value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _StudioOptions() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _StudioOptions value)  $default,){
final _that = this;
switch (_that) {
case _StudioOptions():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _StudioOptions value)?  $default,){
final _that = this;
switch (_that) {
case _StudioOptions() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( List<HairStyle> hair,  List<HairStyle> beard,  List<String> lengths,  List<String> fades,  List<String> colours)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _StudioOptions() when $default != null:
return $default(_that.hair,_that.beard,_that.lengths,_that.fades,_that.colours);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( List<HairStyle> hair,  List<HairStyle> beard,  List<String> lengths,  List<String> fades,  List<String> colours)  $default,) {final _that = this;
switch (_that) {
case _StudioOptions():
return $default(_that.hair,_that.beard,_that.lengths,_that.fades,_that.colours);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( List<HairStyle> hair,  List<HairStyle> beard,  List<String> lengths,  List<String> fades,  List<String> colours)?  $default,) {final _that = this;
switch (_that) {
case _StudioOptions() when $default != null:
return $default(_that.hair,_that.beard,_that.lengths,_that.fades,_that.colours);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _StudioOptions implements StudioOptions {
  const _StudioOptions({ List<HairStyle> hair = const [],  List<HairStyle> beard = const [],  List<String> lengths = const [],  List<String> fades = const [],  List<String> colours = const []}): _hair = hair,_beard = beard,_lengths = lengths,_fades = fades,_colours = colours;
  factory _StudioOptions.fromJson(Map<String, dynamic> json) => _$StudioOptionsFromJson(json);

 final  List<HairStyle> _hair;
@override@JsonKey() List<HairStyle> get hair {
  if (_hair is EqualUnmodifiableListView) return _hair;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_hair);
}

 final  List<HairStyle> _beard;
@override@JsonKey() List<HairStyle> get beard {
  if (_beard is EqualUnmodifiableListView) return _beard;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_beard);
}

 final  List<String> _lengths;
@override@JsonKey() List<String> get lengths {
  if (_lengths is EqualUnmodifiableListView) return _lengths;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_lengths);
}

 final  List<String> _fades;
@override@JsonKey() List<String> get fades {
  if (_fades is EqualUnmodifiableListView) return _fades;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_fades);
}

 final  List<String> _colours;
@override@JsonKey() List<String> get colours {
  if (_colours is EqualUnmodifiableListView) return _colours;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_colours);
}


/// Create a copy of StudioOptions
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$StudioOptionsCopyWith<_StudioOptions> get copyWith => __$StudioOptionsCopyWithImpl<_StudioOptions>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$StudioOptionsToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _StudioOptions&&const DeepCollectionEquality().equals(other.hair, _hair)&&const DeepCollectionEquality().equals(other.beard, _beard)&&const DeepCollectionEquality().equals(other.lengths, _lengths)&&const DeepCollectionEquality().equals(other.fades, _fades)&&const DeepCollectionEquality().equals(other.colours, _colours));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,const DeepCollectionEquality().hash(_hair),const DeepCollectionEquality().hash(_beard),const DeepCollectionEquality().hash(_lengths),const DeepCollectionEquality().hash(_fades),const DeepCollectionEquality().hash(_colours));
}

@override
String toString() {
    return 'StudioOptions(hair: $hair, beard: $beard, lengths: $lengths, fades: $fades, colours: $colours)';
}


}

/// @nodoc
abstract mixin class _$StudioOptionsCopyWith<$Res> implements $StudioOptionsCopyWith<$Res> {
  factory _$StudioOptionsCopyWith(_StudioOptions value, $Res Function(_StudioOptions) _then) = __$StudioOptionsCopyWithImpl;
@override @useResult
$Res call({
 List<HairStyle> hair, List<HairStyle> beard, List<String> lengths, List<String> fades, List<String> colours
});




}
/// @nodoc
class __$StudioOptionsCopyWithImpl<$Res>
    implements _$StudioOptionsCopyWith<$Res> {
  __$StudioOptionsCopyWithImpl(this._self, this._then);

  final _StudioOptions _self;
  final $Res Function(_StudioOptions) _then;

/// Create a copy of StudioOptions
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? hair = null,Object? beard = null,Object? lengths = null,Object? fades = null,Object? colours = null,}) {
  return _then(_StudioOptions(
hair: null == hair ? _self._hair : hair // ignore: cast_nullable_to_non_nullable
as List<HairStyle>,beard: null == beard ? _self._beard : beard // ignore: cast_nullable_to_non_nullable
as List<HairStyle>,lengths: null == lengths ? _self._lengths : lengths // ignore: cast_nullable_to_non_nullable
as List<String>,fades: null == fades ? _self._fades : fades // ignore: cast_nullable_to_non_nullable
as List<String>,colours: null == colours ? _self._colours : colours // ignore: cast_nullable_to_non_nullable
as List<String>,
  ));
}


}


/// @nodoc
mixin _$StyleSuggestion {

 HairStyle get style; int get score; Map<String, List<String>> get reasons; StyleBooking get booking;
/// Create a copy of StyleSuggestion
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$StyleSuggestionCopyWith<StyleSuggestion> get copyWith => _$StyleSuggestionCopyWithImpl<StyleSuggestion>(this as StyleSuggestion, _$identity);

  /// Serializes this StyleSuggestion to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as StyleSuggestion;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is StyleSuggestion&&(identical(other.style, _this.style) || other.style == _this.style)&&(identical(other.score, _this.score) || other.score == _this.score)&&const DeepCollectionEquality().equals(other.reasons, _this.reasons)&&(identical(other.booking, _this.booking) || other.booking == _this.booking));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as StyleSuggestion;
  return Object.hash(runtimeType,_this.style,_this.score,const DeepCollectionEquality().hash(_this.reasons),_this.booking);
}

@override
String toString() {
  final _this = this as StyleSuggestion;
  return 'StyleSuggestion(style: ${_this.style}, score: ${_this.score}, reasons: ${_this.reasons}, booking: ${_this.booking})';
}


}

/// @nodoc
abstract mixin class $StyleSuggestionCopyWith<$Res>  {
  factory $StyleSuggestionCopyWith(StyleSuggestion value, $Res Function(StyleSuggestion) _then) = _$StyleSuggestionCopyWithImpl;
@useResult
$Res call({
 HairStyle style, int score, Map<String, List<String>> reasons, StyleBooking booking
});


$HairStyleCopyWith<$Res> get style;$StyleBookingCopyWith<$Res> get booking;

}
/// @nodoc
class _$StyleSuggestionCopyWithImpl<$Res>
    implements $StyleSuggestionCopyWith<$Res> {
  _$StyleSuggestionCopyWithImpl(this._self, this._then);

  final StyleSuggestion _self;
  final $Res Function(StyleSuggestion) _then;

/// Create a copy of StyleSuggestion
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? style = null,Object? score = null,Object? reasons = null,Object? booking = null,}) {
  return _then(StyleSuggestion(
style: null == style ? _self.style : style // ignore: cast_nullable_to_non_nullable
as HairStyle,score: null == score ? _self.score : score // ignore: cast_nullable_to_non_nullable
as int,reasons: null == reasons ? _self.reasons : reasons // ignore: cast_nullable_to_non_nullable
as Map<String, List<String>>,booking: null == booking ? _self.booking : booking // ignore: cast_nullable_to_non_nullable
as StyleBooking,
  ));
}
/// Create a copy of StyleSuggestion
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairStyleCopyWith<$Res> get style {
  
  return $HairStyleCopyWith<$Res>(_self.style, (value) {
    return _then(_self.copyWith(style: value));
  });
}/// Create a copy of StyleSuggestion
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$StyleBookingCopyWith<$Res> get booking {
  
  return $StyleBookingCopyWith<$Res>(_self.booking, (value) {
    return _then(_self.copyWith(booking: value));
  });
}
}


/// Adds pattern-matching-related methods to [StyleSuggestion].
extension StyleSuggestionPatterns on StyleSuggestion {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _StyleSuggestion value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _StyleSuggestion() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _StyleSuggestion value)  $default,){
final _that = this;
switch (_that) {
case _StyleSuggestion():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _StyleSuggestion value)?  $default,){
final _that = this;
switch (_that) {
case _StyleSuggestion() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( HairStyle style,  int score,  Map<String, List<String>> reasons,  StyleBooking booking)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _StyleSuggestion() when $default != null:
return $default(_that.style,_that.score,_that.reasons,_that.booking);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( HairStyle style,  int score,  Map<String, List<String>> reasons,  StyleBooking booking)  $default,) {final _that = this;
switch (_that) {
case _StyleSuggestion():
return $default(_that.style,_that.score,_that.reasons,_that.booking);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( HairStyle style,  int score,  Map<String, List<String>> reasons,  StyleBooking booking)?  $default,) {final _that = this;
switch (_that) {
case _StyleSuggestion() when $default != null:
return $default(_that.style,_that.score,_that.reasons,_that.booking);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _StyleSuggestion extends StyleSuggestion {
  const _StyleSuggestion({required this.style, this.score = 0,  Map<String, List<String>> reasons = const {}, this.booking = const StyleBooking()}): _reasons = reasons,super._();
  factory _StyleSuggestion.fromJson(Map<String, dynamic> json) => _$StyleSuggestionFromJson(json);

@override final  HairStyle style;
@override@JsonKey() final  int score;
 final  Map<String, List<String>> _reasons;
@override@JsonKey() Map<String, List<String>> get reasons {
  if (_reasons is EqualUnmodifiableMapView) return _reasons;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_reasons);
}

@override@JsonKey() final  StyleBooking booking;

/// Create a copy of StyleSuggestion
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$StyleSuggestionCopyWith<_StyleSuggestion> get copyWith => __$StyleSuggestionCopyWithImpl<_StyleSuggestion>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$StyleSuggestionToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _StyleSuggestion&&(identical(other.style, style) || other.style == style)&&(identical(other.score, score) || other.score == score)&&const DeepCollectionEquality().equals(other.reasons, _reasons)&&(identical(other.booking, booking) || other.booking == booking));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,style,score,const DeepCollectionEquality().hash(_reasons),booking);
}

@override
String toString() {
    return 'StyleSuggestion(style: $style, score: $score, reasons: $reasons, booking: $booking)';
}


}

/// @nodoc
abstract mixin class _$StyleSuggestionCopyWith<$Res> implements $StyleSuggestionCopyWith<$Res> {
  factory _$StyleSuggestionCopyWith(_StyleSuggestion value, $Res Function(_StyleSuggestion) _then) = __$StyleSuggestionCopyWithImpl;
@override @useResult
$Res call({
 HairStyle style, int score, Map<String, List<String>> reasons, StyleBooking booking
});


@override $HairStyleCopyWith<$Res> get style;@override $StyleBookingCopyWith<$Res> get booking;

}
/// @nodoc
class __$StyleSuggestionCopyWithImpl<$Res>
    implements _$StyleSuggestionCopyWith<$Res> {
  __$StyleSuggestionCopyWithImpl(this._self, this._then);

  final _StyleSuggestion _self;
  final $Res Function(_StyleSuggestion) _then;

/// Create a copy of StyleSuggestion
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? style = null,Object? score = null,Object? reasons = null,Object? booking = null,}) {
  return _then(_StyleSuggestion(
style: null == style ? _self.style : style // ignore: cast_nullable_to_non_nullable
as HairStyle,score: null == score ? _self.score : score // ignore: cast_nullable_to_non_nullable
as int,reasons: null == reasons ? _self._reasons : reasons // ignore: cast_nullable_to_non_nullable
as Map<String, List<String>>,booking: null == booking ? _self.booking : booking // ignore: cast_nullable_to_non_nullable
as StyleBooking,
  ));
}

/// Create a copy of StyleSuggestion
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairStyleCopyWith<$Res> get style {
  
  return $HairStyleCopyWith<$Res>(_self.style, (value) {
    return _then(_self.copyWith(style: value));
  });
}/// Create a copy of StyleSuggestion
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$StyleBookingCopyWith<$Res> get booking {
  
  return $StyleBookingCopyWith<$Res>(_self.booking, (value) {
    return _then(_self.copyWith(booking: value));
  });
}
}


/// @nodoc
mixin _$StyleRecommendation {

@LocalizedConverter() LocalizedText get label; StyleSuggestion? get top; List<StyleSuggestion> get alternatives;
/// Create a copy of StyleRecommendation
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$StyleRecommendationCopyWith<StyleRecommendation> get copyWith => _$StyleRecommendationCopyWithImpl<StyleRecommendation>(this as StyleRecommendation, _$identity);

  /// Serializes this StyleRecommendation to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as StyleRecommendation;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is StyleRecommendation&&const DeepCollectionEquality().equals(other.label, _this.label)&&(identical(other.top, _this.top) || other.top == _this.top)&&const DeepCollectionEquality().equals(other.alternatives, _this.alternatives));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as StyleRecommendation;
  return Object.hash(runtimeType,const DeepCollectionEquality().hash(_this.label),_this.top,const DeepCollectionEquality().hash(_this.alternatives));
}

@override
String toString() {
  final _this = this as StyleRecommendation;
  return 'StyleRecommendation(label: ${_this.label}, top: ${_this.top}, alternatives: ${_this.alternatives})';
}


}

/// @nodoc
abstract mixin class $StyleRecommendationCopyWith<$Res>  {
  factory $StyleRecommendationCopyWith(StyleRecommendation value, $Res Function(StyleRecommendation) _then) = _$StyleRecommendationCopyWithImpl;
@useResult
$Res call({
@LocalizedConverter() LocalizedText label, StyleSuggestion? top, List<StyleSuggestion> alternatives
});


$StyleSuggestionCopyWith<$Res>? get top;

}
/// @nodoc
class _$StyleRecommendationCopyWithImpl<$Res>
    implements $StyleRecommendationCopyWith<$Res> {
  _$StyleRecommendationCopyWithImpl(this._self, this._then);

  final StyleRecommendation _self;
  final $Res Function(StyleRecommendation) _then;

/// Create a copy of StyleRecommendation
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? label = null,Object? top = freezed,Object? alternatives = null,}) {
  return _then(StyleRecommendation(
label: null == label ? _self.label : label // ignore: cast_nullable_to_non_nullable
as LocalizedText,top: freezed == top ? _self.top : top // ignore: cast_nullable_to_non_nullable
as StyleSuggestion?,alternatives: null == alternatives ? _self.alternatives : alternatives // ignore: cast_nullable_to_non_nullable
as List<StyleSuggestion>,
  ));
}
/// Create a copy of StyleRecommendation
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$StyleSuggestionCopyWith<$Res>? get top {
    if (_self.top == null) {
    return null;
  }

  return $StyleSuggestionCopyWith<$Res>(_self.top!, (value) {
    return _then(_self.copyWith(top: value));
  });
}
}


/// Adds pattern-matching-related methods to [StyleRecommendation].
extension StyleRecommendationPatterns on StyleRecommendation {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _StyleRecommendation value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _StyleRecommendation() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _StyleRecommendation value)  $default,){
final _that = this;
switch (_that) {
case _StyleRecommendation():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _StyleRecommendation value)?  $default,){
final _that = this;
switch (_that) {
case _StyleRecommendation() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function(@LocalizedConverter()  LocalizedText label,  StyleSuggestion? top,  List<StyleSuggestion> alternatives)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _StyleRecommendation() when $default != null:
return $default(_that.label,_that.top,_that.alternatives);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function(@LocalizedConverter()  LocalizedText label,  StyleSuggestion? top,  List<StyleSuggestion> alternatives)  $default,) {final _that = this;
switch (_that) {
case _StyleRecommendation():
return $default(_that.label,_that.top,_that.alternatives);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function(@LocalizedConverter()  LocalizedText label,  StyleSuggestion? top,  List<StyleSuggestion> alternatives)?  $default,) {final _that = this;
switch (_that) {
case _StyleRecommendation() when $default != null:
return $default(_that.label,_that.top,_that.alternatives);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _StyleRecommendation implements StyleRecommendation {
  const _StyleRecommendation({@LocalizedConverter() required  LocalizedText label, this.top,  List<StyleSuggestion> alternatives = const []}): _label = label,_alternatives = alternatives;
  factory _StyleRecommendation.fromJson(Map<String, dynamic> json) => _$StyleRecommendationFromJson(json);

 final  LocalizedText _label;
@override@LocalizedConverter() LocalizedText get label {
  if (_label is EqualUnmodifiableMapView) return _label;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_label);
}

@override final  StyleSuggestion? top;
 final  List<StyleSuggestion> _alternatives;
@override@JsonKey() List<StyleSuggestion> get alternatives {
  if (_alternatives is EqualUnmodifiableListView) return _alternatives;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_alternatives);
}


/// Create a copy of StyleRecommendation
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$StyleRecommendationCopyWith<_StyleRecommendation> get copyWith => __$StyleRecommendationCopyWithImpl<_StyleRecommendation>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$StyleRecommendationToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _StyleRecommendation&&const DeepCollectionEquality().equals(other.label, _label)&&(identical(other.top, top) || other.top == top)&&const DeepCollectionEquality().equals(other.alternatives, _alternatives));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,const DeepCollectionEquality().hash(_label),top,const DeepCollectionEquality().hash(_alternatives));
}

@override
String toString() {
    return 'StyleRecommendation(label: $label, top: $top, alternatives: $alternatives)';
}


}

/// @nodoc
abstract mixin class _$StyleRecommendationCopyWith<$Res> implements $StyleRecommendationCopyWith<$Res> {
  factory _$StyleRecommendationCopyWith(_StyleRecommendation value, $Res Function(_StyleRecommendation) _then) = __$StyleRecommendationCopyWithImpl;
@override @useResult
$Res call({
@LocalizedConverter() LocalizedText label, StyleSuggestion? top, List<StyleSuggestion> alternatives
});


@override $StyleSuggestionCopyWith<$Res>? get top;

}
/// @nodoc
class __$StyleRecommendationCopyWithImpl<$Res>
    implements _$StyleRecommendationCopyWith<$Res> {
  __$StyleRecommendationCopyWithImpl(this._self, this._then);

  final _StyleRecommendation _self;
  final $Res Function(_StyleRecommendation) _then;

/// Create a copy of StyleRecommendation
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? label = null,Object? top = freezed,Object? alternatives = null,}) {
  return _then(_StyleRecommendation(
label: null == label ? _self._label : label // ignore: cast_nullable_to_non_nullable
as LocalizedText,top: freezed == top ? _self.top : top // ignore: cast_nullable_to_non_nullable
as StyleSuggestion?,alternatives: null == alternatives ? _self._alternatives : alternatives // ignore: cast_nullable_to_non_nullable
as List<StyleSuggestion>,
  ));
}

/// Create a copy of StyleRecommendation
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$StyleSuggestionCopyWith<$Res>? get top {
    if (_self.top == null) {
    return null;
  }

  return $StyleSuggestionCopyWith<$Res>(_self.top!, (value) {
    return _then(_self.copyWith(top: value));
  });
}
}

// dart format on
