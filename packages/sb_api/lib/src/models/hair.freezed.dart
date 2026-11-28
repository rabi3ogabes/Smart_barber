// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'hair.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;

/// @nodoc
mixin _$HairStyle {

 String get id;@LocalizedConverter() LocalizedText get name;/// `hair` or `beard`.
 String get kind; String get category; bool get favourite;
/// Create a copy of HairStyle
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$HairStyleCopyWith<HairStyle> get copyWith => _$HairStyleCopyWithImpl<HairStyle>(this as HairStyle, _$identity);

  /// Serializes this HairStyle to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as HairStyle;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is HairStyle&&(identical(other.id, _this.id) || other.id == _this.id)&&const DeepCollectionEquality().equals(other.name, _this.name)&&(identical(other.kind, _this.kind) || other.kind == _this.kind)&&(identical(other.category, _this.category) || other.category == _this.category)&&(identical(other.favourite, _this.favourite) || other.favourite == _this.favourite));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as HairStyle;
  return Object.hash(runtimeType,_this.id,const DeepCollectionEquality().hash(_this.name),_this.kind,_this.category,_this.favourite);
}

@override
String toString() {
  final _this = this as HairStyle;
  return 'HairStyle(id: ${_this.id}, name: ${_this.name}, kind: ${_this.kind}, category: ${_this.category}, favourite: ${_this.favourite})';
}


}

/// @nodoc
abstract mixin class $HairStyleCopyWith<$Res>  {
  factory $HairStyleCopyWith(HairStyle value, $Res Function(HairStyle) _then) = _$HairStyleCopyWithImpl;
@useResult
$Res call({
 String id,@LocalizedConverter() LocalizedText name, String kind, String category, bool favourite
});




}
/// @nodoc
class _$HairStyleCopyWithImpl<$Res>
    implements $HairStyleCopyWith<$Res> {
  _$HairStyleCopyWithImpl(this._self, this._then);

  final HairStyle _self;
  final $Res Function(HairStyle) _then;

/// Create a copy of HairStyle
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? name = null,Object? kind = null,Object? category = null,Object? favourite = null,}) {
  return _then(HairStyle(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,kind: null == kind ? _self.kind : kind // ignore: cast_nullable_to_non_nullable
as String,category: null == category ? _self.category : category // ignore: cast_nullable_to_non_nullable
as String,favourite: null == favourite ? _self.favourite : favourite // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

}


/// Adds pattern-matching-related methods to [HairStyle].
extension HairStylePatterns on HairStyle {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _HairStyle value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _HairStyle() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _HairStyle value)  $default,){
final _that = this;
switch (_that) {
case _HairStyle():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _HairStyle value)?  $default,){
final _that = this;
switch (_that) {
case _HairStyle() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id, @LocalizedConverter()  LocalizedText name,  String kind,  String category,  bool favourite)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _HairStyle() when $default != null:
return $default(_that.id,_that.name,_that.kind,_that.category,_that.favourite);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id, @LocalizedConverter()  LocalizedText name,  String kind,  String category,  bool favourite)  $default,) {final _that = this;
switch (_that) {
case _HairStyle():
return $default(_that.id,_that.name,_that.kind,_that.category,_that.favourite);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id, @LocalizedConverter()  LocalizedText name,  String kind,  String category,  bool favourite)?  $default,) {final _that = this;
switch (_that) {
case _HairStyle() when $default != null:
return $default(_that.id,_that.name,_that.kind,_that.category,_that.favourite);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _HairStyle implements HairStyle {
  const _HairStyle({required this.id, @LocalizedConverter() required  LocalizedText name, required this.kind, required this.category, this.favourite = false}): _name = name;
  factory _HairStyle.fromJson(Map<String, dynamic> json) => _$HairStyleFromJson(json);

@override final  String id;
 final  LocalizedText _name;
@override@LocalizedConverter() LocalizedText get name {
  if (_name is EqualUnmodifiableMapView) return _name;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_name);
}

/// `hair` or `beard`.
@override final  String kind;
@override final  String category;
@override@JsonKey() final  bool favourite;

/// Create a copy of HairStyle
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$HairStyleCopyWith<_HairStyle> get copyWith => __$HairStyleCopyWithImpl<_HairStyle>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$HairStyleToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _HairStyle&&(identical(other.id, id) || other.id == id)&&const DeepCollectionEquality().equals(other.name, _name)&&(identical(other.kind, kind) || other.kind == kind)&&(identical(other.category, category) || other.category == category)&&(identical(other.favourite, favourite) || other.favourite == favourite));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,const DeepCollectionEquality().hash(_name),kind,category,favourite);
}

@override
String toString() {
    return 'HairStyle(id: $id, name: $name, kind: $kind, category: $category, favourite: $favourite)';
}


}

/// @nodoc
abstract mixin class _$HairStyleCopyWith<$Res> implements $HairStyleCopyWith<$Res> {
  factory _$HairStyleCopyWith(_HairStyle value, $Res Function(_HairStyle) _then) = __$HairStyleCopyWithImpl;
@override @useResult
$Res call({
 String id,@LocalizedConverter() LocalizedText name, String kind, String category, bool favourite
});




}
/// @nodoc
class __$HairStyleCopyWithImpl<$Res>
    implements _$HairStyleCopyWith<$Res> {
  __$HairStyleCopyWithImpl(this._self, this._then);

  final _HairStyle _self;
  final $Res Function(_HairStyle) _then;

/// Create a copy of HairStyle
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? name = null,Object? kind = null,Object? category = null,Object? favourite = null,}) {
  return _then(_HairStyle(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self._name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,kind: null == kind ? _self.kind : kind // ignore: cast_nullable_to_non_nullable
as String,category: null == category ? _self.category : category // ignore: cast_nullable_to_non_nullable
as String,favourite: null == favourite ? _self.favourite : favourite // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}


}


/// @nodoc
mixin _$HairPhoto {

 int get id; String get angle; String get url;
/// Create a copy of HairPhoto
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$HairPhotoCopyWith<HairPhoto> get copyWith => _$HairPhotoCopyWithImpl<HairPhoto>(this as HairPhoto, _$identity);

  /// Serializes this HairPhoto to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as HairPhoto;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is HairPhoto&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.angle, _this.angle) || other.angle == _this.angle)&&(identical(other.url, _this.url) || other.url == _this.url));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as HairPhoto;
  return Object.hash(runtimeType,_this.id,_this.angle,_this.url);
}

@override
String toString() {
  final _this = this as HairPhoto;
  return 'HairPhoto(id: ${_this.id}, angle: ${_this.angle}, url: ${_this.url})';
}


}

/// @nodoc
abstract mixin class $HairPhotoCopyWith<$Res>  {
  factory $HairPhotoCopyWith(HairPhoto value, $Res Function(HairPhoto) _then) = _$HairPhotoCopyWithImpl;
@useResult
$Res call({
 int id, String angle, String url
});




}
/// @nodoc
class _$HairPhotoCopyWithImpl<$Res>
    implements $HairPhotoCopyWith<$Res> {
  _$HairPhotoCopyWithImpl(this._self, this._then);

  final HairPhoto _self;
  final $Res Function(HairPhoto) _then;

/// Create a copy of HairPhoto
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? angle = null,Object? url = null,}) {
  return _then(HairPhoto(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,angle: null == angle ? _self.angle : angle // ignore: cast_nullable_to_non_nullable
as String,url: null == url ? _self.url : url // ignore: cast_nullable_to_non_nullable
as String,
  ));
}

}


