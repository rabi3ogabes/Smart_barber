// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'loyalty.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;

/// @nodoc
mixin _$LoyaltyCard {

 bool get enabled; List<LoyaltyProgramCard> get programs;
/// Create a copy of LoyaltyCard
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$LoyaltyCardCopyWith<LoyaltyCard> get copyWith => _$LoyaltyCardCopyWithImpl<LoyaltyCard>(this as LoyaltyCard, _$identity);

  /// Serializes this LoyaltyCard to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as LoyaltyCard;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is LoyaltyCard&&(identical(other.enabled, _this.enabled) || other.enabled == _this.enabled)&&const DeepCollectionEquality().equals(other.programs, _this.programs));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as LoyaltyCard;
  return Object.hash(runtimeType,_this.enabled,const DeepCollectionEquality().hash(_this.programs));
}

@override
String toString() {
  final _this = this as LoyaltyCard;
  return 'LoyaltyCard(enabled: ${_this.enabled}, programs: ${_this.programs})';
}


}

/// @nodoc
abstract mixin class $LoyaltyCardCopyWith<$Res>  {
  factory $LoyaltyCardCopyWith(LoyaltyCard value, $Res Function(LoyaltyCard) _then) = _$LoyaltyCardCopyWithImpl;
@useResult
$Res call({
 bool enabled, List<LoyaltyProgramCard> programs
});




}
/// @nodoc
class _$LoyaltyCardCopyWithImpl<$Res>
    implements $LoyaltyCardCopyWith<$Res> {
  _$LoyaltyCardCopyWithImpl(this._self, this._then);

  final LoyaltyCard _self;
  final $Res Function(LoyaltyCard) _then;

/// Create a copy of LoyaltyCard
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? enabled = null,Object? programs = null,}) {
  return _then(LoyaltyCard(
enabled: null == enabled ? _self.enabled : enabled // ignore: cast_nullable_to_non_nullable
as bool,programs: null == programs ? _self.programs : programs // ignore: cast_nullable_to_non_nullable
as List<LoyaltyProgramCard>,
  ));
}

}


/// Adds pattern-matching-related methods to [LoyaltyCard].
extension LoyaltyCardPatterns on LoyaltyCard {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _LoyaltyCard value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _LoyaltyCard() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _LoyaltyCard value)  $default,){
final _that = this;
switch (_that) {
case _LoyaltyCard():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _LoyaltyCard value)?  $default,){
final _that = this;
switch (_that) {
case _LoyaltyCard() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( bool enabled,  List<LoyaltyProgramCard> programs)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _LoyaltyCard() when $default != null:
return $default(_that.enabled,_that.programs);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( bool enabled,  List<LoyaltyProgramCard> programs)  $default,) {final _that = this;
switch (_that) {
case _LoyaltyCard():
return $default(_that.enabled,_that.programs);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( bool enabled,  List<LoyaltyProgramCard> programs)?  $default,) {final _that = this;
switch (_that) {
case _LoyaltyCard() when $default != null:
return $default(_that.enabled,_that.programs);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _LoyaltyCard implements LoyaltyCard {
  const _LoyaltyCard({this.enabled = false,  List<LoyaltyProgramCard> programs = const []}): _programs = programs;
  factory _LoyaltyCard.fromJson(Map<String, dynamic> json) => _$LoyaltyCardFromJson(json);

@override@JsonKey() final  bool enabled;
 final  List<LoyaltyProgramCard> _programs;
@override@JsonKey() List<LoyaltyProgramCard> get programs {
  if (_programs is EqualUnmodifiableListView) return _programs;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_programs);
}


/// Create a copy of LoyaltyCard
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$LoyaltyCardCopyWith<_LoyaltyCard> get copyWith => __$LoyaltyCardCopyWithImpl<_LoyaltyCard>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$LoyaltyCardToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _LoyaltyCard&&(identical(other.enabled, enabled) || other.enabled == enabled)&&const DeepCollectionEquality().equals(other.programs, _programs));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,enabled,const DeepCollectionEquality().hash(_programs));
}

@override
String toString() {
    return 'LoyaltyCard(enabled: $enabled, programs: $programs)';
}


}

/// @nodoc
abstract mixin class _$LoyaltyCardCopyWith<$Res> implements $LoyaltyCardCopyWith<$Res> {
  factory _$LoyaltyCardCopyWith(_LoyaltyCard value, $Res Function(_LoyaltyCard) _then) = __$LoyaltyCardCopyWithImpl;
@override @useResult
$Res call({
 bool enabled, List<LoyaltyProgramCard> programs
});




}
/// @nodoc
class __$LoyaltyCardCopyWithImpl<$Res>
    implements _$LoyaltyCardCopyWith<$Res> {
  __$LoyaltyCardCopyWithImpl(this._self, this._then);

  final _LoyaltyCard _self;
  final $Res Function(_LoyaltyCard) _then;

/// Create a copy of LoyaltyCard
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? enabled = null,Object? programs = null,}) {
  return _then(_LoyaltyCard(
enabled: null == enabled ? _self.enabled : enabled // ignore: cast_nullable_to_non_nullable
as bool,programs: null == programs ? _self._programs : programs // ignore: cast_nullable_to_non_nullable
as List<LoyaltyProgramCard>,
  ));
}


}


/// @nodoc
mixin _$LoyaltyProgramCard {

 String get id;/// `punch_card` or `points`.
 String get type;@LocalizedConverter() LocalizedText get name; int? get points; Money? get pointsValue; bool get canRedeem; int? get punches;@JsonKey(name: 'required') int? get requiredCount; List<LoyaltyReward> get rewards; bool get rewardReady; List<LoyaltyEntry> get history;
/// Create a copy of LoyaltyProgramCard
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$LoyaltyProgramCardCopyWith<LoyaltyProgramCard> get copyWith => _$LoyaltyProgramCardCopyWithImpl<LoyaltyProgramCard>(this as LoyaltyProgramCard, _$identity);

  /// Serializes this LoyaltyProgramCard to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as LoyaltyProgramCard;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is LoyaltyProgramCard&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.type, _this.type) || other.type == _this.type)&&const DeepCollectionEquality().equals(other.name, _this.name)&&(identical(other.points, _this.points) || other.points == _this.points)&&(identical(other.pointsValue, _this.pointsValue) || other.pointsValue == _this.pointsValue)&&(identical(other.canRedeem, _this.canRedeem) || other.canRedeem == _this.canRedeem)&&(identical(other.punches, _this.punches) || other.punches == _this.punches)&&(identical(other.requiredCount, _this.requiredCount) || other.requiredCount == _this.requiredCount)&&const DeepCollectionEquality().equals(other.rewards, _this.rewards)&&(identical(other.rewardReady, _this.rewardReady) || other.rewardReady == _this.rewardReady)&&const DeepCollectionEquality().equals(other.history, _this.history));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as LoyaltyProgramCard;
  return Object.hash(runtimeType,_this.id,_this.type,const DeepCollectionEquality().hash(_this.name),_this.points,_this.pointsValue,_this.canRedeem,_this.punches,_this.requiredCount,const DeepCollectionEquality().hash(_this.rewards),_this.rewardReady,const DeepCollectionEquality().hash(_this.history));
}

