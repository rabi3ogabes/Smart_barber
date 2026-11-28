// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'smart.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;

/// @nodoc
mixin _$RebookingInsight {

 int get typicalIntervalDays; String get lastVisitOn; String get predictedNextVisitOn; int get visitsCounted; String? get snoozedUntil; bool get hasUpcomingBooking; bool get due;
/// Create a copy of RebookingInsight
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$RebookingInsightCopyWith<RebookingInsight> get copyWith => _$RebookingInsightCopyWithImpl<RebookingInsight>(this as RebookingInsight, _$identity);

  /// Serializes this RebookingInsight to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as RebookingInsight;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is RebookingInsight&&(identical(other.typicalIntervalDays, _this.typicalIntervalDays) || other.typicalIntervalDays == _this.typicalIntervalDays)&&(identical(other.lastVisitOn, _this.lastVisitOn) || other.lastVisitOn == _this.lastVisitOn)&&(identical(other.predictedNextVisitOn, _this.predictedNextVisitOn) || other.predictedNextVisitOn == _this.predictedNextVisitOn)&&(identical(other.visitsCounted, _this.visitsCounted) || other.visitsCounted == _this.visitsCounted)&&(identical(other.snoozedUntil, _this.snoozedUntil) || other.snoozedUntil == _this.snoozedUntil)&&(identical(other.hasUpcomingBooking, _this.hasUpcomingBooking) || other.hasUpcomingBooking == _this.hasUpcomingBooking)&&(identical(other.due, _this.due) || other.due == _this.due));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as RebookingInsight;
  return Object.hash(runtimeType,_this.typicalIntervalDays,_this.lastVisitOn,_this.predictedNextVisitOn,_this.visitsCounted,_this.snoozedUntil,_this.hasUpcomingBooking,_this.due);
}

@override
String toString() {
  final _this = this as RebookingInsight;
  return 'RebookingInsight(typicalIntervalDays: ${_this.typicalIntervalDays}, lastVisitOn: ${_this.lastVisitOn}, predictedNextVisitOn: ${_this.predictedNextVisitOn}, visitsCounted: ${_this.visitsCounted}, snoozedUntil: ${_this.snoozedUntil}, hasUpcomingBooking: ${_this.hasUpcomingBooking}, due: ${_this.due})';
}


}