/// Adds pattern-matching-related methods to [HairPhoto].
extension HairPhotoPatterns on HairPhoto {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _HairPhoto value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _HairPhoto() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _HairPhoto value)  $default,){
final _that = this;
switch (_that) {
case _HairPhoto():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _HairPhoto value)?  $default,){
final _that = this;
switch (_that) {
case _HairPhoto() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( int id,  String angle,  String url)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _HairPhoto() when $default != null:
return $default(_that.id,_that.angle,_that.url);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( int id,  String angle,  String url)  $default,) {final _that = this;
switch (_that) {
case _HairPhoto():
return $default(_that.id,_that.angle,_that.url);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( int id,  String angle,  String url)?  $default,) {final _that = this;
switch (_that) {
case _HairPhoto() when $default != null:
return $default(_that.id,_that.angle,_that.url);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _HairPhoto implements HairPhoto {
  const _HairPhoto({required this.id, required this.angle, required this.url});
  factory _HairPhoto.fromJson(Map<String, dynamic> json) => _$HairPhotoFromJson(json);

@override final  int id;
@override final  String angle;
@override final  String url;

/// Create a copy of HairPhoto
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$HairPhotoCopyWith<_HairPhoto> get copyWith => __$HairPhotoCopyWithImpl<_HairPhoto>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$HairPhotoToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _HairPhoto&&(identical(other.id, id) || other.id == id)&&(identical(other.angle, angle) || other.angle == angle)&&(identical(other.url, url) || other.url == url));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,angle,url);
}

@override
String toString() {
    return 'HairPhoto(id: $id, angle: $angle, url: $url)';
}


}

/// @nodoc
abstract mixin class _$HairPhotoCopyWith<$Res> implements $HairPhotoCopyWith<$Res> {
  factory _$HairPhotoCopyWith(_HairPhoto value, $Res Function(_HairPhoto) _then) = __$HairPhotoCopyWithImpl;
@override @useResult
$Res call({
 int id, String angle, String url
});




}
/// @nodoc
class __$HairPhotoCopyWithImpl<$Res>
    implements _$HairPhotoCopyWith<$Res> {
  __$HairPhotoCopyWithImpl(this._self, this._then);

  final _HairPhoto _self;
  final $Res Function(_HairPhoto) _then;

/// Create a copy of HairPhoto
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? angle = null,Object? url = null,}) {
  return _then(_HairPhoto(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,angle: null == angle ? _self.angle : angle // ignore: cast_nullable_to_non_nullable
as String,url: null == url ? _self.url : url // ignore: cast_nullable_to_non_nullable
as String,
  ));
}


}


/// @nodoc
mixin _$HairRecord {

 String get id;@UtcDateTimeConverter() DateTime get at; BookingBarber? get barber; HairStyle? get hairStyle; HairStyle? get beardStyle;@GuardNumbersConverter() Map<String, num> get guardNumbers; String? get lengthNotes; List<String> get productsUsed; String? get notesVisible; String? get notesPrivate; List<HairPhoto> get photos; int get photoCount; String? get booking;@LocalizedListConverter() List<LocalizedText> get services; Money? get price;
/// Create a copy of HairRecord
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$HairRecordCopyWith<HairRecord> get copyWith => _$HairRecordCopyWithImpl<HairRecord>(this as HairRecord, _$identity);

  /// Serializes this HairRecord to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as HairRecord;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is HairRecord&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.at, _this.at) || other.at == _this.at)&&(identical(other.barber, _this.barber) || other.barber == _this.barber)&&(identical(other.hairStyle, _this.hairStyle) || other.hairStyle == _this.hairStyle)&&(identical(other.beardStyle, _this.beardStyle) || other.beardStyle == _this.beardStyle)&&const DeepCollectionEquality().equals(other.guardNumbers, _this.guardNumbers)&&(identical(other.lengthNotes, _this.lengthNotes) || other.lengthNotes == _this.lengthNotes)&&const DeepCollectionEquality().equals(other.productsUsed, _this.productsUsed)&&(identical(other.notesVisible, _this.notesVisible) || other.notesVisible == _this.notesVisible)&&(identical(other.notesPrivate, _this.notesPrivate) || other.notesPrivate == _this.notesPrivate)&&const DeepCollectionEquality().equals(other.photos, _this.photos)&&(identical(other.photoCount, _this.photoCount) || other.photoCount == _this.photoCount)&&(identical(other.booking, _this.booking) || other.booking == _this.booking)&&const DeepCollectionEquality().equals(other.services, _this.services)&&(identical(other.price, _this.price) || other.price == _this.price));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as HairRecord;
  return Object.hash(runtimeType,_this.id,_this.at,_this.barber,_this.hairStyle,_this.beardStyle,const DeepCollectionEquality().hash(_this.guardNumbers),_this.lengthNotes,const DeepCollectionEquality().hash(_this.productsUsed),_this.notesVisible,_this.notesPrivate,const DeepCollectionEquality().hash(_this.photos),_this.photoCount,_this.booking,const DeepCollectionEquality().hash(_this.services),_this.price);
}

@override
String toString() {
  final _this = this as HairRecord;
  return 'HairRecord(id: ${_this.id}, at: ${_this.at}, barber: ${_this.barber}, hairStyle: ${_this.hairStyle}, beardStyle: ${_this.beardStyle}, guardNumbers: ${_this.guardNumbers}, lengthNotes: ${_this.lengthNotes}, productsUsed: ${_this.productsUsed}, notesVisible: ${_this.notesVisible}, notesPrivate: ${_this.notesPrivate}, photos: ${_this.photos}, photoCount: ${_this.photoCount}, booking: ${_this.booking}, services: ${_this.services}, price: ${_this.price})';
}


}

