// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'staff_work.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;

/// @nodoc
mixin _$StaffBooking {

 String get id; String get status;@UtcDateTimeConverter() DateTime get startsAt;@UtcDateTimeConverter() DateTime get endsAt; Money get total; String? get branch; BookingBarber? get barber; StaffBookingCustomer? get customer; List<BookingItem> get items; List<String> get actions; String? get customerNotes; String? get internalNotes;
/// Create a copy of StaffBooking
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$StaffBookingCopyWith<StaffBooking> get copyWith => _$StaffBookingCopyWithImpl<StaffBooking>(this as StaffBooking, _$identity);

  /// Serializes this StaffBooking to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as StaffBooking;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is StaffBooking&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.status, _this.status) || other.status == _this.status)&&(identical(other.startsAt, _this.startsAt) || other.startsAt == _this.startsAt)&&(identical(other.endsAt, _this.endsAt) || other.endsAt == _this.endsAt)&&(identical(other.total, _this.total) || other.total == _this.total)&&(identical(other.branch, _this.branch) || other.branch == _this.branch)&&(identical(other.barber, _this.barber) || other.barber == _this.barber)&&(identical(other.customer, _this.customer) || other.customer == _this.customer)&&const DeepCollectionEquality().equals(other.items, _this.items)&&const DeepCollectionEquality().equals(other.actions, _this.actions)&&(identical(other.customerNotes, _this.customerNotes) || other.customerNotes == _this.customerNotes)&&(identical(other.internalNotes, _this.internalNotes) || other.internalNotes == _this.internalNotes));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as StaffBooking;
  return Object.hash(runtimeType,_this.id,_this.status,_this.startsAt,_this.endsAt,_this.total,_this.branch,_this.barber,_this.customer,const DeepCollectionEquality().hash(_this.items),const DeepCollectionEquality().hash(_this.actions),_this.customerNotes,_this.internalNotes);
}

@override
String toString() {
  final _this = this as StaffBooking;
  return 'StaffBooking(id: ${_this.id}, status: ${_this.status}, startsAt: ${_this.startsAt}, endsAt: ${_this.endsAt}, total: ${_this.total}, branch: ${_this.branch}, barber: ${_this.barber}, customer: ${_this.customer}, items: ${_this.items}, actions: ${_this.actions}, customerNotes: ${_this.customerNotes}, internalNotes: ${_this.internalNotes})';
}


}

/// @nodoc
abstract mixin class $StaffBookingCopyWith<$Res>  {
  factory $StaffBookingCopyWith(StaffBooking value, $Res Function(StaffBooking) _then) = _$StaffBookingCopyWithImpl;
@useResult
$Res call({
 String id, String status,@UtcDateTimeConverter() DateTime startsAt,@UtcDateTimeConverter() DateTime endsAt, Money total, String? branch, BookingBarber? barber, StaffBookingCustomer? customer, List<BookingItem> items, List<String> actions, String? customerNotes, String? internalNotes
});


$MoneyCopyWith<$Res> get total;$BookingBarberCopyWith<$Res>? get barber;$StaffBookingCustomerCopyWith<$Res>? get customer;

}
/// @nodoc
class _$StaffBookingCopyWithImpl<$Res>
    implements $StaffBookingCopyWith<$Res> {
  _$StaffBookingCopyWithImpl(this._self, this._then);

  final StaffBooking _self;
  final $Res Function(StaffBooking) _then;

/// Create a copy of StaffBooking
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? status = null,Object? startsAt = null,Object? endsAt = null,Object? total = null,Object? branch = freezed,Object? barber = freezed,Object? customer = freezed,Object? items = null,Object? actions = null,Object? customerNotes = freezed,Object? internalNotes = freezed,}) {
  return _then(StaffBooking(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,startsAt: null == startsAt ? _self.startsAt : startsAt // ignore: cast_nullable_to_non_nullable
as DateTime,endsAt: null == endsAt ? _self.endsAt : endsAt // ignore: cast_nullable_to_non_nullable
as DateTime,total: null == total ? _self.total : total // ignore: cast_nullable_to_non_nullable
as Money,branch: freezed == branch ? _self.branch : branch // ignore: cast_nullable_to_non_nullable
as String?,barber: freezed == barber ? _self.barber : barber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,customer: freezed == customer ? _self.customer : customer // ignore: cast_nullable_to_non_nullable
as StaffBookingCustomer?,items: null == items ? _self.items : items // ignore: cast_nullable_to_non_nullable
as List<BookingItem>,actions: null == actions ? _self.actions : actions // ignore: cast_nullable_to_non_nullable
as List<String>,customerNotes: freezed == customerNotes ? _self.customerNotes : customerNotes // ignore: cast_nullable_to_non_nullable
as String?,internalNotes: freezed == internalNotes ? _self.internalNotes : internalNotes // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}
/// Create a copy of StaffBooking
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get total {
  
  return $MoneyCopyWith<$Res>(_self.total, (value) {
    return _then(_self.copyWith(total: value));
  });
}/// Create a copy of StaffBooking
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
}/// Create a copy of StaffBooking
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$StaffBookingCustomerCopyWith<$Res>? get customer {
    if (_self.customer == null) {
    return null;
  }

  return $StaffBookingCustomerCopyWith<$Res>(_self.customer!, (value) {
    return _then(_self.copyWith(customer: value));
  });
}
}


/// Adds pattern-matching-related methods to [StaffBooking].
extension StaffBookingPatterns on StaffBooking {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _StaffBooking value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _StaffBooking() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _StaffBooking value)  $default,){
final _that = this;
switch (_that) {
case _StaffBooking():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _StaffBooking value)?  $default,){
final _that = this;
switch (_that) {
case _StaffBooking() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String status, @UtcDateTimeConverter()  DateTime startsAt, @UtcDateTimeConverter()  DateTime endsAt,  Money total,  String? branch,  BookingBarber? barber,  StaffBookingCustomer? customer,  List<BookingItem> items,  List<String> actions,  String? customerNotes,  String? internalNotes)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _StaffBooking() when $default != null:
return $default(_that.id,_that.status,_that.startsAt,_that.endsAt,_that.total,_that.branch,_that.barber,_that.customer,_that.items,_that.actions,_that.customerNotes,_that.internalNotes);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String status, @UtcDateTimeConverter()  DateTime startsAt, @UtcDateTimeConverter()  DateTime endsAt,  Money total,  String? branch,  BookingBarber? barber,  StaffBookingCustomer? customer,  List<BookingItem> items,  List<String> actions,  String? customerNotes,  String? internalNotes)  $default,) {final _that = this;
switch (_that) {
case _StaffBooking():
return $default(_that.id,_that.status,_that.startsAt,_that.endsAt,_that.total,_that.branch,_that.barber,_that.customer,_that.items,_that.actions,_that.customerNotes,_that.internalNotes);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String status, @UtcDateTimeConverter()  DateTime startsAt, @UtcDateTimeConverter()  DateTime endsAt,  Money total,  String? branch,  BookingBarber? barber,  StaffBookingCustomer? customer,  List<BookingItem> items,  List<String> actions,  String? customerNotes,  String? internalNotes)?  $default,) {final _that = this;
switch (_that) {
case _StaffBooking() when $default != null:
return $default(_that.id,_that.status,_that.startsAt,_that.endsAt,_that.total,_that.branch,_that.barber,_that.customer,_that.items,_that.actions,_that.customerNotes,_that.internalNotes);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _StaffBooking extends StaffBooking {
  const _StaffBooking({required this.id, required this.status, @UtcDateTimeConverter() required this.startsAt, @UtcDateTimeConverter() required this.endsAt, required this.total, this.branch, this.barber, this.customer,  List<BookingItem> items = const [],  List<String> actions = const [], this.customerNotes, this.internalNotes}): _items = items,_actions = actions,super._();
  factory _StaffBooking.fromJson(Map<String, dynamic> json) => _$StaffBookingFromJson(json);

@override final  String id;
@override final  String status;
@override@UtcDateTimeConverter() final  DateTime startsAt;
@override@UtcDateTimeConverter() final  DateTime endsAt;
@override final  Money total;
@override final  String? branch;
@override final  BookingBarber? barber;
@override final  StaffBookingCustomer? customer;
 final  List<BookingItem> _items;
@override@JsonKey() List<BookingItem> get items {
  if (_items is EqualUnmodifiableListView) return _items;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_items);
}

 final  List<String> _actions;
@override@JsonKey() List<String> get actions {
  if (_actions is EqualUnmodifiableListView) return _actions;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_actions);
}

@override final  String? customerNotes;
@override final  String? internalNotes;

/// Create a copy of StaffBooking
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$StaffBookingCopyWith<_StaffBooking> get copyWith => __$StaffBookingCopyWithImpl<_StaffBooking>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$StaffBookingToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _StaffBooking&&(identical(other.id, id) || other.id == id)&&(identical(other.status, status) || other.status == status)&&(identical(other.startsAt, startsAt) || other.startsAt == startsAt)&&(identical(other.endsAt, endsAt) || other.endsAt == endsAt)&&(identical(other.total, total) || other.total == total)&&(identical(other.branch, branch) || other.branch == branch)&&(identical(other.barber, barber) || other.barber == barber)&&(identical(other.customer, customer) || other.customer == customer)&&const DeepCollectionEquality().equals(other.items, _items)&&const DeepCollectionEquality().equals(other.actions, _actions)&&(identical(other.customerNotes, customerNotes) || other.customerNotes == customerNotes)&&(identical(other.internalNotes, internalNotes) || other.internalNotes == internalNotes));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,status,startsAt,endsAt,total,branch,barber,customer,const DeepCollectionEquality().hash(_items),const DeepCollectionEquality().hash(_actions),customerNotes,internalNotes);
}

@override
String toString() {
    return 'StaffBooking(id: $id, status: $status, startsAt: $startsAt, endsAt: $endsAt, total: $total, branch: $branch, barber: $barber, customer: $customer, items: $items, actions: $actions, customerNotes: $customerNotes, internalNotes: $internalNotes)';
}


}