@override
String toString() {
  final _this = this as LoyaltyProgramCard;
  return 'LoyaltyProgramCard(id: ${_this.id}, type: ${_this.type}, name: ${_this.name}, points: ${_this.points}, pointsValue: ${_this.pointsValue}, canRedeem: ${_this.canRedeem}, punches: ${_this.punches}, requiredCount: ${_this.requiredCount}, rewards: ${_this.rewards}, rewardReady: ${_this.rewardReady}, history: ${_this.history})';
}


}

/// @nodoc
abstract mixin class $LoyaltyProgramCardCopyWith<$Res>  {
  factory $LoyaltyProgramCardCopyWith(LoyaltyProgramCard value, $Res Function(LoyaltyProgramCard) _then) = _$LoyaltyProgramCardCopyWithImpl;
@useResult
$Res call({
 String id, String type,@LocalizedConverter() LocalizedText name, int? points, Money? pointsValue, bool canRedeem, int? punches,@JsonKey(name: 'required') int? requiredCount, List<LoyaltyReward> rewards, bool rewardReady, List<LoyaltyEntry> history
});


$MoneyCopyWith<$Res>? get pointsValue;

}
/// @nodoc
class _$LoyaltyProgramCardCopyWithImpl<$Res>
    implements $LoyaltyProgramCardCopyWith<$Res> {
  _$LoyaltyProgramCardCopyWithImpl(this._self, this._then);

  final LoyaltyProgramCard _self;
  final $Res Function(LoyaltyProgramCard) _then;

/// Create a copy of LoyaltyProgramCard
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? type = null,Object? name = null,Object? points = freezed,Object? pointsValue = freezed,Object? canRedeem = null,Object? punches = freezed,Object? requiredCount = freezed,Object? rewards = null,Object? rewardReady = null,Object? history = null,}) {
  return _then(LoyaltyProgramCard(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,type: null == type ? _self.type : type // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,points: freezed == points ? _self.points : points // ignore: cast_nullable_to_non_nullable
as int?,pointsValue: freezed == pointsValue ? _self.pointsValue : pointsValue // ignore: cast_nullable_to_non_nullable
as Money?,canRedeem: null == canRedeem ? _self.canRedeem : canRedeem // ignore: cast_nullable_to_non_nullable
as bool,punches: freezed == punches ? _self.punches : punches // ignore: cast_nullable_to_non_nullable
as int?,requiredCount: freezed == requiredCount ? _self.requiredCount : requiredCount // ignore: cast_nullable_to_non_nullable
as int?,rewards: null == rewards ? _self.rewards : rewards // ignore: cast_nullable_to_non_nullable
as List<LoyaltyReward>,rewardReady: null == rewardReady ? _self.rewardReady : rewardReady // ignore: cast_nullable_to_non_nullable
as bool,history: null == history ? _self.history : history // ignore: cast_nullable_to_non_nullable
as List<LoyaltyEntry>,
  ));
}
/// Create a copy of LoyaltyProgramCard
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res>? get pointsValue {
    if (_self.pointsValue == null) {
    return null;
  }

  return $MoneyCopyWith<$Res>(_self.pointsValue!, (value) {
    return _then(_self.copyWith(pointsValue: value));
  });
}
}


/// Adds pattern-matching-related methods to [LoyaltyProgramCard].
extension LoyaltyProgramCardPatterns on LoyaltyProgramCard {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _LoyaltyProgramCard value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _LoyaltyProgramCard() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _LoyaltyProgramCard value)  $default,){
final _that = this;
switch (_that) {
case _LoyaltyProgramCard():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _LoyaltyProgramCard value)?  $default,){
final _that = this;
switch (_that) {
case _LoyaltyProgramCard() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String type, @LocalizedConverter()  LocalizedText name,  int? points,  Money? pointsValue,  bool canRedeem,  int? punches, @JsonKey(name: 'required')  int? requiredCount,  List<LoyaltyReward> rewards,  bool rewardReady,  List<LoyaltyEntry> history)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _LoyaltyProgramCard() when $default != null:
return $default(_that.id,_that.type,_that.name,_that.points,_that.pointsValue,_that.canRedeem,_that.punches,_that.requiredCount,_that.rewards,_that.rewardReady,_that.history);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String type, @LocalizedConverter()  LocalizedText name,  int? points,  Money? pointsValue,  bool canRedeem,  int? punches, @JsonKey(name: 'required')  int? requiredCount,  List<LoyaltyReward> rewards,  bool rewardReady,  List<LoyaltyEntry> history)  $default,) {final _that = this;
switch (_that) {
case _LoyaltyProgramCard():
return $default(_that.id,_that.type,_that.name,_that.points,_that.pointsValue,_that.canRedeem,_that.punches,_that.requiredCount,_that.rewards,_that.rewardReady,_that.history);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String type, @LocalizedConverter()  LocalizedText name,  int? points,  Money? pointsValue,  bool canRedeem,  int? punches, @JsonKey(name: 'required')  int? requiredCount,  List<LoyaltyReward> rewards,  bool rewardReady,  List<LoyaltyEntry> history)?  $default,) {final _that = this;
switch (_that) {
case _LoyaltyProgramCard() when $default != null:
return $default(_that.id,_that.type,_that.name,_that.points,_that.pointsValue,_that.canRedeem,_that.punches,_that.requiredCount,_that.rewards,_that.rewardReady,_that.history);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _LoyaltyProgramCard extends LoyaltyProgramCard {
  const _LoyaltyProgramCard({required this.id, required this.type, @LocalizedConverter() required  LocalizedText name, this.points, this.pointsValue, this.canRedeem = false, this.punches, @JsonKey(name: 'required') this.requiredCount,  List<LoyaltyReward> rewards = const [], this.rewardReady = false,  List<LoyaltyEntry> history = const []}): _name = name,_rewards = rewards,_history = history,super._();
  factory _LoyaltyProgramCard.fromJson(Map<String, dynamic> json) => _$LoyaltyProgramCardFromJson(json);

@override final  String id;
/// `punch_card` or `points`.
@override final  String type;
 final  LocalizedText _name;
@override@LocalizedConverter() LocalizedText get name {
  if (_name is EqualUnmodifiableMapView) return _name;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_name);
}

@override final  int? points;
@override final  Money? pointsValue;
@override@JsonKey() final  bool canRedeem;
@override final  int? punches;
@override@JsonKey(name: 'required') final  int? requiredCount;
 final  List<LoyaltyReward> _rewards;
@override@JsonKey() List<LoyaltyReward> get rewards {
  if (_rewards is EqualUnmodifiableListView) return _rewards;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_rewards);
}

@override@JsonKey() final  bool rewardReady;
 final  List<LoyaltyEntry> _history;
@override@JsonKey() List<LoyaltyEntry> get history {
  if (_history is EqualUnmodifiableListView) return _history;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_history);
}