/// @nodoc
abstract mixin class $HairRecordCopyWith<$Res>  {
  factory $HairRecordCopyWith(HairRecord value, $Res Function(HairRecord) _then) = _$HairRecordCopyWithImpl;
@useResult
$Res call({
 String id,@UtcDateTimeConverter() DateTime at, BookingBarber? barber, HairStyle? hairStyle, HairStyle? beardStyle,@GuardNumbersConverter() Map<String, num> guardNumbers, String? lengthNotes, List<String> productsUsed, String? notesVisible, String? notesPrivate, List<HairPhoto> photos, int photoCount, String? booking,@LocalizedListConverter() List<LocalizedText> services, Money? price
});


$BookingBarberCopyWith<$Res>? get barber;$HairStyleCopyWith<$Res>? get hairStyle;$HairStyleCopyWith<$Res>? get beardStyle;$MoneyCopyWith<$Res>? get price;

}
/// @nodoc
class _$HairRecordCopyWithImpl<$Res>
    implements $HairRecordCopyWith<$Res> {
  _$HairRecordCopyWithImpl(this._self, this._then);

  final HairRecord _self;
  final $Res Function(HairRecord) _then;

/// Create a copy of HairRecord
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? at = null,Object? barber = freezed,Object? hairStyle = freezed,Object? beardStyle = freezed,Object? guardNumbers = null,Object? lengthNotes = freezed,Object? productsUsed = null,Object? notesVisible = freezed,Object? notesPrivate = freezed,Object? photos = null,Object? photoCount = null,Object? booking = freezed,Object? services = null,Object? price = freezed,}) {
  return _then(HairRecord(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,at: null == at ? _self.at : at // ignore: cast_nullable_to_non_nullable
as DateTime,barber: freezed == barber ? _self.barber : barber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,hairStyle: freezed == hairStyle ? _self.hairStyle : hairStyle // ignore: cast_nullable_to_non_nullable
as HairStyle?,beardStyle: freezed == beardStyle ? _self.beardStyle : beardStyle // ignore: cast_nullable_to_non_nullable
as HairStyle?,guardNumbers: null == guardNumbers ? _self.guardNumbers : guardNumbers // ignore: cast_nullable_to_non_nullable
as Map<String, num>,lengthNotes: freezed == lengthNotes ? _self.lengthNotes : lengthNotes // ignore: cast_nullable_to_non_nullable
as String?,productsUsed: null == productsUsed ? _self.productsUsed : productsUsed // ignore: cast_nullable_to_non_nullable
as List<String>,notesVisible: freezed == notesVisible ? _self.notesVisible : notesVisible // ignore: cast_nullable_to_non_nullable
as String?,notesPrivate: freezed == notesPrivate ? _self.notesPrivate : notesPrivate // ignore: cast_nullable_to_non_nullable
as String?,photos: null == photos ? _self.photos : photos // ignore: cast_nullable_to_non_nullable
as List<HairPhoto>,photoCount: null == photoCount ? _self.photoCount : photoCount // ignore: cast_nullable_to_non_nullable
as int,booking: freezed == booking ? _self.booking : booking // ignore: cast_nullable_to_non_nullable
as String?,services: null == services ? _self.services : services // ignore: cast_nullable_to_non_nullable
as List<LocalizedText>,price: freezed == price ? _self.price : price // ignore: cast_nullable_to_non_nullable
as Money?,
  ));
}
/// Create a copy of HairRecord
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
}/// Create a copy of HairRecord
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairStyleCopyWith<$Res>? get hairStyle {
    if (_self.hairStyle == null) {
    return null;
  }

  return $HairStyleCopyWith<$Res>(_self.hairStyle!, (value) {
    return _then(_self.copyWith(hairStyle: value));
  });
}/// Create a copy of HairRecord
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairStyleCopyWith<$Res>? get beardStyle {
    if (_self.beardStyle == null) {
    return null;
  }

  return $HairStyleCopyWith<$Res>(_self.beardStyle!, (value) {
    return _then(_self.copyWith(beardStyle: value));
  });
}/// Create a copy of HairRecord
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res>? get price {
    if (_self.price == null) {
    return null;
  }

  return $MoneyCopyWith<$Res>(_self.price!, (value) {
    return _then(_self.copyWith(price: value));
  });
}
}


/// Adds pattern-matching-related methods to [HairRecord].
extension HairRecordPatterns on HairRecord {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _HairRecord value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _HairRecord() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _HairRecord value)  $default,){
final _that = this;
switch (_that) {
case _HairRecord():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _HairRecord value)?  $default,){
final _that = this;
switch (_that) {
case _HairRecord() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id, @UtcDateTimeConverter()  DateTime at,  BookingBarber? barber,  HairStyle? hairStyle,  HairStyle? beardStyle, @GuardNumbersConverter()  Map<String, num> guardNumbers,  String? lengthNotes,  List<String> productsUsed,  String? notesVisible,  String? notesPrivate,  List<HairPhoto> photos,  int photoCount,  String? booking, @LocalizedListConverter()  List<LocalizedText> services,  Money? price)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _HairRecord() when $default != null:
return $default(_that.id,_that.at,_that.barber,_that.hairStyle,_that.beardStyle,_that.guardNumbers,_that.lengthNotes,_that.productsUsed,_that.notesVisible,_that.notesPrivate,_that.photos,_that.photoCount,_that.booking,_that.services,_that.price);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id, @UtcDateTimeConverter()  DateTime at,  BookingBarber? barber,  HairStyle? hairStyle,  HairStyle? beardStyle, @GuardNumbersConverter()  Map<String, num> guardNumbers,  String? lengthNotes,  List<String> productsUsed,  String? notesVisible,  String? notesPrivate,  List<HairPhoto> photos,  int photoCount,  String? booking, @LocalizedListConverter()  List<LocalizedText> services,  Money? price)  $default,) {final _that = this;
switch (_that) {
case _HairRecord():
return $default(_that.id,_that.at,_that.barber,_that.hairStyle,_that.beardStyle,_that.guardNumbers,_that.lengthNotes,_that.productsUsed,_that.notesVisible,_that.notesPrivate,_that.photos,_that.photoCount,_that.booking,_that.services,_that.price);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id, @UtcDateTimeConverter()  DateTime at,  BookingBarber? barber,  HairStyle? hairStyle,  HairStyle? beardStyle, @GuardNumbersConverter()  Map<String, num> guardNumbers,  String? lengthNotes,  List<String> productsUsed,  String? notesVisible,  String? notesPrivate,  List<HairPhoto> photos,  int photoCount,  String? booking, @LocalizedListConverter()  List<LocalizedText> services,  Money? price)?  $default,) {final _that = this;
switch (_that) {
case _HairRecord() when $default != null:
return $default(_that.id,_that.at,_that.barber,_that.hairStyle,_that.beardStyle,_that.guardNumbers,_that.lengthNotes,_that.productsUsed,_that.notesVisible,_that.notesPrivate,_that.photos,_that.photoCount,_that.booking,_that.services,_that.price);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _HairRecord implements HairRecord {
  const _HairRecord({required this.id, @UtcDateTimeConverter() required this.at, this.barber, this.hairStyle, this.beardStyle, @GuardNumbersConverter()  Map<String, num> guardNumbers = const {}, this.lengthNotes,  List<String> productsUsed = const [], this.notesVisible, this.notesPrivate,  List<HairPhoto> photos = const [], this.photoCount = 0, this.booking, @LocalizedListConverter()  List<LocalizedText> services = const [], this.price}): _guardNumbers = guardNumbers,_productsUsed = productsUsed,_photos = photos,_services = services;
  factory _HairRecord.fromJson(Map<String, dynamic> json) => _$HairRecordFromJson(json);

@override final  String id;
@override@UtcDateTimeConverter() final  DateTime at;
@override final  BookingBarber? barber;
@override final  HairStyle? hairStyle;
@override final  HairStyle? beardStyle;
 final  Map<String, num> _guardNumbers;
@override@JsonKey()@GuardNumbersConverter() Map<String, num> get guardNumbers {
  if (_guardNumbers is EqualUnmodifiableMapView) return _guardNumbers;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_guardNumbers);
}

@override final  String? lengthNotes;
 final  List<String> _productsUsed;
@override@JsonKey() List<String> get productsUsed {
  if (_productsUsed is EqualUnmodifiableListView) return _productsUsed;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_productsUsed);
}

@override final  String? notesVisible;
@override final  String? notesPrivate;
 final  List<HairPhoto> _photos;
@override@JsonKey() List<HairPhoto> get photos {
  if (_photos is EqualUnmodifiableListView) return _photos;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_photos);
}