/// @nodoc
abstract mixin class _$StaffBookingCopyWith<$Res> implements $StaffBookingCopyWith<$Res> {
  factory _$StaffBookingCopyWith(_StaffBooking value, $Res Function(_StaffBooking) _then) = __$StaffBookingCopyWithImpl;
@override @useResult
$Res call({
 String id, String status,@UtcDateTimeConverter() DateTime startsAt,@UtcDateTimeConverter() DateTime endsAt, Money total, String? branch, BookingBarber? barber, StaffBookingCustomer? customer, List<BookingItem> items, List<String> actions, String? customerNotes, String? internalNotes
});


@override $MoneyCopyWith<$Res> get total;@override $BookingBarberCopyWith<$Res>? get barber;@override $StaffBookingCustomerCopyWith<$Res>? get customer;

}
/// @nodoc
class __$StaffBookingCopyWithImpl<$Res>
    implements _$StaffBookingCopyWith<$Res> {
  __$StaffBookingCopyWithImpl(this._self, this._then);

  final _StaffBooking _self;
  final $Res Function(_StaffBooking) _then;

/// Create a copy of StaffBooking
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? status = null,Object? startsAt = null,Object? endsAt = null,Object? total = null,Object? branch = freezed,Object? barber = freezed,Object? customer = freezed,Object? items = null,Object? actions = null,Object? customerNotes = freezed,Object? internalNotes = freezed,}) {
  return _then(_StaffBooking(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,startsAt: null == startsAt ? _self.startsAt : startsAt // ignore: cast_nullable_to_non_nullable
as DateTime,endsAt: null == endsAt ? _self.endsAt : endsAt // ignore: cast_nullable_to_non_nullable
as DateTime,total: null == total ? _self.total : total // ignore: cast_nullable_to_non_nullable
as Money,branch: freezed == branch ? _self.branch : branch // ignore: cast_nullable_to_non_nullable
as String?,barber: freezed == barber ? _self.barber : barber // ignore: cast_nullable_to_non_nullable
as BookingBarber?,customer: freezed == customer ? _self.customer : customer // ignore: cast_nullable_to_non_nullable
as StaffBookingCustomer?,items: null == items ? _self._items : items // ignore: cast_nullable_to_non_nullable
as List<BookingItem>,actions: null == actions ? _self._actions : actions // ignore: cast_nullable_to_non_nullable
as List<String>,customerNotes: freezed == customerNotes ? _self.customerNotes : customerNotes // ignore: cast_nullable_to_non_nullable
as String?,internalNotes: freezed == internalNotes ? _self.internalNotes : internalNotes // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}

/// Create a copy of StaffBooking
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get total {
  
  return $MoneyCopyWith<$Res>(_self.total, (value) {
    return _then(_self.copyWith(total: value));
  });
}/// Create a copy of StaffBooking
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
}/// Create a copy of StaffBooking
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$StaffBookingCustomerCopyWith<$Res>? get customer {
    if (_self.customer == null) {
    return null;
  }

  return $StaffBookingCustomerCopyWith<$Res>(_self.customer!, (value) {
    return _then(_self.copyWith(customer: value));
  });
}
}


/// @nodoc
mixin _$StaffBookingCustomer {

 String get id; String get name; String get phone; int get visits; int get noShows;
/// Create a copy of StaffBookingCustomer
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$StaffBookingCustomerCopyWith<StaffBookingCustomer> get copyWith => _$StaffBookingCustomerCopyWithImpl<StaffBookingCustomer>(this as StaffBookingCustomer, _$identity);

  /// Serializes this StaffBookingCustomer to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as StaffBookingCustomer;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is StaffBookingCustomer&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.name, _this.name) || other.name == _this.name)&&(identical(other.phone, _this.phone) || other.phone == _this.phone)&&(identical(other.visits, _this.visits) || other.visits == _this.visits)&&(identical(other.noShows, _this.noShows) || other.noShows == _this.noShows));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as StaffBookingCustomer;
  return Object.hash(runtimeType,_this.id,_this.name,_this.phone,_this.visits,_this.noShows);
}

@override
String toString() {
  final _this = this as StaffBookingCustomer;
  return 'StaffBookingCustomer(id: ${_this.id}, name: ${_this.name}, phone: ${_this.phone}, visits: ${_this.visits}, noShows: ${_this.noShows})';
}


}

/// @nodoc
abstract mixin class $StaffBookingCustomerCopyWith<$Res>  {
  factory $StaffBookingCustomerCopyWith(StaffBookingCustomer value, $Res Function(StaffBookingCustomer) _then) = _$StaffBookingCustomerCopyWithImpl;
@useResult
$Res call({
 String id, String name, String phone, int visits, int noShows
});




}
/// @nodoc
class _$StaffBookingCustomerCopyWithImpl<$Res>
    implements $StaffBookingCustomerCopyWith<$Res> {
  _$StaffBookingCustomerCopyWithImpl(this._self, this._then);

  final StaffBookingCustomer _self;
  final $Res Function(StaffBookingCustomer) _then;

/// Create a copy of StaffBookingCustomer
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? name = null,Object? phone = null,Object? visits = null,Object? noShows = null,}) {
  return _then(StaffBookingCustomer(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,phone: null == phone ? _self.phone : phone // ignore: cast_nullable_to_non_nullable
as String,visits: null == visits ? _self.visits : visits // ignore: cast_nullable_to_non_nullable
as int,noShows: null == noShows ? _self.noShows : noShows // ignore: cast_nullable_to_non_nullable
as int,
  ));
}

}


/// Adds pattern-matching-related methods to [StaffBookingCustomer].
extension StaffBookingCustomerPatterns on StaffBookingCustomer {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _StaffBookingCustomer value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _StaffBookingCustomer() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _StaffBookingCustomer value)  $default,){
final _that = this;
switch (_that) {
case _StaffBookingCustomer():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _StaffBookingCustomer value)?  $default,){
final _that = this;
switch (_that) {
case _StaffBookingCustomer() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String name,  String phone,  int visits,  int noShows)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _StaffBookingCustomer() when $default != null:
return $default(_that.id,_that.name,_that.phone,_that.visits,_that.noShows);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String name,  String phone,  int visits,  int noShows)  $default,) {final _that = this;
switch (_that) {
case _StaffBookingCustomer():
return $default(_that.id,_that.name,_that.phone,_that.visits,_that.noShows);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String name,  String phone,  int visits,  int noShows)?  $default,) {final _that = this;
switch (_that) {
case _StaffBookingCustomer() when $default != null:
return $default(_that.id,_that.name,_that.phone,_that.visits,_that.noShows);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _StaffBookingCustomer implements StaffBookingCustomer {
  const _StaffBookingCustomer({required this.id, required this.name, required this.phone, this.visits = 0, this.noShows = 0});
  factory _StaffBookingCustomer.fromJson(Map<String, dynamic> json) => _$StaffBookingCustomerFromJson(json);

@override final  String id;
@override final  String name;
@override final  String phone;
@override@JsonKey() final  int visits;
@override@JsonKey() final  int noShows;

/// Create a copy of StaffBookingCustomer
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$StaffBookingCustomerCopyWith<_StaffBookingCustomer> get copyWith => __$StaffBookingCustomerCopyWithImpl<_StaffBookingCustomer>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$StaffBookingCustomerToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _StaffBookingCustomer&&(identical(other.id, id) || other.id == id)&&(identical(other.name, name) || other.name == name)&&(identical(other.phone, phone) || other.phone == phone)&&(identical(other.visits, visits) || other.visits == visits)&&(identical(other.noShows, noShows) || other.noShows == noShows));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,name,phone,visits,noShows);
}

@override
String toString() {
    return 'StaffBookingCustomer(id: $id, name: $name, phone: $phone, visits: $visits, noShows: $noShows)';
}


}

/// @nodoc
abstract mixin class _$StaffBookingCustomerCopyWith<$Res> implements $StaffBookingCustomerCopyWith<$Res> {
  factory _$StaffBookingCustomerCopyWith(_StaffBookingCustomer value, $Res Function(_StaffBookingCustomer) _then) = __$StaffBookingCustomerCopyWithImpl;
@override @useResult
$Res call({
 String id, String name, String phone, int visits, int noShows
});




}
/// @nodoc
class __$StaffBookingCustomerCopyWithImpl<$Res>
    implements _$StaffBookingCustomerCopyWith<$Res> {
  __$StaffBookingCustomerCopyWithImpl(this._self, this._then);

  final _StaffBookingCustomer _self;
  final $Res Function(_StaffBookingCustomer) _then;

/// Create a copy of StaffBookingCustomer
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? name = null,Object? phone = null,Object? visits = null,Object? noShows = null,}) {
  return _then(_StaffBookingCustomer(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,phone: null == phone ? _self.phone : phone // ignore: cast_nullable_to_non_nullable
as String,visits: null == visits ? _self.visits : visits // ignore: cast_nullable_to_non_nullable
as int,noShows: null == noShows ? _self.noShows : noShows // ignore: cast_nullable_to_non_nullable
as int,
  ));
}


}


/// @nodoc
mixin _$StaffRevenue {

 String get date; Money get sales; Money get tips; int get services;
/// Create a copy of StaffRevenue
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$StaffRevenueCopyWith<StaffRevenue> get copyWith => _$StaffRevenueCopyWithImpl<StaffRevenue>(this as StaffRevenue, _$identity);

  /// Serializes this StaffRevenue to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as StaffRevenue;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is StaffRevenue&&(identical(other.date, _this.date) || other.date == _this.date)&&(identical(other.sales, _this.sales) || other.sales == _this.sales)&&(identical(other.tips, _this.tips) || other.tips == _this.tips)&&(identical(other.services, _this.services) || other.services == _this.services));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as StaffRevenue;
  return Object.hash(runtimeType,_this.date,_this.sales,_this.tips,_this.services);
}

@override
String toString() {
  final _this = this as StaffRevenue;
  return 'StaffRevenue(date: ${_this.date}, sales: ${_this.sales}, tips: ${_this.tips}, services: ${_this.services})';
}


}

/// @nodoc
abstract mixin class $StaffRevenueCopyWith<$Res>  {
  factory $StaffRevenueCopyWith(StaffRevenue value, $Res Function(StaffRevenue) _then) = _$StaffRevenueCopyWithImpl;
@useResult
$Res call({
 String date, Money sales, Money tips, int services
});


$MoneyCopyWith<$Res> get sales;$MoneyCopyWith<$Res> get tips;

}
/// @nodoc
class _$StaffRevenueCopyWithImpl<$Res>
    implements $StaffRevenueCopyWith<$Res> {
  _$StaffRevenueCopyWithImpl(this._self, this._then);

  final StaffRevenue _self;
  final $Res Function(StaffRevenue) _then;

/// Create a copy of StaffRevenue
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? date = null,Object? sales = null,Object? tips = null,Object? services = null,}) {
  return _then(StaffRevenue(
date: null == date ? _self.date : date // ignore: cast_nullable_to_non_nullable
as String,sales: null == sales ? _self.sales : sales // ignore: cast_nullable_to_non_nullable
as Money,tips: null == tips ? _self.tips : tips // ignore: cast_nullable_to_non_nullable
as Money,services: null == services ? _self.services : services // ignore: cast_nullable_to_non_nullable
as int,
  ));
}
/// Create a copy of StaffRevenue
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get sales {
  
  return $MoneyCopyWith<$Res>(_self.sales, (value) {
    return _then(_self.copyWith(sales: value));
  });
}/// Create a copy of StaffRevenue
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get tips {
  
  return $MoneyCopyWith<$Res>(_self.tips, (value) {
    return _then(_self.copyWith(tips: value));
  });
}
}


/// Adds pattern-matching-related methods to [StaffRevenue].
extension StaffRevenuePatterns on StaffRevenue {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _StaffRevenue value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _StaffRevenue() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _StaffRevenue value)  $default,){
final _that = this;
switch (_that) {
case _StaffRevenue():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _StaffRevenue value)?  $default,){
final _that = this;
switch (_that) {
case _StaffRevenue() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String date,  Money sales,  Money tips,  int services)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _StaffRevenue() when $default != null:
return $default(_that.date,_that.sales,_that.tips,_that.services);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String date,  Money sales,  Money tips,  int services)  $default,) {final _that = this;
switch (_that) {
case _StaffRevenue():
return $default(_that.date,_that.sales,_that.tips,_that.services);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String date,  Money sales,  Money tips,  int services)?  $default,) {final _that = this;
switch (_that) {
case _StaffRevenue() when $default != null:
return $default(_that.date,_that.sales,_that.tips,_that.services);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _StaffRevenue implements StaffRevenue {
  const _StaffRevenue({required this.date, required this.sales, required this.tips, this.services = 0});
  factory _StaffRevenue.fromJson(Map<String, dynamic> json) => _$StaffRevenueFromJson(json);

@override final  String date;
@override final  Money sales;
@override final  Money tips;
@override@JsonKey() final  int services;

/// Create a copy of StaffRevenue
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$StaffRevenueCopyWith<_StaffRevenue> get copyWith => __$StaffRevenueCopyWithImpl<_StaffRevenue>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$StaffRevenueToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _StaffRevenue&&(identical(other.date, date) || other.date == date)&&(identical(other.sales, sales) || other.sales == sales)&&(identical(other.tips, tips) || other.tips == tips)&&(identical(other.services, services) || other.services == services));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,date,sales,tips,services);
}

@override
String toString() {
    return 'StaffRevenue(date: $date, sales: $sales, tips: $tips, services: $services)';
}


}

