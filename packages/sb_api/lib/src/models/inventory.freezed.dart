// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'inventory.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;

/// @nodoc
mixin _$ScannedProduct {

 String get id;@LocalizedConverter() LocalizedText get name; String get sku; Money get price; String? get barcode; String get usage; int? get onHand;
/// Create a copy of ScannedProduct
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$ScannedProductCopyWith<ScannedProduct> get copyWith => _$ScannedProductCopyWithImpl<ScannedProduct>(this as ScannedProduct, _$identity);

  /// Serializes this ScannedProduct to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as ScannedProduct;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is ScannedProduct&&(identical(other.id, _this.id) || other.id == _this.id)&&const DeepCollectionEquality().equals(other.name, _this.name)&&(identical(other.sku, _this.sku) || other.sku == _this.sku)&&(identical(other.price, _this.price) || other.price == _this.price)&&(identical(other.barcode, _this.barcode) || other.barcode == _this.barcode)&&(identical(other.usage, _this.usage) || other.usage == _this.usage)&&(identical(other.onHand, _this.onHand) || other.onHand == _this.onHand));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as ScannedProduct;
  return Object.hash(runtimeType,_this.id,const DeepCollectionEquality().hash(_this.name),_this.sku,_this.price,_this.barcode,_this.usage,_this.onHand);
}

@override
String toString() {
  final _this = this as ScannedProduct;
  return 'ScannedProduct(id: ${_this.id}, name: ${_this.name}, sku: ${_this.sku}, price: ${_this.price}, barcode: ${_this.barcode}, usage: ${_this.usage}, onHand: ${_this.onHand})';
}


}

/// @nodoc
abstract mixin class $ScannedProductCopyWith<$Res>  {
  factory $ScannedProductCopyWith(ScannedProduct value, $Res Function(ScannedProduct) _then) = _$ScannedProductCopyWithImpl;
@useResult
$Res call({
 String id,@LocalizedConverter() LocalizedText name, String sku, Money price, String? barcode, String usage, int? onHand
});


$MoneyCopyWith<$Res> get price;

}
/// @nodoc
class _$ScannedProductCopyWithImpl<$Res>
    implements $ScannedProductCopyWith<$Res> {
  _$ScannedProductCopyWithImpl(this._self, this._then);

  final ScannedProduct _self;
  final $Res Function(ScannedProduct) _then;

/// Create a copy of ScannedProduct
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? name = null,Object? sku = null,Object? price = null,Object? barcode = freezed,Object? usage = null,Object? onHand = freezed,}) {
  return _then(ScannedProduct(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,sku: null == sku ? _self.sku : sku // ignore: cast_nullable_to_non_nullable
as String,price: null == price ? _self.price : price // ignore: cast_nullable_to_non_nullable
as Money,barcode: freezed == barcode ? _self.barcode : barcode // ignore: cast_nullable_to_non_nullable
as String?,usage: null == usage ? _self.usage : usage // ignore: cast_nullable_to_non_nullable
as String,onHand: freezed == onHand ? _self.onHand : onHand // ignore: cast_nullable_to_non_nullable
as int?,
  ));
}
/// Create a copy of ScannedProduct
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get price {
  
  return $MoneyCopyWith<$Res>(_self.price, (value) {
    return _then(_self.copyWith(price: value));
  });
}
}


/// Adds pattern-matching-related methods to [ScannedProduct].
extension ScannedProductPatterns on ScannedProduct {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _ScannedProduct value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _ScannedProduct() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _ScannedProduct value)  $default,){
final _that = this;
switch (_that) {
case _ScannedProduct():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _ScannedProduct value)?  $default,){
final _that = this;
switch (_that) {
case _ScannedProduct() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id, @LocalizedConverter()  LocalizedText name,  String sku,  Money price,  String? barcode,  String usage,  int? onHand)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _ScannedProduct() when $default != null:
return $default(_that.id,_that.name,_that.sku,_that.price,_that.barcode,_that.usage,_that.onHand);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id, @LocalizedConverter()  LocalizedText name,  String sku,  Money price,  String? barcode,  String usage,  int? onHand)  $default,) {final _that = this;
switch (_that) {
case _ScannedProduct():
return $default(_that.id,_that.name,_that.sku,_that.price,_that.barcode,_that.usage,_that.onHand);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id, @LocalizedConverter()  LocalizedText name,  String sku,  Money price,  String? barcode,  String usage,  int? onHand)?  $default,) {final _that = this;
switch (_that) {
case _ScannedProduct() when $default != null:
return $default(_that.id,_that.name,_that.sku,_that.price,_that.barcode,_that.usage,_that.onHand);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _ScannedProduct extends ScannedProduct {
  const _ScannedProduct({required this.id, @LocalizedConverter() required  LocalizedText name, required this.sku, required this.price, this.barcode, this.usage = 'retail', this.onHand}): _name = name,super._();
  factory _ScannedProduct.fromJson(Map<String, dynamic> json) => _$ScannedProductFromJson(json);

@override final  String id;
 final  LocalizedText _name;
@override@LocalizedConverter() LocalizedText get name {
  if (_name is EqualUnmodifiableMapView) return _name;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_name);
}

@override final  String sku;
@override final  Money price;
@override final  String? barcode;
@override@JsonKey() final  String usage;
@override final  int? onHand;

/// Create a copy of ScannedProduct
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$ScannedProductCopyWith<_ScannedProduct> get copyWith => __$ScannedProductCopyWithImpl<_ScannedProduct>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$ScannedProductToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _ScannedProduct&&(identical(other.id, id) || other.id == id)&&const DeepCollectionEquality().equals(other.name, _name)&&(identical(other.sku, sku) || other.sku == sku)&&(identical(other.price, price) || other.price == price)&&(identical(other.barcode, barcode) || other.barcode == barcode)&&(identical(other.usage, usage) || other.usage == usage)&&(identical(other.onHand, onHand) || other.onHand == onHand));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,const DeepCollectionEquality().hash(_name),sku,price,barcode,usage,onHand);
}

@override
String toString() {
    return 'ScannedProduct(id: $id, name: $name, sku: $sku, price: $price, barcode: $barcode, usage: $usage, onHand: $onHand)';
}


}