@override@JsonKey() final  int photoCount;
@override final  String? booking;
 final  List<LocalizedText> _services;
@override@JsonKey()@LocalizedListConverter() List<LocalizedText> get services {
  if (_services is EqualUnmodifiableListView) return _services;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_services);
}

@override final  Money? price;

/// Create a copy of HairRecord
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$HairRecordCopyWith<_HairRecord> get copyWith => __$HairRecordCopyWithImpl<_HairRecord>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$HairRecordToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _HairRecord&&(identical(other.id, id) || other.id == id)&&(identical(other.at, at) || other.at == at)&&(identical(other.barber, barber) || other.barber == barber)&&(identical(other.hairStyle, hairStyle) || other.hairStyle == hairStyle)&&(identical(other.beardStyle, beardStyle) || other.beardStyle == beardStyle)&&const DeepCollectionEquality().equals(other.guardNumbers, _guardNumbers)&&(identical(other.lengthNotes, lengthNotes) || other.lengthNotes == lengthNotes)&&const DeepCollectionEquality().equals(other.productsUsed, _productsUsed)&&(identical(other.notesVisible, notesVisible) || other.notesVisible == notesVisible)&&(identical(other.notesPrivate, notesPrivate) || other.notesPrivate == notesPrivate)&&const DeepCollectionEquality().equals(other.photos, _photos)&&(identical(other.photoCount, photoCount) || other.photoCount == photoCount)&&(identical(other.booking, booking) || other.booking == booking)&&const DeepCollectionEquality().equals(other.services, _services)&&(identical(other.price, price) || other.price == price));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,at,barber,hairStyle,beardStyle,const DeepCollectionEquality().hash(_guardNumbers),lengthNotes,const DeepCollectionEquality().hash(_productsUsed),notesVisible,notesPrivate,const DeepCollectionEquality().hash(_photos),photoCount,booking,const DeepCollectionEquality().hash(_services),price);
}

@override
String toString() {
    return 'HairRecord(id: $id, at: $at, barber: $barber, hairStyle: $hairStyle, beardStyle: $beardStyle, guardNumbers: $guardNumbers, lengthNotes: $lengthNotes, productsUsed: $productsUsed, notesVisible: $notesVisible, notesPrivate: $notesPrivate, photos: $photos, photoCount: $photoCount, booking: $booking, services: $services, price: $price)';
}


}

/// @nodoc
abstract mixin class _$HairRecordCopyWith<$Res> implements $HairRecordCopyWith<$Res> {
  factory _$HairRecordCopyWith(_HairRecord value, $Res Function(_HairRecord) _then) = __$HairRecordCopyWithImpl;
@override @useResult
$Res call({
 String id,@UtcDateTimeConverter() DateTime at, BookingBarber? barber, HairStyle? hairStyle, HairStyle? beardStyle,@GuardNumbersConverter() Map<String, num> guardNumbers, String? lengthNotes, List<String> productsUsed, String? notesVisible, String? notesPrivate, List<HairPhoto> photos, int photoCount, String? booking,@LocalizedListConverter() List<LocalizedText> services, Money? price
});


@override $BookingBarberCopyWith<$Res>? get barber;@override $HairStyleCopyWith<$Res>? get hairStyle;@override $HairStyleCopyWith<$Res>? get beardStyle;@override $MoneyCopyWith<$Res>? get price;

}
/// @nodoc
class __$HairRecordCopyWithImpl<$Res>
    implements _$HairRecordCopyWith<$Res> {
  __$HairRecordCopyWithImpl(this._self, this._then);

  final _HairRecord _self;
  final $Res Function(_HairRecord) _then;

/// Create a copy of HairRecord
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? at = null,Object? barber = freezed,Object? hairStyle = freezed,Object? beardStyle = freezed,Object? guardNumbers = null,Object? lengthNotes = freezed,Object? productsUsed = null,Object? notesVisible = freezed,Object? notesPrivate = freezed,Object? photos = null,Object? photoCount = null,Object? booking = freezed,Object? services = null,Object? price = freezed,}) {
  return _then(_HairRecord(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,at: null == at ? _self.at : at // ignore: cast_nullable_to_non_nullable
as DateTime,barber: freezed == barber ? _self.barber : barber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,hairStyle: freezed == hairStyle ? _self.hairStyle : hairStyle // ignore: cast_nullable_to_non_nullable
as HairStyle?,beardStyle: freezed == beardStyle ? _self.beardStyle : beardStyle // ignore: cast_nullable_to_non_nullable
as HairStyle?,guardNumbers: null == guardNumbers ? _self._guardNumbers : guardNumbers // ignore: cast_nullable_to_non_nullable
as Map<String, num>,lengthNotes: freezed == lengthNotes ? _self.lengthNotes : lengthNotes // ignore: cast_nullable_to_non_nullable
as String?,productsUsed: null == productsUsed ? _self._productsUsed : productsUsed // ignore: cast_nullable_to_non_nullable
as List<String>,notesVisible: freezed == notesVisible ? _self.notesVisible : notesVisible // ignore: cast_nullable_to_non_nullable
as String?,notesPrivate: freezed == notesPrivate ? _self.notesPrivate : notesPrivate // ignore: cast_nullable_to_non_nullable
as String?,photos: null == photos ? _self._photos : photos // ignore: cast_nullable_to_non_nullable
as List<HairPhoto>,photoCount: null == photoCount ? _self.photoCount : photoCount // ignore: cast_nullable_to_non_nullable
as int,booking: freezed == booking ? _self.booking : booking // ignore: cast_nullable_to_non_nullable
as String?,services: null == services ? _self._services : services // ignore: cast_nullable_to_non_nullable
as List<LocalizedText>,price: freezed == price ? _self.price : price // ignore: cast_nullable_to_non_nullable
as Money?,
  ));
}

/// Create a copy of HairRecord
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
}/// Create a copy of HairRecord
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairStyleCopyWith<$Res>? get hairStyle {
    if (_self.hairStyle == null) {
    return null;
  }

  return $HairStyleCopyWith<$Res>(_self.hairStyle!, (value) {
    return _then(_self.copyWith(hairStyle: value));
  });
}/// Create a copy of HairRecord
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairStyleCopyWith<$Res>? get beardStyle {
    if (_self.beardStyle == null) {
    return null;
  }

  return $HairStyleCopyWith<$Res>(_self.beardStyle!, (value) {
    return _then(_self.copyWith(beardStyle: value));
  });
}/// Create a copy of HairRecord
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res>? get price {
    if (_self.price == null) {
    return null;
  }

  return $MoneyCopyWith<$Res>(_self.price!, (value) {
    return _then(_self.copyWith(price: value));
  });
}
}