/// Create a copy of LoyaltyProgramCard
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$LoyaltyProgramCardCopyWith<_LoyaltyProgramCard> get copyWith => __$LoyaltyProgramCardCopyWithImpl<_LoyaltyProgramCard>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$LoyaltyProgramCardToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _LoyaltyProgramCard&&(identical(other.id, id) || other.id == id)&&(identical(other.type, type) || other.type == type)&&const DeepCollectionEquality().equals(other.name, _name)&&(identical(other.points, points) || other.points == points)&&(identical(other.pointsValue, pointsValue) || other.pointsValue == pointsValue)&&(identical(other.canRedeem, canRedeem) || other.canRedeem == canRedeem)&&(identical(other.punches, punches) || other.punches == punches)&&(identical(other.requiredCount, requiredCount) || other.requiredCount == requiredCount)&&const DeepCollectionEquality().equals(other.rewards, _rewards)&&(identical(other.rewardReady, rewardReady) || other.rewardReady == rewardReady)&&const DeepCollectionEquality().equals(other.history, _history));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,type,const DeepCollectionEquality().hash(_name),points,pointsValue,canRedeem,punches,requiredCount,const DeepCollectionEquality().hash(_rewards),rewardReady,const DeepCollectionEquality().hash(_history));
}

@override
String toString() {
    return 'LoyaltyProgramCard(id: $id, type: $type, name: $name, points: $points, pointsValue: $pointsValue, canRedeem: $canRedeem, punches: $punches, requiredCount: $requiredCount, rewards: $rewards, rewardReady: $rewardReady, history: $history)';
}


}

/// @nodoc
abstract mixin class _$LoyaltyProgramCardCopyWith<$Res> implements $LoyaltyProgramCardCopyWith<$Res> {
  factory _$LoyaltyProgramCardCopyWith(_LoyaltyProgramCard value, $Res Function(_LoyaltyProgramCard) _then) = __$LoyaltyProgramCardCopyWithImpl;
@override @useResult
$Res call({
 String id, String type,@LocalizedConverter() LocalizedText name, int? points, Money? pointsValue, bool canRedeem, int? punches,@JsonKey(name: 'required') int? requiredCount, List<LoyaltyReward> rewards, bool rewardReady, List<LoyaltyEntry> history
});


@override $MoneyCopyWith<$Res>? get pointsValue;

}
/// @nodoc
class __$LoyaltyProgramCardCopyWithImpl<$Res>
    implements _$LoyaltyProgramCardCopyWith<$Res> {
  __$LoyaltyProgramCardCopyWithImpl(this._self, this._then);

  final _LoyaltyProgramCard _self;
  final $Res Function(_LoyaltyProgramCard) _then;

/// Create a copy of LoyaltyProgramCard
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? type = null,Object? name = null,Object? points = freezed,Object? pointsValue = freezed,Object? canRedeem = null,Object? punches = freezed,Object? requiredCount = freezed,Object? rewards = null,Object? rewardReady = null,Object? history = null,}) {
  return _then(_LoyaltyProgramCard(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,type: null == type ? _self.type : type // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self._name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,points: freezed == points ? _self.points : points // ignore: cast_nullable_to_non_nullable
as int?,pointsValue: freezed == pointsValue ? _self.pointsValue : pointsValue // ignore: cast_nullable_to_non_nullable
as Money?,canRedeem: null == canRedeem ? _self.canRedeem : canRedeem // ignore: cast_nullable_to_non_nullable
as bool,punches: freezed == punches ? _self.punches : punches // ignore: cast_nullable_to_non_nullable
as int?,requiredCount: freezed == requiredCount ? _self.requiredCount : requiredCount // ignore: cast_nullable_to_non_nullable
as int?,rewards: null == rewards ? _self._rewards : rewards // ignore: cast_nullable_to_non_nullable
as List<LoyaltyReward>,rewardReady: null == rewardReady ? _self.rewardReady : rewardReady // ignore: cast_nullable_to_non_nullable
as bool,history: null == history ? _self._history : history // ignore: cast_nullable_to_non_nullable
as List<LoyaltyEntry>,
  ));
}

/// Create a copy of LoyaltyProgramCard
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res>? get pointsValue {
    if (_self.pointsValue == null) {
    return null;
  }

  return $MoneyCopyWith<$Res>(_self.pointsValue!, (value) {
    return _then(_self.copyWith(pointsValue: value));
  });
}
}


/// @nodoc
mixin _$LoyaltyReward {

 String get id;@UtcDateTimeOrNullConverter() DateTime? get expiresAt;
/// Create a copy of LoyaltyReward
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$LoyaltyRewardCopyWith<LoyaltyReward> get copyWith => _$LoyaltyRewardCopyWithImpl<LoyaltyReward>(this as LoyaltyReward, _$identity);

  /// Serializes this LoyaltyReward to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as LoyaltyReward;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is LoyaltyReward&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.expiresAt, _this.expiresAt) || other.expiresAt == _this.expiresAt));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as LoyaltyReward;
  return Object.hash(runtimeType,_this.id,_this.expiresAt);
}

@override
String toString() {
  final _this = this as LoyaltyReward;
  return 'LoyaltyReward(id: ${_this.id}, expiresAt: ${_this.expiresAt})';
}


}

/// @nodoc
abstract mixin class $LoyaltyRewardCopyWith<$Res>  {
  factory $LoyaltyRewardCopyWith(LoyaltyReward value, $Res Function(LoyaltyReward) _then) = _$LoyaltyRewardCopyWithImpl;
@useResult
$Res call({
 String id,@UtcDateTimeOrNullConverter() DateTime? expiresAt
});




}
/// @nodoc
class _$LoyaltyRewardCopyWithImpl<$Res>
    implements $LoyaltyRewardCopyWith<$Res> {
  _$LoyaltyRewardCopyWithImpl(this._self, this._then);

  final LoyaltyReward _self;
  final $Res Function(LoyaltyReward) _then;

/// Create a copy of LoyaltyReward
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? expiresAt = freezed,}) {
  return _then(LoyaltyReward(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,expiresAt: freezed == expiresAt ? _self.expiresAt : expiresAt // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}

}


/// Adds pattern-matching-related methods to [LoyaltyReward].
extension LoyaltyRewardPatterns on LoyaltyReward {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _LoyaltyReward value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _LoyaltyReward() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _LoyaltyReward value)  $default,){
final _that = this;
switch (_that) {
case _LoyaltyReward():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _LoyaltyReward value)?  $default,){
final _that = this;
switch (_that) {
case _LoyaltyReward() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id, @UtcDateTimeOrNullConverter()  DateTime? expiresAt)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _LoyaltyReward() when $default != null:
return $default(_that.id,_that.expiresAt);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id, @UtcDateTimeOrNullConverter()  DateTime? expiresAt)  $default,) {final _that = this;
switch (_that) {
case _LoyaltyReward():
return $default(_that.id,_that.expiresAt);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id, @UtcDateTimeOrNullConverter()  DateTime? expiresAt)?  $default,) {final _that = this;
switch (_that) {
case _LoyaltyReward() when $default != null:
return $default(_that.id,_that.expiresAt);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _LoyaltyReward implements LoyaltyReward {
  const _LoyaltyReward({required this.id, @UtcDateTimeOrNullConverter() this.expiresAt});
  factory _LoyaltyReward.fromJson(Map<String, dynamic> json) => _$LoyaltyRewardFromJson(json);

@override final  String id;
@override@UtcDateTimeOrNullConverter() final  DateTime? expiresAt;

/// Create a copy of LoyaltyReward
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$LoyaltyRewardCopyWith<_LoyaltyReward> get copyWith => __$LoyaltyRewardCopyWithImpl<_LoyaltyReward>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$LoyaltyRewardToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _LoyaltyReward&&(identical(other.id, id) || other.id == id)&&(identical(other.expiresAt, expiresAt) || other.expiresAt == expiresAt));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,expiresAt);
}