/// @nodoc
abstract mixin class _$ScannedProductCopyWith<$Res> implements $ScannedProductCopyWith<$Res> {
  factory _$ScannedProductCopyWith(_ScannedProduct value, $Res Function(_ScannedProduct) _then) = __$ScannedProductCopyWithImpl;
@override @useResult
$Res call({
 String id,@LocalizedConverter() LocalizedText name, String sku, Money price, String? barcode, String usage, int? onHand
});


@override $MoneyCopyWith<$Res> get price;

}
/// @nodoc
class __$ScannedProductCopyWithImpl<$Res>
    implements _$ScannedProductCopyWith<$Res> {
  __$ScannedProductCopyWithImpl(this._self, this._then);

  final _ScannedProduct _self;
  final $Res Function(_ScannedProduct) _then;

/// Create a copy of ScannedProduct
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? name = null,Object? sku = null,Object? price = null,Object? barcode = freezed,Object? usage = null,Object? onHand = freezed,}) {
  return _then(_ScannedProduct(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self._name : name // ignore: cast_nullable_to_non_nullable
as LocalizedText,sku: null == sku ? _self.sku : sku // ignore: cast_nullable_to_non_nullable
as String,price: null == price ? _self.price : price // ignore: cast_nullable_to_non_nullable
as Money,barcode: freezed == barcode ? _self.barcode : barcode // ignore: cast_nullable_to_non_nullable
as String?,usage: null == usage ? _self.usage : usage // ignore: cast_nullable_to_non_nullable
as String,onHand: freezed == onHand ? _self.onHand : onHand // ignore: cast_nullable_to_non_nullable
as int?,
  ));
}

/// Create a copy of ScannedProduct
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get price {
  
  return $MoneyCopyWith<$Res>(_self.price, (value) {
    return _then(_self.copyWith(price: value));
  });
}
}


/// @nodoc
mixin _$CommissionStatement {

 String get id; String get status; CommissionPeriod get period; Money get services; Money get products; Money get tips; Money get deductions; Money get total; bool get locked;@UtcDateTimeOrNullConverter() DateTime? get approvedAt; List<CommissionLine> get lines; List<CommissionDeductionItem> get deductionItems;
/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$CommissionStatementCopyWith<CommissionStatement> get copyWith => _$CommissionStatementCopyWithImpl<CommissionStatement>(this as CommissionStatement, _$identity);

  /// Serializes this CommissionStatement to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as CommissionStatement;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is CommissionStatement&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.status, _this.status) || other.status == _this.status)&&(identical(other.period, _this.period) || other.period == _this.period)&&(identical(other.services, _this.services) || other.services == _this.services)&&(identical(other.products, _this.products) || other.products == _this.products)&&(identical(other.tips, _this.tips) || other.tips == _this.tips)&&(identical(other.deductions, _this.deductions) || other.deductions == _this.deductions)&&(identical(other.total, _this.total) || other.total == _this.total)&&(identical(other.locked, _this.locked) || other.locked == _this.locked)&&(identical(other.approvedAt, _this.approvedAt) || other.approvedAt == _this.approvedAt)&&const DeepCollectionEquality().equals(other.lines, _this.lines)&&const DeepCollectionEquality().equals(other.deductionItems, _this.deductionItems));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as CommissionStatement;
  return Object.hash(runtimeType,_this.id,_this.status,_this.period,_this.services,_this.products,_this.tips,_this.deductions,_this.total,_this.locked,_this.approvedAt,const DeepCollectionEquality().hash(_this.lines),const DeepCollectionEquality().hash(_this.deductionItems));
}

@override
String toString() {
  final _this = this as CommissionStatement;
  return 'CommissionStatement(id: ${_this.id}, status: ${_this.status}, period: ${_this.period}, services: ${_this.services}, products: ${_this.products}, tips: ${_this.tips}, deductions: ${_this.deductions}, total: ${_this.total}, locked: ${_this.locked}, approvedAt: ${_this.approvedAt}, lines: ${_this.lines}, deductionItems: ${_this.deductionItems})';
}


}

/// @nodoc
abstract mixin class $CommissionStatementCopyWith<$Res>  {
  factory $CommissionStatementCopyWith(CommissionStatement value, $Res Function(CommissionStatement) _then) = _$CommissionStatementCopyWithImpl;
@useResult
$Res call({
 String id, String status, CommissionPeriod period, Money services, Money products, Money tips, Money deductions, Money total, bool locked,@UtcDateTimeOrNullConverter() DateTime? approvedAt, List<CommissionLine> lines, List<CommissionDeductionItem> deductionItems
});


$CommissionPeriodCopyWith<$Res> get period;$MoneyCopyWith<$Res> get services;$MoneyCopyWith<$Res> get products;$MoneyCopyWith<$Res> get tips;$MoneyCopyWith<$Res> get deductions;$MoneyCopyWith<$Res> get total;

}
/// @nodoc
class _$CommissionStatementCopyWithImpl<$Res>
    implements $CommissionStatementCopyWith<$Res> {
  _$CommissionStatementCopyWithImpl(this._self, this._then);

  final CommissionStatement _self;
  final $Res Function(CommissionStatement) _then;

/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? status = null,Object? period = null,Object? services = null,Object? products = null,Object? tips = null,Object? deductions = null,Object? total = null,Object? locked = null,Object? approvedAt = freezed,Object? lines = null,Object? deductionItems = null,}) {
  return _then(CommissionStatement(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,period: null == period ? _self.period : period // ignore: cast_nullable_to_non_nullable
as CommissionPeriod,services: null == services ? _self.services : services // ignore: cast_nullable_to_non_nullable
as Money,products: null == products ? _self.products : products // ignore: cast_nullable_to_non_nullable
as Money,tips: null == tips ? _self.tips : tips // ignore: cast_nullable_to_non_nullable
as Money,deductions: null == deductions ? _self.deductions : deductions // ignore: cast_nullable_to_non_nullable
as Money,total: null == total ? _self.total : total // ignore: cast_nullable_to_non_nullable
as Money,locked: null == locked ? _self.locked : locked // ignore: cast_nullable_to_non_nullable
as bool,approvedAt: freezed == approvedAt ? _self.approvedAt : approvedAt // ignore: cast_nullable_to_non_nullable
as DateTime?,lines: null == lines ? _self.lines : lines // ignore: cast_nullable_to_non_nullable
as List<CommissionLine>,deductionItems: null == deductionItems ? _self.deductionItems : deductionItems // ignore: cast_nullable_to_non_nullable
as List<CommissionDeductionItem>,
  ));
}
/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$CommissionPeriodCopyWith<$Res> get period {
  
  return $CommissionPeriodCopyWith<$Res>(_self.period, (value) {
    return _then(_self.copyWith(period: value));
  });
}/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get services {
  
  return $MoneyCopyWith<$Res>(_self.services, (value) {
    return _then(_self.copyWith(services: value));
  });
}/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get products {
  
  return $MoneyCopyWith<$Res>(_self.products, (value) {
    return _then(_self.copyWith(products: value));
  });
}/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get tips {
  
  return $MoneyCopyWith<$Res>(_self.tips, (value) {
    return _then(_self.copyWith(tips: value));
  });
}/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get deductions {
  
  return $MoneyCopyWith<$Res>(_self.deductions, (value) {
    return _then(_self.copyWith(deductions: value));
  });
}/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get total {
  
  return $MoneyCopyWith<$Res>(_self.total, (value) {
    return _then(_self.copyWith(total: value));
  });
}
}