/// @nodoc
abstract mixin class $RebookingInsightCopyWith<$Res>  {
  factory $RebookingInsightCopyWith(RebookingInsight value, $Res Function(RebookingInsight) _then) = _$RebookingInsightCopyWithImpl;
@useResult
$Res call({
 int typicalIntervalDays, String lastVisitOn, String predictedNextVisitOn, int visitsCounted, String? snoozedUntil, bool hasUpcomingBooking, bool due
});




}
/// @nodoc
class _$RebookingInsightCopyWithImpl<$Res>
    implements $RebookingInsightCopyWith<$Res> {
  _$RebookingInsightCopyWithImpl(this._self, this._then);

  final RebookingInsight _self;
  final $Res Function(RebookingInsight) _then;

/// Create a copy of RebookingInsight
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? typicalIntervalDays = null,Object? lastVisitOn = null,Object? predictedNextVisitOn = null,Object? visitsCounted = null,Object? snoozedUntil = freezed,Object? hasUpcomingBooking = null,Object? due = null,}) {
  return _then(RebookingInsight(
typicalIntervalDays: null == typicalIntervalDays ? _self.typicalIntervalDays : typicalIntervalDays // ignore: cast_nullable_to_non_nullable
as int,lastVisitOn: null == lastVisitOn ? _self.lastVisitOn : lastVisitOn // ignore: cast_nullable_to_non_nullable
as String,predictedNextVisitOn: null == predictedNextVisitOn ? _self.predictedNextVisitOn : predictedNextVisitOn // ignore: cast_nullable_to_non_nullable
as String,visitsCounted: null == visitsCounted ? _self.visitsCounted : visitsCounted // ignore: cast_nullable_to_non_nullable
as int,snoozedUntil: freezed == snoozedUntil ? _self.snoozedUntil : snoozedUntil // ignore: cast_nullable_to_non_nullable
as String?,hasUpcomingBooking: null == hasUpcomingBooking ? _self.hasUpcomingBooking : hasUpcomingBooking // ignore: cast_nullable_to_non_nullable
as bool,due: null == due ? _self.due : due // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

}


/// Adds pattern-matching-related methods to [RebookingInsight].
extension RebookingInsightPatterns on RebookingInsight {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _RebookingInsight value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _RebookingInsight() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _RebookingInsight value)  $default,){
final _that = this;
switch (_that) {
case _RebookingInsight():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _RebookingInsight value)?  $default,){
final _that = this;
switch (_that) {
case _RebookingInsight() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( int typicalIntervalDays,  String lastVisitOn,  String predictedNextVisitOn,  int visitsCounted,  String? snoozedUntil,  bool hasUpcomingBooking,  bool due)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _RebookingInsight() when $default != null:
return $default(_that.typicalIntervalDays,_that.lastVisitOn,_that.predictedNextVisitOn,_that.visitsCounted,_that.snoozedUntil,_that.hasUpcomingBooking,_that.due);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( int typicalIntervalDays,  String lastVisitOn,  String predictedNextVisitOn,  int visitsCounted,  String? snoozedUntil,  bool hasUpcomingBooking,  bool due)  $default,) {final _that = this;
switch (_that) {
case _RebookingInsight():
return $default(_that.typicalIntervalDays,_that.lastVisitOn,_that.predictedNextVisitOn,_that.visitsCounted,_that.snoozedUntil,_that.hasUpcomingBooking,_that.due);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( int typicalIntervalDays,  String lastVisitOn,  String predictedNextVisitOn,  int visitsCounted,  String? snoozedUntil,  bool hasUpcomingBooking,  bool due)?  $default,) {final _that = this;
switch (_that) {
case _RebookingInsight() when $default != null:
return $default(_that.typicalIntervalDays,_that.lastVisitOn,_that.predictedNextVisitOn,_that.visitsCounted,_that.snoozedUntil,_that.hasUpcomingBooking,_that.due);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _RebookingInsight implements RebookingInsight {
  const _RebookingInsight({required this.typicalIntervalDays, required this.lastVisitOn, required this.predictedNextVisitOn, this.visitsCounted = 0, this.snoozedUntil, this.hasUpcomingBooking = false, this.due = false});
  factory _RebookingInsight.fromJson(Map<String, dynamic> json) => _$RebookingInsightFromJson(json);

@override final  int typicalIntervalDays;
@override final  String lastVisitOn;
@override final  String predictedNextVisitOn;
@override@JsonKey() final  int visitsCounted;
@override final  String? snoozedUntil;
@override@JsonKey() final  bool hasUpcomingBooking;
@override@JsonKey() final  bool due;

/// Create a copy of RebookingInsight
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$RebookingInsightCopyWith<_RebookingInsight> get copyWith => __$RebookingInsightCopyWithImpl<_RebookingInsight>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$RebookingInsightToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _RebookingInsight&&(identical(other.typicalIntervalDays, typicalIntervalDays) || other.typicalIntervalDays == typicalIntervalDays)&&(identical(other.lastVisitOn, lastVisitOn) || other.lastVisitOn == lastVisitOn)&&(identical(other.predictedNextVisitOn, predictedNextVisitOn) || other.predictedNextVisitOn == predictedNextVisitOn)&&(identical(other.visitsCounted, visitsCounted) || other.visitsCounted == visitsCounted)&&(identical(other.snoozedUntil, snoozedUntil) || other.snoozedUntil == snoozedUntil)&&(identical(other.hasUpcomingBooking, hasUpcomingBooking) || other.hasUpcomingBooking == hasUpcomingBooking)&&(identical(other.due, due) || other.due == due));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,typicalIntervalDays,lastVisitOn,predictedNextVisitOn,visitsCounted,snoozedUntil,hasUpcomingBooking,due);
}

@override
String toString() {
    return 'RebookingInsight(typicalIntervalDays: $typicalIntervalDays, lastVisitOn: $lastVisitOn, predictedNextVisitOn: $predictedNextVisitOn, visitsCounted: $visitsCounted, snoozedUntil: $snoozedUntil, hasUpcomingBooking: $hasUpcomingBooking, due: $due)';
}


}

/// @nodoc
abstract mixin class _$RebookingInsightCopyWith<$Res> implements $RebookingInsightCopyWith<$Res> {
  factory _$RebookingInsightCopyWith(_RebookingInsight value, $Res Function(_RebookingInsight) _then) = __$RebookingInsightCopyWithImpl;
@override @useResult
$Res call({
 int typicalIntervalDays, String lastVisitOn, String predictedNextVisitOn, int visitsCounted, String? snoozedUntil, bool hasUpcomingBooking, bool due
});




}
/// @nodoc
class __$RebookingInsightCopyWithImpl<$Res>
    implements _$RebookingInsightCopyWith<$Res> {
  __$RebookingInsightCopyWithImpl(this._self, this._then);

  final _RebookingInsight _self;
  final $Res Function(_RebookingInsight) _then;

/// Create a copy of RebookingInsight
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? typicalIntervalDays = null,Object? lastVisitOn = null,Object? predictedNextVisitOn = null,Object? visitsCounted = null,Object? snoozedUntil = freezed,Object? hasUpcomingBooking = null,Object? due = null,}) {
  return _then(_RebookingInsight(
typicalIntervalDays: null == typicalIntervalDays ? _self.typicalIntervalDays : typicalIntervalDays // ignore: cast_nullable_to_non_nullable
as int,lastVisitOn: null == lastVisitOn ? _self.lastVisitOn : lastVisitOn // ignore: cast_nullable_to_non_nullable
as String,predictedNextVisitOn: null == predictedNextVisitOn ? _self.predictedNextVisitOn : predictedNextVisitOn // ignore: cast_nullable_to_non_nullable
as String,visitsCounted: null == visitsCounted ? _self.visitsCounted : visitsCounted // ignore: cast_nullable_to_non_nullable
as int,snoozedUntil: freezed == snoozedUntil ? _self.snoozedUntil : snoozedUntil // ignore: cast_nullable_to_non_nullable
as String?,hasUpcomingBooking: null == hasUpcomingBooking ? _self.hasUpcomingBooking : hasUpcomingBooking // ignore: cast_nullable_to_non_nullable
as bool,due: null == due ? _self.due : due // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}


}


/// @nodoc
mixin _$BarberMatch {

 BookingBarber get barber; int get score; Map<String, List<String>> get reasons;@UtcDateTimeOrNullConverter() DateTime? get nextFree;
/// Create a copy of BarberMatch
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$BarberMatchCopyWith<BarberMatch> get copyWith => _$BarberMatchCopyWithImpl<BarberMatch>(this as BarberMatch, _$identity);

  /// Serializes this BarberMatch to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as BarberMatch;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is BarberMatch&&(identical(other.barber, _this.barber) || other.barber == _this.barber)&&(identical(other.score, _this.score) || other.score == _this.score)&&const DeepCollectionEquality().equals(other.reasons, _this.reasons)&&(identical(other.nextFree, _this.nextFree) || other.nextFree == _this.nextFree));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as BarberMatch;
  return Object.hash(runtimeType,_this.barber,_this.score,const DeepCollectionEquality().hash(_this.reasons),_this.nextFree);
}

@override
String toString() {
  final _this = this as BarberMatch;
  return 'BarberMatch(barber: ${_this.barber}, score: ${_this.score}, reasons: ${_this.reasons}, nextFree: ${_this.nextFree})';
}


}

/// @nodoc
abstract mixin class $BarberMatchCopyWith<$Res>  {
  factory $BarberMatchCopyWith(BarberMatch value, $Res Function(BarberMatch) _then) = _$BarberMatchCopyWithImpl;
@useResult
$Res call({
 BookingBarber barber, int score, Map<String, List<String>> reasons,@UtcDateTimeOrNullConverter() DateTime? nextFree
});


$BookingBarberCopyWith<$Res> get barber;

}
/// @nodoc
class _$BarberMatchCopyWithImpl<$Res>
    implements $BarberMatchCopyWith<$Res> {
  _$BarberMatchCopyWithImpl(this._self, this._then);

  final BarberMatch _self;
  final $Res Function(BarberMatch) _then;

/// Create a copy of BarberMatch
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? barber = null,Object? score = null,Object? reasons = null,Object? nextFree = freezed,}) {
  return _then(BarberMatch(
barber: null == barber ? _self.barber : barber // ignore: cast_nullable_to_non_nullable
as BookingBarber,score: null == score ? _self.score : score // ignore: cast_nullable_to_non_nullable
as int,reasons: null == reasons ? _self.reasons : reasons // ignore: cast_nullable_to_non_nullable
as Map<String, List<String>>,nextFree: freezed == nextFree ? _self.nextFree : nextFree // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}
/// Create a copy of BarberMatch
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$BookingBarberCopyWith<$Res> get barber {
  
  return $BookingBarberCopyWith<$Res>(_self.barber, (value) {
    return _then(_self.copyWith(barber: value));
  });
}
}


/// Adds pattern-matching-related methods to [BarberMatch].
extension BarberMatchPatterns on BarberMatch {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _BarberMatch value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _BarberMatch() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _BarberMatch value)  $default,){
final _that = this;
switch (_that) {
case _BarberMatch():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _BarberMatch value)?  $default,){
final _that = this;
switch (_that) {
case _BarberMatch() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( BookingBarber barber,  int score,  Map<String, List<String>> reasons, @UtcDateTimeOrNullConverter()  DateTime? nextFree)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _BarberMatch() when $default != null:
return $default(_that.barber,_that.score,_that.reasons,_that.nextFree);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( BookingBarber barber,  int score,  Map<String, List<String>> reasons, @UtcDateTimeOrNullConverter()  DateTime? nextFree)  $default,) {final _that = this;
switch (_that) {
case _BarberMatch():
return $default(_that.barber,_that.score,_that.reasons,_that.nextFree);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( BookingBarber barber,  int score,  Map<String, List<String>> reasons, @UtcDateTimeOrNullConverter()  DateTime? nextFree)?  $default,) {final _that = this;
switch (_that) {
case _BarberMatch() when $default != null:
return $default(_that.barber,_that.score,_that.reasons,_that.nextFree);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _BarberMatch extends BarberMatch {
  const _BarberMatch({required this.barber, required this.score,  Map<String, List<String>> reasons = const {}, @UtcDateTimeOrNullConverter() this.nextFree}): _reasons = reasons,super._();
  factory _BarberMatch.fromJson(Map<String, dynamic> json) => _$BarberMatchFromJson(json);

@override final  BookingBarber barber;
@override final  int score;
 final  Map<String, List<String>> _reasons;
@override@JsonKey() Map<String, List<String>> get reasons {
  if (_reasons is EqualUnmodifiableMapView) return _reasons;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_reasons);
}

@override@UtcDateTimeOrNullConverter() final  DateTime? nextFree;

/// Create a copy of BarberMatch
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$BarberMatchCopyWith<_BarberMatch> get copyWith => __$BarberMatchCopyWithImpl<_BarberMatch>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$BarberMatchToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _BarberMatch&&(identical(other.barber, barber) || other.barber == barber)&&(identical(other.score, score) || other.score == score)&&const DeepCollectionEquality().equals(other.reasons, _reasons)&&(identical(other.nextFree, nextFree) || other.nextFree == nextFree));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,barber,score,const DeepCollectionEquality().hash(_reasons),nextFree);
}

@override
String toString() {
    return 'BarberMatch(barber: $barber, score: $score, reasons: $reasons, nextFree: $nextFree)';
}


}

/// @nodoc
abstract mixin class _$BarberMatchCopyWith<$Res> implements $BarberMatchCopyWith<$Res> {
  factory _$BarberMatchCopyWith(_BarberMatch value, $Res Function(_BarberMatch) _then) = __$BarberMatchCopyWithImpl;
@override @useResult
$Res call({
 BookingBarber barber, int score, Map<String, List<String>> reasons,@UtcDateTimeOrNullConverter() DateTime? nextFree
});


@override $BookingBarberCopyWith<$Res> get barber;

}
/// @nodoc
class __$BarberMatchCopyWithImpl<$Res>
    implements _$BarberMatchCopyWith<$Res> {
  __$BarberMatchCopyWithImpl(this._self, this._then);

  final _BarberMatch _self;
  final $Res Function(_BarberMatch) _then;

/// Create a copy of BarberMatch
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? barber = null,Object? score = null,Object? reasons = null,Object? nextFree = freezed,}) {
  return _then(_BarberMatch(
barber: null == barber ? _self.barber : barber // ignore: cast_nullable_to_non_nullable
as BookingBarber,score: null == score ? _self.score : score // ignore: cast_nullable_to_non_nullable
as int,reasons: null == reasons ? _self._reasons : reasons // ignore: cast_nullable_to_non_nullable
as Map<String, List<String>>,nextFree: freezed == nextFree ? _self.nextFree : nextFree // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}

/// Create a copy of BarberMatch
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$BookingBarberCopyWith<$Res> get barber {
  
  return $BookingBarberCopyWith<$Res>(_self.barber, (value) {
    return _then(_self.copyWith(barber: value));
  });
}
}


/// @nodoc
mixin _$QueueService {

 String get id;@LocalizedConverter() LocalizedText get name;
/// Create a copy of QueueService
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$QueueServiceCopyWith<QueueService> get copyWith => _$QueueServiceCopyWithImpl<QueueService>(this as QueueService, _$identity);

  /// Serializes this QueueService to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as QueueService;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is QueueService&&(identical(other.id, _this.id) || other.id == _this.id)&&const DeepCollectionEquality().equals(other.name, _this.name));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as QueueService;
  return Object.hash(runtimeType,_this.id,const DeepCollectionEquality().hash(_this.name));
}

@override
String toString() {
  final _this = this as QueueService;
  return 'QueueService(id: ${_this.id}, name: ${_this.name})';
}


}

/// @nodoc
abstract mixin class $QueueServiceCopyWith<$Res>  {
  factory $QueueServiceCopyWith(QueueService value, $Res Function(QueueService) _then) = _$QueueServiceCopyWithImpl;
@useResult
$Res call({
 String id,@LocalizedConverter() LocalizedText name
});




}
/// @nodoc
class _$QueueServiceCopyWithImpl<$Res>
    implements $QueueServiceCopyWith<$Res> {
  _$QueueServiceCopyWithImpl(this._self, this._then);

  final QueueService _self;
  final $Res Function(QueueService) _then;

/// Create a copy of QueueService
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? name = null,}) {
  return _then(QueueService(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,
  ));
}

}


