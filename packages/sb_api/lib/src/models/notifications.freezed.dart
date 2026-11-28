// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'notifications.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;

/// @nodoc
mixin _$AppNotification {

 String get id; String get event; String get title; String get body; String? get link; bool get read;@UtcDateTimeOrNullConverter() DateTime? get createdAt;
/// Create a copy of AppNotification
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$AppNotificationCopyWith<AppNotification> get copyWith => _$AppNotificationCopyWithImpl<AppNotification>(this as AppNotification, _$identity);

  /// Serializes this AppNotification to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as AppNotification;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is AppNotification&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.event, _this.event) || other.event == _this.event)&&(identical(other.title, _this.title) || other.title == _this.title)&&(identical(other.body, _this.body) || other.body == _this.body)&&(identical(other.link, _this.link) || other.link == _this.link)&&(identical(other.read, _this.read) || other.read == _this.read)&&(identical(other.createdAt, _this.createdAt) || other.createdAt == _this.createdAt));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as AppNotification;
  return Object.hash(runtimeType,_this.id,_this.event,_this.title,_this.body,_this.link,_this.read,_this.createdAt);
}

@override
String toString() {
  final _this = this as AppNotification;
  return 'AppNotification(id: ${_this.id}, event: ${_this.event}, title: ${_this.title}, body: ${_this.body}, link: ${_this.link}, read: ${_this.read}, createdAt: ${_this.createdAt})';
}


}

/// @nodoc
abstract mixin class $AppNotificationCopyWith<$Res>  {
  factory $AppNotificationCopyWith(AppNotification value, $Res Function(AppNotification) _then) = _$AppNotificationCopyWithImpl;
@useResult
$Res call({
 String id, String event, String title, String body, String? link, bool read,@UtcDateTimeOrNullConverter() DateTime? createdAt
});




}
/// @nodoc
class _$AppNotificationCopyWithImpl<$Res>
    implements $AppNotificationCopyWith<$Res> {
  _$AppNotificationCopyWithImpl(this._self, this._then);

  final AppNotification _self;
  final $Res Function(AppNotification) _then;

/// Create a copy of AppNotification
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? event = null,Object? title = null,Object? body = null,Object? link = freezed,Object? read = null,Object? createdAt = freezed,}) {
  return _then(AppNotification(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,event: null == event ? _self.event : event // ignore: cast_nullable_to_non_nullable
as String,title: null == title ? _self.title : title // ignore: cast_nullable_to_non_nullable
as String,body: null == body ? _self.body : body // ignore: cast_nullable_to_non_nullable
as String,link: freezed == link ? _self.link : link // ignore: cast_nullable_to_non_nullable
as String?,read: null == read ? _self.read : read // ignore: cast_nullable_to_non_nullable
as bool,createdAt: freezed == createdAt ? _self.createdAt : createdAt // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}

}


/// Adds pattern-matching-related methods to [AppNotification].
extension AppNotificationPatterns on AppNotification {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _AppNotification value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _AppNotification() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _AppNotification value)  $default,){
final _that = this;
switch (_that) {
case _AppNotification():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _AppNotification value)?  $default,){
final _that = this;
switch (_that) {
case _AppNotification() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String event,  String title,  String body,  String? link,  bool read, @UtcDateTimeOrNullConverter()  DateTime? createdAt)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _AppNotification() when $default != null:
return $default(_that.id,_that.event,_that.title,_that.body,_that.link,_that.read,_that.createdAt);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String event,  String title,  String body,  String? link,  bool read, @UtcDateTimeOrNullConverter()  DateTime? createdAt)  $default,) {final _that = this;
switch (_that) {
case _AppNotification():
return $default(_that.id,_that.event,_that.title,_that.body,_that.link,_that.read,_that.createdAt);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String event,  String title,  String body,  String? link,  bool read, @UtcDateTimeOrNullConverter()  DateTime? createdAt)?  $default,) {final _that = this;
switch (_that) {
case _AppNotification() when $default != null:
return $default(_that.id,_that.event,_that.title,_that.body,_that.link,_that.read,_that.createdAt);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _AppNotification implements AppNotification {
  const _AppNotification({required this.id, required this.event, required this.title, required this.body, this.link, this.read = false, @UtcDateTimeOrNullConverter() this.createdAt});
  factory _AppNotification.fromJson(Map<String, dynamic> json) => _$AppNotificationFromJson(json);

@override final  String id;
@override final  String event;
@override final  String title;
@override final  String body;
@override final  String? link;
@override@JsonKey() final  bool read;
@override@UtcDateTimeOrNullConverter() final  DateTime? createdAt;

/// Create a copy of AppNotification
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$AppNotificationCopyWith<_AppNotification> get copyWith => __$AppNotificationCopyWithImpl<_AppNotification>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$AppNotificationToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _AppNotification&&(identical(other.id, id) || other.id == id)&&(identical(other.event, event) || other.event == event)&&(identical(other.title, title) || other.title == title)&&(identical(other.body, body) || other.body == body)&&(identical(other.link, link) || other.link == link)&&(identical(other.read, read) || other.read == read)&&(identical(other.createdAt, createdAt) || other.createdAt == createdAt));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,event,title,body,link,read,createdAt);
}