/// Adds pattern-matching-related methods to [CommissionStatement].
extension CommissionStatementPatterns on CommissionStatement {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _CommissionStatement value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _CommissionStatement() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _CommissionStatement value)  $default,){
final _that = this;
switch (_that) {
case _CommissionStatement():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _CommissionStatement value)?  $default,){
final _that = this;
switch (_that) {
case _CommissionStatement() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String status,  CommissionPeriod period,  Money services,  Money products,  Money tips,  Money deductions,  Money total,  bool locked, @UtcDateTimeOrNullConverter()  DateTime? approvedAt,  List<CommissionLine> lines,  List<CommissionDeductionItem> deductionItems)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _CommissionStatement() when $default != null:
return $default(_that.id,_that.status,_that.period,_that.services,_that.products,_that.tips,_that.deductions,_that.total,_that.locked,_that.approvedAt,_that.lines,_that.deductionItems);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String status,  CommissionPeriod period,  Money services,  Money products,  Money tips,  Money deductions,  Money total,  bool locked, @UtcDateTimeOrNullConverter()  DateTime? approvedAt,  List<CommissionLine> lines,  List<CommissionDeductionItem> deductionItems)  $default,) {final _that = this;
switch (_that) {
case _CommissionStatement():
return $default(_that.id,_that.status,_that.period,_that.services,_that.products,_that.tips,_that.deductions,_that.total,_that.locked,_that.approvedAt,_that.lines,_that.deductionItems);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String status,  CommissionPeriod period,  Money services,  Money products,  Money tips,  Money deductions,  Money total,  bool locked, @UtcDateTimeOrNullConverter()  DateTime? approvedAt,  List<CommissionLine> lines,  List<CommissionDeductionItem> deductionItems)?  $default,) {final _that = this;
switch (_that) {
case _CommissionStatement() when $default != null:
return $default(_that.id,_that.status,_that.period,_that.services,_that.products,_that.tips,_that.deductions,_that.total,_that.locked,_that.approvedAt,_that.lines,_that.deductionItems);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _CommissionStatement implements CommissionStatement {
  const _CommissionStatement({required this.id, required this.status, required this.period, required this.services, required this.products, required this.tips, required this.deductions, required this.total, this.locked = false, @UtcDateTimeOrNullConverter() this.approvedAt,  List<CommissionLine> lines = const [],  List<CommissionDeductionItem> deductionItems = const []}): _lines = lines,_deductionItems = deductionItems;
  factory _CommissionStatement.fromJson(Map<String, dynamic> json) => _$CommissionStatementFromJson(json);

@override final  String id;
@override final  String status;
@override final  CommissionPeriod period;
@override final  Money services;
@override final  Money products;
@override final  Money tips;
@override final  Money deductions;
@override final  Money total;
@override@JsonKey() final  bool locked;
@override@UtcDateTimeOrNullConverter() final  DateTime? approvedAt;
 final  List<CommissionLine> _lines;
@override@JsonKey() List<CommissionLine> get lines {
  if (_lines is EqualUnmodifiableListView) return _lines;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_lines);
}

 final  List<CommissionDeductionItem> _deductionItems;
@override@JsonKey() List<CommissionDeductionItem> get deductionItems {
  if (_deductionItems is EqualUnmodifiableListView) return _deductionItems;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_deductionItems);
}


/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$CommissionStatementCopyWith<_CommissionStatement> get copyWith => __$CommissionStatementCopyWithImpl<_CommissionStatement>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$CommissionStatementToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _CommissionStatement&&(identical(other.id, id) || other.id == id)&&(identical(other.status, status) || other.status == status)&&(identical(other.period, period) || other.period == period)&&(identical(other.services, services) || other.services == services)&&(identical(other.products, products) || other.products == products)&&(identical(other.tips, tips) || other.tips == tips)&&(identical(other.deductions, deductions) || other.deductions == deductions)&&(identical(other.total, total) || other.total == total)&&(identical(other.locked, locked) || other.locked == locked)&&(identical(other.approvedAt, approvedAt) || other.approvedAt == approvedAt)&&const DeepCollectionEquality().equals(other.lines, _lines)&&const DeepCollectionEquality().equals(other.deductionItems, _deductionItems));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,status,period,services,products,tips,deductions,total,locked,approvedAt,const DeepCollectionEquality().hash(_lines),const DeepCollectionEquality().hash(_deductionItems));
}

@override
String toString() {
    return 'CommissionStatement(id: $id, status: $status, period: $period, services: $services, products: $products, tips: $tips, deductions: $deductions, total: $total, locked: $locked, approvedAt: $approvedAt, lines: $lines, deductionItems: $deductionItems)';
}


}

/// @nodoc
abstract mixin class _$CommissionStatementCopyWith<$Res> implements $CommissionStatementCopyWith<$Res> {
  factory _$CommissionStatementCopyWith(_CommissionStatement value, $Res Function(_CommissionStatement) _then) = __$CommissionStatementCopyWithImpl;
@override @useResult
$Res call({
 String id, String status, CommissionPeriod period, Money services, Money products, Money tips, Money deductions, Money total, bool locked,@UtcDateTimeOrNullConverter() DateTime? approvedAt, List<CommissionLine> lines, List<CommissionDeductionItem> deductionItems
});


@override $CommissionPeriodCopyWith<$Res> get period;@override $MoneyCopyWith<$Res> get services;@override $MoneyCopyWith<$Res> get products;@override $MoneyCopyWith<$Res> get tips;@override $MoneyCopyWith<$Res> get deductions;@override $MoneyCopyWith<$Res> get total;

}
/// @nodoc
class __$CommissionStatementCopyWithImpl<$Res>
    implements _$CommissionStatementCopyWith<$Res> {
  __$CommissionStatementCopyWithImpl(this._self, this._then);

  final _CommissionStatement _self;
  final $Res Function(_CommissionStatement) _then;

/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? status = null,Object? period = null,Object? services = null,Object? products = null,Object? tips = null,Object? deductions = null,Object? total = null,Object? locked = null,Object? approvedAt = freezed,Object? lines = null,Object? deductionItems = null,}) {
  return _then(_CommissionStatement(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,status: null == status ? _self.status : status // ignore: cast_nullable_to_non_nullable
as String,period: null == period ? _self.period : period // ignore: cast_nullable_to_non_nullable
as CommissionPeriod,services: null == services ? _self.services : services // ignore: cast_nullable_to_non_nullable
as Money,products: null == products ? _self.products : products // ignore: cast_nullable_to_non_nullable
as Money,tips: null == tips ? _self.tips : tips // ignore: cast_nullable_to_non_nullable
as Money,deductions: null == deductions ? _self.deductions : deductions // ignore: cast_nullable_to_non_nullable
as Money,total: null == total ? _self.total : total // ignore: cast_nullable_to_non_nullable
as Money,locked: null == locked ? _self.locked : locked // ignore: cast_nullable_to_non_nullable
as bool,approvedAt: freezed == approvedAt ? _self.approvedAt : approvedAt // ignore: cast_nullable_to_non_nullable
as DateTime?,lines: null == lines ? _self._lines : lines // ignore: cast_nullable_to_non_nullable
as List<CommissionLine>,deductionItems: null == deductionItems ? _self._deductionItems : deductionItems // ignore: cast_nullable_to_non_nullable
as List<CommissionDeductionItem>,
  ));
}