/// Adds pattern-matching-related methods to [QueueService].
extension QueueServicePatterns on QueueService {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _QueueService value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _QueueService() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _QueueService value)  $default,){
final _that = this;
switch (_that) {
case _QueueService():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _QueueService value)?  $default,){
final _that = this;
switch (_that) {
case _QueueService() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id, @LocalizedConverter()  LocalizedText name)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _QueueService() when $default != null:
return $default(_that.id,_that.name);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id, @LocalizedConverter()  LocalizedText name)  $default,) {final _that = this;
switch (_that) {
case _QueueService():
return $default(_that.id,_that.name);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id, @LocalizedConverter()  LocalizedText name)?  $default,) {final _that = this;
switch (_that) {
case _QueueService() when $default != null:
return $default(_that.id,_that.name);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _QueueService implements QueueService {
  const _QueueService({required this.id, @LocalizedConverter() required  LocalizedText name}): _name = name;
  factory _QueueService.fromJson(Map<String, dynamic> json) => _$QueueServiceFromJson(json);

@override final  String id;
 final  LocalizedText _name;
@override@LocalizedConverter() LocalizedText get name {
  if (_name is EqualUnmodifiableMapView) return _name;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_name);
}


/// Create a copy of QueueService
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$QueueServiceCopyWith<_QueueService> get copyWith => __$QueueServiceCopyWithImpl<_QueueService>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$QueueServiceToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _QueueService&&(identical(other.id, id) || other.id == id)&&const DeepCollectionEquality().equals(other.name, _name));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,const DeepCollectionEquality().hash(_name));
}

@override
String toString() {
    return 'QueueService(id: $id, name: $name)';
}


}

/// @nodoc
abstract mixin class _$QueueServiceCopyWith<$Res> implements $QueueServiceCopyWith<$Res> {
  factory _$QueueServiceCopyWith(_QueueService value, $Res Function(_QueueService) _then) = __$QueueServiceCopyWithImpl;
@override @useResult
$Res call({
 String id,@LocalizedConverter() LocalizedText name
});




}
/// @nodoc
class __$QueueServiceCopyWithImpl<$Res>
    implements _$QueueServiceCopyWith<$Res> {
  __$QueueServiceCopyWithImpl(this._self, this._then);

  final _QueueService _self;
  final $Res Function(_QueueService) _then;

/// Create a copy of QueueService
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? name = null,}) {
  return _then(_QueueService(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self._name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,
  ));
}


}


/// @nodoc
mixin _$QueueEntry {

 String get id; String get status; String get priority; int? get position; int get ahead;@UtcDateTimeOrNullConverter() DateTime? get estimatedStartAt; int? get estimatedWaitMinutes; int get durationMinutes; List<QueueService> get services; BookingBarber? get preferredBarber; BookingBarber? get assignedBarber; BookingBarber? get likelyBarber; QueueCustomer? get customer; String? get reorderReason; String? get booking;@UtcDateTimeOrNullConverter() DateTime? get calledAt;
/// Create a copy of QueueEntry
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$QueueEntryCopyWith<QueueEntry> get copyWith => _$QueueEntryCopyWithImpl<QueueEntry>(this as QueueEntry, _$identity);

  /// Serializes this QueueEntry to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as QueueEntry;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is QueueEntry&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.status, _this.status) || other.status == _this.status)&&(identical(other.priority, _this.priority) || other.priority == _this.priority)&&(identical(other.position, _this.position) || other.position == _this.position)&&(identical(other.ahead, _this.ahead) || other.ahead == _this.ahead)&&(identical(other.estimatedStartAt, _this.estimatedStartAt) || other.estimatedStartAt == _this.estimatedStartAt)&&(identical(other.estimatedWaitMinutes, _this.estimatedWaitMinutes) || other.estimatedWaitMinutes == _this.estimatedWaitMinutes)&&(identical(other.durationMinutes, _this.durationMinutes) || other.durationMinutes == _this.durationMinutes)&&const DeepCollectionEquality().equals(other.services, _this.services)&&(identical(other.preferredBarber, _this.preferredBarber) || other.preferredBarber == _this.preferredBarber)&&(identical(other.assignedBarber, _this.assignedBarber) || other.assignedBarber == _this.assignedBarber)&&(identical(other.likelyBarber, _this.likelyBarber) || other.likelyBarber == _this.likelyBarber)&&(identical(other.customer, _this.customer) || other.customer == _this.customer)&&(identical(other.reorderReason, _this.reorderReason) || other.reorderReason == _this.reorderReason)&&(identical(other.booking, _this.booking) || other.booking == _this.booking)&&(identical(other.calledAt, _this.calledAt) || other.calledAt == _this.calledAt));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as QueueEntry;
  return Object.hash(runtimeType,_this.id,_this.status,_this.priority,_this.position,_this.ahead,_this.estimatedStartAt,_this.estimatedWaitMinutes,_this.durationMinutes,const DeepCollectionEquality().hash(_this.services),_this.preferredBarber,_this.assignedBarber,_this.likelyBarber,_this.customer,_this.reorderReason,_this.booking,_this.calledAt);
}

@override
String toString() {
  final _this = this as QueueEntry;
  return 'QueueEntry(id: ${_this.id}, status: ${_this.status}, priority: ${_this.priority}, position: ${_this.position}, ahead: ${_this.ahead}, estimatedStartAt: ${_this.estimatedStartAt}, estimatedWaitMinutes: ${_this.estimatedWaitMinutes}, durationMinutes: ${_this.durationMinutes}, services: ${_this.services}, preferredBarber: ${_this.preferredBarber}, assignedBarber: ${_this.assignedBarber}, likelyBarber: ${_this.likelyBarber}, customer: ${_this.customer}, reorderReason: ${_this.reorderReason}, booking: ${_this.booking}, calledAt: ${_this.calledAt})';
}


}