@override
String toString() {
    return 'AppNotification(id: $id, event: $event, title: $title, body: $body, link: $link, read: $read, createdAt: $createdAt)';
}


}

/// @nodoc
abstract mixin class _$AppNotificationCopyWith<$Res> implements $AppNotificationCopyWith<$Res> {
  factory _$AppNotificationCopyWith(_AppNotification value, $Res Function(_AppNotification) _then) = __$AppNotificationCopyWithImpl;
@override @useResult
$Res call({
 String id, String event, String title, String body, String? link, bool read,@UtcDateTimeOrNullConverter() DateTime? createdAt
});




}
/// @nodoc
class __$AppNotificationCopyWithImpl<$Res>
    implements _$AppNotificationCopyWith<$Res> {
  __$AppNotificationCopyWithImpl(this._self, this._then);

  final _AppNotification _self;
  final $Res Function(_AppNotification) _then;

/// Create a copy of AppNotification
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? event = null,Object? title = null,Object? body = null,Object? link = freezed,Object? read = null,Object? createdAt = freezed,}) {
  return _then(_AppNotification(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,event: null == event ? _self.event : event // ignore: cast_nullable_to_non_nullable
as String,title: null == title ? _self.title : title // ignore: cast_nullable_to_non_nullable
as String,body: null == body ? _self.body : body // ignore: cast_nullable_to_non_nullable
as String,link: freezed == link ? _self.link : link // ignore: cast_nullable_to_non_nullable
as String?,read: null == read ? _self.read : read // ignore: cast_nullable_to_non_nullable
as bool,createdAt: freezed == createdAt ? _self.createdAt : createdAt // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}


}

/// @nodoc
mixin _$NotificationPage {

 List<AppNotification> get items; String? get nextCursor; int get unread;
/// Create a copy of NotificationPage
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$NotificationPageCopyWith<NotificationPage> get copyWith => _$NotificationPageCopyWithImpl<NotificationPage>(this as NotificationPage, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as NotificationPage;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is NotificationPage&&const DeepCollectionEquality().equals(other.items, _this.items)&&(identical(other.nextCursor, _this.nextCursor) || other.nextCursor == _this.nextCursor)&&(identical(other.unread, _this.unread) || other.unread == _this.unread));
}


@override
int get hashCode {
  final _this = this as NotificationPage;
  return Object.hash(runtimeType,const DeepCollectionEquality().hash(_this.items),_this.nextCursor,_this.unread);
}

@override
String toString() {
  final _this = this as NotificationPage;
  return 'NotificationPage(items: ${_this.items}, nextCursor: ${_this.nextCursor}, unread: ${_this.unread})';
}


}

/// @nodoc
abstract mixin class $NotificationPageCopyWith<$Res>  {
  factory $NotificationPageCopyWith(NotificationPage value, $Res Function(NotificationPage) _then) = _$NotificationPageCopyWithImpl;
@useResult
$Res call({
 List<AppNotification> items, String? nextCursor, int unread
});




}
/// @nodoc
class _$NotificationPageCopyWithImpl<$Res>
    implements $NotificationPageCopyWith<$Res> {
  _$NotificationPageCopyWithImpl(this._self, this._then);

  final NotificationPage _self;
  final $Res Function(NotificationPage) _then;

/// Create a copy of NotificationPage
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? items = null,Object? nextCursor = freezed,Object? unread = null,}) {
  return _then(NotificationPage(
items: null == items ? _self.items : items // ignore: cast_nullable_to_non_nullable
as List<AppNotification>,nextCursor: freezed == nextCursor ? _self.nextCursor : nextCursor // ignore: cast_nullable_to_non_nullable
as String?,unread: null == unread ? _self.unread : unread // ignore: cast_nullable_to_non_nullable
as int,
  ));
}

}