/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$CommissionPeriodCopyWith<$Res> get period {
  
  return $CommissionPeriodCopyWith<$Res>(_self.period, (value) {
    return _then(_self.copyWith(period: value));
  });
}/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get services {
  
  return $MoneyCopyWith<$Res>(_self.services, (value) {
    return _then(_self.copyWith(services: value));
  });
}/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get products {
  
  return $MoneyCopyWith<$Res>(_self.products, (value) {
    return _then(_self.copyWith(products: value));
  });
}/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get tips {
  
  return $MoneyCopyWith<$Res>(_self.tips, (value) {
    return _then(_self.copyWith(tips: value));
  });
}/// Create a copy of CommissionStatement
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get deductions {
  
  return $MoneyCopyWith<$Res>(_self.deductions, (value) {
    return _then(_self.copyWith(deductions: value));
  });
}/// Create a copy of CommissionStatement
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
mixin _$CommissionPeriod {

 String get from; String get to;
/// Create a copy of CommissionPeriod
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$CommissionPeriodCopyWith<CommissionPeriod> get copyWith => _$CommissionPeriodCopyWithImpl<CommissionPeriod>(this as CommissionPeriod, _$identity);

  /// Serializes this CommissionPeriod to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as CommissionPeriod;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is CommissionPeriod&&(identical(other.from, _this.from) || other.from == _this.from)&&(identical(other.to, _this.to) || other.to == _this.to));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as CommissionPeriod;
  return Object.hash(runtimeType,_this.from,_this.to);
}

@override
String toString() {
  final _this = this as CommissionPeriod;
  return 'CommissionPeriod(from: ${_this.from}, to: ${_this.to})';
}


}

/// @nodoc
abstract mixin class $CommissionPeriodCopyWith<$Res>  {
  factory $CommissionPeriodCopyWith(CommissionPeriod value, $Res Function(CommissionPeriod) _then) = _$CommissionPeriodCopyWithImpl;
@useResult
$Res call({
 String from, String to
});




}
/// @nodoc
class _$CommissionPeriodCopyWithImpl<$Res>
    implements $CommissionPeriodCopyWith<$Res> {
  _$CommissionPeriodCopyWithImpl(this._self, this._then);

  final CommissionPeriod _self;
  final $Res Function(CommissionPeriod) _then;

/// Create a copy of CommissionPeriod
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? from = null,Object? to = null,}) {
  return _then(CommissionPeriod(
from: null == from ? _self.from : from // ignore: cast_nullable_to_non_nullable
as String,to: null == to ? _self.to : to // ignore: cast_nullable_to_non_nullable
as String,
  ));
}

}


/// Adds pattern-matching-related methods to [CommissionPeriod].
extension CommissionPeriodPatterns on CommissionPeriod {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _CommissionPeriod value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _CommissionPeriod() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _CommissionPeriod value)  $default,){
final _that = this;
switch (_that) {
case _CommissionPeriod():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _CommissionPeriod value)?  $default,){
final _that = this;
switch (_that) {
case _CommissionPeriod() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String from,  String to)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _CommissionPeriod() when $default != null:
return $default(_that.from,_that.to);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String from,  String to)  $default,) {final _that = this;
switch (_that) {
case _CommissionPeriod():
return $default(_that.from,_that.to);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String from,  String to)?  $default,) {final _that = this;
switch (_that) {
case _CommissionPeriod() when $default != null:
return $default(_that.from,_that.to);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _CommissionPeriod implements CommissionPeriod {
  const _CommissionPeriod({required this.from, required this.to});
  factory _CommissionPeriod.fromJson(Map<String, dynamic> json) => _$CommissionPeriodFromJson(json);

@override final  String from;
@override final  String to;

/// Create a copy of CommissionPeriod
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$CommissionPeriodCopyWith<_CommissionPeriod> get copyWith => __$CommissionPeriodCopyWithImpl<_CommissionPeriod>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$CommissionPeriodToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _CommissionPeriod&&(identical(other.from, from) || other.from == from)&&(identical(other.to, to) || other.to == to));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,from,to);
}

@override
String toString() {
    return 'CommissionPeriod(from: $from, to: $to)';
}


}

/// @nodoc
abstract mixin class _$CommissionPeriodCopyWith<$Res> implements $CommissionPeriodCopyWith<$Res> {
  factory _$CommissionPeriodCopyWith(_CommissionPeriod value, $Res Function(_CommissionPeriod) _then) = __$CommissionPeriodCopyWithImpl;
@override @useResult
$Res call({
 String from, String to
});




}
/// @nodoc
class __$CommissionPeriodCopyWithImpl<$Res>
    implements _$CommissionPeriodCopyWith<$Res> {
  __$CommissionPeriodCopyWithImpl(this._self, this._then);

  final _CommissionPeriod _self;
  final $Res Function(_CommissionPeriod) _then;

/// Create a copy of CommissionPeriod
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? from = null,Object? to = null,}) {
  return _then(_CommissionPeriod(
from: null == from ? _self.from : from // ignore: cast_nullable_to_non_nullable
as String,to: null == to ? _self.to : to // ignore: cast_nullable_to_non_nullable
as String,
  ));
}


}


/// @nodoc
mixin _$CommissionLine {

 String get kind; String get type; int get quantity; Money get base; Money get commission;@LocalizedOrNullConverter() LocalizedText? get item;@UtcDateTimeOrNullConverter() DateTime? get at;
/// Create a copy of CommissionLine
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$CommissionLineCopyWith<CommissionLine> get copyWith => _$CommissionLineCopyWithImpl<CommissionLine>(this as CommissionLine, _$identity);

  /// Serializes this CommissionLine to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as CommissionLine;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is CommissionLine&&(identical(other.kind, _this.kind) || other.kind == _this.kind)&&(identical(other.type, _this.type) || other.type == _this.type)&&(identical(other.quantity, _this.quantity) || other.quantity == _this.quantity)&&(identical(other.base, _this.base) || other.base == _this.base)&&(identical(other.commission, _this.commission) || other.commission == _this.commission)&&const DeepCollectionEquality().equals(other.item, _this.item)&&(identical(other.at, _this.at) || other.at == _this.at));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as CommissionLine;
  return Object.hash(runtimeType,_this.kind,_this.type,_this.quantity,_this.base,_this.commission,const DeepCollectionEquality().hash(_this.item),_this.at);
}

@override
String toString() {
  final _this = this as CommissionLine;
  return 'CommissionLine(kind: ${_this.kind}, type: ${_this.type}, quantity: ${_this.quantity}, base: ${_this.base}, commission: ${_this.commission}, item: ${_this.item}, at: ${_this.at})';
}


}