/// @nodoc
abstract mixin class $QueueEntryCopyWith<$Res>  {
  factory $QueueEntryCopyWith(QueueEntry value, $Res Function(QueueEntry) _then) = _$QueueEntryCopyWithImpl;
@useResult
$Res call({
 String id, String status, String priority, int? position, int ahead,@UtcDateTimeOrNullConverter() DateTime? estimatedStartAt, int? estimatedWaitMinutes, int durationMinutes, List<QueueService> services, BookingBarber? preferredBarber, BookingBarber? assignedBarber, BookingBarber? likelyBarber, QueueCustomer? customer, String? reorderReason, String? booking,@UtcDateTimeOrNullConverter() DateTime? calledAt
});


$BookingBarberCopyWith<$Res>? get preferredBarber;$BookingBarberCopyWith<$Res>? get assignedBarber;$BookingBarberCopyWith<$Res>? get likelyBarber;$QueueCustomerCopyWith<$Res>? get customer;

}
/// @nodoc
class _$QueueEntryCopyWithImpl<$Res>
    implements $QueueEntryCopyWith<$Res> {
  _$QueueEntryCopyWithImpl(this._self, this._then);

  final QueueEntry _self;
  final $Res Function(QueueEntry) _then;

/// Create a copy of QueueEntry
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? status = null,Object? priority = null,Object? position = freezed,Object? ahead = null,Object? estimatedStartAt = freezed,Object? estimatedWaitMinutes = freezed,Object? durationMinutes = null,Object? services = null,Object? preferredBarber = freezed,Object? assignedBarber = freezed,Object? likelyBarber = freezed,Object? customer = freezed,Object? reorderReason = freezed,Object? booking = freezed,Object? calledAt = freezed,}) {
  return _then(QueueEntry(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,priority: null == priority ? _self.priority : priority // ignore: cast_nullable_to_non_nullable
as String,position: freezed == position ? _self.position : position // ignore: cast_nullable_to_non_nullable
as int?,ahead: null == ahead ? _self.ahead : ahead // ignore: cast_nullable_to_non_nullable
as int,estimatedStartAt: freezed == estimatedStartAt ? _self.estimatedStartAt : estimatedStartAt // ignore: cast_nullable_to_non_nullable
as DateTime?,estimatedWaitMinutes: freezed == estimatedWaitMinutes ? _self.estimatedWaitMinutes : estimatedWaitMinutes // ignore: cast_nullable_to_non_nullable
as int?,durationMinutes: null == durationMinutes ? _self.durationMinutes : durationMinutes // ignore: cast_nullable_to_non_nullable
as int,services: null == services ? _self.services : services // ignore: cast_nullable_to_non_nullable
as List<QueueService>,preferredBarber: freezed == preferredBarber ? _self.preferredBarber : preferredBarber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,assignedBarber: freezed == assignedBarber ? _self.assignedBarber : assignedBarber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,likelyBarber: freezed == likelyBarber ? _self.likelyBarber : likelyBarber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,customer: freezed == customer ? _self.customer : customer // ignore: cast_nullable_to_non_nullable
as QueueCustomer?,reorderReason: freezed == reorderReason ? _self.reorderReason : reorderReason // ignore: cast_nullable_to_non_nullable
as String?,booking: freezed == booking ? _self.booking : booking // ignore: cast_nullable_to_non_nullable
as String?,calledAt: freezed == calledAt ? _self.calledAt : calledAt // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}
/// Create a copy of QueueEntry
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$BookingBarberCopyWith<$Res>? get preferredBarber {
    if (_self.preferredBarber == null) {
    return null;
  }

  return $BookingBarberCopyWith<$Res>(_self.preferredBarber!, (value) {
    return _then(_self.copyWith(preferredBarber: value));
  });
}/// Create a copy of QueueEntry
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$BookingBarberCopyWith<$Res>? get assignedBarber {
    if (_self.assignedBarber == null) {
    return null;
  }

  return $BookingBarberCopyWith<$Res>(_self.assignedBarber!, (value) {
    return _then(_self.copyWith(assignedBarber: value));
  });
}/// Create a copy of QueueEntry
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$BookingBarberCopyWith<$Res>? get likelyBarber {
    if (_self.likelyBarber == null) {
    return null;
  }

  return $BookingBarberCopyWith<$Res>(_self.likelyBarber!, (value) {
    return _then(_self.copyWith(likelyBarber: value));
  });
}/// Create a copy of QueueEntry
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$QueueCustomerCopyWith<$Res>? get customer {
    if (_self.customer == null) {
    return null;
  }

  return $QueueCustomerCopyWith<$Res>(_self.customer!, (value) {
    return _then(_self.copyWith(customer: value));
  });
}
}


/// Adds pattern-matching-related methods to [QueueEntry].
extension QueueEntryPatterns on QueueEntry {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _QueueEntry value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _QueueEntry() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _QueueEntry value)  $default,){
final _that = this;
switch (_that) {
case _QueueEntry():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _QueueEntry value)?  $default,){
final _that = this;
switch (_that) {
case _QueueEntry() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String status,  String priority,  int? position,  int ahead, @UtcDateTimeOrNullConverter()  DateTime? estimatedStartAt,  int? estimatedWaitMinutes,  int durationMinutes,  List<QueueService> services,  BookingBarber? preferredBarber,  BookingBarber? assignedBarber,  BookingBarber? likelyBarber,  QueueCustomer? customer,  String? reorderReason,  String? booking, @UtcDateTimeOrNullConverter()  DateTime? calledAt)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _QueueEntry() when $default != null:
return $default(_that.id,_that.status,_that.priority,_that.position,_that.ahead,_that.estimatedStartAt,_that.estimatedWaitMinutes,_that.durationMinutes,_that.services,_that.preferredBarber,_that.assignedBarber,_that.likelyBarber,_that.customer,_that.reorderReason,_that.booking,_that.calledAt);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String status,  String priority,  int? position,  int ahead, @UtcDateTimeOrNullConverter()  DateTime? estimatedStartAt,  int? estimatedWaitMinutes,  int durationMinutes,  List<QueueService> services,  BookingBarber? preferredBarber,  BookingBarber? assignedBarber,  BookingBarber? likelyBarber,  QueueCustomer? customer,  String? reorderReason,  String? booking, @UtcDateTimeOrNullConverter()  DateTime? calledAt)  $default,) {final _that = this;
switch (_that) {
case _QueueEntry():
return $default(_that.id,_that.status,_that.priority,_that.position,_that.ahead,_that.estimatedStartAt,_that.estimatedWaitMinutes,_that.durationMinutes,_that.services,_that.preferredBarber,_that.assignedBarber,_that.likelyBarber,_that.customer,_that.reorderReason,_that.booking,_that.calledAt);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String status,  String priority,  int? position,  int ahead, @UtcDateTimeOrNullConverter()  DateTime? estimatedStartAt,  int? estimatedWaitMinutes,  int durationMinutes,  List<QueueService> services,  BookingBarber? preferredBarber,  BookingBarber? assignedBarber,  BookingBarber? likelyBarber,  QueueCustomer? customer,  String? reorderReason,  String? booking, @UtcDateTimeOrNullConverter()  DateTime? calledAt)?  $default,) {final _that = this;
switch (_that) {
case _QueueEntry() when $default != null:
return $default(_that.id,_that.status,_that.priority,_that.position,_that.ahead,_that.estimatedStartAt,_that.estimatedWaitMinutes,_that.durationMinutes,_that.services,_that.preferredBarber,_that.assignedBarber,_that.likelyBarber,_that.customer,_that.reorderReason,_that.booking,_that.calledAt);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _QueueEntry extends QueueEntry {
  const _QueueEntry({required this.id, required this.status, this.priority = 'normal', this.position, this.ahead = 0, @UtcDateTimeOrNullConverter() this.estimatedStartAt, this.estimatedWaitMinutes, this.durationMinutes = 0,  List<QueueService> services = const [], this.preferredBarber, this.assignedBarber, this.likelyBarber, this.customer, this.reorderReason, this.booking, @UtcDateTimeOrNullConverter() this.calledAt}): _services = services,super._();
  factory _QueueEntry.fromJson(Map<String, dynamic> json) => _$QueueEntryFromJson(json);

@override final  String id;
@override final  String status;
@override@JsonKey() final  String priority;
@override final  int? position;
@override@JsonKey() final  int ahead;
@override@UtcDateTimeOrNullConverter() final  DateTime? estimatedStartAt;
@override final  int? estimatedWaitMinutes;
@override@JsonKey() final  int durationMinutes;
 final  List<QueueService> _services;
@override@JsonKey() List<QueueService> get services {
  if (_services is EqualUnmodifiableListView) return _services;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_services);
}

@override final  BookingBarber? preferredBarber;
@override final  BookingBarber? assignedBarber;
@override final  BookingBarber? likelyBarber;
@override final  QueueCustomer? customer;
@override final  String? reorderReason;
@override final  String? booking;
@override@UtcDateTimeOrNullConverter() final  DateTime? calledAt;

/// Create a copy of QueueEntry
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$QueueEntryCopyWith<_QueueEntry> get copyWith => __$QueueEntryCopyWithImpl<_QueueEntry>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$QueueEntryToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _QueueEntry&&(identical(other.id, id) || other.id == id)&&(identical(other.status, status) || other.status == status)&&(identical(other.priority, priority) || other.priority == priority)&&(identical(other.position, position) || other.position == position)&&(identical(other.ahead, ahead) || other.ahead == ahead)&&(identical(other.estimatedStartAt, estimatedStartAt) || other.estimatedStartAt == estimatedStartAt)&&(identical(other.estimatedWaitMinutes, estimatedWaitMinutes) || other.estimatedWaitMinutes == estimatedWaitMinutes)&&(identical(other.durationMinutes, durationMinutes) || other.durationMinutes == durationMinutes)&&const DeepCollectionEquality().equals(other.services, _services)&&(identical(other.preferredBarber, preferredBarber) || other.preferredBarber == preferredBarber)&&(identical(other.assignedBarber, assignedBarber) || other.assignedBarber == assignedBarber)&&(identical(other.likelyBarber, likelyBarber) || other.likelyBarber == likelyBarber)&&(identical(other.customer, customer) || other.customer == customer)&&(identical(other.reorderReason, reorderReason) || other.reorderReason == reorderReason)&&(identical(other.booking, booking) || other.booking == booking)&&(identical(other.calledAt, calledAt) || other.calledAt == calledAt));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,status,priority,position,ahead,estimatedStartAt,estimatedWaitMinutes,durationMinutes,const DeepCollectionEquality().hash(_services),preferredBarber,assignedBarber,likelyBarber,customer,reorderReason,booking,calledAt);
}

@override
String toString() {
    return 'QueueEntry(id: $id, status: $status, priority: $priority, position: $position, ahead: $ahead, estimatedStartAt: $estimatedStartAt, estimatedWaitMinutes: $estimatedWaitMinutes, durationMinutes: $durationMinutes, services: $services, preferredBarber: $preferredBarber, assignedBarber: $assignedBarber, likelyBarber: $likelyBarber, customer: $customer, reorderReason: $reorderReason, booking: $booking, calledAt: $calledAt)';
}


}