/// @nodoc
abstract mixin class _$StaffRevenueCopyWith<$Res> implements $StaffRevenueCopyWith<$Res> {
  factory _$StaffRevenueCopyWith(_StaffRevenue value, $Res Function(_StaffRevenue) _then) = __$StaffRevenueCopyWithImpl;
@override @useResult
$Res call({
 String date, Money sales, Money tips, int services
});


@override $MoneyCopyWith<$Res> get sales;@override $MoneyCopyWith<$Res> get tips;

}
/// @nodoc
class __$StaffRevenueCopyWithImpl<$Res>
    implements _$StaffRevenueCopyWith<$Res> {
  __$StaffRevenueCopyWithImpl(this._self, this._then);

  final _StaffRevenue _self;
  final $Res Function(_StaffRevenue) _then;

/// Create a copy of StaffRevenue
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? date = null,Object? sales = null,Object? tips = null,Object? services = null,}) {
  return _then(_StaffRevenue(
date: null == date ? _self.date : date // ignore: cast_nullable_to_non_nullable
as String,sales: null == sales ? _self.sales : sales // ignore: cast_nullable_to_non_nullable
as Money,tips: null == tips ? _self.tips : tips // ignore: cast_nullable_to_non_nullable
as Money,services: null == services ? _self.services : services // ignore: cast_nullable_to_non_nullable
as int,
  ));
}

/// Create a copy of StaffRevenue
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get sales {
  
  return $MoneyCopyWith<$Res>(_self.sales, (value) {
    return _then(_self.copyWith(sales: value));
  });
}/// Create a copy of StaffRevenue
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get tips {
  
  return $MoneyCopyWith<$Res>(_self.tips, (value) {
    return _then(_self.copyWith(tips: value));
  });
}
}


/// @nodoc
mixin _$CustomerHit {

 String get id; String get name; String get phone; int get visits; int get noShows;
/// Create a copy of CustomerHit
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$CustomerHitCopyWith<CustomerHit> get copyWith => _$CustomerHitCopyWithImpl<CustomerHit>(this as CustomerHit, _$identity);

  /// Serializes this CustomerHit to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as CustomerHit;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is CustomerHit&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.name, _this.name) || other.name == _this.name)&&(identical(other.phone, _this.phone) || other.phone == _this.phone)&&(identical(other.visits, _this.visits) || other.visits == _this.visits)&&(identical(other.noShows, _this.noShows) || other.noShows == _this.noShows));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as CustomerHit;
  return Object.hash(runtimeType,_this.id,_this.name,_this.phone,_this.visits,_this.noShows);
}

@override
String toString() {
  final _this = this as CustomerHit;
  return 'CustomerHit(id: ${_this.id}, name: ${_this.name}, phone: ${_this.phone}, visits: ${_this.visits}, noShows: ${_this.noShows})';
}


}

/// @nodoc
abstract mixin class $CustomerHitCopyWith<$Res>  {
  factory $CustomerHitCopyWith(CustomerHit value, $Res Function(CustomerHit) _then) = _$CustomerHitCopyWithImpl;
@useResult
$Res call({
 String id, String name, String phone, int visits, int noShows
});




}
/// @nodoc
class _$CustomerHitCopyWithImpl<$Res>
    implements $CustomerHitCopyWith<$Res> {
  _$CustomerHitCopyWithImpl(this._self, this._then);

  final CustomerHit _self;
  final $Res Function(CustomerHit) _then;

/// Create a copy of CustomerHit
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? name = null,Object? phone = null,Object? visits = null,Object? noShows = null,}) {
  return _then(CustomerHit(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,phone: null == phone ? _self.phone : phone // ignore: cast_nullable_to_non_nullable
as String,visits: null == visits ? _self.visits : visits // ignore: cast_nullable_to_non_nullable
as int,noShows: null == noShows ? _self.noShows : noShows // ignore: cast_nullable_to_non_nullable
as int,
  ));
}

}


/// Adds pattern-matching-related methods to [CustomerHit].
extension CustomerHitPatterns on CustomerHit {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _CustomerHit value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _CustomerHit() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _CustomerHit value)  $default,){
final _that = this;
switch (_that) {
case _CustomerHit():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _CustomerHit value)?  $default,){
final _that = this;
switch (_that) {
case _CustomerHit() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String name,  String phone,  int visits,  int noShows)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _CustomerHit() when $default != null:
return $default(_that.id,_that.name,_that.phone,_that.visits,_that.noShows);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String name,  String phone,  int visits,  int noShows)  $default,) {final _that = this;
switch (_that) {
case _CustomerHit():
return $default(_that.id,_that.name,_that.phone,_that.visits,_that.noShows);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String name,  String phone,  int visits,  int noShows)?  $default,) {final _that = this;
switch (_that) {
case _CustomerHit() when $default != null:
return $default(_that.id,_that.name,_that.phone,_that.visits,_that.noShows);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _CustomerHit implements CustomerHit {
  const _CustomerHit({required this.id, required this.name, required this.phone, this.visits = 0, this.noShows = 0});
  factory _CustomerHit.fromJson(Map<String, dynamic> json) => _$CustomerHitFromJson(json);

@override final  String id;
@override final  String name;
@override final  String phone;
@override@JsonKey() final  int visits;
@override@JsonKey() final  int noShows;

/// Create a copy of CustomerHit
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$CustomerHitCopyWith<_CustomerHit> get copyWith => __$CustomerHitCopyWithImpl<_CustomerHit>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$CustomerHitToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _CustomerHit&&(identical(other.id, id) || other.id == id)&&(identical(other.name, name) || other.name == name)&&(identical(other.phone, phone) || other.phone == phone)&&(identical(other.visits, visits) || other.visits == visits)&&(identical(other.noShows, noShows) || other.noShows == noShows));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,name,phone,visits,noShows);
}

@override
String toString() {
    return 'CustomerHit(id: $id, name: $name, phone: $phone, visits: $visits, noShows: $noShows)';
}


}

/// @nodoc
abstract mixin class _$CustomerHitCopyWith<$Res> implements $CustomerHitCopyWith<$Res> {
  factory _$CustomerHitCopyWith(_CustomerHit value, $Res Function(_CustomerHit) _then) = __$CustomerHitCopyWithImpl;
@override @useResult
$Res call({
 String id, String name, String phone, int visits, int noShows
});




}
/// @nodoc
class __$CustomerHitCopyWithImpl<$Res>
    implements _$CustomerHitCopyWith<$Res> {
  __$CustomerHitCopyWithImpl(this._self, this._then);

  final _CustomerHit _self;
  final $Res Function(_CustomerHit) _then;

/// Create a copy of CustomerHit
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? name = null,Object? phone = null,Object? visits = null,Object? noShows = null,}) {
  return _then(_CustomerHit(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,phone: null == phone ? _self.phone : phone // ignore: cast_nullable_to_non_nullable
as String,visits: null == visits ? _self.visits : visits // ignore: cast_nullable_to_non_nullable
as int,noShows: null == noShows ? _self.noShows : noShows // ignore: cast_nullable_to_non_nullable
as int,
  ));
}


}


/// @nodoc
mixin _$CustomerCard {

 String get id; String get name; String get phone; int get visits; int get noShows; CardLastVisit? get lastVisit; HairRecord? get lastStyle; List<HairStyle> get favouriteStyles;@LocalizedOrNullConverter() LocalizedText? get preferredBarber; String? get notes; List<String> get tags; Money? get balanceOwed; bool get photoConsent;
/// Create a copy of CustomerCard
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$CustomerCardCopyWith<CustomerCard> get copyWith => _$CustomerCardCopyWithImpl<CustomerCard>(this as CustomerCard, _$identity);

  /// Serializes this CustomerCard to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as CustomerCard;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is CustomerCard&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.name, _this.name) || other.name == _this.name)&&(identical(other.phone, _this.phone) || other.phone == _this.phone)&&(identical(other.visits, _this.visits) || other.visits == _this.visits)&&(identical(other.noShows, _this.noShows) || other.noShows == _this.noShows)&&(identical(other.lastVisit, _this.lastVisit) || other.lastVisit == _this.lastVisit)&&(identical(other.lastStyle, _this.lastStyle) || other.lastStyle == _this.lastStyle)&&const DeepCollectionEquality().equals(other.favouriteStyles, _this.favouriteStyles)&&const DeepCollectionEquality().equals(other.preferredBarber, _this.preferredBarber)&&(identical(other.notes, _this.notes) || other.notes == _this.notes)&&const DeepCollectionEquality().equals(other.tags, _this.tags)&&(identical(other.balanceOwed, _this.balanceOwed) || other.balanceOwed == _this.balanceOwed)&&(identical(other.photoConsent, _this.photoConsent) || other.photoConsent == _this.photoConsent));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as CustomerCard;
  return Object.hash(runtimeType,_this.id,_this.name,_this.phone,_this.visits,_this.noShows,_this.lastVisit,_this.lastStyle,const DeepCollectionEquality().hash(_this.favouriteStyles),const DeepCollectionEquality().hash(_this.preferredBarber),_this.notes,const DeepCollectionEquality().hash(_this.tags),_this.balanceOwed,_this.photoConsent);
}

@override
String toString() {
  final _this = this as CustomerCard;
  return 'CustomerCard(id: ${_this.id}, name: ${_this.name}, phone: ${_this.phone}, visits: ${_this.visits}, noShows: ${_this.noShows}, lastVisit: ${_this.lastVisit}, lastStyle: ${_this.lastStyle}, favouriteStyles: ${_this.favouriteStyles}, preferredBarber: ${_this.preferredBarber}, notes: ${_this.notes}, tags: ${_this.tags}, balanceOwed: ${_this.balanceOwed}, photoConsent: ${_this.photoConsent})';
}


}