/// @nodoc
abstract mixin class $CommissionLineCopyWith<$Res>  {
  factory $CommissionLineCopyWith(CommissionLine value, $Res Function(CommissionLine) _then) = _$CommissionLineCopyWithImpl;
@useResult
$Res call({
 String kind, String type, int quantity, Money base, Money commission,@LocalizedOrNullConverter() LocalizedText? item,@UtcDateTimeOrNullConverter() DateTime? at
});


$MoneyCopyWith<$Res> get base;$MoneyCopyWith<$Res> get commission;

}
/// @nodoc
class _$CommissionLineCopyWithImpl<$Res>
    implements $CommissionLineCopyWith<$Res> {
  _$CommissionLineCopyWithImpl(this._self, this._then);

  final CommissionLine _self;
  final $Res Function(CommissionLine) _then;

/// Create a copy of CommissionLine
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? kind = null,Object? type = null,Object? quantity = null,Object? base = null,Object? commission = null,Object? item = freezed,Object? at = freezed,}) {
  return _then(CommissionLine(
kind: null == kind ? _self.kind : kind // ignore: cast_nullable_to_non_nullable
as String,type: null == type ? _self.type : type // ignore: cast_nullable_to_non_nullable
as String,quantity: null == quantity ? _self.quantity : quantity // ignore: cast_nullable_to_non_nullable
as int,base: null == base ? _self.base : base // ignore: cast_nullable_to_non_nullable
as Money,commission: null == commission ? _self.commission : commission // ignore: cast_nullable_to_non_nullable
as Money,item: freezed == item ? _self.item : item // ignore: cast_nullable_to_non_nullable
as LocalizedText?,at: freezed == at ? _self.at : at // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}
/// Create a copy of CommissionLine
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get base {
  
  return $MoneyCopyWith<$Res>(_self.base, (value) {
    return _then(_self.copyWith(base: value));
  });
}/// Create a copy of CommissionLine
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get commission {
  
  return $MoneyCopyWith<$Res>(_self.commission, (value) {
    return _then(_self.copyWith(commission: value));
  });
}
}


/// Adds pattern-matching-related methods to [CommissionLine].
extension CommissionLinePatterns on CommissionLine {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _CommissionLine value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _CommissionLine() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _CommissionLine value)  $default,){
final _that = this;
switch (_that) {
case _CommissionLine():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _CommissionLine value)?  $default,){
final _that = this;
switch (_that) {
case _CommissionLine() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String kind,  String type,  int quantity,  Money base,  Money commission, @LocalizedOrNullConverter()  LocalizedText? item, @UtcDateTimeOrNullConverter()  DateTime? at)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _CommissionLine() when $default != null:
return $default(_that.kind,_that.type,_that.quantity,_that.base,_that.commission,_that.item,_that.at);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String kind,  String type,  int quantity,  Money base,  Money commission, @LocalizedOrNullConverter()  LocalizedText? item, @UtcDateTimeOrNullConverter()  DateTime? at)  $default,) {final _that = this;
switch (_that) {
case _CommissionLine():
return $default(_that.kind,_that.type,_that.quantity,_that.base,_that.commission,_that.item,_that.at);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String kind,  String type,  int quantity,  Money base,  Money commission, @LocalizedOrNullConverter()  LocalizedText? item, @UtcDateTimeOrNullConverter()  DateTime? at)?  $default,) {final _that = this;
switch (_that) {
case _CommissionLine() when $default != null:
return $default(_that.kind,_that.type,_that.quantity,_that.base,_that.commission,_that.item,_that.at);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _CommissionLine implements CommissionLine {
  const _CommissionLine({required this.kind, required this.type, required this.quantity, required this.base, required this.commission, @LocalizedOrNullConverter()  LocalizedText? item, @UtcDateTimeOrNullConverter() this.at}): _item = item;
  factory _CommissionLine.fromJson(Map<String, dynamic> json) => _$CommissionLineFromJson(json);

@override final  String kind;
@override final  String type;
@override final  int quantity;
@override final  Money base;
@override final  Money commission;
 final  LocalizedText? _item;
@override@LocalizedOrNullConverter() LocalizedText? get item {
  final value = _item;
  if (value == null) return null;
  if (_item is EqualUnmodifiableMapView) return _item;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(value);
}

@override@UtcDateTimeOrNullConverter() final  DateTime? at;

/// Create a copy of CommissionLine
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$CommissionLineCopyWith<_CommissionLine> get copyWith => __$CommissionLineCopyWithImpl<_CommissionLine>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$CommissionLineToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _CommissionLine&&(identical(other.kind, kind) || other.kind == kind)&&(identical(other.type, type) || other.type == type)&&(identical(other.quantity, quantity) || other.quantity == quantity)&&(identical(other.base, base) || other.base == base)&&(identical(other.commission, commission) || other.commission == commission)&&const DeepCollectionEquality().equals(other.item, _item)&&(identical(other.at, at) || other.at == at));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,kind,type,quantity,base,commission,const DeepCollectionEquality().hash(_item),at);
}

@override
String toString() {
    return 'CommissionLine(kind: $kind, type: $type, quantity: $quantity, base: $base, commission: $commission, item: $item, at: $at)';
}


}