/// @nodoc
mixin _$SuggestedSlot {

@UtcDateTimeConverter() DateTime get startsAt; String get date; String get time; List<String> get barbers;
/// Create a copy of SuggestedSlot
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$SuggestedSlotCopyWith<SuggestedSlot> get copyWith => _$SuggestedSlotCopyWithImpl<SuggestedSlot>(this as SuggestedSlot, _$identity);

  /// Serializes this SuggestedSlot to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as SuggestedSlot;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is SuggestedSlot&&(identical(other.startsAt, _this.startsAt) || other.startsAt == _this.startsAt)&&(identical(other.date, _this.date) || other.date == _this.date)&&(identical(other.time, _this.time) || other.time == _this.time)&&const DeepCollectionEquality().equals(other.barbers, _this.barbers));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as SuggestedSlot;
  return Object.hash(runtimeType,_this.startsAt,_this.date,_this.time,const DeepCollectionEquality().hash(_this.barbers));
}

@override
String toString() {
  final _this = this as SuggestedSlot;
  return 'SuggestedSlot(startsAt: ${_this.startsAt}, date: ${_this.date}, time: ${_this.time}, barbers: ${_this.barbers})';
}


}

/// @nodoc
abstract mixin class $SuggestedSlotCopyWith<$Res>  {
  factory $SuggestedSlotCopyWith(SuggestedSlot value, $Res Function(SuggestedSlot) _then) = _$SuggestedSlotCopyWithImpl;
@useResult
$Res call({
@UtcDateTimeConverter() DateTime startsAt, String date, String time, List<String> barbers
});




}
/// @nodoc
class _$SuggestedSlotCopyWithImpl<$Res>
    implements $SuggestedSlotCopyWith<$Res> {
  _$SuggestedSlotCopyWithImpl(this._self, this._then);

  final SuggestedSlot _self;
  final $Res Function(SuggestedSlot) _then;

/// Create a copy of SuggestedSlot
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? startsAt = null,Object? date = null,Object? time = null,Object? barbers = null,}) {
  return _then(SuggestedSlot(
startsAt: null == startsAt ? _self.startsAt : startsAt // ignore: cast_nullable_to_non_nullable
as DateTime,date: null == date ? _self.date : date // ignore: cast_nullable_to_non_nullable
as String,time: null == time ? _self.time : time // ignore: cast_nullable_to_non_nullable
as String,barbers: null == barbers ? _self.barbers : barbers // ignore: cast_nullable_to_non_nullable
as List<String>,
  ));
}

}


/// Adds pattern-matching-related methods to [SuggestedSlot].
extension SuggestedSlotPatterns on SuggestedSlot {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _SuggestedSlot value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _SuggestedSlot() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _SuggestedSlot value)  $default,){
final _that = this;
switch (_that) {
case _SuggestedSlot():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _SuggestedSlot value)?  $default,){
final _that = this;
switch (_that) {
case _SuggestedSlot() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function(@UtcDateTimeConverter()  DateTime startsAt,  String date,  String time,  List<String> barbers)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _SuggestedSlot() when $default != null:
return $default(_that.startsAt,_that.date,_that.time,_that.barbers);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function(@UtcDateTimeConverter()  DateTime startsAt,  String date,  String time,  List<String> barbers)  $default,) {final _that = this;
switch (_that) {
case _SuggestedSlot():
return $default(_that.startsAt,_that.date,_that.time,_that.barbers);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function(@UtcDateTimeConverter()  DateTime startsAt,  String date,  String time,  List<String> barbers)?  $default,) {final _that = this;
switch (_that) {
case _SuggestedSlot() when $default != null:
return $default(_that.startsAt,_that.date,_that.time,_that.barbers);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _SuggestedSlot implements SuggestedSlot {
  const _SuggestedSlot({@UtcDateTimeConverter() required this.startsAt, required this.date, required this.time,  List<String> barbers = const []}): _barbers = barbers;
  factory _SuggestedSlot.fromJson(Map<String, dynamic> json) => _$SuggestedSlotFromJson(json);

@override@UtcDateTimeConverter() final  DateTime startsAt;
@override final  String date;
@override final  String time;
 final  List<String> _barbers;
@override@JsonKey() List<String> get barbers {
  if (_barbers is EqualUnmodifiableListView) return _barbers;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_barbers);
}


/// Create a copy of SuggestedSlot
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$SuggestedSlotCopyWith<_SuggestedSlot> get copyWith => __$SuggestedSlotCopyWithImpl<_SuggestedSlot>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$SuggestedSlotToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _SuggestedSlot&&(identical(other.startsAt, startsAt) || other.startsAt == startsAt)&&(identical(other.date, date) || other.date == date)&&(identical(other.time, time) || other.time == time)&&const DeepCollectionEquality().equals(other.barbers, _barbers));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,startsAt,date,time,const DeepCollectionEquality().hash(_barbers));
}

@override
String toString() {
    return 'SuggestedSlot(startsAt: $startsAt, date: $date, time: $time, barbers: $barbers)';
}


}

/// @nodoc
abstract mixin class _$SuggestedSlotCopyWith<$Res> implements $SuggestedSlotCopyWith<$Res> {
  factory _$SuggestedSlotCopyWith(_SuggestedSlot value, $Res Function(_SuggestedSlot) _then) = __$SuggestedSlotCopyWithImpl;
@override @useResult
$Res call({
@UtcDateTimeConverter() DateTime startsAt, String date, String time, List<String> barbers
});




}
/// @nodoc
class __$SuggestedSlotCopyWithImpl<$Res>
    implements _$SuggestedSlotCopyWith<$Res> {
  __$SuggestedSlotCopyWithImpl(this._self, this._then);

  final _SuggestedSlot _self;
  final $Res Function(_SuggestedSlot) _then;

/// Create a copy of SuggestedSlot
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? startsAt = null,Object? date = null,Object? time = null,Object? barbers = null,}) {
  return _then(_SuggestedSlot(
startsAt: null == startsAt ? _self.startsAt : startsAt // ignore: cast_nullable_to_non_nullable
as DateTime,date: null == date ? _self.date : date // ignore: cast_nullable_to_non_nullable
as String,time: null == time ? _self.time : time // ignore: cast_nullable_to_non_nullable
as String,barbers: null == barbers ? _self._barbers : barbers // ignore: cast_nullable_to_non_nullable
as List<String>,
  ));
}


}