/// @nodoc
abstract mixin class _$QueueEntryCopyWith<$Res> implements $QueueEntryCopyWith<$Res> {
  factory _$QueueEntryCopyWith(_QueueEntry value, $Res Function(_QueueEntry) _then) = __$QueueEntryCopyWithImpl;
@override @useResult
$Res call({
 String id, String status, String priority, int? position, int ahead,@UtcDateTimeOrNullConverter() DateTime? estimatedStartAt, int? estimatedWaitMinutes, int durationMinutes, List<QueueService> services, BookingBarber? preferredBarber, BookingBarber? assignedBarber, BookingBarber? likelyBarber, QueueCustomer? customer, String? reorderReason, String? booking,@UtcDateTimeOrNullConverter() DateTime? calledAt
});


@override $BookingBarberCopyWith<$Res>? get preferredBarber;@override $BookingBarberCopyWith<$Res>? get assignedBarber;@override $BookingBarberCopyWith<$Res>? get likelyBarber;@override $QueueCustomerCopyWith<$Res>? get customer;

}
/// @nodoc
class __$QueueEntryCopyWithImpl<$Res>
    implements _$QueueEntryCopyWith<$Res> {
  __$QueueEntryCopyWithImpl(this._self, this._then);

  final _QueueEntry _self;
  final $Res Function(_QueueEntry) _then;

/// Create a copy of QueueEntry
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? status = null,Object? priority = null,Object? position = freezed,Object? ahead = null,Object? estimatedStartAt = freezed,Object? estimatedWaitMinutes = freezed,Object? durationMinutes = null,Object? services = null,Object? preferredBarber = freezed,Object? assignedBarber = freezed,Object? likelyBarber = freezed,Object? customer = freezed,Object? reorderReason = freezed,Object? booking = freezed,Object? calledAt = freezed,}) {
  return _then(_QueueEntry(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,priority: null == priority ? _self.priority : priority // ignore: cast_nullable_to_non_nullable
as String,position: freezed == position ? _self.position : position // ignore: cast_nullable_to_non_nullable
as int?,ahead: null == ahead ? _self.ahead : ahead // ignore: cast_nullable_to_non_nullable
as int,estimatedStartAt: freezed == estimatedStartAt ? _self.estimatedStartAt : estimatedStartAt // ignore: cast_nullable_to_non_nullable
as DateTime?,estimatedWaitMinutes: freezed == estimatedWaitMinutes ? _self.estimatedWaitMinutes : estimatedWaitMinutes // ignore: cast_nullable_to_non_nullable
as int?,durationMinutes: null == durationMinutes ? _self.durationMinutes : durationMinutes // ignore: cast_nullable_to_non_nullable
as int,services: null == services ? _self._services : services // ignore: cast_nullable_to_non_nullable
as List<QueueService>,preferredBarber: freezed == preferredBarber ? _self.preferredBarber : preferredBarber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,assignedBarber: freezed == assignedBarber ? _self.assignedBarber : assignedBarber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,likelyBarber: freezed == likelyBarber ? _self.likelyBarber : likelyBarber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,customer: freezed == customer ? _self.customer : customer // ignore: cast_nullable_to_non_nullable
as QueueCustomer?,reorderReason: freezed == reorderReason ? _self.reorderReason : reorderReason // ignore: cast_nullable_to_non_nullable
as String?,booking: freezed == booking ? _self.booking : booking // ignore: cast_nullable_to_non_nullable
as String?,calledAt: freezed == calledAt ? _self.calledAt : calledAt // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}

/// Create a copy of QueueEntry
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$BookingBarberCopyWith<$Res>? get preferredBarber {
    if (_self.preferredBarber == null) {
    return null;
  }

  return $BookingBarberCopyWith<$Res>(_self.preferredBarber!, (value) {
    return _then(_self.copyWith(preferredBarber: value));
  });
}/// Create a copy of QueueEntry
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$BookingBarberCopyWith<$Res>? get assignedBarber {
    if (_self.assignedBarber == null) {
    return null;
  }

  return $BookingBarberCopyWith<$Res>(_self.assignedBarber!, (value) {
    return _then(_self.copyWith(assignedBarber: value));
  });
}/// Create a copy of QueueEntry
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$BookingBarberCopyWith<$Res>? get likelyBarber {
    if (_self.likelyBarber == null) {
    return null;
  }

  return $BookingBarberCopyWith<$Res>(_self.likelyBarber!, (value) {
    return _then(_self.copyWith(likelyBarber: value));
  });
}/// Create a copy of QueueEntry
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$QueueCustomerCopyWith<$Res>? get customer {
    if (_self.customer == null) {
    return null;
  }

  return $QueueCustomerCopyWith<$Res>(_self.customer!, (value) {
    return _then(_self.copyWith(customer: value));
  });
}
}


/// @nodoc
mixin _$QueueCustomer {

 String get id; String get name; String? get phone;
/// Create a copy of QueueCustomer
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$QueueCustomerCopyWith<QueueCustomer> get copyWith => _$QueueCustomerCopyWithImpl<QueueCustomer>(this as QueueCustomer, _$identity);

  /// Serializes this QueueCustomer to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as QueueCustomer;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is QueueCustomer&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.name, _this.name) || other.name == _this.name)&&(identical(other.phone, _this.phone) || other.phone == _this.phone));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as QueueCustomer;
  return Object.hash(runtimeType,_this.id,_this.name,_this.phone);
}

@override
String toString() {
  final _this = this as QueueCustomer;
  return 'QueueCustomer(id: ${_this.id}, name: ${_this.name}, phone: ${_this.phone})';
}


}

/// @nodoc
abstract mixin class $QueueCustomerCopyWith<$Res>  {
  factory $QueueCustomerCopyWith(QueueCustomer value, $Res Function(QueueCustomer) _then) = _$QueueCustomerCopyWithImpl;
@useResult
$Res call({
 String id, String name, String? phone
});




}
/// @nodoc
class _$QueueCustomerCopyWithImpl<$Res>
    implements $QueueCustomerCopyWith<$Res> {
  _$QueueCustomerCopyWithImpl(this._self, this._then);

  final QueueCustomer _self;
  final $Res Function(QueueCustomer) _then;

/// Create a copy of QueueCustomer
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? name = null,Object? phone = freezed,}) {
  return _then(QueueCustomer(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,phone: freezed == phone ? _self.phone : phone // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}

}


/// Adds pattern-matching-related methods to [QueueCustomer].
extension QueueCustomerPatterns on QueueCustomer {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _QueueCustomer value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _QueueCustomer() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _QueueCustomer value)  $default,){
final _that = this;
switch (_that) {
case _QueueCustomer():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _QueueCustomer value)?  $default,){
final _that = this;
switch (_that) {
case _QueueCustomer() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String name,  String? phone)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _QueueCustomer() when $default != null:
return $default(_that.id,_that.name,_that.phone);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String name,  String? phone)  $default,) {final _that = this;
switch (_that) {
case _QueueCustomer():
return $default(_that.id,_that.name,_that.phone);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String name,  String? phone)?  $default,) {final _that = this;
switch (_that) {
case _QueueCustomer() when $default != null:
return $default(_that.id,_that.name,_that.phone);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _QueueCustomer implements QueueCustomer {
  const _QueueCustomer({required this.id, required this.name, this.phone});
  factory _QueueCustomer.fromJson(Map<String, dynamic> json) => _$QueueCustomerFromJson(json);

@override final  String id;
@override final  String name;
@override final  String? phone;

/// Create a copy of QueueCustomer
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$QueueCustomerCopyWith<_QueueCustomer> get copyWith => __$QueueCustomerCopyWithImpl<_QueueCustomer>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$QueueCustomerToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _QueueCustomer&&(identical(other.id, id) || other.id == id)&&(identical(other.name, name) || other.name == name)&&(identical(other.phone, phone) || other.phone == phone));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,name,phone);
}

@override
String toString() {
    return 'QueueCustomer(id: $id, name: $name, phone: $phone)';
}


}

/// @nodoc
abstract mixin class _$QueueCustomerCopyWith<$Res> implements $QueueCustomerCopyWith<$Res> {
  factory _$QueueCustomerCopyWith(_QueueCustomer value, $Res Function(_QueueCustomer) _then) = __$QueueCustomerCopyWithImpl;
@override @useResult
$Res call({
 String id, String name, String? phone
});




}
/// @nodoc
class __$QueueCustomerCopyWithImpl<$Res>
    implements _$QueueCustomerCopyWith<$Res> {
  __$QueueCustomerCopyWithImpl(this._self, this._then);

  final _QueueCustomer _self;
  final $Res Function(_QueueCustomer) _then;

/// Create a copy of QueueCustomer
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? name = null,Object? phone = freezed,}) {
  return _then(_QueueCustomer(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,phone: freezed == phone ? _self.phone : phone // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}


}


/// @nodoc
mixin _$QueueBranch {

 String get id;@LocalizedConverter() LocalizedText get name; int get waiting; int? get waitMinutes;
/// Create a copy of QueueBranch
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$QueueBranchCopyWith<QueueBranch> get copyWith => _$QueueBranchCopyWithImpl<QueueBranch>(this as QueueBranch, _$identity);

  /// Serializes this QueueBranch to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as QueueBranch;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is QueueBranch&&(identical(other.id, _this.id) || other.id == _this.id)&&const DeepCollectionEquality().equals(other.name, _this.name)&&(identical(other.waiting, _this.waiting) || other.waiting == _this.waiting)&&(identical(other.waitMinutes, _this.waitMinutes) || other.waitMinutes == _this.waitMinutes));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as QueueBranch;
  return Object.hash(runtimeType,_this.id,const DeepCollectionEquality().hash(_this.name),_this.waiting,_this.waitMinutes);
}

@override
String toString() {
  final _this = this as QueueBranch;
  return 'QueueBranch(id: ${_this.id}, name: ${_this.name}, waiting: ${_this.waiting}, waitMinutes: ${_this.waitMinutes})';
}


}

/// @nodoc
abstract mixin class $QueueBranchCopyWith<$Res>  {
  factory $QueueBranchCopyWith(QueueBranch value, $Res Function(QueueBranch) _then) = _$QueueBranchCopyWithImpl;
@useResult
$Res call({
 String id,@LocalizedConverter() LocalizedText name, int waiting, int? waitMinutes
});




}
/// @nodoc
class _$QueueBranchCopyWithImpl<$Res>
    implements $QueueBranchCopyWith<$Res> {
  _$QueueBranchCopyWithImpl(this._self, this._then);

  final QueueBranch _self;
  final $Res Function(QueueBranch) _then;

/// Create a copy of QueueBranch
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? name = null,Object? waiting = null,Object? waitMinutes = freezed,}) {
  return _then(QueueBranch(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,waiting: null == waiting ? _self.waiting : waiting // ignore: cast_nullable_to_non_nullable
as int,waitMinutes: freezed == waitMinutes ? _self.waitMinutes : waitMinutes // ignore: cast_nullable_to_non_nullable
as int?,
  ));
}

}


/// Adds pattern-matching-related methods to [QueueBranch].
extension QueueBranchPatterns on QueueBranch {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _QueueBranch value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _QueueBranch() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _QueueBranch value)  $default,){
final _that = this;
switch (_that) {
case _QueueBranch():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _QueueBranch value)?  $default,){
final _that = this;
switch (_that) {
case _QueueBranch() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id, @LocalizedConverter()  LocalizedText name,  int waiting,  int? waitMinutes)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _QueueBranch() when $default != null:
return $default(_that.id,_that.name,_that.waiting,_that.waitMinutes);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id, @LocalizedConverter()  LocalizedText name,  int waiting,  int? waitMinutes)  $default,) {final _that = this;
switch (_that) {
case _QueueBranch():
return $default(_that.id,_that.name,_that.waiting,_that.waitMinutes);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id, @LocalizedConverter()  LocalizedText name,  int waiting,  int? waitMinutes)?  $default,) {final _that = this;
switch (_that) {
case _QueueBranch() when $default != null:
return $default(_that.id,_that.name,_that.waiting,_that.waitMinutes);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _QueueBranch implements QueueBranch {
  const _QueueBranch({required this.id, @LocalizedConverter() required  LocalizedText name, this.waiting = 0, this.waitMinutes}): _name = name;
  factory _QueueBranch.fromJson(Map<String, dynamic> json) => _$QueueBranchFromJson(json);

@override final  String id;
 final  LocalizedText _name;
@override@LocalizedConverter() LocalizedText get name {
  if (_name is EqualUnmodifiableMapView) return _name;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_name);
}

@override@JsonKey() final  int waiting;
@override final  int? waitMinutes;

/// Create a copy of QueueBranch
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$QueueBranchCopyWith<_QueueBranch> get copyWith => __$QueueBranchCopyWithImpl<_QueueBranch>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$QueueBranchToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _QueueBranch&&(identical(other.id, id) || other.id == id)&&const DeepCollectionEquality().equals(other.name, _name)&&(identical(other.waiting, waiting) || other.waiting == waiting)&&(identical(other.waitMinutes, waitMinutes) || other.waitMinutes == waitMinutes));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,const DeepCollectionEquality().hash(_name),waiting,waitMinutes);
}