/// @nodoc
abstract mixin class _$CommissionLineCopyWith<$Res> implements $CommissionLineCopyWith<$Res> {
  factory _$CommissionLineCopyWith(_CommissionLine value, $Res Function(_CommissionLine) _then) = __$CommissionLineCopyWithImpl;
@override @useResult
$Res call({
 String kind, String type, int quantity, Money base, Money commission,@LocalizedOrNullConverter() LocalizedText? item,@UtcDateTimeOrNullConverter() DateTime? at
});


@override $MoneyCopyWith<$Res> get base;@override $MoneyCopyWith<$Res> get commission;

}
/// @nodoc
class __$CommissionLineCopyWithImpl<$Res>
    implements _$CommissionLineCopyWith<$Res> {
  __$CommissionLineCopyWithImpl(this._self, this._then);

  final _CommissionLine _self;
  final $Res Function(_CommissionLine) _then;

/// Create a copy of CommissionLine
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? kind = null,Object? type = null,Object? quantity = null,Object? base = null,Object? commission = null,Object? item = freezed,Object? at = freezed,}) {
  return _then(_CommissionLine(
kind: null == kind ? _self.kind : kind // ignore: cast_nullable_to_non_nullable
as String,type: null == type ? _self.type : type // ignore: cast_nullable_to_non_nullable
as String,quantity: null == quantity ? _self.quantity : quantity // ignore: cast_nullable_to_non_nullable
as int,base: null == base ? _self.base : base // ignore: cast_nullable_to_non_nullable
as Money,commission: null == commission ? _self.commission : commission // ignore: cast_nullable_to_non_nullable
as Money,item: freezed == item ? _self._item : item // ignore: cast_nullable_to_non_nullable
as LocalizedText?,at: freezed == at ? _self.at : at // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}

/// Create a copy of CommissionLine
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get base {
  
  return $MoneyCopyWith<$Res>(_self.base, (value) {
    return _then(_self.copyWith(base: value));
  });
}/// Create a copy of CommissionLine
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get commission {
  
  return $MoneyCopyWith<$Res>(_self.commission, (value) {
    return _then(_self.copyWith(commission: value));
  });
}
}


/// @nodoc
mixin _$CommissionDeductionItem {

 int get id; Money get amount; String get reason;
/// Create a copy of CommissionDeductionItem
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$CommissionDeductionItemCopyWith<CommissionDeductionItem> get copyWith => _$CommissionDeductionItemCopyWithImpl<CommissionDeductionItem>(this as CommissionDeductionItem, _$identity);

  /// Serializes this CommissionDeductionItem to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as CommissionDeductionItem;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is CommissionDeductionItem&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.amount, _this.amount) || other.amount == _this.amount)&&(identical(other.reason, _this.reason) || other.reason == _this.reason));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as CommissionDeductionItem;
  return Object.hash(runtimeType,_this.id,_this.amount,_this.reason);
}

@override
String toString() {
  final _this = this as CommissionDeductionItem;
  return 'CommissionDeductionItem(id: ${_this.id}, amount: ${_this.amount}, reason: ${_this.reason})';
}


}

/// @nodoc
abstract mixin class $CommissionDeductionItemCopyWith<$Res>  {
  factory $CommissionDeductionItemCopyWith(CommissionDeductionItem value, $Res Function(CommissionDeductionItem) _then) = _$CommissionDeductionItemCopyWithImpl;
@useResult
$Res call({
 int id, Money amount, String reason
});


$MoneyCopyWith<$Res> get amount;

}
/// @nodoc
class _$CommissionDeductionItemCopyWithImpl<$Res>
    implements $CommissionDeductionItemCopyWith<$Res> {
  _$CommissionDeductionItemCopyWithImpl(this._self, this._then);

  final CommissionDeductionItem _self;
  final $Res Function(CommissionDeductionItem) _then;

/// Create a copy of CommissionDeductionItem
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? amount = null,Object? reason = null,}) {
  return _then(CommissionDeductionItem(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,amount: null == amount ? _self.amount : amount // ignore: cast_nullable_to_non_nullable
as Money,reason: null == reason ? _self.reason : reason // ignore: cast_nullable_to_non_nullable
as String,
  ));
}
/// Create a copy of CommissionDeductionItem
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get amount {
  
  return $MoneyCopyWith<$Res>(_self.amount, (value) {
    return _then(_self.copyWith(amount: value));
  });
}
}


/// Adds pattern-matching-related methods to [CommissionDeductionItem].
extension CommissionDeductionItemPatterns on CommissionDeductionItem {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _CommissionDeductionItem value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _CommissionDeductionItem() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _CommissionDeductionItem value)  $default,){
final _that = this;
switch (_that) {
case _CommissionDeductionItem():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _CommissionDeductionItem value)?  $default,){
final _that = this;
switch (_that) {
case _CommissionDeductionItem() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( int id,  Money amount,  String reason)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _CommissionDeductionItem() when $default != null:
return $default(_that.id,_that.amount,_that.reason);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( int id,  Money amount,  String reason)  $default,) {final _that = this;
switch (_that) {
case _CommissionDeductionItem():
return $default(_that.id,_that.amount,_that.reason);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( int id,  Money amount,  String reason)?  $default,) {final _that = this;
switch (_that) {
case _CommissionDeductionItem() when $default != null:
return $default(_that.id,_that.amount,_that.reason);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _CommissionDeductionItem implements CommissionDeductionItem {
  const _CommissionDeductionItem({required this.id, required this.amount, required this.reason});
  factory _CommissionDeductionItem.fromJson(Map<String, dynamic> json) => _$CommissionDeductionItemFromJson(json);

@override final  int id;
@override final  Money amount;
@override final  String reason;

/// Create a copy of CommissionDeductionItem
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$CommissionDeductionItemCopyWith<_CommissionDeductionItem> get copyWith => __$CommissionDeductionItemCopyWithImpl<_CommissionDeductionItem>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$CommissionDeductionItemToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _CommissionDeductionItem&&(identical(other.id, id) || other.id == id)&&(identical(other.amount, amount) || other.amount == amount)&&(identical(other.reason, reason) || other.reason == reason));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,amount,reason);
}

@override
String toString() {
    return 'CommissionDeductionItem(id: $id, amount: $amount, reason: $reason)';
}


}

/// @nodoc
abstract mixin class _$CommissionDeductionItemCopyWith<$Res> implements $CommissionDeductionItemCopyWith<$Res> {
  factory _$CommissionDeductionItemCopyWith(_CommissionDeductionItem value, $Res Function(_CommissionDeductionItem) _then) = __$CommissionDeductionItemCopyWithImpl;
@override @useResult
$Res call({
 int id, Money amount, String reason
});


@override $MoneyCopyWith<$Res> get amount;

}
/// @nodoc
class __$CommissionDeductionItemCopyWithImpl<$Res>
    implements _$CommissionDeductionItemCopyWith<$Res> {
  __$CommissionDeductionItemCopyWithImpl(this._self, this._then);

  final _CommissionDeductionItem _self;
  final $Res Function(_CommissionDeductionItem) _then;

/// Create a copy of CommissionDeductionItem
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? amount = null,Object? reason = null,}) {
  return _then(_CommissionDeductionItem(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,amount: null == amount ? _self.amount : amount // ignore: cast_nullable_to_non_nullable
as Money,reason: null == reason ? _self.reason : reason // ignore: cast_nullable_to_non_nullable
as String,
  ));
}

/// Create a copy of CommissionDeductionItem
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get amount {
  
  return $MoneyCopyWith<$Res>(_self.amount, (value) {
    return _then(_self.copyWith(amount: value));
  });
}
}


/// @nodoc
mixin _$MyCommissions {

 ThisMonthCommissions get thisMonth; List<CommissionStatement> get statements;
/// Create a copy of MyCommissions
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$MyCommissionsCopyWith<MyCommissions> get copyWith => _$MyCommissionsCopyWithImpl<MyCommissions>(this as MyCommissions, _$identity);

  /// Serializes this MyCommissions to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as MyCommissions;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is MyCommissions&&(identical(other.thisMonth, _this.thisMonth) || other.thisMonth == _this.thisMonth)&&const DeepCollectionEquality().equals(other.statements, _this.statements));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as MyCommissions;
  return Object.hash(runtimeType,_this.thisMonth,const DeepCollectionEquality().hash(_this.statements));
}

@override
String toString() {
  final _this = this as MyCommissions;
  return 'MyCommissions(thisMonth: ${_this.thisMonth}, statements: ${_this.statements})';
}


}