/// @nodoc
mixin _$SameAsLastTime {

 String get booking; String get branch; String get timezone;@UtcDateTimeConverter() DateTime get lastVisitAt; BookingBarber? get barber; List<String> get services; List<String> get addons; List<String> get bundles;@LocalizedListConverter() List<LocalizedText> get names; bool get sameBarberAvailable; HairStyle? get hairStyle; HairStyle? get beardStyle; List<SuggestedSlot> get suggestedSlots;
/// Create a copy of SameAsLastTime
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$SameAsLastTimeCopyWith<SameAsLastTime> get copyWith => _$SameAsLastTimeCopyWithImpl<SameAsLastTime>(this as SameAsLastTime, _$identity);

  /// Serializes this SameAsLastTime to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as SameAsLastTime;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is SameAsLastTime&&(identical(other.booking, _this.booking) || other.booking == _this.booking)&&(identical(other.branch, _this.branch) || other.branch == _this.branch)&&(identical(other.timezone, _this.timezone) || other.timezone == _this.timezone)&&(identical(other.lastVisitAt, _this.lastVisitAt) || other.lastVisitAt == _this.lastVisitAt)&&(identical(other.barber, _this.barber) || other.barber == _this.barber)&&const DeepCollectionEquality().equals(other.services, _this.services)&&const DeepCollectionEquality().equals(other.addons, _this.addons)&&const DeepCollectionEquality().equals(other.bundles, _this.bundles)&&const DeepCollectionEquality().equals(other.names, _this.names)&&(identical(other.sameBarberAvailable, _this.sameBarberAvailable) || other.sameBarberAvailable == _this.sameBarberAvailable)&&(identical(other.hairStyle, _this.hairStyle) || other.hairStyle == _this.hairStyle)&&(identical(other.beardStyle, _this.beardStyle) || other.beardStyle == _this.beardStyle)&&const DeepCollectionEquality().equals(other.suggestedSlots, _this.suggestedSlots));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as SameAsLastTime;
  return Object.hash(runtimeType,_this.booking,_this.branch,_this.timezone,_this.lastVisitAt,_this.barber,const DeepCollectionEquality().hash(_this.services),const DeepCollectionEquality().hash(_this.addons),const DeepCollectionEquality().hash(_this.bundles),const DeepCollectionEquality().hash(_this.names),_this.sameBarberAvailable,_this.hairStyle,_this.beardStyle,const DeepCollectionEquality().hash(_this.suggestedSlots));
}

@override
String toString() {
  final _this = this as SameAsLastTime;
  return 'SameAsLastTime(booking: ${_this.booking}, branch: ${_this.branch}, timezone: ${_this.timezone}, lastVisitAt: ${_this.lastVisitAt}, barber: ${_this.barber}, services: ${_this.services}, addons: ${_this.addons}, bundles: ${_this.bundles}, names: ${_this.names}, sameBarberAvailable: ${_this.sameBarberAvailable}, hairStyle: ${_this.hairStyle}, beardStyle: ${_this.beardStyle}, suggestedSlots: ${_this.suggestedSlots})';
}


}

/// @nodoc
abstract mixin class $SameAsLastTimeCopyWith<$Res>  {
  factory $SameAsLastTimeCopyWith(SameAsLastTime value, $Res Function(SameAsLastTime) _then) = _$SameAsLastTimeCopyWithImpl;
@useResult
$Res call({
 String booking, String branch, String timezone,@UtcDateTimeConverter() DateTime lastVisitAt, BookingBarber? barber, List<String> services, List<String> addons, List<String> bundles,@LocalizedListConverter() List<LocalizedText> names, bool sameBarberAvailable, HairStyle? hairStyle, HairStyle? beardStyle, List<SuggestedSlot> suggestedSlots
});


$BookingBarberCopyWith<$Res>? get barber;$HairStyleCopyWith<$Res>? get hairStyle;$HairStyleCopyWith<$Res>? get beardStyle;

}
/// @nodoc
class _$SameAsLastTimeCopyWithImpl<$Res>
    implements $SameAsLastTimeCopyWith<$Res> {
  _$SameAsLastTimeCopyWithImpl(this._self, this._then);

  final SameAsLastTime _self;
  final $Res Function(SameAsLastTime) _then;

/// Create a copy of SameAsLastTime
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? booking = null,Object? branch = null,Object? timezone = null,Object? lastVisitAt = null,Object? barber = freezed,Object? services = null,Object? addons = null,Object? bundles = null,Object? names = null,Object? sameBarberAvailable = null,Object? hairStyle = freezed,Object? beardStyle = freezed,Object? suggestedSlots = null,}) {
  return _then(SameAsLastTime(
booking: null == booking ? _self.booking : booking // ignore: cast_nullable_to_non_nullable
as String,branch: null == branch ? _self.branch : branch // ignore: cast_nullable_to_non_nullable
as String,timezone: null == timezone ? _self.timezone : timezone // ignore: cast_nullable_to_non_nullable
as String,lastVisitAt: null == lastVisitAt ? _self.lastVisitAt : lastVisitAt // ignore: cast_nullable_to_non_nullable
as DateTime,barber: freezed == barber ? _self.barber : barber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,services: null == services ? _self.services : services // ignore: cast_nullable_to_non_nullable
as List<String>,addons: null == addons ? _self.addons : addons // ignore: cast_nullable_to_non_nullable
as List<String>,bundles: null == bundles ? _self.bundles : bundles // ignore: cast_nullable_to_non_nullable
as List<String>,names: null == names ? _self.names : names // ignore: cast_nullable_to_non_nullable
as List<LocalizedText>,sameBarberAvailable: null == sameBarberAvailable ? _self.sameBarberAvailable : sameBarberAvailable // ignore: cast_nullable_to_non_nullable
as bool,hairStyle: freezed == hairStyle ? _self.hairStyle : hairStyle // ignore: cast_nullable_to_non_nullable
as HairStyle?,beardStyle: freezed == beardStyle ? _self.beardStyle : beardStyle // ignore: cast_nullable_to_non_nullable
as HairStyle?,suggestedSlots: null == suggestedSlots ? _self.suggestedSlots : suggestedSlots // ignore: cast_nullable_to_non_nullable
as List<SuggestedSlot>,
  ));
}
/// Create a copy of SameAsLastTime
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
}/// Create a copy of SameAsLastTime
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairStyleCopyWith<$Res>? get hairStyle {
    if (_self.hairStyle == null) {
    return null;
  }

  return $HairStyleCopyWith<$Res>(_self.hairStyle!, (value) {
    return _then(_self.copyWith(hairStyle: value));
  });
}/// Create a copy of SameAsLastTime
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairStyleCopyWith<$Res>? get beardStyle {
    if (_self.beardStyle == null) {
    return null;
  }

  return $HairStyleCopyWith<$Res>(_self.beardStyle!, (value) {
    return _then(_self.copyWith(beardStyle: value));
  });
}
}