/// @nodoc
abstract mixin class $CustomerCardCopyWith<$Res>  {
  factory $CustomerCardCopyWith(CustomerCard value, $Res Function(CustomerCard) _then) = _$CustomerCardCopyWithImpl;
@useResult
$Res call({
 String id, String name, String phone, int visits, int noShows, CardLastVisit? lastVisit, HairRecord? lastStyle, List<HairStyle> favouriteStyles,@LocalizedOrNullConverter() LocalizedText? preferredBarber, String? notes, List<String> tags, Money? balanceOwed, bool photoConsent
});


$CardLastVisitCopyWith<$Res>? get lastVisit;$HairRecordCopyWith<$Res>? get lastStyle;$MoneyCopyWith<$Res>? get balanceOwed;

}
/// @nodoc
class _$CustomerCardCopyWithImpl<$Res>
    implements $CustomerCardCopyWith<$Res> {
  _$CustomerCardCopyWithImpl(this._self, this._then);

  final CustomerCard _self;
  final $Res Function(CustomerCard) _then;

/// Create a copy of CustomerCard
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? name = null,Object? phone = null,Object? visits = null,Object? noShows = null,Object? lastVisit = freezed,Object? lastStyle = freezed,Object? favouriteStyles = null,Object? preferredBarber = freezed,Object? notes = freezed,Object? tags = null,Object? balanceOwed = freezed,Object? photoConsent = null,}) {
  return _then(CustomerCard(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,phone: null == phone ? _self.phone : phone // ignore: cast_nullable_to_non_nullable
as String,visits: null == visits ? _self.visits : visits // ignore: cast_nullable_to_non_nullable
as int,noShows: null == noShows ? _self.noShows : noShows // ignore: cast_nullable_to_non_nullable
as int,lastVisit: freezed == lastVisit ? _self.lastVisit : lastVisit // ignore: cast_nullable_to_non_nullable
as CardLastVisit?,lastStyle: freezed == lastStyle ? _self.lastStyle : lastStyle // ignore: cast_nullable_to_non_nullable
as HairRecord?,favouriteStyles: null == favouriteStyles ? _self.favouriteStyles : favouriteStyles // ignore: cast_nullable_to_non_nullable
as List<HairStyle>,preferredBarber: freezed == preferredBarber ? _self.preferredBarber : preferredBarber // ignore: cast_nullable_to_non_nullable
as LocalizedText?,notes: freezed == notes ? _self.notes : notes // ignore: cast_nullable_to_non_nullable
as String?,tags: null == tags ? _self.tags : tags // ignore: cast_nullable_to_non_nullable
as List<String>,balanceOwed: freezed == balanceOwed ? _self.balanceOwed : balanceOwed // ignore: cast_nullable_to_non_nullable
as Money?,photoConsent: null == photoConsent ? _self.photoConsent : photoConsent // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}
/// Create a copy of CustomerCard
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$CardLastVisitCopyWith<$Res>? get lastVisit {
    if (_self.lastVisit == null) {
    return null;
  }

  return $CardLastVisitCopyWith<$Res>(_self.lastVisit!, (value) {
    return _then(_self.copyWith(lastVisit: value));
  });
}/// Create a copy of CustomerCard
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairRecordCopyWith<$Res>? get lastStyle {
    if (_self.lastStyle == null) {
    return null;
  }

  return $HairRecordCopyWith<$Res>(_self.lastStyle!, (value) {
    return _then(_self.copyWith(lastStyle: value));
  });
}/// Create a copy of CustomerCard
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res>? get balanceOwed {
    if (_self.balanceOwed == null) {
    return null;
  }

  return $MoneyCopyWith<$Res>(_self.balanceOwed!, (value) {
    return _then(_self.copyWith(balanceOwed: value));
  });
}
}


/// Adds pattern-matching-related methods to [CustomerCard].
extension CustomerCardPatterns on CustomerCard {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _CustomerCard value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _CustomerCard() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _CustomerCard value)  $default,){
final _that = this;
switch (_that) {
case _CustomerCard():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _CustomerCard value)?  $default,){
final _that = this;
switch (_that) {
case _CustomerCard() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String name,  String phone,  int visits,  int noShows,  CardLastVisit? lastVisit,  HairRecord? lastStyle,  List<HairStyle> favouriteStyles, @LocalizedOrNullConverter()  LocalizedText? preferredBarber,  String? notes,  List<String> tags,  Money? balanceOwed,  bool photoConsent)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _CustomerCard() when $default != null:
return $default(_that.id,_that.name,_that.phone,_that.visits,_that.noShows,_that.lastVisit,_that.lastStyle,_that.favouriteStyles,_that.preferredBarber,_that.notes,_that.tags,_that.balanceOwed,_that.photoConsent);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String name,  String phone,  int visits,  int noShows,  CardLastVisit? lastVisit,  HairRecord? lastStyle,  List<HairStyle> favouriteStyles, @LocalizedOrNullConverter()  LocalizedText? preferredBarber,  String? notes,  List<String> tags,  Money? balanceOwed,  bool photoConsent)  $default,) {final _that = this;
switch (_that) {
case _CustomerCard():
return $default(_that.id,_that.name,_that.phone,_that.visits,_that.noShows,_that.lastVisit,_that.lastStyle,_that.favouriteStyles,_that.preferredBarber,_that.notes,_that.tags,_that.balanceOwed,_that.photoConsent);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String name,  String phone,  int visits,  int noShows,  CardLastVisit? lastVisit,  HairRecord? lastStyle,  List<HairStyle> favouriteStyles, @LocalizedOrNullConverter()  LocalizedText? preferredBarber,  String? notes,  List<String> tags,  Money? balanceOwed,  bool photoConsent)?  $default,) {final _that = this;
switch (_that) {
case _CustomerCard() when $default != null:
return $default(_that.id,_that.name,_that.phone,_that.visits,_that.noShows,_that.lastVisit,_that.lastStyle,_that.favouriteStyles,_that.preferredBarber,_that.notes,_that.tags,_that.balanceOwed,_that.photoConsent);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _CustomerCard implements CustomerCard {
  const _CustomerCard({required this.id, required this.name, required this.phone, this.visits = 0, this.noShows = 0, this.lastVisit, this.lastStyle,  List<HairStyle> favouriteStyles = const [], @LocalizedOrNullConverter()  LocalizedText? preferredBarber, this.notes,  List<String> tags = const [], this.balanceOwed, this.photoConsent = false}): _favouriteStyles = favouriteStyles,_preferredBarber = preferredBarber,_tags = tags;
  factory _CustomerCard.fromJson(Map<String, dynamic> json) => _$CustomerCardFromJson(json);

@override final  String id;
@override final  String name;
@override final  String phone;
@override@JsonKey() final  int visits;
@override@JsonKey() final  int noShows;
@override final  CardLastVisit? lastVisit;
@override final  HairRecord? lastStyle;
 final  List<HairStyle> _favouriteStyles;
@override@JsonKey() List<HairStyle> get favouriteStyles {
  if (_favouriteStyles is EqualUnmodifiableListView) return _favouriteStyles;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_favouriteStyles);
}

 final  LocalizedText? _preferredBarber;
@override@LocalizedOrNullConverter() LocalizedText? get preferredBarber {
  final value = _preferredBarber;
  if (value == null) return null;
  if (_preferredBarber is EqualUnmodifiableMapView) return _preferredBarber;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(value);
}

@override final  String? notes;
 final  List<String> _tags;
@override@JsonKey() List<String> get tags {
  if (_tags is EqualUnmodifiableListView) return _tags;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_tags);
}

@override final  Money? balanceOwed;
@override@JsonKey() final  bool photoConsent;

/// Create a copy of CustomerCard
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$CustomerCardCopyWith<_CustomerCard> get copyWith => __$CustomerCardCopyWithImpl<_CustomerCard>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$CustomerCardToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _CustomerCard&&(identical(other.id, id) || other.id == id)&&(identical(other.name, name) || other.name == name)&&(identical(other.phone, phone) || other.phone == phone)&&(identical(other.visits, visits) || other.visits == visits)&&(identical(other.noShows, noShows) || other.noShows == noShows)&&(identical(other.lastVisit, lastVisit) || other.lastVisit == lastVisit)&&(identical(other.lastStyle, lastStyle) || other.lastStyle == lastStyle)&&const DeepCollectionEquality().equals(other.favouriteStyles, _favouriteStyles)&&const DeepCollectionEquality().equals(other.preferredBarber, _preferredBarber)&&(identical(other.notes, notes) || other.notes == notes)&&const DeepCollectionEquality().equals(other.tags, _tags)&&(identical(other.balanceOwed, balanceOwed) || other.balanceOwed == balanceOwed)&&(identical(other.photoConsent, photoConsent) || other.photoConsent == photoConsent));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,name,phone,visits,noShows,lastVisit,lastStyle,const DeepCollectionEquality().hash(_favouriteStyles),const DeepCollectionEquality().hash(_preferredBarber),notes,const DeepCollectionEquality().hash(_tags),balanceOwed,photoConsent);
}

@override
String toString() {
    return 'CustomerCard(id: $id, name: $name, phone: $phone, visits: $visits, noShows: $noShows, lastVisit: $lastVisit, lastStyle: $lastStyle, favouriteStyles: $favouriteStyles, preferredBarber: $preferredBarber, notes: $notes, tags: $tags, balanceOwed: $balanceOwed, photoConsent: $photoConsent)';
}


}

/// @nodoc
abstract mixin class _$CustomerCardCopyWith<$Res> implements $CustomerCardCopyWith<$Res> {
  factory _$CustomerCardCopyWith(_CustomerCard value, $Res Function(_CustomerCard) _then) = __$CustomerCardCopyWithImpl;
@override @useResult
$Res call({
 String id, String name, String phone, int visits, int noShows, CardLastVisit? lastVisit, HairRecord? lastStyle, List<HairStyle> favouriteStyles,@LocalizedOrNullConverter() LocalizedText? preferredBarber, String? notes, List<String> tags, Money? balanceOwed, bool photoConsent
});


@override $CardLastVisitCopyWith<$Res>? get lastVisit;@override $HairRecordCopyWith<$Res>? get lastStyle;@override $MoneyCopyWith<$Res>? get balanceOwed;

}
/// @nodoc
class __$CustomerCardCopyWithImpl<$Res>
    implements _$CustomerCardCopyWith<$Res> {
  __$CustomerCardCopyWithImpl(this._self, this._then);

  final _CustomerCard _self;
  final $Res Function(_CustomerCard) _then;

/// Create a copy of CustomerCard
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? name = null,Object? phone = null,Object? visits = null,Object? noShows = null,Object? lastVisit = freezed,Object? lastStyle = freezed,Object? favouriteStyles = null,Object? preferredBarber = freezed,Object? notes = freezed,Object? tags = null,Object? balanceOwed = freezed,Object? photoConsent = null,}) {
  return _then(_CustomerCard(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,phone: null == phone ? _self.phone : phone // ignore: cast_nullable_to_non_nullable
as String,visits: null == visits ? _self.visits : visits // ignore: cast_nullable_to_non_nullable
as int,noShows: null == noShows ? _self.noShows : noShows // ignore: cast_nullable_to_non_nullable
as int,lastVisit: freezed == lastVisit ? _self.lastVisit : lastVisit // ignore: cast_nullable_to_non_nullable
as CardLastVisit?,lastStyle: freezed == lastStyle ? _self.lastStyle : lastStyle // ignore: cast_nullable_to_non_nullable
as HairRecord?,favouriteStyles: null == favouriteStyles ? _self._favouriteStyles : favouriteStyles // ignore: cast_nullable_to_non_nullable
as List<HairStyle>,preferredBarber: freezed == preferredBarber ? _self._preferredBarber : preferredBarber // ignore: cast_nullable_to_non_nullable
as LocalizedText?,notes: freezed == notes ? _self.notes : notes // ignore: cast_nullable_to_non_nullable
as String?,tags: null == tags ? _self._tags : tags // ignore: cast_nullable_to_non_nullable
as List<String>,balanceOwed: freezed == balanceOwed ? _self.balanceOwed : balanceOwed // ignore: cast_nullable_to_non_nullable
as Money?,photoConsent: null == photoConsent ? _self.photoConsent : photoConsent // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

/// Create a copy of CustomerCard
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$CardLastVisitCopyWith<$Res>? get lastVisit {
    if (_self.lastVisit == null) {
    return null;
  }

  return $CardLastVisitCopyWith<$Res>(_self.lastVisit!, (value) {
    return _then(_self.copyWith(lastVisit: value));
  });
}/// Create a copy of CustomerCard
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$HairRecordCopyWith<$Res>? get lastStyle {
    if (_self.lastStyle == null) {
    return null;
  }

  return $HairRecordCopyWith<$Res>(_self.lastStyle!, (value) {
    return _then(_self.copyWith(lastStyle: value));
  });
}/// Create a copy of CustomerCard
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res>? get balanceOwed {
    if (_self.balanceOwed == null) {
    return null;
  }

  return $MoneyCopyWith<$Res>(_self.balanceOwed!, (value) {
    return _then(_self.copyWith(balanceOwed: value));
  });
}
}


/// @nodoc
mixin _$CardLastVisit {

@UtcDateTimeConverter() DateTime get at; Money get total;@LocalizedOrNullConverter() LocalizedText? get barber;@LocalizedListConverter() List<LocalizedText> get services;
/// Create a copy of CardLastVisit
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$CardLastVisitCopyWith<CardLastVisit> get copyWith => _$CardLastVisitCopyWithImpl<CardLastVisit>(this as CardLastVisit, _$identity);

  /// Serializes this CardLastVisit to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as CardLastVisit;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is CardLastVisit&&(identical(other.at, _this.at) || other.at == _this.at)&&(identical(other.total, _this.total) || other.total == _this.total)&&const DeepCollectionEquality().equals(other.barber, _this.barber)&&const DeepCollectionEquality().equals(other.services, _this.services));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as CardLastVisit;
  return Object.hash(runtimeType,_this.at,_this.total,const DeepCollectionEquality().hash(_this.barber),const DeepCollectionEquality().hash(_this.services));
}

@override
String toString() {
  final _this = this as CardLastVisit;
  return 'CardLastVisit(at: ${_this.at}, total: ${_this.total}, barber: ${_this.barber}, services: ${_this.services})';
}


}

/// @nodoc
abstract mixin class $CardLastVisitCopyWith<$Res>  {
  factory $CardLastVisitCopyWith(CardLastVisit value, $Res Function(CardLastVisit) _then) = _$CardLastVisitCopyWithImpl;
@useResult
$Res call({
@UtcDateTimeConverter() DateTime at, Money total,@LocalizedOrNullConverter() LocalizedText? barber,@LocalizedListConverter() List<LocalizedText> services
});


$MoneyCopyWith<$Res> get total;

}
/// @nodoc
class _$CardLastVisitCopyWithImpl<$Res>
    implements $CardLastVisitCopyWith<$Res> {
  _$CardLastVisitCopyWithImpl(this._self, this._then);

  final CardLastVisit _self;
  final $Res Function(CardLastVisit) _then;

/// Create a copy of CardLastVisit
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? at = null,Object? total = null,Object? barber = freezed,Object? services = null,}) {
  return _then(CardLastVisit(
at: null == at ? _self.at : at // ignore: cast_nullable_to_non_nullable
as DateTime,total: null == total ? _self.total : total // ignore: cast_nullable_to_non_nullable
as Money,barber: freezed == barber ? _self.barber : barber // ignore: cast_nullable_to_non_nullable
as LocalizedText?,services: null == services ? _self.services : services // ignore: cast_nullable_to_non_nullable
as List<LocalizedText>,
  ));
}
/// Create a copy of CardLastVisit
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get total {
  
  return $MoneyCopyWith<$Res>(_self.total, (value) {
    return _then(_self.copyWith(total: value));
  });
}
}