/// @nodoc
abstract mixin class $MyCommissionsCopyWith<$Res>  {
  factory $MyCommissionsCopyWith(MyCommissions value, $Res Function(MyCommissions) _then) = _$MyCommissionsCopyWithImpl;
@useResult
$Res call({
 ThisMonthCommissions thisMonth, List<CommissionStatement> statements
});


$ThisMonthCommissionsCopyWith<$Res> get thisMonth;

}
/// @nodoc
class _$MyCommissionsCopyWithImpl<$Res>
    implements $MyCommissionsCopyWith<$Res> {
  _$MyCommissionsCopyWithImpl(this._self, this._then);

  final MyCommissions _self;
  final $Res Function(MyCommissions) _then;

/// Create a copy of MyCommissions
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? thisMonth = null,Object? statements = null,}) {
  return _then(MyCommissions(
thisMonth: null == thisMonth ? _self.thisMonth : thisMonth // ignore: cast_nullable_to_non_nullable
as ThisMonthCommissions,statements: null == statements ? _self.statements : statements // ignore: cast_nullable_to_non_nullable
as List<CommissionStatement>,
  ));
}
/// Create a copy of MyCommissions
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$ThisMonthCommissionsCopyWith<$Res> get thisMonth {
  
  return $ThisMonthCommissionsCopyWith<$Res>(_self.thisMonth, (value) {
    return _then(_self.copyWith(thisMonth: value));
  });
}
}


/// Adds pattern-matching-related methods to [MyCommissions].
extension MyCommissionsPatterns on MyCommissions {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _MyCommissions value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _MyCommissions() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _MyCommissions value)  $default,){
final _that = this;
switch (_that) {
case _MyCommissions():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _MyCommissions value)?  $default,){
final _that = this;
switch (_that) {
case _MyCommissions() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( ThisMonthCommissions thisMonth,  List<CommissionStatement> statements)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _MyCommissions() when $default != null:
return $default(_that.thisMonth,_that.statements);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( ThisMonthCommissions thisMonth,  List<CommissionStatement> statements)  $default,) {final _that = this;
switch (_that) {
case _MyCommissions():
return $default(_that.thisMonth,_that.statements);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( ThisMonthCommissions thisMonth,  List<CommissionStatement> statements)?  $default,) {final _that = this;
switch (_that) {
case _MyCommissions() when $default != null:
return $default(_that.thisMonth,_that.statements);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _MyCommissions implements MyCommissions {
  const _MyCommissions({required this.thisMonth,  List<CommissionStatement> statements = const []}): _statements = statements;
  factory _MyCommissions.fromJson(Map<String, dynamic> json) => _$MyCommissionsFromJson(json);

@override final  ThisMonthCommissions thisMonth;
 final  List<CommissionStatement> _statements;
@override@JsonKey() List<CommissionStatement> get statements {
  if (_statements is EqualUnmodifiableListView) return _statements;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_statements);
}


/// Create a copy of MyCommissions
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$MyCommissionsCopyWith<_MyCommissions> get copyWith => __$MyCommissionsCopyWithImpl<_MyCommissions>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$MyCommissionsToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _MyCommissions&&(identical(other.thisMonth, thisMonth) || other.thisMonth == thisMonth)&&const DeepCollectionEquality().equals(other.statements, _statements));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,thisMonth,const DeepCollectionEquality().hash(_statements));
}

@override
String toString() {
    return 'MyCommissions(thisMonth: $thisMonth, statements: $statements)';
}


}

/// @nodoc
abstract mixin class _$MyCommissionsCopyWith<$Res> implements $MyCommissionsCopyWith<$Res> {
  factory _$MyCommissionsCopyWith(_MyCommissions value, $Res Function(_MyCommissions) _then) = __$MyCommissionsCopyWithImpl;
@override @useResult
$Res call({
 ThisMonthCommissions thisMonth, List<CommissionStatement> statements
});


@override $ThisMonthCommissionsCopyWith<$Res> get thisMonth;

}
/// @nodoc
class __$MyCommissionsCopyWithImpl<$Res>
    implements _$MyCommissionsCopyWith<$Res> {
  __$MyCommissionsCopyWithImpl(this._self, this._then);

  final _MyCommissions _self;
  final $Res Function(_MyCommissions) _then;

/// Create a copy of MyCommissions
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? thisMonth = null,Object? statements = null,}) {
  return _then(_MyCommissions(
thisMonth: null == thisMonth ? _self.thisMonth : thisMonth // ignore: cast_nullable_to_non_nullable
as ThisMonthCommissions,statements: null == statements ? _self._statements : statements // ignore: cast_nullable_to_non_nullable
as List<CommissionStatement>,
  ));
}

/// Create a copy of MyCommissions
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$ThisMonthCommissionsCopyWith<$Res> get thisMonth {
  
  return $ThisMonthCommissionsCopyWith<$Res>(_self.thisMonth, (value) {
    return _then(_self.copyWith(thisMonth: value));
  });
}
}


/// @nodoc
mixin _$ThisMonthCommissions {

 String get from; String get to; Money get services; Money get products; Money get tips; Money get total;
/// Create a copy of ThisMonthCommissions
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$ThisMonthCommissionsCopyWith<ThisMonthCommissions> get copyWith => _$ThisMonthCommissionsCopyWithImpl<ThisMonthCommissions>(this as ThisMonthCommissions, _$identity);

  /// Serializes this ThisMonthCommissions to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as ThisMonthCommissions;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is ThisMonthCommissions&&(identical(other.from, _this.from) || other.from == _this.from)&&(identical(other.to, _this.to) || other.to == _this.to)&&(identical(other.services, _this.services) || other.services == _this.services)&&(identical(other.products, _this.products) || other.products == _this.products)&&(identical(other.tips, _this.tips) || other.tips == _this.tips)&&(identical(other.total, _this.total) || other.total == _this.total));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as ThisMonthCommissions;
  return Object.hash(runtimeType,_this.from,_this.to,_this.services,_this.products,_this.tips,_this.total);
}

@override
String toString() {
  final _this = this as ThisMonthCommissions;
  return 'ThisMonthCommissions(from: ${_this.from}, to: ${_this.to}, services: ${_this.services}, products: ${_this.products}, tips: ${_this.tips}, total: ${_this.total})';
}


}