/// Adds pattern-matching-related methods to [NotificationPage].
extension NotificationPagePatterns on NotificationPage {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _NotificationPage value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _NotificationPage() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _NotificationPage value)  $default,){
final _that = this;
switch (_that) {
case _NotificationPage():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _NotificationPage value)?  $default,){
final _that = this;
switch (_that) {
case _NotificationPage() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( List<AppNotification> items,  String? nextCursor,  int unread)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _NotificationPage() when $default != null:
return $default(_that.items,_that.nextCursor,_that.unread);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( List<AppNotification> items,  String? nextCursor,  int unread)  $default,) {final _that = this;
switch (_that) {
case _NotificationPage():
return $default(_that.items,_that.nextCursor,_that.unread);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( List<AppNotification> items,  String? nextCursor,  int unread)?  $default,) {final _that = this;
switch (_that) {
case _NotificationPage() when $default != null:
return $default(_that.items,_that.nextCursor,_that.unread);case _:
  return null;

}
}

}

/// @nodoc


class _NotificationPage implements NotificationPage {
  const _NotificationPage({required  List<AppNotification> items, this.nextCursor, this.unread = 0}): _items = items;
  

 final  List<AppNotification> _items;
@override List<AppNotification> get items {
  if (_items is EqualUnmodifiableListView) return _items;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_items);
}

@override final  String? nextCursor;
@override@JsonKey() final  int unread;

/// Create a copy of NotificationPage
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$NotificationPageCopyWith<_NotificationPage> get copyWith => __$NotificationPageCopyWithImpl<_NotificationPage>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _NotificationPage&&const DeepCollectionEquality().equals(other.items, _items)&&(identical(other.nextCursor, nextCursor) || other.nextCursor == nextCursor)&&(identical(other.unread, unread) || other.unread == unread));
}


@override
int get hashCode {
    return Object.hash(runtimeType,const DeepCollectionEquality().hash(_items),nextCursor,unread);
}

@override
String toString() {
    return 'NotificationPage(items: $items, nextCursor: $nextCursor, unread: $unread)';
}


}

/// @nodoc
abstract mixin class _$NotificationPageCopyWith<$Res> implements $NotificationPageCopyWith<$Res> {
  factory _$NotificationPageCopyWith(_NotificationPage value, $Res Function(_NotificationPage) _then) = __$NotificationPageCopyWithImpl;
@override @useResult
$Res call({
 List<AppNotification> items, String? nextCursor, int unread
});




}
/// @nodoc
class __$NotificationPageCopyWithImpl<$Res>
    implements _$NotificationPageCopyWith<$Res> {
  __$NotificationPageCopyWithImpl(this._self, this._then);

  final _NotificationPage _self;
  final $Res Function(_NotificationPage) _then;

/// Create a copy of NotificationPage
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? items = null,Object? nextCursor = freezed,Object? unread = null,}) {
  return _then(_NotificationPage(
items: null == items ? _self._items : items // ignore: cast_nullable_to_non_nullable
as List<AppNotification>,nextCursor: freezed == nextCursor ? _self.nextCursor : nextCursor // ignore: cast_nullable_to_non_nullable
as String?,unread: null == unread ? _self.unread : unread // ignore: cast_nullable_to_non_nullable
as int,
  ));
}


}