/// Adds pattern-matching-related methods to [CardLastVisit].
extension CardLastVisitPatterns on CardLastVisit {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _CardLastVisit value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _CardLastVisit() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _CardLastVisit value)  $default,){
final _that = this;
switch (_that) {
case _CardLastVisit():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _CardLastVisit value)?  $default,){
final _that = this;
switch (_that) {
case _CardLastVisit() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function(@UtcDateTimeConverter()  DateTime at,  Money total, @LocalizedOrNullConverter()  LocalizedText? barber, @LocalizedListConverter()  List<LocalizedText> services)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _CardLastVisit() when $default != null:
return $default(_that.at,_that.total,_that.barber,_that.services);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function(@UtcDateTimeConverter()  DateTime at,  Money total, @LocalizedOrNullConverter()  LocalizedText? barber, @LocalizedListConverter()  List<LocalizedText> services)  $default,) {final _that = this;
switch (_that) {
case _CardLastVisit():
return $default(_that.at,_that.total,_that.barber,_that.services);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function(@UtcDateTimeConverter()  DateTime at,  Money total, @LocalizedOrNullConverter()  LocalizedText? barber, @LocalizedListConverter()  List<LocalizedText> services)?  $default,) {final _that = this;
switch (_that) {
case _CardLastVisit() when $default != null:
return $default(_that.at,_that.total,_that.barber,_that.services);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _CardLastVisit implements CardLastVisit {
  const _CardLastVisit({@UtcDateTimeConverter() required this.at, required this.total, @LocalizedOrNullConverter()  LocalizedText? barber, @LocalizedListConverter()  List<LocalizedText> services = const []}): _barber = barber,_services = services;
  factory _CardLastVisit.fromJson(Map<String, dynamic> json) => _$CardLastVisitFromJson(json);

@override@UtcDateTimeConverter() final  DateTime at;
@override final  Money total;
 final  LocalizedText? _barber;
@override@LocalizedOrNullConverter() LocalizedText? get barber {
  final value = _barber;
  if (value == null) return null;
  if (_barber is EqualUnmodifiableMapView) return _barber;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(value);
}

 final  List<LocalizedText> _services;
@override@JsonKey()@LocalizedListConverter() List<LocalizedText> get services {
  if (_services is EqualUnmodifiableListView) return _services;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_services);
}


/// Create a copy of CardLastVisit
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$CardLastVisitCopyWith<_CardLastVisit> get copyWith => __$CardLastVisitCopyWithImpl<_CardLastVisit>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$CardLastVisitToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _CardLastVisit&&(identical(other.at, at) || other.at == at)&&(identical(other.total, total) || other.total == total)&&const DeepCollectionEquality().equals(other.barber, _barber)&&const DeepCollectionEquality().equals(other.services, _services));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,at,total,const DeepCollectionEquality().hash(_barber),const DeepCollectionEquality().hash(_services));
}

@override
String toString() {
    return 'CardLastVisit(at: $at, total: $total, barber: $barber, services: $services)';
}


}

/// @nodoc
abstract mixin class _$CardLastVisitCopyWith<$Res> implements $CardLastVisitCopyWith<$Res> {
  factory _$CardLastVisitCopyWith(_CardLastVisit value, $Res Function(_CardLastVisit) _then) = __$CardLastVisitCopyWithImpl;
@override @useResult
$Res call({
@UtcDateTimeConverter() DateTime at, Money total,@LocalizedOrNullConverter() LocalizedText? barber,@LocalizedListConverter() List<LocalizedText> services
});


@override $MoneyCopyWith<$Res> get total;

}
/// @nodoc
class __$CardLastVisitCopyWithImpl<$Res>
    implements _$CardLastVisitCopyWith<$Res> {
  __$CardLastVisitCopyWithImpl(this._self, this._then);

  final _CardLastVisit _self;
  final $Res Function(_CardLastVisit) _then;

/// Create a copy of CardLastVisit
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? at = null,Object? total = null,Object? barber = freezed,Object? services = null,}) {
  return _then(_CardLastVisit(
at: null == at ? _self.at : at // ignore: cast_nullable_to_non_nullable
as DateTime,total: null == total ? _self.total : total // ignore: cast_nullable_to_non_nullable
as Money,barber: freezed == barber ? _self._barber : barber // ignore: cast_nullable_to_non_nullable
as LocalizedText?,services: null == services ? _self._services : services // ignore: cast_nullable_to_non_nullable
as List<LocalizedText>,
  ));
}

/// Create a copy of CardLastVisit
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get total {
  
  return $MoneyCopyWith<$Res>(_self.total, (value) {
    return _then(_self.copyWith(total: value));
  });
}
}


/// @nodoc
mixin _$SaleOrder {

 String get id; String get status; SaleTotals get totals; List<SaleLine> get items; SaleHandoff? get handoff;
/// Create a copy of SaleOrder
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$SaleOrderCopyWith<SaleOrder> get copyWith => _$SaleOrderCopyWithImpl<SaleOrder>(this as SaleOrder, _$identity);

  /// Serializes this SaleOrder to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as SaleOrder;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is SaleOrder&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.status, _this.status) || other.status == _this.status)&&(identical(other.totals, _this.totals) || other.totals == _this.totals)&&const DeepCollectionEquality().equals(other.items, _this.items)&&(identical(other.handoff, _this.handoff) || other.handoff == _this.handoff));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as SaleOrder;
  return Object.hash(runtimeType,_this.id,_this.status,_this.totals,const DeepCollectionEquality().hash(_this.items),_this.handoff);
}

@override
String toString() {
  final _this = this as SaleOrder;
  return 'SaleOrder(id: ${_this.id}, status: ${_this.status}, totals: ${_this.totals}, items: ${_this.items}, handoff: ${_this.handoff})';
}


}

/// @nodoc
abstract mixin class $SaleOrderCopyWith<$Res>  {
  factory $SaleOrderCopyWith(SaleOrder value, $Res Function(SaleOrder) _then) = _$SaleOrderCopyWithImpl;
@useResult
$Res call({
 String id, String status, SaleTotals totals, List<SaleLine> items, SaleHandoff? handoff
});


$SaleTotalsCopyWith<$Res> get totals;$SaleHandoffCopyWith<$Res>? get handoff;

}
/// @nodoc
class _$SaleOrderCopyWithImpl<$Res>
    implements $SaleOrderCopyWith<$Res> {
  _$SaleOrderCopyWithImpl(this._self, this._then);

  final SaleOrder _self;
  final $Res Function(SaleOrder) _then;

/// Create a copy of SaleOrder
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? status = null,Object? totals = null,Object? items = null,Object? handoff = freezed,}) {
  return _then(SaleOrder(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,totals: null == totals ? _self.totals : totals // ignore: cast_nullable_to_non_nullable
as SaleTotals,items: null == items ? _self.items : items // ignore: cast_nullable_to_non_nullable
as List<SaleLine>,handoff: freezed == handoff ? _self.handoff : handoff // ignore: cast_nullable_to_non_nullable
as SaleHandoff?,
  ));
}
/// Create a copy of SaleOrder
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$SaleTotalsCopyWith<$Res> get totals {
  
  return $SaleTotalsCopyWith<$Res>(_self.totals, (value) {
    return _then(_self.copyWith(totals: value));
  });
}/// Create a copy of SaleOrder
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$SaleHandoffCopyWith<$Res>? get handoff {
    if (_self.handoff == null) {
    return null;
  }

  return $SaleHandoffCopyWith<$Res>(_self.handoff!, (value) {
    return _then(_self.copyWith(handoff: value));
  });
}
}


/// Adds pattern-matching-related methods to [SaleOrder].
extension SaleOrderPatterns on SaleOrder {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _SaleOrder value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _SaleOrder() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _SaleOrder value)  $default,){
final _that = this;
switch (_that) {
case _SaleOrder():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _SaleOrder value)?  $default,){
final _that = this;
switch (_that) {
case _SaleOrder() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String status,  SaleTotals totals,  List<SaleLine> items,  SaleHandoff? handoff)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _SaleOrder() when $default != null:
return $default(_that.id,_that.status,_that.totals,_that.items,_that.handoff);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String status,  SaleTotals totals,  List<SaleLine> items,  SaleHandoff? handoff)  $default,) {final _that = this;
switch (_that) {
case _SaleOrder():
return $default(_that.id,_that.status,_that.totals,_that.items,_that.handoff);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String status,  SaleTotals totals,  List<SaleLine> items,  SaleHandoff? handoff)?  $default,) {final _that = this;
switch (_that) {
case _SaleOrder() when $default != null:
return $default(_that.id,_that.status,_that.totals,_that.items,_that.handoff);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _SaleOrder implements SaleOrder {
  const _SaleOrder({required this.id, required this.status, required this.totals,  List<SaleLine> items = const [], this.handoff}): _items = items;
  factory _SaleOrder.fromJson(Map<String, dynamic> json) => _$SaleOrderFromJson(json);

@override final  String id;
@override final  String status;
@override final  SaleTotals totals;
 final  List<SaleLine> _items;
@override@JsonKey() List<SaleLine> get items {
  if (_items is EqualUnmodifiableListView) return _items;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_items);
}

@override final  SaleHandoff? handoff;

/// Create a copy of SaleOrder
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$SaleOrderCopyWith<_SaleOrder> get copyWith => __$SaleOrderCopyWithImpl<_SaleOrder>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$SaleOrderToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _SaleOrder&&(identical(other.id, id) || other.id == id)&&(identical(other.status, status) || other.status == status)&&(identical(other.totals, totals) || other.totals == totals)&&const DeepCollectionEquality().equals(other.items, _items)&&(identical(other.handoff, handoff) || other.handoff == handoff));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,status,totals,const DeepCollectionEquality().hash(_items),handoff);
}