/// Adds pattern-matching-related methods to [SameAsLastTime].
extension SameAsLastTimePatterns on SameAsLastTime {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _SameAsLastTime value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _SameAsLastTime() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _SameAsLastTime value)  $default,){
final _that = this;
switch (_that) {
case _SameAsLastTime():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _SameAsLastTime value)?  $default,){
final _that = this;
switch (_that) {
case _SameAsLastTime() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String booking,  String branch,  String timezone, @UtcDateTimeConverter()  DateTime lastVisitAt,  BookingBarber? barber,  List<String> services,  List<String> addons,  List<String> bundles, @LocalizedListConverter()  List<LocalizedText> names,  bool sameBarberAvailable,  HairStyle? hairStyle,  HairStyle? beardStyle,  List<SuggestedSlot> suggestedSlots)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _SameAsLastTime() when $default != null:
return $default(_that.booking,_that.branch,_that.timezone,_that.lastVisitAt,_that.barber,_that.services,_that.addons,_that.bundles,_that.names,_that.sameBarberAvailable,_that.hairStyle,_that.beardStyle,_that.suggestedSlots);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String booking,  String branch,  String timezone, @UtcDateTimeConverter()  DateTime lastVisitAt,  BookingBarber? barber,  List<String> services,  List<String> addons,  List<String> bundles, @LocalizedListConverter()  List<LocalizedText> names,  bool sameBarberAvailable,  HairStyle? hairStyle,  HairStyle? beardStyle,  List<SuggestedSlot> suggestedSlots)  $default,) {final _that = this;
switch (_that) {
case _SameAsLastTime():
return $default(_that.booking,_that.branch,_that.timezone,_that.lastVisitAt,_that.barber,_that.services,_that.addons,_that.bundles,_that.names,_that.sameBarberAvailable,_that.hairStyle,_that.beardStyle,_that.suggestedSlots);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String booking,  String branch,  String timezone, @UtcDateTimeConverter()  DateTime lastVisitAt,  BookingBarber? barber,  List<String> services,  List<String> addons,  List<String> bundles, @LocalizedListConverter()  List<LocalizedText> names,  bool sameBarberAvailable,  HairStyle? hairStyle,  HairStyle? beardStyle,  List<SuggestedSlot> suggestedSlots)?  $default,) {final _that = this;
switch (_that) {
case _SameAsLastTime() when $default != null:
return $default(_that.booking,_that.branch,_that.timezone,_that.lastVisitAt,_that.barber,_that.services,_that.addons,_that.bundles,_that.names,_that.sameBarberAvailable,_that.hairStyle,_that.beardStyle,_that.suggestedSlots);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _SameAsLastTime implements SameAsLastTime {
  const _SameAsLastTime({required this.booking, required this.branch, required this.timezone, @UtcDateTimeConverter() required this.lastVisitAt, this.barber,  List<String> services = const [],  List<String> addons = const [],  List<String> bundles = const [], @LocalizedListConverter()  List<LocalizedText> names = const [], this.sameBarberAvailable = false, this.hairStyle, this.beardStyle,  List<SuggestedSlot> suggestedSlots = const []}): _services = services,_addons = addons,_bundles = bundles,_names = names,_suggestedSlots = suggestedSlots;
  factory _SameAsLastTime.fromJson(Map<String, dynamic> json) => _$SameAsLastTimeFromJson(json);

@override final  String booking;
@override final  String branch;
@override final  String timezone;
@override@UtcDateTimeConverter() final  DateTime lastVisitAt;
@override final  BookingBarber? barber;
 final  List<String> _services;
@override@JsonKey() List<String> get services {
  if (_services is EqualUnmodifiableListView) return _services;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_services);
}

 final  List<String> _addons;
@override@JsonKey() List<String> get addons {
  if (_addons is EqualUnmodifiableListView) return _addons;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_addons);
}

 final  List<String> _bundles;
@override@JsonKey() List<String> get bundles {
  if (_bundles is EqualUnmodifiableListView) return _bundles;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_bundles);
}

 final  List<LocalizedText> _names;
@override@JsonKey()@LocalizedListConverter() List<LocalizedText> get names {
  if (_names is EqualUnmodifiableListView) return _names;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_names);
}

@override@JsonKey() final  bool sameBarberAvailable;
@override final  HairStyle? hairStyle;
@override final  HairStyle? beardStyle;
 final  List<SuggestedSlot> _suggestedSlots;
@override@JsonKey() List<SuggestedSlot> get suggestedSlots {
  if (_suggestedSlots is EqualUnmodifiableListView) return _suggestedSlots;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_suggestedSlots);
}


/// Create a copy of SameAsLastTime
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$SameAsLastTimeCopyWith<_SameAsLastTime> get copyWith => __$SameAsLastTimeCopyWithImpl<_SameAsLastTime>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$SameAsLastTimeToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _SameAsLastTime&&(identical(other.booking, booking) || other.booking == booking)&&(identical(other.branch, branch) || other.branch == branch)&&(identical(other.timezone, timezone) || other.timezone == timezone)&&(identical(other.lastVisitAt, lastVisitAt) || other.lastVisitAt == lastVisitAt)&&(identical(other.barber, barber) || other.barber == barber)&&const DeepCollectionEquality().equals(other.services, _services)&&const DeepCollectionEquality().equals(other.addons, _addons)&&const DeepCollectionEquality().equals(other.bundles, _bundles)&&const DeepCollectionEquality().equals(other.names, _names)&&(identical(other.sameBarberAvailable, sameBarberAvailable) || other.sameBarberAvailable == sameBarberAvailable)&&(identical(other.hairStyle, hairStyle) || other.hairStyle == hairStyle)&&(identical(other.beardStyle, beardStyle) || other.beardStyle == beardStyle)&&const DeepCollectionEquality().equals(other.suggestedSlots, _suggestedSlots));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,booking,branch,timezone,lastVisitAt,barber,const DeepCollectionEquality().hash(_services),const DeepCollectionEquality().hash(_addons),const DeepCollectionEquality().hash(_bundles),const DeepCollectionEquality().hash(_names),sameBarberAvailable,hairStyle,beardStyle,const DeepCollectionEquality().hash(_suggestedSlots));
}

@override
String toString() {
    return 'SameAsLastTime(booking: $booking, branch: $branch, timezone: $timezone, lastVisitAt: $lastVisitAt, barber: $barber, services: $services, addons: $addons, bundles: $bundles, names: $names, sameBarberAvailable: $sameBarberAvailable, hairStyle: $hairStyle, beardStyle: $beardStyle, suggestedSlots: $suggestedSlots)';
}


}