@override
String toString() {
    return 'LoyaltyReward(id: $id, expiresAt: $expiresAt)';
}


}

/// @nodoc
abstract mixin class _$LoyaltyRewardCopyWith<$Res> implements $LoyaltyRewardCopyWith<$Res> {
  factory _$LoyaltyRewardCopyWith(_LoyaltyReward value, $Res Function(_LoyaltyReward) _then) = __$LoyaltyRewardCopyWithImpl;
@override @useResult
$Res call({
 String id,@UtcDateTimeOrNullConverter() DateTime? expiresAt
});




}
/// @nodoc
class __$LoyaltyRewardCopyWithImpl<$Res>
    implements _$LoyaltyRewardCopyWith<$Res> {
  __$LoyaltyRewardCopyWithImpl(this._self, this._then);

  final _LoyaltyReward _self;
  final $Res Function(_LoyaltyReward) _then;

/// Create a copy of LoyaltyReward
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? expiresAt = freezed,}) {
  return _then(_LoyaltyReward(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,expiresAt: freezed == expiresAt ? _self.expiresAt : expiresAt // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}


}


/// @nodoc
mixin _$LoyaltyEntry {

 int get id; String get type; int get points; int get punches; String? get reason;@UtcDateTimeConverter() DateTime get at;
/// Create a copy of LoyaltyEntry
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$LoyaltyEntryCopyWith<LoyaltyEntry> get copyWith => _$LoyaltyEntryCopyWithImpl<LoyaltyEntry>(this as LoyaltyEntry, _$identity);

  /// Serializes this LoyaltyEntry to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as LoyaltyEntry;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is LoyaltyEntry&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.type, _this.type) || other.type == _this.type)&&(identical(other.points, _this.points) || other.points == _this.points)&&(identical(other.punches, _this.punches) || other.punches == _this.punches)&&(identical(other.reason, _this.reason) || other.reason == _this.reason)&&(identical(other.at, _this.at) || other.at == _this.at));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as LoyaltyEntry;
  return Object.hash(runtimeType,_this.id,_this.type,_this.points,_this.punches,_this.reason,_this.at);
}

@override
String toString() {
  final _this = this as LoyaltyEntry;
  return 'LoyaltyEntry(id: ${_this.id}, type: ${_this.type}, points: ${_this.points}, punches: ${_this.punches}, reason: ${_this.reason}, at: ${_this.at})';
}


}

/// @nodoc
abstract mixin class $LoyaltyEntryCopyWith<$Res>  {
  factory $LoyaltyEntryCopyWith(LoyaltyEntry value, $Res Function(LoyaltyEntry) _then) = _$LoyaltyEntryCopyWithImpl;
@useResult
$Res call({
 int id, String type, int points, int punches, String? reason,@UtcDateTimeConverter() DateTime at
});




}
/// @nodoc
class _$LoyaltyEntryCopyWithImpl<$Res>
    implements $LoyaltyEntryCopyWith<$Res> {
  _$LoyaltyEntryCopyWithImpl(this._self, this._then);

  final LoyaltyEntry _self;
  final $Res Function(LoyaltyEntry) _then;

/// Create a copy of LoyaltyEntry
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? type = null,Object? points = null,Object? punches = null,Object? reason = freezed,Object? at = null,}) {
  return _then(LoyaltyEntry(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,type: null == type ? _self.type : type // ignore: cast_nullable_to_non_nullable
as String,points: null == points ? _self.points : points // ignore: cast_nullable_to_non_nullable
as int,punches: null == punches ? _self.punches : punches // ignore: cast_nullable_to_non_nullable
as int,reason: freezed == reason ? _self.reason : reason // ignore: cast_nullable_to_non_nullable
as String?,at: null == at ? _self.at : at // ignore: cast_nullable_to_non_nullable
as DateTime,
  ));
}

}


/// Adds pattern-matching-related methods to [LoyaltyEntry].
extension LoyaltyEntryPatterns on LoyaltyEntry {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _LoyaltyEntry value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _LoyaltyEntry() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _LoyaltyEntry value)  $default,){
final _that = this;
switch (_that) {
case _LoyaltyEntry():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _LoyaltyEntry value)?  $default,){
final _that = this;
switch (_that) {
case _LoyaltyEntry() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( int id,  String type,  int points,  int punches,  String? reason, @UtcDateTimeConverter()  DateTime at)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _LoyaltyEntry() when $default != null:
return $default(_that.id,_that.type,_that.points,_that.punches,_that.reason,_that.at);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( int id,  String type,  int points,  int punches,  String? reason, @UtcDateTimeConverter()  DateTime at)  $default,) {final _that = this;
switch (_that) {
case _LoyaltyEntry():
return $default(_that.id,_that.type,_that.points,_that.punches,_that.reason,_that.at);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( int id,  String type,  int points,  int punches,  String? reason, @UtcDateTimeConverter()  DateTime at)?  $default,) {final _that = this;
switch (_that) {
case _LoyaltyEntry() when $default != null:
return $default(_that.id,_that.type,_that.points,_that.punches,_that.reason,_that.at);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _LoyaltyEntry implements LoyaltyEntry {
  const _LoyaltyEntry({required this.id, required this.type, this.points = 0, this.punches = 0, this.reason, @UtcDateTimeConverter() required this.at});
  factory _LoyaltyEntry.fromJson(Map<String, dynamic> json) => _$LoyaltyEntryFromJson(json);

@override final  int id;
@override final  String type;
@override@JsonKey() final  int points;
@override@JsonKey() final  int punches;
@override final  String? reason;
@override@UtcDateTimeConverter() final  DateTime at;

/// Create a copy of LoyaltyEntry
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$LoyaltyEntryCopyWith<_LoyaltyEntry> get copyWith => __$LoyaltyEntryCopyWithImpl<_LoyaltyEntry>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$LoyaltyEntryToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _LoyaltyEntry&&(identical(other.id, id) || other.id == id)&&(identical(other.type, type) || other.type == type)&&(identical(other.points, points) || other.points == points)&&(identical(other.punches, punches) || other.punches == punches)&&(identical(other.reason, reason) || other.reason == reason)&&(identical(other.at, at) || other.at == at));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,type,points,punches,reason,at);
}

@override
String toString() {
    return 'LoyaltyEntry(id: $id, type: $type, points: $points, punches: $punches, reason: $reason, at: $at)';
}


}

/// @nodoc
abstract mixin class _$LoyaltyEntryCopyWith<$Res> implements $LoyaltyEntryCopyWith<$Res> {
  factory _$LoyaltyEntryCopyWith(_LoyaltyEntry value, $Res Function(_LoyaltyEntry) _then) = __$LoyaltyEntryCopyWithImpl;
@override @useResult
$Res call({
 int id, String type, int points, int punches, String? reason,@UtcDateTimeConverter() DateTime at
});




}
/// @nodoc
class __$LoyaltyEntryCopyWithImpl<$Res>
    implements _$LoyaltyEntryCopyWith<$Res> {
  __$LoyaltyEntryCopyWithImpl(this._self, this._then);

  final _LoyaltyEntry _self;
  final $Res Function(_LoyaltyEntry) _then;

/// Create a copy of LoyaltyEntry
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? type = null,Object? points = null,Object? punches = null,Object? reason = freezed,Object? at = null,}) {
  return _then(_LoyaltyEntry(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,type: null == type ? _self.type : type // ignore: cast_nullable_to_non_nullable
as String,points: null == points ? _self.points : points // ignore: cast_nullable_to_non_nullable
as int,punches: null == punches ? _self.punches : punches // ignore: cast_nullable_to_non_nullable
as int,reason: freezed == reason ? _self.reason : reason // ignore: cast_nullable_to_non_nullable
as String?,at: null == at ? _self.at : at // ignore: cast_nullable_to_non_nullable
as DateTime,
  ));
}


}