@override
String toString() {
    return 'SaleOrder(id: $id, status: $status, totals: $totals, items: $items, handoff: $handoff)';
}


}

/// @nodoc
abstract mixin class _$SaleOrderCopyWith<$Res> implements $SaleOrderCopyWith<$Res> {
  factory _$SaleOrderCopyWith(_SaleOrder value, $Res Function(_SaleOrder) _then) = __$SaleOrderCopyWithImpl;
@override @useResult
$Res call({
 String id, String status, SaleTotals totals, List<SaleLine> items, SaleHandoff? handoff
});


@override $SaleTotalsCopyWith<$Res> get totals;@override $SaleHandoffCopyWith<$Res>? get handoff;

}
/// @nodoc
class __$SaleOrderCopyWithImpl<$Res>
    implements _$SaleOrderCopyWith<$Res> {
  __$SaleOrderCopyWithImpl(this._self, this._then);

  final _SaleOrder _self;
  final $Res Function(_SaleOrder) _then;

/// Create a copy of SaleOrder
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? status = null,Object? totals = null,Object? items = null,Object? handoff = freezed,}) {
  return _then(_SaleOrder(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,totals: null == totals ? _self.totals : totals // ignore: cast_nullable_to_non_nullable
as SaleTotals,items: null == items ? _self._items : items // ignore: cast_nullable_to_non_nullable
as List<SaleLine>,handoff: freezed == handoff ? _self.handoff : handoff // ignore: cast_nullable_to_non_nullable
as SaleHandoff?,
  ));
}

/// Create a copy of SaleOrder
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$SaleTotalsCopyWith<$Res> get totals {
  
  return $SaleTotalsCopyWith<$Res>(_self.totals, (value) {
    return _then(_self.copyWith(totals: value));
  });
}/// Create a copy of SaleOrder
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$SaleHandoffCopyWith<$Res>? get handoff {
    if (_self.handoff == null) {
    return null;
  }

  return $SaleHandoffCopyWith<$Res>(_self.handoff!, (value) {
    return _then(_self.copyWith(handoff: value));
  });
}
}


/// @nodoc
mixin _$SaleLine {

 int get id; String get type;@LocalizedConverter() LocalizedText get name; Money get total; int get quantity;
/// Create a copy of SaleLine
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$SaleLineCopyWith<SaleLine> get copyWith => _$SaleLineCopyWithImpl<SaleLine>(this as SaleLine, _$identity);

  /// Serializes this SaleLine to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as SaleLine;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is SaleLine&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.type, _this.type) || other.type == _this.type)&&const DeepCollectionEquality().equals(other.name, _this.name)&&(identical(other.total, _this.total) || other.total == _this.total)&&(identical(other.quantity, _this.quantity) || other.quantity == _this.quantity));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as SaleLine;
  return Object.hash(runtimeType,_this.id,_this.type,const DeepCollectionEquality().hash(_this.name),_this.total,_this.quantity);
}

@override
String toString() {
  final _this = this as SaleLine;
  return 'SaleLine(id: ${_this.id}, type: ${_this.type}, name: ${_this.name}, total: ${_this.total}, quantity: ${_this.quantity})';
}


}

/// @nodoc
abstract mixin class $SaleLineCopyWith<$Res>  {
  factory $SaleLineCopyWith(SaleLine value, $Res Function(SaleLine) _then) = _$SaleLineCopyWithImpl;
@useResult
$Res call({
 int id, String type,@LocalizedConverter() LocalizedText name, Money total, int quantity
});


$MoneyCopyWith<$Res> get total;

}
/// @nodoc
class _$SaleLineCopyWithImpl<$Res>
    implements $SaleLineCopyWith<$Res> {
  _$SaleLineCopyWithImpl(this._self, this._then);

  final SaleLine _self;
  final $Res Function(SaleLine) _then;

/// Create a copy of SaleLine
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? type = null,Object? name = null,Object? total = null,Object? quantity = null,}) {
  return _then(SaleLine(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,type: null == type ? _self.type : type // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,total: null == total ? _self.total : total // ignore: cast_nullable_to_non_nullable
as Money,quantity: null == quantity ? _self.quantity : quantity // ignore: cast_nullable_to_non_nullable
as int,
  ));
}
/// Create a copy of SaleLine
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get total {
  
  return $MoneyCopyWith<$Res>(_self.total, (value) {
    return _then(_self.copyWith(total: value));
  });
}
}


/// Adds pattern-matching-related methods to [SaleLine].
extension SaleLinePatterns on SaleLine {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _SaleLine value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _SaleLine() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _SaleLine value)  $default,){
final _that = this;
switch (_that) {
case _SaleLine():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _SaleLine value)?  $default,){
final _that = this;
switch (_that) {
case _SaleLine() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( int id,  String type, @LocalizedConverter()  LocalizedText name,  Money total,  int quantity)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _SaleLine() when $default != null:
return $default(_that.id,_that.type,_that.name,_that.total,_that.quantity);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( int id,  String type, @LocalizedConverter()  LocalizedText name,  Money total,  int quantity)  $default,) {final _that = this;
switch (_that) {
case _SaleLine():
return $default(_that.id,_that.type,_that.name,_that.total,_that.quantity);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( int id,  String type, @LocalizedConverter()  LocalizedText name,  Money total,  int quantity)?  $default,) {final _that = this;
switch (_that) {
case _SaleLine() when $default != null:
return $default(_that.id,_that.type,_that.name,_that.total,_that.quantity);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _SaleLine implements SaleLine {
  const _SaleLine({required this.id, required this.type, @LocalizedConverter() required  LocalizedText name, required this.total, this.quantity = 1}): _name = name;
  factory _SaleLine.fromJson(Map<String, dynamic> json) => _$SaleLineFromJson(json);

@override final  int id;
@override final  String type;
 final  LocalizedText _name;
@override@LocalizedConverter() LocalizedText get name {
  if (_name is EqualUnmodifiableMapView) return _name;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_name);
}

@override final  Money total;
@override@JsonKey() final  int quantity;

/// Create a copy of SaleLine
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$SaleLineCopyWith<_SaleLine> get copyWith => __$SaleLineCopyWithImpl<_SaleLine>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$SaleLineToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _SaleLine&&(identical(other.id, id) || other.id == id)&&(identical(other.type, type) || other.type == type)&&const DeepCollectionEquality().equals(other.name, _name)&&(identical(other.total, total) || other.total == total)&&(identical(other.quantity, quantity) || other.quantity == quantity));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,type,const DeepCollectionEquality().hash(_name),total,quantity);
}

@override
String toString() {
    return 'SaleLine(id: $id, type: $type, name: $name, total: $total, quantity: $quantity)';
}


}

/// @nodoc
abstract mixin class _$SaleLineCopyWith<$Res> implements $SaleLineCopyWith<$Res> {
  factory _$SaleLineCopyWith(_SaleLine value, $Res Function(_SaleLine) _then) = __$SaleLineCopyWithImpl;
@override @useResult
$Res call({
 int id, String type,@LocalizedConverter() LocalizedText name, Money total, int quantity
});


@override $MoneyCopyWith<$Res> get total;

}
/// @nodoc
class __$SaleLineCopyWithImpl<$Res>
    implements _$SaleLineCopyWith<$Res> {
  __$SaleLineCopyWithImpl(this._self, this._then);

  final _SaleLine _self;
  final $Res Function(_SaleLine) _then;

/// Create a copy of SaleLine
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? type = null,Object? name = null,Object? total = null,Object? quantity = null,}) {
  return _then(_SaleLine(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,type: null == type ? _self.type : type // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self._name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,total: null == total ? _self.total : total // ignore: cast_nullable_to_non_nullable
as Money,quantity: null == quantity ? _self.quantity : quantity // ignore: cast_nullable_to_non_nullable
as int,
  ));
}

/// Create a copy of SaleLine
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get total {
  
  return $MoneyCopyWith<$Res>(_self.total, (value) {
    return _then(_self.copyWith(total: value));
  });
}
}


/// @nodoc
mixin _$SaleTotals {

 Money get subtotal; Money get discount; Money get total; Money get due;
/// Create a copy of SaleTotals
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$SaleTotalsCopyWith<SaleTotals> get copyWith => _$SaleTotalsCopyWithImpl<SaleTotals>(this as SaleTotals, _$identity);

  /// Serializes this SaleTotals to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as SaleTotals;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is SaleTotals&&(identical(other.subtotal, _this.subtotal) || other.subtotal == _this.subtotal)&&(identical(other.discount, _this.discount) || other.discount == _this.discount)&&(identical(other.total, _this.total) || other.total == _this.total)&&(identical(other.due, _this.due) || other.due == _this.due));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as SaleTotals;
  return Object.hash(runtimeType,_this.subtotal,_this.discount,_this.total,_this.due);
}

@override
String toString() {
  final _this = this as SaleTotals;
  return 'SaleTotals(subtotal: ${_this.subtotal}, discount: ${_this.discount}, total: ${_this.total}, due: ${_this.due})';
}


}

/// @nodoc
abstract mixin class $SaleTotalsCopyWith<$Res>  {
  factory $SaleTotalsCopyWith(SaleTotals value, $Res Function(SaleTotals) _then) = _$SaleTotalsCopyWithImpl;
@useResult
$Res call({
 Money subtotal, Money discount, Money total, Money due
});


$MoneyCopyWith<$Res> get subtotal;$MoneyCopyWith<$Res> get discount;$MoneyCopyWith<$Res> get total;$MoneyCopyWith<$Res> get due;

}
/// @nodoc
class _$SaleTotalsCopyWithImpl<$Res>
    implements $SaleTotalsCopyWith<$Res> {
  _$SaleTotalsCopyWithImpl(this._self, this._then);

  final SaleTotals _self;
  final $Res Function(SaleTotals) _then;

/// Create a copy of SaleTotals
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? subtotal = null,Object? discount = null,Object? total = null,Object? due = null,}) {
  return _then(SaleTotals(
subtotal: null == subtotal ? _self.subtotal : subtotal // ignore: cast_nullable_to_non_nullable
as Money,discount: null == discount ? _self.discount : discount // ignore: cast_nullable_to_non_nullable
as Money,total: null == total ? _self.total : total // ignore: cast_nullable_to_non_nullable
as Money,due: null == due ? _self.due : due // ignore: cast_nullable_to_non_nullable
as Money,
  ));
}
/// Create a copy of SaleTotals
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get subtotal {
  
  return $MoneyCopyWith<$Res>(_self.subtotal, (value) {
    return _then(_self.copyWith(subtotal: value));
  });
}/// Create a copy of SaleTotals
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get discount {
  
  return $MoneyCopyWith<$Res>(_self.discount, (value) {
    return _then(_self.copyWith(discount: value));
  });
}/// Create a copy of SaleTotals
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get total {
  
  return $MoneyCopyWith<$Res>(_self.total, (value) {
    return _then(_self.copyWith(total: value));
  });
}/// Create a copy of SaleTotals
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get due {
  
  return $MoneyCopyWith<$Res>(_self.due, (value) {
    return _then(_self.copyWith(due: value));
  });
}
}