@override
String toString() {
    return 'QueueBranch(id: $id, name: $name, waiting: $waiting, waitMinutes: $waitMinutes)';
}


}

/// @nodoc
abstract mixin class _$QueueBranchCopyWith<$Res> implements $QueueBranchCopyWith<$Res> {
  factory _$QueueBranchCopyWith(_QueueBranch value, $Res Function(_QueueBranch) _then) = __$QueueBranchCopyWithImpl;
@override @useResult
$Res call({
 String id,@LocalizedConverter() LocalizedText name, int waiting, int? waitMinutes
});




}
/// @nodoc
class __$QueueBranchCopyWithImpl<$Res>
    implements _$QueueBranchCopyWith<$Res> {
  __$QueueBranchCopyWithImpl(this._self, this._then);

  final _QueueBranch _self;
  final $Res Function(_QueueBranch) _then;

/// Create a copy of QueueBranch
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? name = null,Object? waiting = null,Object? waitMinutes = freezed,}) {
  return _then(_QueueBranch(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self._name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,waiting: null == waiting ? _self.waiting : waiting // ignore: cast_nullable_to_non_nullable
as int,waitMinutes: freezed == waitMinutes ? _self.waitMinutes : waitMinutes // ignore: cast_nullable_to_non_nullable
as int?,
  ));
}


}


/// @nodoc
mixin _$QueueOverview {

 QueueEntry? get entry; List<QueueBranch> get branches;
/// Create a copy of QueueOverview
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$QueueOverviewCopyWith<QueueOverview> get copyWith => _$QueueOverviewCopyWithImpl<QueueOverview>(this as QueueOverview, _$identity);

  /// Serializes this QueueOverview to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as QueueOverview;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is QueueOverview&&(identical(other.entry, _this.entry) || other.entry == _this.entry)&&const DeepCollectionEquality().equals(other.branches, _this.branches));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as QueueOverview;
  return Object.hash(runtimeType,_this.entry,const DeepCollectionEquality().hash(_this.branches));
}

@override
String toString() {
  final _this = this as QueueOverview;
  return 'QueueOverview(entry: ${_this.entry}, branches: ${_this.branches})';
}


}

/// @nodoc
abstract mixin class $QueueOverviewCopyWith<$Res>  {
  factory $QueueOverviewCopyWith(QueueOverview value, $Res Function(QueueOverview) _then) = _$QueueOverviewCopyWithImpl;
@useResult
$Res call({
 QueueEntry? entry, List<QueueBranch> branches
});


$QueueEntryCopyWith<$Res>? get entry;

}
/// @nodoc
class _$QueueOverviewCopyWithImpl<$Res>
    implements $QueueOverviewCopyWith<$Res> {
  _$QueueOverviewCopyWithImpl(this._self, this._then);

  final QueueOverview _self;
  final $Res Function(QueueOverview) _then;

/// Create a copy of QueueOverview
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? entry = freezed,Object? branches = null,}) {
  return _then(QueueOverview(
entry: freezed == entry ? _self.entry : entry // ignore: cast_nullable_to_non_nullable
as QueueEntry?,branches: null == branches ? _self.branches : branches // ignore: cast_nullable_to_non_nullable
as List<QueueBranch>,
  ));
}
/// Create a copy of QueueOverview
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$QueueEntryCopyWith<$Res>? get entry {
    if (_self.entry == null) {
    return null;
  }

  return $QueueEntryCopyWith<$Res>(_self.entry!, (value) {
    return _then(_self.copyWith(entry: value));
  });
}
}


/// Adds pattern-matching-related methods to [QueueOverview].
extension QueueOverviewPatterns on QueueOverview {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _QueueOverview value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _QueueOverview() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _QueueOverview value)  $default,){
final _that = this;
switch (_that) {
case _QueueOverview():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _QueueOverview value)?  $default,){
final _that = this;
switch (_that) {
case _QueueOverview() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( QueueEntry? entry,  List<QueueBranch> branches)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _QueueOverview() when $default != null:
return $default(_that.entry,_that.branches);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( QueueEntry? entry,  List<QueueBranch> branches)  $default,) {final _that = this;
switch (_that) {
case _QueueOverview():
return $default(_that.entry,_that.branches);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( QueueEntry? entry,  List<QueueBranch> branches)?  $default,) {final _that = this;
switch (_that) {
case _QueueOverview() when $default != null:
return $default(_that.entry,_that.branches);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _QueueOverview implements QueueOverview {
  const _QueueOverview({this.entry,  List<QueueBranch> branches = const []}): _branches = branches;
  factory _QueueOverview.fromJson(Map<String, dynamic> json) => _$QueueOverviewFromJson(json);

@override final  QueueEntry? entry;
 final  List<QueueBranch> _branches;
@override@JsonKey() List<QueueBranch> get branches {
  if (_branches is EqualUnmodifiableListView) return _branches;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_branches);
}


/// Create a copy of QueueOverview
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$QueueOverviewCopyWith<_QueueOverview> get copyWith => __$QueueOverviewCopyWithImpl<_QueueOverview>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$QueueOverviewToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _QueueOverview&&(identical(other.entry, entry) || other.entry == entry)&&const DeepCollectionEquality().equals(other.branches, _branches));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,entry,const DeepCollectionEquality().hash(_branches));
}

@override
String toString() {
    return 'QueueOverview(entry: $entry, branches: $branches)';
}


}

/// @nodoc
abstract mixin class _$QueueOverviewCopyWith<$Res> implements $QueueOverviewCopyWith<$Res> {
  factory _$QueueOverviewCopyWith(_QueueOverview value, $Res Function(_QueueOverview) _then) = __$QueueOverviewCopyWithImpl;
@override @useResult
$Res call({
 QueueEntry? entry, List<QueueBranch> branches
});


@override $QueueEntryCopyWith<$Res>? get entry;

}
/// @nodoc
class __$QueueOverviewCopyWithImpl<$Res>
    implements _$QueueOverviewCopyWith<$Res> {
  __$QueueOverviewCopyWithImpl(this._self, this._then);

  final _QueueOverview _self;
  final $Res Function(_QueueOverview) _then;

/// Create a copy of QueueOverview
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? entry = freezed,Object? branches = null,}) {
  return _then(_QueueOverview(
entry: freezed == entry ? _self.entry : entry // ignore: cast_nullable_to_non_nullable
as QueueEntry?,branches: null == branches ? _self._branches : branches // ignore: cast_nullable_to_non_nullable
as List<QueueBranch>,
  ));
}

/// Create a copy of QueueOverview
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$QueueEntryCopyWith<$Res>? get entry {
    if (_self.entry == null) {
    return null;
  }

  return $QueueEntryCopyWith<$Res>(_self.entry!, (value) {
    return _then(_self.copyWith(entry: value));
  });
}
}


/// @nodoc
mixin _$QueueEstimate {

 int? get waitMinutes; int get waiting;
/// Create a copy of QueueEstimate
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$QueueEstimateCopyWith<QueueEstimate> get copyWith => _$QueueEstimateCopyWithImpl<QueueEstimate>(this as QueueEstimate, _$identity);

  /// Serializes this QueueEstimate to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as QueueEstimate;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is QueueEstimate&&(identical(other.waitMinutes, _this.waitMinutes) || other.waitMinutes == _this.waitMinutes)&&(identical(other.waiting, _this.waiting) || other.waiting == _this.waiting));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as QueueEstimate;
  return Object.hash(runtimeType,_this.waitMinutes,_this.waiting);
}

@override
String toString() {
  final _this = this as QueueEstimate;
  return 'QueueEstimate(waitMinutes: ${_this.waitMinutes}, waiting: ${_this.waiting})';
}


}

/// @nodoc
abstract mixin class $QueueEstimateCopyWith<$Res>  {
  factory $QueueEstimateCopyWith(QueueEstimate value, $Res Function(QueueEstimate) _then) = _$QueueEstimateCopyWithImpl;
@useResult
$Res call({
 int? waitMinutes, int waiting
});




}
/// @nodoc
class _$QueueEstimateCopyWithImpl<$Res>
    implements $QueueEstimateCopyWith<$Res> {
  _$QueueEstimateCopyWithImpl(this._self, this._then);

  final QueueEstimate _self;
  final $Res Function(QueueEstimate) _then;

/// Create a copy of QueueEstimate
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? waitMinutes = freezed,Object? waiting = null,}) {
  return _then(QueueEstimate(
waitMinutes: freezed == waitMinutes ? _self.waitMinutes : waitMinutes // ignore: cast_nullable_to_non_nullable
as int?,waiting: null == waiting ? _self.waiting : waiting // ignore: cast_nullable_to_non_nullable
as int,
  ));
}

}