/// @nodoc
mixin _$MembershipList {

 bool get enabled; List<MembershipCard> get memberships;
/// Create a copy of MembershipList
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$MembershipListCopyWith<MembershipList> get copyWith => _$MembershipListCopyWithImpl<MembershipList>(this as MembershipList, _$identity);

  /// Serializes this MembershipList to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as MembershipList;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is MembershipList&&(identical(other.enabled, _this.enabled) || other.enabled == _this.enabled)&&const DeepCollectionEquality().equals(other.memberships, _this.memberships));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as MembershipList;
  return Object.hash(runtimeType,_this.enabled,const DeepCollectionEquality().hash(_this.memberships));
}

@override
String toString() {
  final _this = this as MembershipList;
  return 'MembershipList(enabled: ${_this.enabled}, memberships: ${_this.memberships})';
}


}

/// @nodoc
abstract mixin class $MembershipListCopyWith<$Res>  {
  factory $MembershipListCopyWith(MembershipList value, $Res Function(MembershipList) _then) = _$MembershipListCopyWithImpl;
@useResult
$Res call({
 bool enabled, List<MembershipCard> memberships
});




}
/// @nodoc
class _$MembershipListCopyWithImpl<$Res>
    implements $MembershipListCopyWith<$Res> {
  _$MembershipListCopyWithImpl(this._self, this._then);

  final MembershipList _self;
  final $Res Function(MembershipList) _then;

/// Create a copy of MembershipList
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? enabled = null,Object? memberships = null,}) {
  return _then(MembershipList(
enabled: null == enabled ? _self.enabled : enabled // ignore: cast_nullable_to_non_nullable
as bool,memberships: null == memberships ? _self.memberships : memberships // ignore: cast_nullable_to_non_nullable
as List<MembershipCard>,
  ));
}

}


/// Adds pattern-matching-related methods to [MembershipList].
extension MembershipListPatterns on MembershipList {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _MembershipList value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _MembershipList() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _MembershipList value)  $default,){
final _that = this;
switch (_that) {
case _MembershipList():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _MembershipList value)?  $default,){
final _that = this;
switch (_that) {
case _MembershipList() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( bool enabled,  List<MembershipCard> memberships)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _MembershipList() when $default != null:
return $default(_that.enabled,_that.memberships);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( bool enabled,  List<MembershipCard> memberships)  $default,) {final _that = this;
switch (_that) {
case _MembershipList():
return $default(_that.enabled,_that.memberships);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( bool enabled,  List<MembershipCard> memberships)?  $default,) {final _that = this;
switch (_that) {
case _MembershipList() when $default != null:
return $default(_that.enabled,_that.memberships);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _MembershipList implements MembershipList {
  const _MembershipList({this.enabled = false,  List<MembershipCard> memberships = const []}): _memberships = memberships;
  factory _MembershipList.fromJson(Map<String, dynamic> json) => _$MembershipListFromJson(json);

@override@JsonKey() final  bool enabled;
 final  List<MembershipCard> _memberships;
@override@JsonKey() List<MembershipCard> get memberships {
  if (_memberships is EqualUnmodifiableListView) return _memberships;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_memberships);
}


/// Create a copy of MembershipList
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$MembershipListCopyWith<_MembershipList> get copyWith => __$MembershipListCopyWithImpl<_MembershipList>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$MembershipListToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _MembershipList&&(identical(other.enabled, enabled) || other.enabled == enabled)&&const DeepCollectionEquality().equals(other.memberships, _memberships));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,enabled,const DeepCollectionEquality().hash(_memberships));
}

@override
String toString() {
    return 'MembershipList(enabled: $enabled, memberships: $memberships)';
}


}

/// @nodoc
abstract mixin class _$MembershipListCopyWith<$Res> implements $MembershipListCopyWith<$Res> {
  factory _$MembershipListCopyWith(_MembershipList value, $Res Function(_MembershipList) _then) = __$MembershipListCopyWithImpl;
@override @useResult
$Res call({
 bool enabled, List<MembershipCard> memberships
});




}
/// @nodoc
class __$MembershipListCopyWithImpl<$Res>
    implements _$MembershipListCopyWith<$Res> {
  __$MembershipListCopyWithImpl(this._self, this._then);

  final _MembershipList _self;
  final $Res Function(_MembershipList) _then;

/// Create a copy of MembershipList
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? enabled = null,Object? memberships = null,}) {
  return _then(_MembershipList(
enabled: null == enabled ? _self.enabled : enabled // ignore: cast_nullable_to_non_nullable
as bool,memberships: null == memberships ? _self._memberships : memberships // ignore: cast_nullable_to_non_nullable
as List<MembershipCard>,
  ));
}


}


/// @nodoc
mixin _$MembershipCard {

 String get id; MembershipPlanRef get plan;/// active, paused, cancelled or expired.
 String get status; String get endsOn; String get renewAt; bool get cancelling; String? get pausedUntil; int get usesToday; int get maxUsesPerDay; List<MembershipServiceUse> get services;
/// Create a copy of MembershipCard
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$MembershipCardCopyWith<MembershipCard> get copyWith => _$MembershipCardCopyWithImpl<MembershipCard>(this as MembershipCard, _$identity);

  /// Serializes this MembershipCard to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as MembershipCard;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is MembershipCard&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.plan, _this.plan) || other.plan == _this.plan)&&(identical(other.status, _this.status) || other.status == _this.status)&&(identical(other.endsOn, _this.endsOn) || other.endsOn == _this.endsOn)&&(identical(other.renewAt, _this.renewAt) || other.renewAt == _this.renewAt)&&(identical(other.cancelling, _this.cancelling) || other.cancelling == _this.cancelling)&&(identical(other.pausedUntil, _this.pausedUntil) || other.pausedUntil == _this.pausedUntil)&&(identical(other.usesToday, _this.usesToday) || other.usesToday == _this.usesToday)&&(identical(other.maxUsesPerDay, _this.maxUsesPerDay) || other.maxUsesPerDay == _this.maxUsesPerDay)&&const DeepCollectionEquality().equals(other.services, _this.services));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as MembershipCard;
  return Object.hash(runtimeType,_this.id,_this.plan,_this.status,_this.endsOn,_this.renewAt,_this.cancelling,_this.pausedUntil,_this.usesToday,_this.maxUsesPerDay,const DeepCollectionEquality().hash(_this.services));
}