/// Adds pattern-matching-related methods to [SaleTotals].
extension SaleTotalsPatterns on SaleTotals {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _SaleTotals value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _SaleTotals() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _SaleTotals value)  $default,){
final _that = this;
switch (_that) {
case _SaleTotals():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _SaleTotals value)?  $default,){
final _that = this;
switch (_that) {
case _SaleTotals() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( Money subtotal,  Money discount,  Money total,  Money due)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _SaleTotals() when $default != null:
return $default(_that.subtotal,_that.discount,_that.total,_that.due);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( Money subtotal,  Money discount,  Money total,  Money due)  $default,) {final _that = this;
switch (_that) {
case _SaleTotals():
return $default(_that.subtotal,_that.discount,_that.total,_that.due);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( Money subtotal,  Money discount,  Money total,  Money due)?  $default,) {final _that = this;
switch (_that) {
case _SaleTotals() when $default != null:
return $default(_that.subtotal,_that.discount,_that.total,_that.due);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _SaleTotals implements SaleTotals {
  const _SaleTotals({required this.subtotal, required this.discount, required this.total, required this.due});
  factory _SaleTotals.fromJson(Map<String, dynamic> json) => _$SaleTotalsFromJson(json);

@override final  Money subtotal;
@override final  Money discount;
@override final  Money total;
@override final  Money due;

/// Create a copy of SaleTotals
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$SaleTotalsCopyWith<_SaleTotals> get copyWith => __$SaleTotalsCopyWithImpl<_SaleTotals>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$SaleTotalsToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _SaleTotals&&(identical(other.subtotal, subtotal) || other.subtotal == subtotal)&&(identical(other.discount, discount) || other.discount == discount)&&(identical(other.total, total) || other.total == total)&&(identical(other.due, due) || other.due == due));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,subtotal,discount,total,due);
}

@override
String toString() {
    return 'SaleTotals(subtotal: $subtotal, discount: $discount, total: $total, due: $due)';
}


}

/// @nodoc
abstract mixin class _$SaleTotalsCopyWith<$Res> implements $SaleTotalsCopyWith<$Res> {
  factory _$SaleTotalsCopyWith(_SaleTotals value, $Res Function(_SaleTotals) _then) = __$SaleTotalsCopyWithImpl;
@override @useResult
$Res call({
 Money subtotal, Money discount, Money total, Money due
});


@override $MoneyCopyWith<$Res> get subtotal;@override $MoneyCopyWith<$Res> get discount;@override $MoneyCopyWith<$Res> get total;@override $MoneyCopyWith<$Res> get due;

}
/// @nodoc
class __$SaleTotalsCopyWithImpl<$Res>
    implements _$SaleTotalsCopyWith<$Res> {
  __$SaleTotalsCopyWithImpl(this._self, this._then);

  final _SaleTotals _self;
  final $Res Function(_SaleTotals) _then;

/// Create a copy of SaleTotals
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? subtotal = null,Object? discount = null,Object? total = null,Object? due = null,}) {
  return _then(_SaleTotals(
subtotal: null == subtotal ? _self.subtotal : subtotal // ignore: cast_nullable_to_non_nullable
as Money,discount: null == discount ? _self.discount : discount // ignore: cast_nullable_to_non_nullable
as Money,total: null == total ? _self.total : total // ignore: cast_nullable_to_non_nullable
as Money,due: null == due ? _self.due : due // ignore: cast_nullable_to_non_nullable
as Money,
  ));
}

/// Create a copy of SaleTotals
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get subtotal {
  
  return $MoneyCopyWith<$Res>(_self.subtotal, (value) {
    return _then(_self.copyWith(subtotal: value));
  });
}/// Create a copy of SaleTotals
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get discount {
  
  return $MoneyCopyWith<$Res>(_self.discount, (value) {
    return _then(_self.copyWith(discount: value));
  });
}/// Create a copy of SaleTotals
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get total {
  
  return $MoneyCopyWith<$Res>(_self.total, (value) {
    return _then(_self.copyWith(total: value));
  });
}/// Create a copy of SaleTotals
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get due {
  
  return $MoneyCopyWith<$Res>(_self.due, (value) {
    return _then(_self.copyWith(due: value));
  });
}
}


/// @nodoc
mixin _$SaleHandoff {

 bool get canCheckout;
/// Create a copy of SaleHandoff
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$SaleHandoffCopyWith<SaleHandoff> get copyWith => _$SaleHandoffCopyWithImpl<SaleHandoff>(this as SaleHandoff, _$identity);

  /// Serializes this SaleHandoff to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as SaleHandoff;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is SaleHandoff&&(identical(other.canCheckout, _this.canCheckout) || other.canCheckout == _this.canCheckout));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as SaleHandoff;
  return Object.hash(runtimeType,_this.canCheckout);
}

@override
String toString() {
  final _this = this as SaleHandoff;
  return 'SaleHandoff(canCheckout: ${_this.canCheckout})';
}


}

/// @nodoc
abstract mixin class $SaleHandoffCopyWith<$Res>  {
  factory $SaleHandoffCopyWith(SaleHandoff value, $Res Function(SaleHandoff) _then) = _$SaleHandoffCopyWithImpl;
@useResult
$Res call({
 bool canCheckout
});




}
/// @nodoc
class _$SaleHandoffCopyWithImpl<$Res>
    implements $SaleHandoffCopyWith<$Res> {
  _$SaleHandoffCopyWithImpl(this._self, this._then);

  final SaleHandoff _self;
  final $Res Function(SaleHandoff) _then;

/// Create a copy of SaleHandoff
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? canCheckout = null,}) {
  return _then(SaleHandoff(
canCheckout: null == canCheckout ? _self.canCheckout : canCheckout // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

}


/// Adds pattern-matching-related methods to [SaleHandoff].
extension SaleHandoffPatterns on SaleHandoff {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _SaleHandoff value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _SaleHandoff() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _SaleHandoff value)  $default,){
final _that = this;
switch (_that) {
case _SaleHandoff():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _SaleHandoff value)?  $default,){
final _that = this;
switch (_that) {
case _SaleHandoff() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( bool canCheckout)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _SaleHandoff() when $default != null:
return $default(_that.canCheckout);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( bool canCheckout)  $default,) {final _that = this;
switch (_that) {
case _SaleHandoff():
return $default(_that.canCheckout);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( bool canCheckout)?  $default,) {final _that = this;
switch (_that) {
case _SaleHandoff() when $default != null:
return $default(_that.canCheckout);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _SaleHandoff implements SaleHandoff {
  const _SaleHandoff({this.canCheckout = false});
  factory _SaleHandoff.fromJson(Map<String, dynamic> json) => _$SaleHandoffFromJson(json);

@override@JsonKey() final  bool canCheckout;

/// Create a copy of SaleHandoff
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$SaleHandoffCopyWith<_SaleHandoff> get copyWith => __$SaleHandoffCopyWithImpl<_SaleHandoff>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$SaleHandoffToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _SaleHandoff&&(identical(other.canCheckout, canCheckout) || other.canCheckout == canCheckout));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,canCheckout);
}

@override
String toString() {
    return 'SaleHandoff(canCheckout: $canCheckout)';
}


}

/// @nodoc
abstract mixin class _$SaleHandoffCopyWith<$Res> implements $SaleHandoffCopyWith<$Res> {
  factory _$SaleHandoffCopyWith(_SaleHandoff value, $Res Function(_SaleHandoff) _then) = __$SaleHandoffCopyWithImpl;
@override @useResult
$Res call({
 bool canCheckout
});




}
/// @nodoc
class __$SaleHandoffCopyWithImpl<$Res>
    implements _$SaleHandoffCopyWith<$Res> {
  __$SaleHandoffCopyWithImpl(this._self, this._then);

  final _SaleHandoff _self;
  final $Res Function(_SaleHandoff) _then;

/// Create a copy of SaleHandoff
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? canCheckout = null,}) {
  return _then(_SaleHandoff(
canCheckout: null == canCheckout ? _self.canCheckout : canCheckout // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}


}


/// @nodoc
mixin _$BranchSchedule {

 String get branch; List<WorkInterval> get intervals;
/// Create a copy of BranchSchedule
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$BranchScheduleCopyWith<BranchSchedule> get copyWith => _$BranchScheduleCopyWithImpl<BranchSchedule>(this as BranchSchedule, _$identity);

  /// Serializes this BranchSchedule to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as BranchSchedule;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is BranchSchedule&&(identical(other.branch, _this.branch) || other.branch == _this.branch)&&const DeepCollectionEquality().equals(other.intervals, _this.intervals));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as BranchSchedule;
  return Object.hash(runtimeType,_this.branch,const DeepCollectionEquality().hash(_this.intervals));
}

@override
String toString() {
  final _this = this as BranchSchedule;
  return 'BranchSchedule(branch: ${_this.branch}, intervals: ${_this.intervals})';
}


}

/// @nodoc
abstract mixin class $BranchScheduleCopyWith<$Res>  {
  factory $BranchScheduleCopyWith(BranchSchedule value, $Res Function(BranchSchedule) _then) = _$BranchScheduleCopyWithImpl;
@useResult
$Res call({
 String branch, List<WorkInterval> intervals
});




}
/// @nodoc
class _$BranchScheduleCopyWithImpl<$Res>
    implements $BranchScheduleCopyWith<$Res> {
  _$BranchScheduleCopyWithImpl(this._self, this._then);

  final BranchSchedule _self;
  final $Res Function(BranchSchedule) _then;

/// Create a copy of BranchSchedule
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? branch = null,Object? intervals = null,}) {
  return _then(BranchSchedule(
branch: null == branch ? _self.branch : branch // ignore: cast_nullable_to_non_nullable
as String,intervals: null == intervals ? _self.intervals : intervals // ignore: cast_nullable_to_non_nullable
as List<WorkInterval>,
  ));
}

}


/// Adds pattern-matching-related methods to [BranchSchedule].
extension BranchSchedulePatterns on BranchSchedule {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _BranchSchedule value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _BranchSchedule() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _BranchSchedule value)  $default,){
final _that = this;
switch (_that) {
case _BranchSchedule():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _BranchSchedule value)?  $default,){
final _that = this;
switch (_that) {
case _BranchSchedule() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String branch,  List<WorkInterval> intervals)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _BranchSchedule() when $default != null:
return $default(_that.branch,_that.intervals);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String branch,  List<WorkInterval> intervals)  $default,) {final _that = this;
switch (_that) {
case _BranchSchedule():
return $default(_that.branch,_that.intervals);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String branch,  List<WorkInterval> intervals)?  $default,) {final _that = this;
switch (_that) {
case _BranchSchedule() when $default != null:
return $default(_that.branch,_that.intervals);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _BranchSchedule implements BranchSchedule {
  const _BranchSchedule({required this.branch,  List<WorkInterval> intervals = const []}): _intervals = intervals;
  factory _BranchSchedule.fromJson(Map<String, dynamic> json) => _$BranchScheduleFromJson(json);

@override final  String branch;
 final  List<WorkInterval> _intervals;
@override@JsonKey() List<WorkInterval> get intervals {
  if (_intervals is EqualUnmodifiableListView) return _intervals;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_intervals);
}


/// Create a copy of BranchSchedule
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$BranchScheduleCopyWith<_BranchSchedule> get copyWith => __$BranchScheduleCopyWithImpl<_BranchSchedule>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$BranchScheduleToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _BranchSchedule&&(identical(other.branch, branch) || other.branch == branch)&&const DeepCollectionEquality().equals(other.intervals, _intervals));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,branch,const DeepCollectionEquality().hash(_intervals));
}

@override
String toString() {
    return 'BranchSchedule(branch: $branch, intervals: $intervals)';
}


}

/// @nodoc
abstract mixin class _$BranchScheduleCopyWith<$Res> implements $BranchScheduleCopyWith<$Res> {
  factory _$BranchScheduleCopyWith(_BranchSchedule value, $Res Function(_BranchSchedule) _then) = __$BranchScheduleCopyWithImpl;
@override @useResult
$Res call({
 String branch, List<WorkInterval> intervals
});




}
/// @nodoc
class __$BranchScheduleCopyWithImpl<$Res>
    implements _$BranchScheduleCopyWith<$Res> {
  __$BranchScheduleCopyWithImpl(this._self, this._then);

  final _BranchSchedule _self;
  final $Res Function(_BranchSchedule) _then;

/// Create a copy of BranchSchedule
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? branch = null,Object? intervals = null,}) {
  return _then(_BranchSchedule(
branch: null == branch ? _self.branch : branch // ignore: cast_nullable_to_non_nullable
as String,intervals: null == intervals ? _self._intervals : intervals // ignore: cast_nullable_to_non_nullable
as List<WorkInterval>,
  ));
}


}