/// @nodoc
abstract mixin class $ThisMonthCommissionsCopyWith<$Res>  {
  factory $ThisMonthCommissionsCopyWith(ThisMonthCommissions value, $Res Function(ThisMonthCommissions) _then) = _$ThisMonthCommissionsCopyWithImpl;
@useResult
$Res call({
 String from, String to, Money services, Money products, Money tips, Money total
});


$MoneyCopyWith<$Res> get services;$MoneyCopyWith<$Res> get products;$MoneyCopyWith<$Res> get tips;$MoneyCopyWith<$Res> get total;

}
/// @nodoc
class _$ThisMonthCommissionsCopyWithImpl<$Res>
    implements $ThisMonthCommissionsCopyWith<$Res> {
  _$ThisMonthCommissionsCopyWithImpl(this._self, this._then);

  final ThisMonthCommissions _self;
  final $Res Function(ThisMonthCommissions) _then;

/// Create a copy of ThisMonthCommissions
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? from = null,Object? to = null,Object? services = null,Object? products = null,Object? tips = null,Object? total = null,}) {
  return _then(ThisMonthCommissions(
from: null == from ? _self.from : from // ignore: cast_nullable_to_non_nullable
as String,to: null == to ? _self.to : to // ignore: cast_nullable_to_non_nullable
as String,services: null == services ? _self.services : services // ignore: cast_nullable_to_non_nullable
as Money,products: null == products ? _self.products : products // ignore: cast_nullable_to_non_nullable
as Money,tips: null == tips ? _self.tips : tips // ignore: cast_nullable_to_non_nullable
as Money,total: null == total ? _self.total : total // ignore: cast_nullable_to_non_nullable
as Money,
  ));
}
/// Create a copy of ThisMonthCommissions
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get services {
  
  return $MoneyCopyWith<$Res>(_self.services, (value) {
    return _then(_self.copyWith(services: value));
  });
}/// Create a copy of ThisMonthCommissions
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get products {
  
  return $MoneyCopyWith<$Res>(_self.products, (value) {
    return _then(_self.copyWith(products: value));
  });
}/// Create a copy of ThisMonthCommissions
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get tips {
  
  return $MoneyCopyWith<$Res>(_self.tips, (value) {
    return _then(_self.copyWith(tips: value));
  });
}/// Create a copy of ThisMonthCommissions
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get total {
  
  return $MoneyCopyWith<$Res>(_self.total, (value) {
    return _then(_self.copyWith(total: value));
  });
}
}


/// Adds pattern-matching-related methods to [ThisMonthCommissions].
extension ThisMonthCommissionsPatterns on ThisMonthCommissions {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _ThisMonthCommissions value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _ThisMonthCommissions() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _ThisMonthCommissions value)  $default,){
final _that = this;
switch (_that) {
case _ThisMonthCommissions():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _ThisMonthCommissions value)?  $default,){
final _that = this;
switch (_that) {
case _ThisMonthCommissions() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String from,  String to,  Money services,  Money products,  Money tips,  Money total)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _ThisMonthCommissions() when $default != null:
return $default(_that.from,_that.to,_that.services,_that.products,_that.tips,_that.total);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String from,  String to,  Money services,  Money products,  Money tips,  Money total)  $default,) {final _that = this;
switch (_that) {
case _ThisMonthCommissions():
return $default(_that.from,_that.to,_that.services,_that.products,_that.tips,_that.total);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String from,  String to,  Money services,  Money products,  Money tips,  Money total)?  $default,) {final _that = this;
switch (_that) {
case _ThisMonthCommissions() when $default != null:
return $default(_that.from,_that.to,_that.services,_that.products,_that.tips,_that.total);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _ThisMonthCommissions implements ThisMonthCommissions {
  const _ThisMonthCommissions({required this.from, required this.to, required this.services, required this.products, required this.tips, required this.total});
  factory _ThisMonthCommissions.fromJson(Map<String, dynamic> json) => _$ThisMonthCommissionsFromJson(json);

@override final  String from;
@override final  String to;
@override final  Money services;
@override final  Money products;
@override final  Money tips;
@override final  Money total;

/// Create a copy of ThisMonthCommissions
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$ThisMonthCommissionsCopyWith<_ThisMonthCommissions> get copyWith => __$ThisMonthCommissionsCopyWithImpl<_ThisMonthCommissions>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$ThisMonthCommissionsToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _ThisMonthCommissions&&(identical(other.from, from) || other.from == from)&&(identical(other.to, to) || other.to == to)&&(identical(other.services, services) || other.services == services)&&(identical(other.products, products) || other.products == products)&&(identical(other.tips, tips) || other.tips == tips)&&(identical(other.total, total) || other.total == total));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,from,to,services,products,tips,total);
}

@override
String toString() {
    return 'ThisMonthCommissions(from: $from, to: $to, services: $services, products: $products, tips: $tips, total: $total)';
}


}

/// @nodoc
abstract mixin class _$ThisMonthCommissionsCopyWith<$Res> implements $ThisMonthCommissionsCopyWith<$Res> {
  factory _$ThisMonthCommissionsCopyWith(_ThisMonthCommissions value, $Res Function(_ThisMonthCommissions) _then) = __$ThisMonthCommissionsCopyWithImpl;
@override @useResult
$Res call({
 String from, String to, Money services, Money products, Money tips, Money total
});


@override $MoneyCopyWith<$Res> get services;@override $MoneyCopyWith<$Res> get products;@override $MoneyCopyWith<$Res> get tips;@override $MoneyCopyWith<$Res> get total;

}
/// @nodoc
class __$ThisMonthCommissionsCopyWithImpl<$Res>
    implements _$ThisMonthCommissionsCopyWith<$Res> {
  __$ThisMonthCommissionsCopyWithImpl(this._self, this._then);

  final _ThisMonthCommissions _self;
  final $Res Function(_ThisMonthCommissions) _then;

/// Create a copy of ThisMonthCommissions
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? from = null,Object? to = null,Object? services = null,Object? products = null,Object? tips = null,Object? total = null,}) {
  return _then(_ThisMonthCommissions(
from: null == from ? _self.from : from // ignore: cast_nullable_to_non_nullable
as String,to: null == to ? _self.to : to // ignore: cast_nullable_to_non_nullable
as String,services: null == services ? _self.services : services // ignore: cast_nullable_to_non_nullable
as Money,products: null == products ? _self.products : products // ignore: cast_nullable_to_non_nullable
as Money,tips: null == tips ? _self.tips : tips // ignore: cast_nullable_to_non_nullable
as Money,total: null == total ? _self.total : total // ignore: cast_nullable_to_non_nullable
as Money,
  ));
}

/// Create a copy of ThisMonthCommissions
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get services {
  
  return $MoneyCopyWith<$Res>(_self.services, (value) {
    return _then(_self.copyWith(services: value));
  });
}/// Create a copy of ThisMonthCommissions
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get products {
  
  return $MoneyCopyWith<$Res>(_self.products, (value) {
    return _then(_self.copyWith(products: value));
  });
}/// Create a copy of ThisMonthCommissions
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get tips {
  
  return $MoneyCopyWith<$Res>(_self.tips, (value) {
    return _then(_self.copyWith(tips: value));
  });
}/// Create a copy of ThisMonthCommissions
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$MoneyCopyWith<$Res> get total {
  
  return $MoneyCopyWith<$Res>(_self.total, (value) {
    return _then(_self.copyWith(total: value));
  });
}
}

// dart format on