@override
String toString() {
  final _this = this as MembershipCard;
  return 'MembershipCard(id: ${_this.id}, plan: ${_this.plan}, status: ${_this.status}, endsOn: ${_this.endsOn}, renewAt: ${_this.renewAt}, cancelling: ${_this.cancelling}, pausedUntil: ${_this.pausedUntil}, usesToday: ${_this.usesToday}, maxUsesPerDay: ${_this.maxUsesPerDay}, services: ${_this.services})';
}


}

/// @nodoc
abstract mixin class $MembershipCardCopyWith<$Res>  {
  factory $MembershipCardCopyWith(MembershipCard value, $Res Function(MembershipCard) _then) = _$MembershipCardCopyWithImpl;
@useResult
$Res call({
 String id, MembershipPlanRef plan, String status, String endsOn, String renewAt, bool cancelling, String? pausedUntil, int usesToday, int maxUsesPerDay, List<MembershipServiceUse> services
});


$MembershipPlanRefCopyWith<$Res> get plan;

}
/// @nodoc
class _$MembershipCardCopyWithImpl<$Res>
    implements $MembershipCardCopyWith<$Res> {
  _$MembershipCardCopyWithImpl(this._self, this._then);

  final MembershipCard _self;
  final $Res Function(MembershipCard) _then;

/// Create a copy of MembershipCard
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? plan = null,Object? status = null,Object? endsOn = null,Object? renewAt = null,Object? cancelling = null,Object? pausedUntil = freezed,Object? usesToday = null,Object? maxUsesPerDay = null,Object? services = null,}) {
  return _then(MembershipCard(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,plan: null == plan ? _self.plan : plan // ignore: cast_nullable_to_non_nullable
as MembershipPlanRef,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,endsOn: null == endsOn ? _self.endsOn : endsOn // ignore: cast_nullable_to_non_nullable
as String,renewAt: null == renewAt ? _self.renewAt : renewAt // ignore: cast_nullable_to_non_nullable
as String,cancelling: null == cancelling ? _self.cancelling : cancelling // ignore: cast_nullable_to_non_nullable
as bool,pausedUntil: freezed == pausedUntil ? _self.pausedUntil : pausedUntil // ignore: cast_nullable_to_non_nullable
as String?,usesToday: null == usesToday ? _self.usesToday : usesToday // ignore: cast_nullable_to_non_nullable
as int,maxUsesPerDay: null == maxUsesPerDay ? _self.maxUsesPerDay : maxUsesPerDay // ignore: cast_nullable_to_non_nullable
as int,services: null == services ? _self.services : services // ignore: cast_nullable_to_non_nullable
as List<MembershipServiceUse>,
  ));
}
/// Create a copy of MembershipCard
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MembershipPlanRefCopyWith<$Res> get plan {
  
  return $MembershipPlanRefCopyWith<$Res>(_self.plan, (value) {
    return _then(_self.copyWith(plan: value));
  });
}
}


/// Adds pattern-matching-related methods to [MembershipCard].
extension MembershipCardPatterns on MembershipCard {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _MembershipCard value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _MembershipCard() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _MembershipCard value)  $default,){
final _that = this;
switch (_that) {
case _MembershipCard():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _MembershipCard value)?  $default,){
final _that = this;
switch (_that) {
case _MembershipCard() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  MembershipPlanRef plan,  String status,  String endsOn,  String renewAt,  bool cancelling,  String? pausedUntil,  int usesToday,  int maxUsesPerDay,  List<MembershipServiceUse> services)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _MembershipCard() when $default != null:
return $default(_that.id,_that.plan,_that.status,_that.endsOn,_that.renewAt,_that.cancelling,_that.pausedUntil,_that.usesToday,_that.maxUsesPerDay,_that.services);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  MembershipPlanRef plan,  String status,  String endsOn,  String renewAt,  bool cancelling,  String? pausedUntil,  int usesToday,  int maxUsesPerDay,  List<MembershipServiceUse> services)  $default,) {final _that = this;
switch (_that) {
case _MembershipCard():
return $default(_that.id,_that.plan,_that.status,_that.endsOn,_that.renewAt,_that.cancelling,_that.pausedUntil,_that.usesToday,_that.maxUsesPerDay,_that.services);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  MembershipPlanRef plan,  String status,  String endsOn,  String renewAt,  bool cancelling,  String? pausedUntil,  int usesToday,  int maxUsesPerDay,  List<MembershipServiceUse> services)?  $default,) {final _that = this;
switch (_that) {
case _MembershipCard() when $default != null:
return $default(_that.id,_that.plan,_that.status,_that.endsOn,_that.renewAt,_that.cancelling,_that.pausedUntil,_that.usesToday,_that.maxUsesPerDay,_that.services);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _MembershipCard implements MembershipCard {
  const _MembershipCard({required this.id, required this.plan, required this.status, required this.endsOn, required this.renewAt, this.cancelling = false, this.pausedUntil, this.usesToday = 0, this.maxUsesPerDay = 1,  List<MembershipServiceUse> services = const []}): _services = services;
  factory _MembershipCard.fromJson(Map<String, dynamic> json) => _$MembershipCardFromJson(json);

@override final  String id;
@override final  MembershipPlanRef plan;
/// active, paused, cancelled or expired.
@override final  String status;
@override final  String endsOn;
@override final  String renewAt;
@override@JsonKey() final  bool cancelling;
@override final  String? pausedUntil;
@override@JsonKey() final  int usesToday;
@override@JsonKey() final  int maxUsesPerDay;
 final  List<MembershipServiceUse> _services;
@override@JsonKey() List<MembershipServiceUse> get services {
  if (_services is EqualUnmodifiableListView) return _services;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_services);
}


/// Create a copy of MembershipCard
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$MembershipCardCopyWith<_MembershipCard> get copyWith => __$MembershipCardCopyWithImpl<_MembershipCard>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$MembershipCardToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _MembershipCard&&(identical(other.id, id) || other.id == id)&&(identical(other.plan, plan) || other.plan == plan)&&(identical(other.status, status) || other.status == status)&&(identical(other.endsOn, endsOn) || other.endsOn == endsOn)&&(identical(other.renewAt, renewAt) || other.renewAt == renewAt)&&(identical(other.cancelling, cancelling) || other.cancelling == cancelling)&&(identical(other.pausedUntil, pausedUntil) || other.pausedUntil == pausedUntil)&&(identical(other.usesToday, usesToday) || other.usesToday == usesToday)&&(identical(other.maxUsesPerDay, maxUsesPerDay) || other.maxUsesPerDay == maxUsesPerDay)&&const DeepCollectionEquality().equals(other.services, _services));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,plan,status,endsOn,renewAt,cancelling,pausedUntil,usesToday,maxUsesPerDay,const DeepCollectionEquality().hash(_services));
}