/// @nodoc
mixin _$WorkInterval {

@UtcDateTimeConverter() DateTime get start;@UtcDateTimeConverter() DateTime get end;
/// Create a copy of WorkInterval
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$WorkIntervalCopyWith<WorkInterval> get copyWith => _$WorkIntervalCopyWithImpl<WorkInterval>(this as WorkInterval, _$identity);

  /// Serializes this WorkInterval to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as WorkInterval;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is WorkInterval&&(identical(other.start, _this.start) || other.start == _this.start)&&(identical(other.end, _this.end) || other.end == _this.end));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as WorkInterval;
  return Object.hash(runtimeType,_this.start,_this.end);
}

@override
String toString() {
  final _this = this as WorkInterval;
  return 'WorkInterval(start: ${_this.start}, end: ${_this.end})';
}


}

/// @nodoc
abstract mixin class $WorkIntervalCopyWith<$Res>  {
  factory $WorkIntervalCopyWith(WorkInterval value, $Res Function(WorkInterval) _then) = _$WorkIntervalCopyWithImpl;
@useResult
$Res call({
@UtcDateTimeConverter() DateTime start,@UtcDateTimeConverter() DateTime end
});




}
/// @nodoc
class _$WorkIntervalCopyWithImpl<$Res>
    implements $WorkIntervalCopyWith<$Res> {
  _$WorkIntervalCopyWithImpl(this._self, this._then);

  final WorkInterval _self;
  final $Res Function(WorkInterval) _then;

/// Create a copy of WorkInterval
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? start = null,Object? end = null,}) {
  return _then(WorkInterval(
start: null == start ? _self.start : start // ignore: cast_nullable_to_non_nullable
as DateTime,end: null == end ? _self.end : end // ignore: cast_nullable_to_non_nullable
as DateTime,
  ));
}

}


/// Adds pattern-matching-related methods to [WorkInterval].
extension WorkIntervalPatterns on WorkInterval {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _WorkInterval value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _WorkInterval() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _WorkInterval value)  $default,){
final _that = this;
switch (_that) {
case _WorkInterval():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _WorkInterval value)?  $default,){
final _that = this;
switch (_that) {
case _WorkInterval() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function(@UtcDateTimeConverter()  DateTime start, @UtcDateTimeConverter()  DateTime end)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _WorkInterval() when $default != null:
return $default(_that.start,_that.end);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function(@UtcDateTimeConverter()  DateTime start, @UtcDateTimeConverter()  DateTime end)  $default,) {final _that = this;
switch (_that) {
case _WorkInterval():
return $default(_that.start,_that.end);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function(@UtcDateTimeConverter()  DateTime start, @UtcDateTimeConverter()  DateTime end)?  $default,) {final _that = this;
switch (_that) {
case _WorkInterval() when $default != null:
return $default(_that.start,_that.end);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _WorkInterval implements WorkInterval {
  const _WorkInterval({@UtcDateTimeConverter() required this.start, @UtcDateTimeConverter() required this.end});
  factory _WorkInterval.fromJson(Map<String, dynamic> json) => _$WorkIntervalFromJson(json);

@override@UtcDateTimeConverter() final  DateTime start;
@override@UtcDateTimeConverter() final  DateTime end;

/// Create a copy of WorkInterval
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$WorkIntervalCopyWith<_WorkInterval> get copyWith => __$WorkIntervalCopyWithImpl<_WorkInterval>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$WorkIntervalToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _WorkInterval&&(identical(other.start, start) || other.start == start)&&(identical(other.end, end) || other.end == end));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,start,end);
}

@override
String toString() {
    return 'WorkInterval(start: $start, end: $end)';
}


}

/// @nodoc
abstract mixin class _$WorkIntervalCopyWith<$Res> implements $WorkIntervalCopyWith<$Res> {
  factory _$WorkIntervalCopyWith(_WorkInterval value, $Res Function(_WorkInterval) _then) = __$WorkIntervalCopyWithImpl;
@override @useResult
$Res call({
@UtcDateTimeConverter() DateTime start,@UtcDateTimeConverter() DateTime end
});




}
/// @nodoc
class __$WorkIntervalCopyWithImpl<$Res>
    implements _$WorkIntervalCopyWith<$Res> {
  __$WorkIntervalCopyWithImpl(this._self, this._then);

  final _WorkInterval _self;
  final $Res Function(_WorkInterval) _then;

/// Create a copy of WorkInterval
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? start = null,Object? end = null,}) {
  return _then(_WorkInterval(
start: null == start ? _self.start : start // ignore: cast_nullable_to_non_nullable
as DateTime,end: null == end ? _self.end : end // ignore: cast_nullable_to_non_nullable
as DateTime,
  ));
}


}


/// @nodoc
mixin _$TimeOffRequest {

 String get id;@UtcDateTimeConverter() DateTime get startsAt;@UtcDateTimeConverter() DateTime get endsAt; String get type; String get status; String? get reason;
/// Create a copy of TimeOffRequest
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$TimeOffRequestCopyWith<TimeOffRequest> get copyWith => _$TimeOffRequestCopyWithImpl<TimeOffRequest>(this as TimeOffRequest, _$identity);

  /// Serializes this TimeOffRequest to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as TimeOffRequest;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is TimeOffRequest&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.startsAt, _this.startsAt) || other.startsAt == _this.startsAt)&&(identical(other.endsAt, _this.endsAt) || other.endsAt == _this.endsAt)&&(identical(other.type, _this.type) || other.type == _this.type)&&(identical(other.status, _this.status) || other.status == _this.status)&&(identical(other.reason, _this.reason) || other.reason == _this.reason));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as TimeOffRequest;
  return Object.hash(runtimeType,_this.id,_this.startsAt,_this.endsAt,_this.type,_this.status,_this.reason);
}

@override
String toString() {
  final _this = this as TimeOffRequest;
  return 'TimeOffRequest(id: ${_this.id}, startsAt: ${_this.startsAt}, endsAt: ${_this.endsAt}, type: ${_this.type}, status: ${_this.status}, reason: ${_this.reason})';
}


}

/// @nodoc
abstract mixin class $TimeOffRequestCopyWith<$Res>  {
  factory $TimeOffRequestCopyWith(TimeOffRequest value, $Res Function(TimeOffRequest) _then) = _$TimeOffRequestCopyWithImpl;
@useResult
$Res call({
 String id,@UtcDateTimeConverter() DateTime startsAt,@UtcDateTimeConverter() DateTime endsAt, String type, String status, String? reason
});




}
/// @nodoc
class _$TimeOffRequestCopyWithImpl<$Res>
    implements $TimeOffRequestCopyWith<$Res> {
  _$TimeOffRequestCopyWithImpl(this._self, this._then);

  final TimeOffRequest _self;
  final $Res Function(TimeOffRequest) _then;

/// Create a copy of TimeOffRequest
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? startsAt = null,Object? endsAt = null,Object? type = null,Object? status = null,Object? reason = freezed,}) {
  return _then(TimeOffRequest(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,startsAt: null == startsAt ? _self.startsAt : startsAt // ignore: cast_nullable_to_non_nullable
as DateTime,endsAt: null == endsAt ? _self.endsAt : endsAt // ignore: cast_nullable_to_non_nullable
as DateTime,type: null == type ? _self.type : type // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,reason: freezed == reason ? _self.reason : reason // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}

}


/// Adds pattern-matching-related methods to [TimeOffRequest].
extension TimeOffRequestPatterns on TimeOffRequest {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _TimeOffRequest value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _TimeOffRequest() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _TimeOffRequest value)  $default,){
final _that = this;
switch (_that) {
case _TimeOffRequest():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _TimeOffRequest value)?  $default,){
final _that = this;
switch (_that) {
case _TimeOffRequest() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id, @UtcDateTimeConverter()  DateTime startsAt, @UtcDateTimeConverter()  DateTime endsAt,  String type,  String status,  String? reason)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _TimeOffRequest() when $default != null:
return $default(_that.id,_that.startsAt,_that.endsAt,_that.type,_that.status,_that.reason);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id, @UtcDateTimeConverter()  DateTime startsAt, @UtcDateTimeConverter()  DateTime endsAt,  String type,  String status,  String? reason)  $default,) {final _that = this;
switch (_that) {
case _TimeOffRequest():
return $default(_that.id,_that.startsAt,_that.endsAt,_that.type,_that.status,_that.reason);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id, @UtcDateTimeConverter()  DateTime startsAt, @UtcDateTimeConverter()  DateTime endsAt,  String type,  String status,  String? reason)?  $default,) {final _that = this;
switch (_that) {
case _TimeOffRequest() when $default != null:
return $default(_that.id,_that.startsAt,_that.endsAt,_that.type,_that.status,_that.reason);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _TimeOffRequest implements TimeOffRequest {
  const _TimeOffRequest({required this.id, @UtcDateTimeConverter() required this.startsAt, @UtcDateTimeConverter() required this.endsAt, required this.type, required this.status, this.reason});
  factory _TimeOffRequest.fromJson(Map<String, dynamic> json) => _$TimeOffRequestFromJson(json);

@override final  String id;
@override@UtcDateTimeConverter() final  DateTime startsAt;
@override@UtcDateTimeConverter() final  DateTime endsAt;
@override final  String type;
@override final  String status;
@override final  String? reason;

/// Create a copy of TimeOffRequest
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$TimeOffRequestCopyWith<_TimeOffRequest> get copyWith => __$TimeOffRequestCopyWithImpl<_TimeOffRequest>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$TimeOffRequestToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _TimeOffRequest&&(identical(other.id, id) || other.id == id)&&(identical(other.startsAt, startsAt) || other.startsAt == startsAt)&&(identical(other.endsAt, endsAt) || other.endsAt == endsAt)&&(identical(other.type, type) || other.type == type)&&(identical(other.status, status) || other.status == status)&&(identical(other.reason, reason) || other.reason == reason));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,startsAt,endsAt,type,status,reason);
}

@override
String toString() {
    return 'TimeOffRequest(id: $id, startsAt: $startsAt, endsAt: $endsAt, type: $type, status: $status, reason: $reason)';
}


}

/// @nodoc
abstract mixin class _$TimeOffRequestCopyWith<$Res> implements $TimeOffRequestCopyWith<$Res> {
  factory _$TimeOffRequestCopyWith(_TimeOffRequest value, $Res Function(_TimeOffRequest) _then) = __$TimeOffRequestCopyWithImpl;
@override @useResult
$Res call({
 String id,@UtcDateTimeConverter() DateTime startsAt,@UtcDateTimeConverter() DateTime endsAt, String type, String status, String? reason
});




}
/// @nodoc
class __$TimeOffRequestCopyWithImpl<$Res>
    implements _$TimeOffRequestCopyWith<$Res> {
  __$TimeOffRequestCopyWithImpl(this._self, this._then);

  final _TimeOffRequest _self;
  final $Res Function(_TimeOffRequest) _then;

/// Create a copy of TimeOffRequest
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? startsAt = null,Object? endsAt = null,Object? type = null,Object? status = null,Object? reason = freezed,}) {
  return _then(_TimeOffRequest(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,startsAt: null == startsAt ? _self.startsAt : startsAt // ignore: cast_nullable_to_non_nullable
as DateTime,endsAt: null == endsAt ? _self.endsAt : endsAt // ignore: cast_nullable_to_non_nullable
as DateTime,type: null == type ? _self.type : type // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,reason: freezed == reason ? _self.reason : reason // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}


}

// dart format on