/// @nodoc
mixin _$CommunicationConsents {

 bool get whatsappAvailable; bool get whatsappUpdates; bool get whatsappOffers; bool get smsOffers;
/// Create a copy of CommunicationConsents
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$CommunicationConsentsCopyWith<CommunicationConsents> get copyWith => _$CommunicationConsentsCopyWithImpl<CommunicationConsents>(this as CommunicationConsents, _$identity);

  /// Serializes this CommunicationConsents to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as CommunicationConsents;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is CommunicationConsents&&(identical(other.whatsappAvailable, _this.whatsappAvailable) || other.whatsappAvailable == _this.whatsappAvailable)&&(identical(other.whatsappUpdates, _this.whatsappUpdates) || other.whatsappUpdates == _this.whatsappUpdates)&&(identical(other.whatsappOffers, _this.whatsappOffers) || other.whatsappOffers == _this.whatsappOffers)&&(identical(other.smsOffers, _this.smsOffers) || other.smsOffers == _this.smsOffers));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as CommunicationConsents;
  return Object.hash(runtimeType,_this.whatsappAvailable,_this.whatsappUpdates,_this.whatsappOffers,_this.smsOffers);
}

@override
String toString() {
  final _this = this as CommunicationConsents;
  return 'CommunicationConsents(whatsappAvailable: ${_this.whatsappAvailable}, whatsappUpdates: ${_this.whatsappUpdates}, whatsappOffers: ${_this.whatsappOffers}, smsOffers: ${_this.smsOffers})';
}


}