@override
String toString() {
    return 'MembershipCard(id: $id, plan: $plan, status: $status, endsOn: $endsOn, renewAt: $renewAt, cancelling: $cancelling, pausedUntil: $pausedUntil, usesToday: $usesToday, maxUsesPerDay: $maxUsesPerDay, services: $services)';
}


}

/// @nodoc
abstract mixin class _$MembershipCardCopyWith<$Res> implements $MembershipCardCopyWith<$Res> {
  factory _$MembershipCardCopyWith(_MembershipCard value, $Res Function(_MembershipCard) _then) = __$MembershipCardCopyWithImpl;
@override @useResult
$Res call({
 String id, MembershipPlanRef plan, String status, String endsOn, String renewAt, bool cancelling, String? pausedUntil, int usesToday, int maxUsesPerDay, List<MembershipServiceUse> services
});


@override $MembershipPlanRefCopyWith<$Res> get plan;

}
/// @nodoc
class __$MembershipCardCopyWithImpl<$Res>
    implements _$MembershipCardCopyWith<$Res> {
  __$MembershipCardCopyWithImpl(this._self, this._then);

  final _MembershipCard _self;
  final $Res Function(_MembershipCard) _then;

/// Create a copy of MembershipCard
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? plan = null,Object? status = null,Object? endsOn = null,Object? renewAt = null,Object? cancelling = null,Object? pausedUntil = freezed,Object? usesToday = null,Object? maxUsesPerDay = null,Object? services = null,}) {
  return _then(_MembershipCard(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,plan: null == plan ? _self.plan : plan // ignore: cast_nullable_to_non_nullable
as MembershipPlanRef,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,endsOn: null == endsOn ? _self.endsOn : endsOn // ignore: cast_nullable_to_non_nullable
as String,renewAt: null == renewAt ? _self.renewAt : renewAt // ignore: cast_nullable_to_non_nullable
as String,cancelling: null == cancelling ? _self.cancelling : cancelling // ignore: cast_nullable_to_non_nullable
as bool,pausedUntil: freezed == pausedUntil ? _self.pausedUntil : pausedUntil // ignore: cast_nullable_to_non_nullable
as String?,usesToday: null == usesToday ? _self.usesToday : usesToday // ignore: cast_nullable_to_non_nullable
as int,maxUsesPerDay: null == maxUsesPerDay ? _self.maxUsesPerDay : maxUsesPerDay // ignore: cast_nullable_to_non_nullable
as int,services: null == services ? _self._services : services // ignore: cast_nullable_to_non_nullable
as List<MembershipServiceUse>,
  ));
}

/// Create a copy of MembershipCard
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MembershipPlanRefCopyWith<$Res> get plan {
  
  return $MembershipPlanRefCopyWith<$Res>(_self.plan, (value) {
    return _then(_self.copyWith(plan: value));
  });
}
}


/// @nodoc
mixin _$MembershipPlanRef {

 String get id;@LocalizedConverter() LocalizedText get name; String get period;
/// Create a copy of MembershipPlanRef
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$MembershipPlanRefCopyWith<MembershipPlanRef> get copyWith => _$MembershipPlanRefCopyWithImpl<MembershipPlanRef>(this as MembershipPlanRef, _$identity);

  /// Serializes this MembershipPlanRef to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as MembershipPlanRef;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is MembershipPlanRef&&(identical(other.id, _this.id) || other.id == _this.id)&&const DeepCollectionEquality().equals(other.name, _this.name)&&(identical(other.period, _this.period) || other.period == _this.period));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as MembershipPlanRef;
  return Object.hash(runtimeType,_this.id,const DeepCollectionEquality().hash(_this.name),_this.period);
}

@override
String toString() {
  final _this = this as MembershipPlanRef;
  return 'MembershipPlanRef(id: ${_this.id}, name: ${_this.name}, period: ${_this.period})';
}


}

/// @nodoc
abstract mixin class $MembershipPlanRefCopyWith<$Res>  {
  factory $MembershipPlanRefCopyWith(MembershipPlanRef value, $Res Function(MembershipPlanRef) _then) = _$MembershipPlanRefCopyWithImpl;
@useResult
$Res call({
 String id,@LocalizedConverter() LocalizedText name, String period
});




}
/// @nodoc
class _$MembershipPlanRefCopyWithImpl<$Res>
    implements $MembershipPlanRefCopyWith<$Res> {
  _$MembershipPlanRefCopyWithImpl(this._self, this._then);

  final MembershipPlanRef _self;
  final $Res Function(MembershipPlanRef) _then;

/// Create a copy of MembershipPlanRef
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? name = null,Object? period = null,}) {
  return _then(MembershipPlanRef(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,period: null == period ? _self.period : period // ignore: cast_nullable_to_non_nullable
as String,
  ));
}

}


/// Adds pattern-matching-related methods to [MembershipPlanRef].
extension MembershipPlanRefPatterns on MembershipPlanRef {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _MembershipPlanRef value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _MembershipPlanRef() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _MembershipPlanRef value)  $default,){
final _that = this;
switch (_that) {
case _MembershipPlanRef():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _MembershipPlanRef value)?  $default,){
final _that = this;
switch (_that) {
case _MembershipPlanRef() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id, @LocalizedConverter()  LocalizedText name,  String period)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _MembershipPlanRef() when $default != null:
return $default(_that.id,_that.name,_that.period);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id, @LocalizedConverter()  LocalizedText name,  String period)  $default,) {final _that = this;
switch (_that) {
case _MembershipPlanRef():
return $default(_that.id,_that.name,_that.period);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id, @LocalizedConverter()  LocalizedText name,  String period)?  $default,) {final _that = this;
switch (_that) {
case _MembershipPlanRef() when $default != null:
return $default(_that.id,_that.name,_that.period);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _MembershipPlanRef implements MembershipPlanRef {
  const _MembershipPlanRef({required this.id, @LocalizedConverter() required  LocalizedText name, required this.period}): _name = name;
  factory _MembershipPlanRef.fromJson(Map<String, dynamic> json) => _$MembershipPlanRefFromJson(json);

@override final  String id;
 final  LocalizedText _name;
@override@LocalizedConverter() LocalizedText get name {
  if (_name is EqualUnmodifiableMapView) return _name;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_name);
}

@override final  String period;

/// Create a copy of MembershipPlanRef
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$MembershipPlanRefCopyWith<_MembershipPlanRef> get copyWith => __$MembershipPlanRefCopyWithImpl<_MembershipPlanRef>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$MembershipPlanRefToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _MembershipPlanRef&&(identical(other.id, id) || other.id == id)&&const DeepCollectionEquality().equals(other.name, _name)&&(identical(other.period, period) || other.period == period));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,const DeepCollectionEquality().hash(_name),period);
}

@override
String toString() {
    return 'MembershipPlanRef(id: $id, name: $name, period: $period)';
}


}