/// @nodoc
abstract mixin class _$SameAsLastTimeCopyWith<$Res> implements $SameAsLastTimeCopyWith<$Res> {
  factory _$SameAsLastTimeCopyWith(_SameAsLastTime value, $Res Function(_SameAsLastTime) _then) = __$SameAsLastTimeCopyWithImpl;
@override @useResult
$Res call({
 String booking, String branch, String timezone,@UtcDateTimeConverter() DateTime lastVisitAt, BookingBarber? barber, List<String> services, List<String> addons, List<String> bundles,@LocalizedListConverter() List<LocalizedText> names, bool sameBarberAvailable, HairStyle? hairStyle, HairStyle? beardStyle, List<SuggestedSlot> suggestedSlots
});


@override $BookingBarberCopyWith<$Res>? get barber;@override $HairStyleCopyWith<$Res>? get hairStyle;@override $HairStyleCopyWith<$Res>? get beardStyle;

}
/// @nodoc
class __$SameAsLastTimeCopyWithImpl<$Res>
    implements _$SameAsLastTimeCopyWith<$Res> {
  __$SameAsLastTimeCopyWithImpl(this._self, this._then);

  final _SameAsLastTime _self;
  final $Res Function(_SameAsLastTime) _then;

/// Create a copy of SameAsLastTime
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? booking = null,Object? branch = null,Object? timezone = null,Object? lastVisitAt = null,Object? barber = freezed,Object? services = null,Object? addons = null,Object? bundles = null,Object? names = null,Object? sameBarberAvailable = null,Object? hairStyle = freezed,Object? beardStyle = freezed,Object? suggestedSlots = null,}) {
  return _then(_SameAsLastTime(
booking: null == booking ? _self.booking : booking // ignore: cast_nullable_to_non_nullable
as String,branch: null == branch ? _self.branch : branch // ignore: cast_nullable_to_non_nullable
as String,timezone: null == timezone ? _self.timezone : timezone // ignore: cast_nullable_to_non_nullable
as String,lastVisitAt: null == lastVisitAt ? _self.lastVisitAt : lastVisitAt // ignore: cast_nullable_to_non_nullable
as DateTime,barber: freezed == barber ? _self.barber : barber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,services: null == services ? _self._services : services // ignore: cast_nullable_to_non_nullable
as List<String>,addons: null == addons ? _self._addons : addons // ignore: cast_nullable_to_non_nullable
as List<String>,bundles: null == bundles ? _self._bundles : bundles // ignore: cast_nullable_to_non_nullable
as List<String>,names: null == names ? _self._names : names // ignore: cast_nullable_to_non_nullable
as List<LocalizedText>,sameBarberAvailable: null == sameBarberAvailable ? _self.sameBarberAvailable : sameBarberAvailable // ignore: cast_nullable_to_non_nullable
as bool,hairStyle: freezed == hairStyle ? _self.hairStyle : hairStyle // ignore: cast_nullable_to_non_nullable
as HairStyle?,beardStyle: freezed == beardStyle ? _self.beardStyle : beardStyle // ignore: cast_nullable_to_non_nullable
as HairStyle?,suggestedSlots: null == suggestedSlots ? _self._suggestedSlots : suggestedSlots // ignore: cast_nullable_to_non_nullable
as List<SuggestedSlot>,
  ));
}

/// Create a copy of SameAsLastTime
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
}/// Create a copy of SameAsLastTime
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairStyleCopyWith<$Res>? get hairStyle {
    if (_self.hairStyle == null) {
    return null;
  }

  return $HairStyleCopyWith<$Res>(_self.hairStyle!, (value) {
    return _then(_self.copyWith(hairStyle: value));
  });
}/// Create a copy of SameAsLastTime
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairStyleCopyWith<$Res>? get beardStyle {
    if (_self.beardStyle == null) {
    return null;
  }

  return $HairStyleCopyWith<$Res>(_self.beardStyle!, (value) {
    return _then(_self.copyWith(beardStyle: value));
  });
}
}


/// @nodoc
mixin _$PhotoConsent {

 bool get granted; String get policyVersion;
/// Create a copy of PhotoConsent
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$PhotoConsentCopyWith<PhotoConsent> get copyWith => _$PhotoConsentCopyWithImpl<PhotoConsent>(this as PhotoConsent, _$identity);

  /// Serializes this PhotoConsent to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as PhotoConsent;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is PhotoConsent&&(identical(other.granted, _this.granted) || other.granted == _this.granted)&&(identical(other.policyVersion, _this.policyVersion) || other.policyVersion == _this.policyVersion));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as PhotoConsent;
  return Object.hash(runtimeType,_this.granted,_this.policyVersion);
}

@override
String toString() {
  final _this = this as PhotoConsent;
  return 'PhotoConsent(granted: ${_this.granted}, policyVersion: ${_this.policyVersion})';
}


}

/// @nodoc
abstract mixin class $PhotoConsentCopyWith<$Res>  {
  factory $PhotoConsentCopyWith(PhotoConsent value, $Res Function(PhotoConsent) _then) = _$PhotoConsentCopyWithImpl;
@useResult
$Res call({
 bool granted, String policyVersion
});




}
/// @nodoc
class _$PhotoConsentCopyWithImpl<$Res>
    implements $PhotoConsentCopyWith<$Res> {
  _$PhotoConsentCopyWithImpl(this._self, this._then);

  final PhotoConsent _self;
  final $Res Function(PhotoConsent) _then;

/// Create a copy of PhotoConsent
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? granted = null,Object? policyVersion = null,}) {
  return _then(PhotoConsent(
granted: null == granted ? _self.granted : granted // ignore: cast_nullable_to_non_nullable
as bool,policyVersion: null == policyVersion ? _self.policyVersion : policyVersion // ignore: cast_nullable_to_non_nullable
as String,
  ));
}

}


/// Adds pattern-matching-related methods to [PhotoConsent].
extension PhotoConsentPatterns on PhotoConsent {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _PhotoConsent value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _PhotoConsent() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _PhotoConsent value)  $default,){
final _that = this;
switch (_that) {
case _PhotoConsent():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _PhotoConsent value)?  $default,){
final _that = this;
switch (_that) {
case _PhotoConsent() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( bool granted,  String policyVersion)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _PhotoConsent() when $default != null:
return $default(_that.granted,_that.policyVersion);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( bool granted,  String policyVersion)  $default,) {final _that = this;
switch (_that) {
case _PhotoConsent():
return $default(_that.granted,_that.policyVersion);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( bool granted,  String policyVersion)?  $default,) {final _that = this;
switch (_that) {
case _PhotoConsent() when $default != null:
return $default(_that.granted,_that.policyVersion);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _PhotoConsent implements PhotoConsent {
  const _PhotoConsent({required this.granted, required this.policyVersion});
  factory _PhotoConsent.fromJson(Map<String, dynamic> json) => _$PhotoConsentFromJson(json);

@override final  bool granted;
@override final  String policyVersion;

/// Create a copy of PhotoConsent
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$PhotoConsentCopyWith<_PhotoConsent> get copyWith => __$PhotoConsentCopyWithImpl<_PhotoConsent>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$PhotoConsentToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _PhotoConsent&&(identical(other.granted, granted) || other.granted == granted)&&(identical(other.policyVersion, policyVersion) || other.policyVersion == policyVersion));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,granted,policyVersion);
}

@override
String toString() {
    return 'PhotoConsent(granted: $granted, policyVersion: $policyVersion)';
}


}

/// @nodoc
abstract mixin class _$PhotoConsentCopyWith<$Res> implements $PhotoConsentCopyWith<$Res> {
  factory _$PhotoConsentCopyWith(_PhotoConsent value, $Res Function(_PhotoConsent) _then) = __$PhotoConsentCopyWithImpl;
@override @useResult
$Res call({
 bool granted, String policyVersion
});




}
/// @nodoc
class __$PhotoConsentCopyWithImpl<$Res>
    implements _$PhotoConsentCopyWith<$Res> {
  __$PhotoConsentCopyWithImpl(this._self, this._then);

  final _PhotoConsent _self;
  final $Res Function(_PhotoConsent) _then;

/// Create a copy of PhotoConsent
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? granted = null,Object? policyVersion = null,}) {
  return _then(_PhotoConsent(
granted: null == granted ? _self.granted : granted // ignore: cast_nullable_to_non_nullable
as bool,policyVersion: null == policyVersion ? _self.policyVersion : policyVersion // ignore: cast_nullable_to_non_nullable
as String,
  ));
}


}

// dart format on