/// Adds pattern-matching-related methods to [QueueEstimate].
extension QueueEstimatePatterns on QueueEstimate {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _QueueEstimate value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _QueueEstimate() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _QueueEstimate value)  $default,){
final _that = this;
switch (_that) {
case _QueueEstimate():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _QueueEstimate value)?  $default,){
final _that = this;
switch (_that) {
case _QueueEstimate() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( int? waitMinutes,  int waiting)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _QueueEstimate() when $default != null:
return $default(_that.waitMinutes,_that.waiting);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( int? waitMinutes,  int waiting)  $default,) {final _that = this;
switch (_that) {
case _QueueEstimate():
return $default(_that.waitMinutes,_that.waiting);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( int? waitMinutes,  int waiting)?  $default,) {final _that = this;
switch (_that) {
case _QueueEstimate() when $default != null:
return $default(_that.waitMinutes,_that.waiting);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _QueueEstimate implements QueueEstimate {
  const _QueueEstimate({this.waitMinutes, this.waiting = 0});
  factory _QueueEstimate.fromJson(Map<String, dynamic> json) => _$QueueEstimateFromJson(json);

@override final  int? waitMinutes;
@override@JsonKey() final  int waiting;

/// Create a copy of QueueEstimate
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$QueueEstimateCopyWith<_QueueEstimate> get copyWith => __$QueueEstimateCopyWithImpl<_QueueEstimate>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$QueueEstimateToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _QueueEstimate&&(identical(other.waitMinutes, waitMinutes) || other.waitMinutes == waitMinutes)&&(identical(other.waiting, waiting) || other.waiting == waiting));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,waitMinutes,waiting);
}

@override
String toString() {
    return 'QueueEstimate(waitMinutes: $waitMinutes, waiting: $waiting)';
}


}

/// @nodoc
abstract mixin class _$QueueEstimateCopyWith<$Res> implements $QueueEstimateCopyWith<$Res> {
  factory _$QueueEstimateCopyWith(_QueueEstimate value, $Res Function(_QueueEstimate) _then) = __$QueueEstimateCopyWithImpl;
@override @useResult
$Res call({
 int? waitMinutes, int waiting
});




}
/// @nodoc
class __$QueueEstimateCopyWithImpl<$Res>
    implements _$QueueEstimateCopyWith<$Res> {
  __$QueueEstimateCopyWithImpl(this._self, this._then);

  final _QueueEstimate _self;
  final $Res Function(_QueueEstimate) _then;

/// Create a copy of QueueEstimate
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? waitMinutes = freezed,Object? waiting = null,}) {
  return _then(_QueueEstimate(
waitMinutes: freezed == waitMinutes ? _self.waitMinutes : waitMinutes // ignore: cast_nullable_to_non_nullable
as int?,waiting: null == waiting ? _self.waiting : waiting // ignore: cast_nullable_to_non_nullable
as int,
  ));
}


}


/// @nodoc
mixin _$QueueBarber {

 String get id;@LocalizedConverter() LocalizedText get name;@UtcDateTimeOrNullConverter() DateTime? get busyUntil; bool get inService;
/// Create a copy of QueueBarber
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$QueueBarberCopyWith<QueueBarber> get copyWith => _$QueueBarberCopyWithImpl<QueueBarber>(this as QueueBarber, _$identity);

  /// Serializes this QueueBarber to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as QueueBarber;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is QueueBarber&&(identical(other.id, _this.id) || other.id == _this.id)&&const DeepCollectionEquality().equals(other.name, _this.name)&&(identical(other.busyUntil, _this.busyUntil) || other.busyUntil == _this.busyUntil)&&(identical(other.inService, _this.inService) || other.inService == _this.inService));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as QueueBarber;
  return Object.hash(runtimeType,_this.id,const DeepCollectionEquality().hash(_this.name),_this.busyUntil,_this.inService);
}

@override
String toString() {
  final _this = this as QueueBarber;
  return 'QueueBarber(id: ${_this.id}, name: ${_this.name}, busyUntil: ${_this.busyUntil}, inService: ${_this.inService})';
}


}

/// @nodoc
abstract mixin class $QueueBarberCopyWith<$Res>  {
  factory $QueueBarberCopyWith(QueueBarber value, $Res Function(QueueBarber) _then) = _$QueueBarberCopyWithImpl;
@useResult
$Res call({
 String id,@LocalizedConverter() LocalizedText name,@UtcDateTimeOrNullConverter() DateTime? busyUntil, bool inService
});




}
/// @nodoc
class _$QueueBarberCopyWithImpl<$Res>
    implements $QueueBarberCopyWith<$Res> {
  _$QueueBarberCopyWithImpl(this._self, this._then);

  final QueueBarber _self;
  final $Res Function(QueueBarber) _then;

/// Create a copy of QueueBarber
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? name = null,Object? busyUntil = freezed,Object? inService = null,}) {
  return _then(QueueBarber(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,busyUntil: freezed == busyUntil ? _self.busyUntil : busyUntil // ignore: cast_nullable_to_non_nullable
as DateTime?,inService: null == inService ? _self.inService : inService // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

}


/// Adds pattern-matching-related methods to [QueueBarber].
extension QueueBarberPatterns on QueueBarber {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _QueueBarber value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _QueueBarber() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _QueueBarber value)  $default,){
final _that = this;
switch (_that) {
case _QueueBarber():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _QueueBarber value)?  $default,){
final _that = this;
switch (_that) {
case _QueueBarber() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id, @LocalizedConverter()  LocalizedText name, @UtcDateTimeOrNullConverter()  DateTime? busyUntil,  bool inService)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _QueueBarber() when $default != null:
return $default(_that.id,_that.name,_that.busyUntil,_that.inService);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id, @LocalizedConverter()  LocalizedText name, @UtcDateTimeOrNullConverter()  DateTime? busyUntil,  bool inService)  $default,) {final _that = this;
switch (_that) {
case _QueueBarber():
return $default(_that.id,_that.name,_that.busyUntil,_that.inService);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id, @LocalizedConverter()  LocalizedText name, @UtcDateTimeOrNullConverter()  DateTime? busyUntil,  bool inService)?  $default,) {final _that = this;
switch (_that) {
case _QueueBarber() when $default != null:
return $default(_that.id,_that.name,_that.busyUntil,_that.inService);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _QueueBarber implements QueueBarber {
  const _QueueBarber({required this.id, @LocalizedConverter() required  LocalizedText name, @UtcDateTimeOrNullConverter() this.busyUntil, this.inService = false}): _name = name;
  factory _QueueBarber.fromJson(Map<String, dynamic> json) => _$QueueBarberFromJson(json);

@override final  String id;
 final  LocalizedText _name;
@override@LocalizedConverter() LocalizedText get name {
  if (_name is EqualUnmodifiableMapView) return _name;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_name);
}

@override@UtcDateTimeOrNullConverter() final  DateTime? busyUntil;
@override@JsonKey() final  bool inService;

/// Create a copy of QueueBarber
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$QueueBarberCopyWith<_QueueBarber> get copyWith => __$QueueBarberCopyWithImpl<_QueueBarber>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$QueueBarberToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _QueueBarber&&(identical(other.id, id) || other.id == id)&&const DeepCollectionEquality().equals(other.name, _name)&&(identical(other.busyUntil, busyUntil) || other.busyUntil == busyUntil)&&(identical(other.inService, inService) || other.inService == inService));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,const DeepCollectionEquality().hash(_name),busyUntil,inService);
}

@override
String toString() {
    return 'QueueBarber(id: $id, name: $name, busyUntil: $busyUntil, inService: $inService)';
}


}