/// @nodoc
abstract mixin class _$MembershipPlanRefCopyWith<$Res> implements $MembershipPlanRefCopyWith<$Res> {
  factory _$MembershipPlanRefCopyWith(_MembershipPlanRef value, $Res Function(_MembershipPlanRef) _then) = __$MembershipPlanRefCopyWithImpl;
@override @useResult
$Res call({
 String id,@LocalizedConverter() LocalizedText name, String period
});




}
/// @nodoc
class __$MembershipPlanRefCopyWithImpl<$Res>
    implements _$MembershipPlanRefCopyWith<$Res> {
  __$MembershipPlanRefCopyWithImpl(this._self, this._then);

  final _MembershipPlanRef _self;
  final $Res Function(_MembershipPlanRef) _then;

/// Create a copy of MembershipPlanRef
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? name = null,Object? period = null,}) {
  return _then(_MembershipPlanRef(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self._name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,period: null == period ? _self.period : period // ignore: cast_nullable_to_non_nullable
as String,
  ));
}


}


/// @nodoc
mixin _$MembershipServiceUse {

@LocalizedConverter() LocalizedText get name; bool get unlimited; int get allowance; int get used;
/// Create a copy of MembershipServiceUse
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$MembershipServiceUseCopyWith<MembershipServiceUse> get copyWith => _$MembershipServiceUseCopyWithImpl<MembershipServiceUse>(this as MembershipServiceUse, _$identity);

  /// Serializes this MembershipServiceUse to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as MembershipServiceUse;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is MembershipServiceUse&&const DeepCollectionEquality().equals(other.name, _this.name)&&(identical(other.unlimited, _this.unlimited) || other.unlimited == _this.unlimited)&&(identical(other.allowance, _this.allowance) || other.allowance == _this.allowance)&&(identical(other.used, _this.used) || other.used == _this.used));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as MembershipServiceUse;
  return Object.hash(runtimeType,const DeepCollectionEquality().hash(_this.name),_this.unlimited,_this.allowance,_this.used);
}

@override
String toString() {
  final _this = this as MembershipServiceUse;
  return 'MembershipServiceUse(name: ${_this.name}, unlimited: ${_this.unlimited}, allowance: ${_this.allowance}, used: ${_this.used})';
}


}

/// @nodoc
abstract mixin class $MembershipServiceUseCopyWith<$Res>  {
  factory $MembershipServiceUseCopyWith(MembershipServiceUse value, $Res Function(MembershipServiceUse) _then) = _$MembershipServiceUseCopyWithImpl;
@useResult
$Res call({
@LocalizedConverter() LocalizedText name, bool unlimited, int allowance, int used
});




}
/// @nodoc
class _$MembershipServiceUseCopyWithImpl<$Res>
    implements $MembershipServiceUseCopyWith<$Res> {
  _$MembershipServiceUseCopyWithImpl(this._self, this._then);

  final MembershipServiceUse _self;
  final $Res Function(MembershipServiceUse) _then;

/// Create a copy of MembershipServiceUse
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? name = null,Object? unlimited = null,Object? allowance = null,Object? used = null,}) {
  return _then(MembershipServiceUse(
name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,unlimited: null == unlimited ? _self.unlimited : unlimited // ignore: cast_nullable_to_non_nullable
as bool,allowance: null == allowance ? _self.allowance : allowance // ignore: cast_nullable_to_non_nullable
as int,used: null == used ? _self.used : used // ignore: cast_nullable_to_non_nullable
as int,
  ));
}

}


/// Adds pattern-matching-related methods to [MembershipServiceUse].
extension MembershipServiceUsePatterns on MembershipServiceUse {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _MembershipServiceUse value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _MembershipServiceUse() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _MembershipServiceUse value)  $default,){
final _that = this;
switch (_that) {
case _MembershipServiceUse():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _MembershipServiceUse value)?  $default,){
final _that = this;
switch (_that) {
case _MembershipServiceUse() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function(@LocalizedConverter()  LocalizedText name,  bool unlimited,  int allowance,  int used)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _MembershipServiceUse() when $default != null:
return $default(_that.name,_that.unlimited,_that.allowance,_that.used);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function(@LocalizedConverter()  LocalizedText name,  bool unlimited,  int allowance,  int used)  $default,) {final _that = this;
switch (_that) {
case _MembershipServiceUse():
return $default(_that.name,_that.unlimited,_that.allowance,_that.used);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function(@LocalizedConverter()  LocalizedText name,  bool unlimited,  int allowance,  int used)?  $default,) {final _that = this;
switch (_that) {
case _MembershipServiceUse() when $default != null:
return $default(_that.name,_that.unlimited,_that.allowance,_that.used);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _MembershipServiceUse implements MembershipServiceUse {
  const _MembershipServiceUse({@LocalizedConverter() required  LocalizedText name, this.unlimited = false, this.allowance = 0, this.used = 0}): _name = name;
  factory _MembershipServiceUse.fromJson(Map<String, dynamic> json) => _$MembershipServiceUseFromJson(json);

 final  LocalizedText _name;
@override@LocalizedConverter() LocalizedText get name {
  if (_name is EqualUnmodifiableMapView) return _name;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_name);
}

@override@JsonKey() final  bool unlimited;
@override@JsonKey() final  int allowance;
@override@JsonKey() final  int used;

/// Create a copy of MembershipServiceUse
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$MembershipServiceUseCopyWith<_MembershipServiceUse> get copyWith => __$MembershipServiceUseCopyWithImpl<_MembershipServiceUse>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$MembershipServiceUseToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _MembershipServiceUse&&const DeepCollectionEquality().equals(other.name, _name)&&(identical(other.unlimited, unlimited) || other.unlimited == unlimited)&&(identical(other.allowance, allowance) || other.allowance == allowance)&&(identical(other.used, used) || other.used == used));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,const DeepCollectionEquality().hash(_name),unlimited,allowance,used);
}

@override
String toString() {
    return 'MembershipServiceUse(name: $name, unlimited: $unlimited, allowance: $allowance, used: $used)';
}


}

/// @nodoc
abstract mixin class _$MembershipServiceUseCopyWith<$Res> implements $MembershipServiceUseCopyWith<$Res> {
  factory _$MembershipServiceUseCopyWith(_MembershipServiceUse value, $Res Function(_MembershipServiceUse) _then) = __$MembershipServiceUseCopyWithImpl;
@override @useResult
$Res call({
@LocalizedConverter() LocalizedText name, bool unlimited, int allowance, int used
});




}
/// @nodoc
class __$MembershipServiceUseCopyWithImpl<$Res>
    implements _$MembershipServiceUseCopyWith<$Res> {
  __$MembershipServiceUseCopyWithImpl(this._self, this._then);

  final _MembershipServiceUse _self;
  final $Res Function(_MembershipServiceUse) _then;

/// Create a copy of MembershipServiceUse
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? name = null,Object? unlimited = null,Object? allowance = null,Object? used = null,}) {
  return _then(_MembershipServiceUse(
name: null == name ? _self._name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,unlimited: null == unlimited ? _self.unlimited : unlimited // ignore: cast_nullable_to_non_nullable
as bool,allowance: null == allowance ? _self.allowance : allowance // ignore: cast_nullable_to_non_nullable
as int,used: null == used ? _self.used : used // ignore: cast_nullable_to_non_nullable
as int,
  ));
}


}

// dart format on