/// @nodoc
abstract mixin class $CommunicationConsentsCopyWith<$Res>  {
  factory $CommunicationConsentsCopyWith(CommunicationConsents value, $Res Function(CommunicationConsents) _then) = _$CommunicationConsentsCopyWithImpl;
@useResult
$Res call({
 bool whatsappAvailable, bool whatsappUpdates, bool whatsappOffers, bool smsOffers
});




}
/// @nodoc
class _$CommunicationConsentsCopyWithImpl<$Res>
    implements $CommunicationConsentsCopyWith<$Res> {
  _$CommunicationConsentsCopyWithImpl(this._self, this._then);

  final CommunicationConsents _self;
  final $Res Function(CommunicationConsents) _then;

/// Create a copy of CommunicationConsents
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? whatsappAvailable = null,Object? whatsappUpdates = null,Object? whatsappOffers = null,Object? smsOffers = null,}) {
  return _then(CommunicationConsents(
whatsappAvailable: null == whatsappAvailable ? _self.whatsappAvailable : whatsappAvailable // ignore: cast_nullable_to_non_nullable
as bool,whatsappUpdates: null == whatsappUpdates ? _self.whatsappUpdates : whatsappUpdates // ignore: cast_nullable_to_non_nullable
as bool,whatsappOffers: null == whatsappOffers ? _self.whatsappOffers : whatsappOffers // ignore: cast_nullable_to_non_nullable
as bool,smsOffers: null == smsOffers ? _self.smsOffers : smsOffers // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

}


/// Adds pattern-matching-related methods to [CommunicationConsents].
extension CommunicationConsentsPatterns on CommunicationConsents {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _CommunicationConsents value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _CommunicationConsents() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _CommunicationConsents value)  $default,){
final _that = this;
switch (_that) {
case _CommunicationConsents():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _CommunicationConsents value)?  $default,){
final _that = this;
switch (_that) {
case _CommunicationConsents() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( bool whatsappAvailable,  bool whatsappUpdates,  bool whatsappOffers,  bool smsOffers)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _CommunicationConsents() when $default != null:
return $default(_that.whatsappAvailable,_that.whatsappUpdates,_that.whatsappOffers,_that.smsOffers);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( bool whatsappAvailable,  bool whatsappUpdates,  bool whatsappOffers,  bool smsOffers)  $default,) {final _that = this;
switch (_that) {
case _CommunicationConsents():
return $default(_that.whatsappAvailable,_that.whatsappUpdates,_that.whatsappOffers,_that.smsOffers);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( bool whatsappAvailable,  bool whatsappUpdates,  bool whatsappOffers,  bool smsOffers)?  $default,) {final _that = this;
switch (_that) {
case _CommunicationConsents() when $default != null:
return $default(_that.whatsappAvailable,_that.whatsappUpdates,_that.whatsappOffers,_that.smsOffers);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _CommunicationConsents implements CommunicationConsents {
  const _CommunicationConsents({this.whatsappAvailable = false, this.whatsappUpdates = false, this.whatsappOffers = false, this.smsOffers = false});
  factory _CommunicationConsents.fromJson(Map<String, dynamic> json) => _$CommunicationConsentsFromJson(json);

@override@JsonKey() final  bool whatsappAvailable;
@override@JsonKey() final  bool whatsappUpdates;
@override@JsonKey() final  bool whatsappOffers;
@override@JsonKey() final  bool smsOffers;

/// Create a copy of CommunicationConsents
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$CommunicationConsentsCopyWith<_CommunicationConsents> get copyWith => __$CommunicationConsentsCopyWithImpl<_CommunicationConsents>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$CommunicationConsentsToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _CommunicationConsents&&(identical(other.whatsappAvailable, whatsappAvailable) || other.whatsappAvailable == whatsappAvailable)&&(identical(other.whatsappUpdates, whatsappUpdates) || other.whatsappUpdates == whatsappUpdates)&&(identical(other.whatsappOffers, whatsappOffers) || other.whatsappOffers == whatsappOffers)&&(identical(other.smsOffers, smsOffers) || other.smsOffers == smsOffers));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,whatsappAvailable,whatsappUpdates,whatsappOffers,smsOffers);
}

@override
String toString() {
    return 'CommunicationConsents(whatsappAvailable: $whatsappAvailable, whatsappUpdates: $whatsappUpdates, whatsappOffers: $whatsappOffers, smsOffers: $smsOffers)';
}


}

/// @nodoc
abstract mixin class _$CommunicationConsentsCopyWith<$Res> implements $CommunicationConsentsCopyWith<$Res> {
  factory _$CommunicationConsentsCopyWith(_CommunicationConsents value, $Res Function(_CommunicationConsents) _then) = __$CommunicationConsentsCopyWithImpl;
@override @useResult
$Res call({
 bool whatsappAvailable, bool whatsappUpdates, bool whatsappOffers, bool smsOffers
});




}
/// @nodoc
class __$CommunicationConsentsCopyWithImpl<$Res>
    implements _$CommunicationConsentsCopyWith<$Res> {
  __$CommunicationConsentsCopyWithImpl(this._self, this._then);

  final _CommunicationConsents _self;
  final $Res Function(_CommunicationConsents) _then;

/// Create a copy of CommunicationConsents
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? whatsappAvailable = null,Object? whatsappUpdates = null,Object? whatsappOffers = null,Object? smsOffers = null,}) {
  return _then(_CommunicationConsents(
whatsappAvailable: null == whatsappAvailable ? _self.whatsappAvailable : whatsappAvailable // ignore: cast_nullable_to_non_nullable
as bool,whatsappUpdates: null == whatsappUpdates ? _self.whatsappUpdates : whatsappUpdates // ignore: cast_nullable_to_non_nullable
as bool,whatsappOffers: null == whatsappOffers ? _self.whatsappOffers : whatsappOffers // ignore: cast_nullable_to_non_nullable
as bool,smsOffers: null == smsOffers ? _self.smsOffers : smsOffers // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}


}

// dart format on