/// @nodoc
abstract mixin class _$QueueBarberCopyWith<$Res> implements $QueueBarberCopyWith<$Res> {
  factory _$QueueBarberCopyWith(_QueueBarber value, $Res Function(_QueueBarber) _then) = __$QueueBarberCopyWithImpl;
@override @useResult
$Res call({
 String id,@LocalizedConverter() LocalizedText name,@UtcDateTimeOrNullConverter() DateTime? busyUntil, bool inService
});




}
/// @nodoc
class __$QueueBarberCopyWithImpl<$Res>
    implements _$QueueBarberCopyWith<$Res> {
  __$QueueBarberCopyWithImpl(this._self, this._then);

  final _QueueBarber _self;
  final $Res Function(_QueueBarber) _then;

/// Create a copy of QueueBarber
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? name = null,Object? busyUntil = freezed,Object? inService = null,}) {
  return _then(_QueueBarber(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self._name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,busyUntil: freezed == busyUntil ? _self.busyUntil : busyUntil // ignore: cast_nullable_to_non_nullable
as DateTime?,inService: null == inService ? _self.inService : inService // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}


}


/// @nodoc
mixin _$QueuePermissions {

 bool get manage; String? get ownBarber;
/// Create a copy of QueuePermissions
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$QueuePermissionsCopyWith<QueuePermissions> get copyWith => _$QueuePermissionsCopyWithImpl<QueuePermissions>(this as QueuePermissions, _$identity);

  /// Serializes this QueuePermissions to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as QueuePermissions;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is QueuePermissions&&(identical(other.manage, _this.manage) || other.manage == _this.manage)&&(identical(other.ownBarber, _this.ownBarber) || other.ownBarber == _this.ownBarber));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as QueuePermissions;
  return Object.hash(runtimeType,_this.manage,_this.ownBarber);
}

@override
String toString() {
  final _this = this as QueuePermissions;
  return 'QueuePermissions(manage: ${_this.manage}, ownBarber: ${_this.ownBarber})';
}


}

/// @nodoc
abstract mixin class $QueuePermissionsCopyWith<$Res>  {
  factory $QueuePermissionsCopyWith(QueuePermissions value, $Res Function(QueuePermissions) _then) = _$QueuePermissionsCopyWithImpl;
@useResult
$Res call({
 bool manage, String? ownBarber
});




}
/// @nodoc
class _$QueuePermissionsCopyWithImpl<$Res>
    implements $QueuePermissionsCopyWith<$Res> {
  _$QueuePermissionsCopyWithImpl(this._self, this._then);

  final QueuePermissions _self;
  final $Res Function(QueuePermissions) _then;

/// Create a copy of QueuePermissions
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? manage = null,Object? ownBarber = freezed,}) {
  return _then(QueuePermissions(
manage: null == manage ? _self.manage : manage // ignore: cast_nullable_to_non_nullable
as bool,ownBarber: freezed == ownBarber ? _self.ownBarber : ownBarber // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}

}


/// Adds pattern-matching-related methods to [QueuePermissions].
extension QueuePermissionsPatterns on QueuePermissions {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _QueuePermissions value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _QueuePermissions() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _QueuePermissions value)  $default,){
final _that = this;
switch (_that) {
case _QueuePermissions():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _QueuePermissions value)?  $default,){
final _that = this;
switch (_that) {
case _QueuePermissions() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( bool manage,  String? ownBarber)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _QueuePermissions() when $default != null:
return $default(_that.manage,_that.ownBarber);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( bool manage,  String? ownBarber)  $default,) {final _that = this;
switch (_that) {
case _QueuePermissions():
return $default(_that.manage,_that.ownBarber);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( bool manage,  String? ownBarber)?  $default,) {final _that = this;
switch (_that) {
case _QueuePermissions() when $default != null:
return $default(_that.manage,_that.ownBarber);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _QueuePermissions implements QueuePermissions {
  const _QueuePermissions({this.manage = false, this.ownBarber});
  factory _QueuePermissions.fromJson(Map<String, dynamic> json) => _$QueuePermissionsFromJson(json);

@override@JsonKey() final  bool manage;
@override final  String? ownBarber;

/// Create a copy of QueuePermissions
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$QueuePermissionsCopyWith<_QueuePermissions> get copyWith => __$QueuePermissionsCopyWithImpl<_QueuePermissions>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$QueuePermissionsToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _QueuePermissions&&(identical(other.manage, manage) || other.manage == manage)&&(identical(other.ownBarber, ownBarber) || other.ownBarber == ownBarber));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,manage,ownBarber);
}

@override
String toString() {
    return 'QueuePermissions(manage: $manage, ownBarber: $ownBarber)';
}


}

/// @nodoc
abstract mixin class _$QueuePermissionsCopyWith<$Res> implements $QueuePermissionsCopyWith<$Res> {
  factory _$QueuePermissionsCopyWith(_QueuePermissions value, $Res Function(_QueuePermissions) _then) = __$QueuePermissionsCopyWithImpl;
@override @useResult
$Res call({
 bool manage, String? ownBarber
});




}
/// @nodoc
class __$QueuePermissionsCopyWithImpl<$Res>
    implements _$QueuePermissionsCopyWith<$Res> {
  __$QueuePermissionsCopyWithImpl(this._self, this._then);

  final _QueuePermissions _self;
  final $Res Function(_QueuePermissions) _then;

/// Create a copy of QueuePermissions
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? manage = null,Object? ownBarber = freezed,}) {
  return _then(_QueuePermissions(
manage: null == manage ? _self.manage : manage // ignore: cast_nullable_to_non_nullable
as bool,ownBarber: freezed == ownBarber ? _self.ownBarber : ownBarber // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}


}


/// @nodoc
mixin _$QueueBoard {

 List<QueueEntry> get entries; List<QueueBarber> get barbers; QueuePermissions get can;
/// Create a copy of QueueBoard
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$QueueBoardCopyWith<QueueBoard> get copyWith => _$QueueBoardCopyWithImpl<QueueBoard>(this as QueueBoard, _$identity);

  /// Serializes this QueueBoard to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as QueueBoard;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is QueueBoard&&const DeepCollectionEquality().equals(other.entries, _this.entries)&&const DeepCollectionEquality().equals(other.barbers, _this.barbers)&&(identical(other.can, _this.can) || other.can == _this.can));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as QueueBoard;
  return Object.hash(runtimeType,const DeepCollectionEquality().hash(_this.entries),const DeepCollectionEquality().hash(_this.barbers),_this.can);
}

@override
String toString() {
  final _this = this as QueueBoard;
  return 'QueueBoard(entries: ${_this.entries}, barbers: ${_this.barbers}, can: ${_this.can})';
}


}

/// @nodoc
abstract mixin class $QueueBoardCopyWith<$Res>  {
  factory $QueueBoardCopyWith(QueueBoard value, $Res Function(QueueBoard) _then) = _$QueueBoardCopyWithImpl;
@useResult
$Res call({
 List<QueueEntry> entries, List<QueueBarber> barbers, QueuePermissions can
});


$QueuePermissionsCopyWith<$Res> get can;

}
/// @nodoc
class _$QueueBoardCopyWithImpl<$Res>
    implements $QueueBoardCopyWith<$Res> {
  _$QueueBoardCopyWithImpl(this._self, this._then);

  final QueueBoard _self;
  final $Res Function(QueueBoard) _then;

/// Create a copy of QueueBoard
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? entries = null,Object? barbers = null,Object? can = null,}) {
  return _then(QueueBoard(
entries: null == entries ? _self.entries : entries // ignore: cast_nullable_to_non_nullable
as List<QueueEntry>,barbers: null == barbers ? _self.barbers : barbers // ignore: cast_nullable_to_non_nullable
as List<QueueBarber>,can: null == can ? _self.can : can // ignore: cast_nullable_to_non_nullable
as QueuePermissions,
  ));
}
/// Create a copy of QueueBoard
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$QueuePermissionsCopyWith<$Res> get can {
  
  return $QueuePermissionsCopyWith<$Res>(_self.can, (value) {
    return _then(_self.copyWith(can: value));
  });
}
}


/// Adds pattern-matching-related methods to [QueueBoard].
extension QueueBoardPatterns on QueueBoard {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _QueueBoard value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _QueueBoard() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _QueueBoard value)  $default,){
final _that = this;
switch (_that) {
case _QueueBoard():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _QueueBoard value)?  $default,){
final _that = this;
switch (_that) {
case _QueueBoard() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( List<QueueEntry> entries,  List<QueueBarber> barbers,  QueuePermissions can)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _QueueBoard() when $default != null:
return $default(_that.entries,_that.barbers,_that.can);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( List<QueueEntry> entries,  List<QueueBarber> barbers,  QueuePermissions can)  $default,) {final _that = this;
switch (_that) {
case _QueueBoard():
return $default(_that.entries,_that.barbers,_that.can);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( List<QueueEntry> entries,  List<QueueBarber> barbers,  QueuePermissions can)?  $default,) {final _that = this;
switch (_that) {
case _QueueBoard() when $default != null:
return $default(_that.entries,_that.barbers,_that.can);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _QueueBoard extends QueueBoard {
  const _QueueBoard({ List<QueueEntry> entries = const [],  List<QueueBarber> barbers = const [], this.can = const QueuePermissions()}): _entries = entries,_barbers = barbers,super._();
  factory _QueueBoard.fromJson(Map<String, dynamic> json) => _$QueueBoardFromJson(json);

 final  List<QueueEntry> _entries;
@override@JsonKey() List<QueueEntry> get entries {
  if (_entries is EqualUnmodifiableListView) return _entries;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_entries);
}

 final  List<QueueBarber> _barbers;
@override@JsonKey() List<QueueBarber> get barbers {
  if (_barbers is EqualUnmodifiableListView) return _barbers;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_barbers);
}

@override@JsonKey() final  QueuePermissions can;

/// Create a copy of QueueBoard
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$QueueBoardCopyWith<_QueueBoard> get copyWith => __$QueueBoardCopyWithImpl<_QueueBoard>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$QueueBoardToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _QueueBoard&&const DeepCollectionEquality().equals(other.entries, _entries)&&const DeepCollectionEquality().equals(other.barbers, _barbers)&&(identical(other.can, can) || other.can == can));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,const DeepCollectionEquality().hash(_entries),const DeepCollectionEquality().hash(_barbers),can);
}

@override
String toString() {
    return 'QueueBoard(entries: $entries, barbers: $barbers, can: $can)';
}


}

/// @nodoc
abstract mixin class _$QueueBoardCopyWith<$Res> implements $QueueBoardCopyWith<$Res> {
  factory _$QueueBoardCopyWith(_QueueBoard value, $Res Function(_QueueBoard) _then) = __$QueueBoardCopyWithImpl;
@override @useResult
$Res call({
 List<QueueEntry> entries, List<QueueBarber> barbers, QueuePermissions can
});


@override $QueuePermissionsCopyWith<$Res> get can;

}
/// @nodoc
class __$QueueBoardCopyWithImpl<$Res>
    implements _$QueueBoardCopyWith<$Res> {
  __$QueueBoardCopyWithImpl(this._self, this._then);

  final _QueueBoard _self;
  final $Res Function(_QueueBoard) _then;

/// Create a copy of QueueBoard
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? entries = null,Object? barbers = null,Object? can = null,}) {
  return _then(_QueueBoard(
entries: null == entries ? _self._entries : entries // ignore: cast_nullable_to_non_nullable
as List<QueueEntry>,barbers: null == barbers ? _self._barbers : barbers // ignore: cast_nullable_to_non_nullable
as List<QueueBarber>,can: null == can ? _self.can : can // ignore: cast_nullable_to_non_nullable
as QueuePermissions,
  ));
}

/// Create a copy of QueueBoard
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$QueuePermissionsCopyWith<$Res> get can {
  
  return $QueuePermissionsCopyWith<$Res>(_self.can, (value) {
    return _then(_self.copyWith(can: value));
  });
}
}

// dart format on
