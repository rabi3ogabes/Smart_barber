// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'wallet.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;

/// @nodoc
mixin _$CustomerWallet {

 bool get available; WalletCardView? get card; WalletLinks? get links;
/// Create a copy of CustomerWallet
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$CustomerWalletCopyWith<CustomerWallet> get copyWith => _$CustomerWalletCopyWithImpl<CustomerWallet>(this as CustomerWallet, _$identity);

  /// Serializes this CustomerWallet to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as CustomerWallet;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is CustomerWallet&&(identical(other.available, _this.available) || other.available == _this.available)&&(identical(other.card, _this.card) || other.card == _this.card)&&(identical(other.links, _this.links) || other.links == _this.links));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as CustomerWallet;
  return Object.hash(runtimeType,_this.available,_this.card,_this.links);
}

@override
String toString() {
  final _this = this as CustomerWallet;
  return 'CustomerWallet(available: ${_this.available}, card: ${_this.card}, links: ${_this.links})';
}


}

/// @nodoc
abstract mixin class $CustomerWalletCopyWith<$Res>  {
  factory $CustomerWalletCopyWith(CustomerWallet value, $Res Function(CustomerWallet) _then) = _$CustomerWalletCopyWithImpl;
@useResult
$Res call({
 bool available, WalletCardView? card, WalletLinks? links
});


$WalletCardViewCopyWith<$Res>? get card;$WalletLinksCopyWith<$Res>? get links;

}
/// @nodoc
class _$CustomerWalletCopyWithImpl<$Res>
    implements $CustomerWalletCopyWith<$Res> {
  _$CustomerWalletCopyWithImpl(this._self, this._then);

  final CustomerWallet _self;
  final $Res Function(CustomerWallet) _then;

/// Create a copy of CustomerWallet
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? available = null,Object? card = freezed,Object? links = freezed,}) {
  return _then(CustomerWallet(
available: null == available ? _self.available : available // ignore: cast_nullable_to_non_nullable
as bool,card: freezed == card ? _self.card : card // ignore: cast_nullable_to_non_nullable
as WalletCardView?,links: freezed == links ? _self.links : links // ignore: cast_nullable_to_non_nullable
as WalletLinks?,
  ));
}
/// Create a copy of CustomerWallet
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$WalletCardViewCopyWith<$Res>? get card {
    if (_self.card == null) {
    return null;
  }

  return $WalletCardViewCopyWith<$Res>(_self.card!, (value) {
    return _then(_self.copyWith(card: value));
  });
}/// Create a copy of CustomerWallet
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$WalletLinksCopyWith<$Res>? get links {
    if (_self.links == null) {
    return null;
  }

  return $WalletLinksCopyWith<$Res>(_self.links!, (value) {
    return _then(_self.copyWith(links: value));
  });
}
}


/// Adds pattern-matching-related methods to [CustomerWallet].
extension CustomerWalletPatterns on CustomerWallet {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _CustomerWallet value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _CustomerWallet() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _CustomerWallet value)  $default,){
final _that = this;
switch (_that) {
case _CustomerWallet():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _CustomerWallet value)?  $default,){
final _that = this;
switch (_that) {
case _CustomerWallet() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( bool available,  WalletCardView? card,  WalletLinks? links)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _CustomerWallet() when $default != null:
return $default(_that.available,_that.card,_that.links);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( bool available,  WalletCardView? card,  WalletLinks? links)  $default,) {final _that = this;
switch (_that) {
case _CustomerWallet():
return $default(_that.available,_that.card,_that.links);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( bool available,  WalletCardView? card,  WalletLinks? links)?  $default,) {final _that = this;
switch (_that) {
case _CustomerWallet() when $default != null:
return $default(_that.available,_that.card,_that.links);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _CustomerWallet implements CustomerWallet {
  const _CustomerWallet({this.available = false, this.card, this.links});
  factory _CustomerWallet.fromJson(Map<String, dynamic> json) => _$CustomerWalletFromJson(json);

@override@JsonKey() final  bool available;
@override final  WalletCardView? card;
@override final  WalletLinks? links;

/// Create a copy of CustomerWallet
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$CustomerWalletCopyWith<_CustomerWallet> get copyWith => __$CustomerWalletCopyWithImpl<_CustomerWallet>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$CustomerWalletToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _CustomerWallet&&(identical(other.available, available) || other.available == available)&&(identical(other.card, card) || other.card == card)&&(identical(other.links, links) || other.links == links));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,available,card,links);
}

@override
String toString() {
    return 'CustomerWallet(available: $available, card: $card, links: $links)';
}


}

/// @nodoc
abstract mixin class _$CustomerWalletCopyWith<$Res> implements $CustomerWalletCopyWith<$Res> {
  factory _$CustomerWalletCopyWith(_CustomerWallet value, $Res Function(_CustomerWallet) _then) = __$CustomerWalletCopyWithImpl;
@override @useResult
$Res call({
 bool available, WalletCardView? card, WalletLinks? links
});


@override $WalletCardViewCopyWith<$Res>? get card;@override $WalletLinksCopyWith<$Res>? get links;

}
/// @nodoc
class __$CustomerWalletCopyWithImpl<$Res>
    implements _$CustomerWalletCopyWith<$Res> {
  __$CustomerWalletCopyWithImpl(this._self, this._then);

  final _CustomerWallet _self;
  final $Res Function(_CustomerWallet) _then;

/// Create a copy of CustomerWallet
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? available = null,Object? card = freezed,Object? links = freezed,}) {
  return _then(_CustomerWallet(
available: null == available ? _self.available : available // ignore: cast_nullable_to_non_nullable
as bool,card: freezed == card ? _self.card : card // ignore: cast_nullable_to_non_nullable
as WalletCardView?,links: freezed == links ? _self.links : links // ignore: cast_nullable_to_non_nullable
as WalletLinks?,
  ));
}

/// Create a copy of CustomerWallet
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$WalletCardViewCopyWith<$Res>? get card {
    if (_self.card == null) {
    return null;
  }

  return $WalletCardViewCopyWith<$Res>(_self.card!, (value) {
    return _then(_self.copyWith(card: value));
  });
}/// Create a copy of CustomerWallet
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$WalletLinksCopyWith<$Res>? get links {
    if (_self.links == null) {
    return null;
  }

  return $WalletLinksCopyWith<$Res>(_self.links!, (value) {
    return _then(_self.copyWith(links: value));
  });
}
}


/// @nodoc
mixin _$WalletLinks {

 String get web; String? get apple; String? get google;
/// Create a copy of WalletLinks
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$WalletLinksCopyWith<WalletLinks> get copyWith => _$WalletLinksCopyWithImpl<WalletLinks>(this as WalletLinks, _$identity);

  /// Serializes this WalletLinks to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as WalletLinks;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is WalletLinks&&(identical(other.web, _this.web) || other.web == _this.web)&&(identical(other.apple, _this.apple) || other.apple == _this.apple)&&(identical(other.google, _this.google) || other.google == _this.google));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as WalletLinks;
  return Object.hash(runtimeType,_this.web,_this.apple,_this.google);
}

@override
String toString() {
  final _this = this as WalletLinks;
  return 'WalletLinks(web: ${_this.web}, apple: ${_this.apple}, google: ${_this.google})';
}


}

/// @nodoc
abstract mixin class $WalletLinksCopyWith<$Res>  {
  factory $WalletLinksCopyWith(WalletLinks value, $Res Function(WalletLinks) _then) = _$WalletLinksCopyWithImpl;
@useResult
$Res call({
 String web, String? apple, String? google
});




}
/// @nodoc
class _$WalletLinksCopyWithImpl<$Res>
    implements $WalletLinksCopyWith<$Res> {
  _$WalletLinksCopyWithImpl(this._self, this._then);

  final WalletLinks _self;
  final $Res Function(WalletLinks) _then;

/// Create a copy of WalletLinks
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? web = null,Object? apple = freezed,Object? google = freezed,}) {
  return _then(WalletLinks(
web: null == web ? _self.web : web // ignore: cast_nullable_to_non_nullable
as String,apple: freezed == apple ? _self.apple : apple // ignore: cast_nullable_to_non_nullable
as String?,google: freezed == google ? _self.google : google // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}

}


/// Adds pattern-matching-related methods to [WalletLinks].
extension WalletLinksPatterns on WalletLinks {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _WalletLinks value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _WalletLinks() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _WalletLinks value)  $default,){
final _that = this;
switch (_that) {
case _WalletLinks():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _WalletLinks value)?  $default,){
final _that = this;
switch (_that) {
case _WalletLinks() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String web,  String? apple,  String? google)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _WalletLinks() when $default != null:
return $default(_that.web,_that.apple,_that.google);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String web,  String? apple,  String? google)  $default,) {final _that = this;
switch (_that) {
case _WalletLinks():
return $default(_that.web,_that.apple,_that.google);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String web,  String? apple,  String? google)?  $default,) {final _that = this;
switch (_that) {
case _WalletLinks() when $default != null:
return $default(_that.web,_that.apple,_that.google);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _WalletLinks implements WalletLinks {
  const _WalletLinks({required this.web, this.apple, this.google});
  factory _WalletLinks.fromJson(Map<String, dynamic> json) => _$WalletLinksFromJson(json);

@override final  String web;
@override final  String? apple;
@override final  String? google;

/// Create a copy of WalletLinks
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$WalletLinksCopyWith<_WalletLinks> get copyWith => __$WalletLinksCopyWithImpl<_WalletLinks>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$WalletLinksToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _WalletLinks&&(identical(other.web, web) || other.web == web)&&(identical(other.apple, apple) || other.apple == apple)&&(identical(other.google, google) || other.google == google));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,web,apple,google);
}

@override
String toString() {
    return 'WalletLinks(web: $web, apple: $apple, google: $google)';
}


}

/// @nodoc
abstract mixin class _$WalletLinksCopyWith<$Res> implements $WalletLinksCopyWith<$Res> {
  factory _$WalletLinksCopyWith(_WalletLinks value, $Res Function(_WalletLinks) _then) = __$WalletLinksCopyWithImpl;
@override @useResult
$Res call({
 String web, String? apple, String? google
});




}
/// @nodoc
class __$WalletLinksCopyWithImpl<$Res>
    implements _$WalletLinksCopyWith<$Res> {
  __$WalletLinksCopyWithImpl(this._self, this._then);

  final _WalletLinks _self;
  final $Res Function(_WalletLinks) _then;

/// Create a copy of WalletLinks
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? web = null,Object? apple = freezed,Object? google = freezed,}) {
  return _then(_WalletLinks(
web: null == web ? _self.web : web // ignore: cast_nullable_to_non_nullable
as String,apple: freezed == apple ? _self.apple : apple // ignore: cast_nullable_to_non_nullable
as String?,google: freezed == google ? _self.google : google // ignore: cast_nullable_to_non_nullable
as String?,
  ));
}


}


/// @nodoc
mixin _$WalletCardView {

 String get id; String get salon; WalletProgramRef get program; WalletCustomerRef get customer; WalletDesign get design; String get code; String get url; int get stamps;@JsonKey(name: 'required') int get requiredCount; int get left; int get visits; List<LoyaltyReward> get rewards; bool get rewardReady; String get rewardLabel; String? get terms; bool get active; bool get appleAdded; bool get googleAdded;
/// Create a copy of WalletCardView
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$WalletCardViewCopyWith<WalletCardView> get copyWith => _$WalletCardViewCopyWithImpl<WalletCardView>(this as WalletCardView, _$identity);

  /// Serializes this WalletCardView to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as WalletCardView;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is WalletCardView&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.salon, _this.salon) || other.salon == _this.salon)&&(identical(other.program, _this.program) || other.program == _this.program)&&(identical(other.customer, _this.customer) || other.customer == _this.customer)&&(identical(other.design, _this.design) || other.design == _this.design)&&(identical(other.code, _this.code) || other.code == _this.code)&&(identical(other.url, _this.url) || other.url == _this.url)&&(identical(other.stamps, _this.stamps) || other.stamps == _this.stamps)&&(identical(other.requiredCount, _this.requiredCount) || other.requiredCount == _this.requiredCount)&&(identical(other.left, _this.left) || other.left == _this.left)&&(identical(other.visits, _this.visits) || other.visits == _this.visits)&&const DeepCollectionEquality().equals(other.rewards, _this.rewards)&&(identical(other.rewardReady, _this.rewardReady) || other.rewardReady == _this.rewardReady)&&(identical(other.rewardLabel, _this.rewardLabel) || other.rewardLabel == _this.rewardLabel)&&(identical(other.terms, _this.terms) || other.terms == _this.terms)&&(identical(other.active, _this.active) || other.active == _this.active)&&(identical(other.appleAdded, _this.appleAdded) || other.appleAdded == _this.appleAdded)&&(identical(other.googleAdded, _this.googleAdded) || other.googleAdded == _this.googleAdded));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as WalletCardView;
  return Object.hash(runtimeType,_this.id,_this.salon,_this.program,_this.customer,_this.design,_this.code,_this.url,_this.stamps,_this.requiredCount,_this.left,_this.visits,const DeepCollectionEquality().hash(_this.rewards),_this.rewardReady,_this.rewardLabel,_this.terms,_this.active,_this.appleAdded,_this.googleAdded);
}

@override
String toString() {
  final _this = this as WalletCardView;
  return 'WalletCardView(id: ${_this.id}, salon: ${_this.salon}, program: ${_this.program}, customer: ${_this.customer}, design: ${_this.design}, code: ${_this.code}, url: ${_this.url}, stamps: ${_this.stamps}, requiredCount: ${_this.requiredCount}, left: ${_this.left}, visits: ${_this.visits}, rewards: ${_this.rewards}, rewardReady: ${_this.rewardReady}, rewardLabel: ${_this.rewardLabel}, terms: ${_this.terms}, active: ${_this.active}, appleAdded: ${_this.appleAdded}, googleAdded: ${_this.googleAdded})';
}


}

/// @nodoc
abstract mixin class $WalletCardViewCopyWith<$Res>  {
  factory $WalletCardViewCopyWith(WalletCardView value, $Res Function(WalletCardView) _then) = _$WalletCardViewCopyWithImpl;
@useResult
$Res call({
 String id, String salon, WalletProgramRef program, WalletCustomerRef customer, WalletDesign design, String code, String url, int stamps,@JsonKey(name: 'required') int requiredCount, int left, int visits, List<LoyaltyReward> rewards, bool rewardReady, String rewardLabel, String? terms, bool active, bool appleAdded, bool googleAdded
});


$WalletProgramRefCopyWith<$Res> get program;$WalletCustomerRefCopyWith<$Res> get customer;$WalletDesignCopyWith<$Res> get design;

}
/// @nodoc
class _$WalletCardViewCopyWithImpl<$Res>
    implements $WalletCardViewCopyWith<$Res> {
  _$WalletCardViewCopyWithImpl(this._self, this._then);

  final WalletCardView _self;
  final $Res Function(WalletCardView) _then;

/// Create a copy of WalletCardView
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? salon = null,Object? program = null,Object? customer = null,Object? design = null,Object? code = null,Object? url = null,Object? stamps = null,Object? requiredCount = null,Object? left = null,Object? visits = null,Object? rewards = null,Object? rewardReady = null,Object? rewardLabel = null,Object? terms = freezed,Object? active = null,Object? appleAdded = null,Object? googleAdded = null,}) {
  return _then(WalletCardView(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,salon: null == salon ? _self.salon : salon // ignore: cast_nullable_to_non_nullable
as String,program: null == program ? _self.program : program // ignore: cast_nullable_to_non_nullable
as WalletProgramRef,customer: null == customer ? _self.customer : customer // ignore: cast_nullable_to_non_nullable
as WalletCustomerRef,design: null == design ? _self.design : design // ignore: cast_nullable_to_non_nullable
as WalletDesign,code: null == code ? _self.code : code // ignore: cast_nullable_to_non_nullable
as String,url: null == url ? _self.url : url // ignore: cast_nullable_to_non_nullable
as String,stamps: null == stamps ? _self.stamps : stamps // ignore: cast_nullable_to_non_nullable
as int,requiredCount: null == requiredCount ? _self.requiredCount : requiredCount // ignore: cast_nullable_to_non_nullable
as int,left: null == left ? _self.left : left // ignore: cast_nullable_to_non_nullable
as int,visits: null == visits ? _self.visits : visits // ignore: cast_nullable_to_non_nullable
as int,rewards: null == rewards ? _self.rewards : rewards // ignore: cast_nullable_to_non_nullable
as List<LoyaltyReward>,rewardReady: null == rewardReady ? _self.rewardReady : rewardReady // ignore: cast_nullable_to_non_nullable
as bool,rewardLabel: null == rewardLabel ? _self.rewardLabel : rewardLabel // ignore: cast_nullable_to_non_nullable
as String,terms: freezed == terms ? _self.terms : terms // ignore: cast_nullable_to_non_nullable
as String?,active: null == active ? _self.active : active // ignore: cast_nullable_to_non_nullable
as bool,appleAdded: null == appleAdded ? _self.appleAdded : appleAdded // ignore: cast_nullable_to_non_nullable
as bool,googleAdded: null == googleAdded ? _self.googleAdded : googleAdded // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}
/// Create a copy of WalletCardView
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$WalletProgramRefCopyWith<$Res> get program {
  
  return $WalletProgramRefCopyWith<$Res>(_self.program, (value) {
    return _then(_self.copyWith(program: value));
  });
}/// Create a copy of WalletCardView
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$WalletCustomerRefCopyWith<$Res> get customer {
  
  return $WalletCustomerRefCopyWith<$Res>(_self.customer, (value) {
    return _then(_self.copyWith(customer: value));
  });
}/// Create a copy of WalletCardView
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$WalletDesignCopyWith<$Res> get design {
  
  return $WalletDesignCopyWith<$Res>(_self.design, (value) {
    return _then(_self.copyWith(design: value));
  });
}
}


/// Adds pattern-matching-related methods to [WalletCardView].
extension WalletCardViewPatterns on WalletCardView {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _WalletCardView value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _WalletCardView() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _WalletCardView value)  $default,){
final _that = this;
switch (_that) {
case _WalletCardView():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _WalletCardView value)?  $default,){
final _that = this;
switch (_that) {
case _WalletCardView() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String salon,  WalletProgramRef program,  WalletCustomerRef customer,  WalletDesign design,  String code,  String url,  int stamps, @JsonKey(name: 'required')  int requiredCount,  int left,  int visits,  List<LoyaltyReward> rewards,  bool rewardReady,  String rewardLabel,  String? terms,  bool active,  bool appleAdded,  bool googleAdded)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _WalletCardView() when $default != null:
return $default(_that.id,_that.salon,_that.program,_that.customer,_that.design,_that.code,_that.url,_that.stamps,_that.requiredCount,_that.left,_that.visits,_that.rewards,_that.rewardReady,_that.rewardLabel,_that.terms,_that.active,_that.appleAdded,_that.googleAdded);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String salon,  WalletProgramRef program,  WalletCustomerRef customer,  WalletDesign design,  String code,  String url,  int stamps, @JsonKey(name: 'required')  int requiredCount,  int left,  int visits,  List<LoyaltyReward> rewards,  bool rewardReady,  String rewardLabel,  String? terms,  bool active,  bool appleAdded,  bool googleAdded)  $default,) {final _that = this;
switch (_that) {
case _WalletCardView():
return $default(_that.id,_that.salon,_that.program,_that.customer,_that.design,_that.code,_that.url,_that.stamps,_that.requiredCount,_that.left,_that.visits,_that.rewards,_that.rewardReady,_that.rewardLabel,_that.terms,_that.active,_that.appleAdded,_that.googleAdded);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String salon,  WalletProgramRef program,  WalletCustomerRef customer,  WalletDesign design,  String code,  String url,  int stamps, @JsonKey(name: 'required')  int requiredCount,  int left,  int visits,  List<LoyaltyReward> rewards,  bool rewardReady,  String rewardLabel,  String? terms,  bool active,  bool appleAdded,  bool googleAdded)?  $default,) {final _that = this;
switch (_that) {
case _WalletCardView() when $default != null:
return $default(_that.id,_that.salon,_that.program,_that.customer,_that.design,_that.code,_that.url,_that.stamps,_that.requiredCount,_that.left,_that.visits,_that.rewards,_that.rewardReady,_that.rewardLabel,_that.terms,_that.active,_that.appleAdded,_that.googleAdded);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _WalletCardView implements WalletCardView {
  const _WalletCardView({required this.id, required this.salon, required this.program, required this.customer, required this.design, required this.code, required this.url, this.stamps = 0, @JsonKey(name: 'required') this.requiredCount = 0, this.left = 0, this.visits = 0,  List<LoyaltyReward> rewards = const [], this.rewardReady = false, this.rewardLabel = '', this.terms, this.active = true, this.appleAdded = false, this.googleAdded = false}): _rewards = rewards;
  factory _WalletCardView.fromJson(Map<String, dynamic> json) => _$WalletCardViewFromJson(json);

@override final  String id;
@override final  String salon;
@override final  WalletProgramRef program;
@override final  WalletCustomerRef customer;
@override final  WalletDesign design;
@override final  String code;
@override final  String url;
@override@JsonKey() final  int stamps;
@override@JsonKey(name: 'required') final  int requiredCount;
@override@JsonKey() final  int left;
@override@JsonKey() final  int visits;
 final  List<LoyaltyReward> _rewards;
@override@JsonKey() List<LoyaltyReward> get rewards {
  if (_rewards is EqualUnmodifiableListView) return _rewards;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_rewards);
}

@override@JsonKey() final  bool rewardReady;
@override@JsonKey() final  String rewardLabel;
@override final  String? terms;
@override@JsonKey() final  bool active;
@override@JsonKey() final  bool appleAdded;
@override@JsonKey() final  bool googleAdded;

/// Create a copy of WalletCardView
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$WalletCardViewCopyWith<_WalletCardView> get copyWith => __$WalletCardViewCopyWithImpl<_WalletCardView>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$WalletCardViewToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _WalletCardView&&(identical(other.id, id) || other.id == id)&&(identical(other.salon, salon) || other.salon == salon)&&(identical(other.program, program) || other.program == program)&&(identical(other.customer, customer) || other.customer == customer)&&(identical(other.design, design) || other.design == design)&&(identical(other.code, code) || other.code == code)&&(identical(other.url, url) || other.url == url)&&(identical(other.stamps, stamps) || other.stamps == stamps)&&(identical(other.requiredCount, requiredCount) || other.requiredCount == requiredCount)&&(identical(other.left, left) || other.left == left)&&(identical(other.visits, visits) || other.visits == visits)&&const DeepCollectionEquality().equals(other.rewards, _rewards)&&(identical(other.rewardReady, rewardReady) || other.rewardReady == rewardReady)&&(identical(other.rewardLabel, rewardLabel) || other.rewardLabel == rewardLabel)&&(identical(other.terms, terms) || other.terms == terms)&&(identical(other.active, active) || other.active == active)&&(identical(other.appleAdded, appleAdded) || other.appleAdded == appleAdded)&&(identical(other.googleAdded, googleAdded) || other.googleAdded == googleAdded));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,salon,program,customer,design,code,url,stamps,requiredCount,left,visits,const DeepCollectionEquality().hash(_rewards),rewardReady,rewardLabel,terms,active,appleAdded,googleAdded);
}

@override
String toString() {
    return 'WalletCardView(id: $id, salon: $salon, program: $program, customer: $customer, design: $design, code: $code, url: $url, stamps: $stamps, requiredCount: $requiredCount, left: $left, visits: $visits, rewards: $rewards, rewardReady: $rewardReady, rewardLabel: $rewardLabel, terms: $terms, active: $active, appleAdded: $appleAdded, googleAdded: $googleAdded)';
}


}

/// @nodoc
abstract mixin class _$WalletCardViewCopyWith<$Res> implements $WalletCardViewCopyWith<$Res> {
  factory _$WalletCardViewCopyWith(_WalletCardView value, $Res Function(_WalletCardView) _then) = __$WalletCardViewCopyWithImpl;
@override @useResult
$Res call({
 String id, String salon, WalletProgramRef program, WalletCustomerRef customer, WalletDesign design, String code, String url, int stamps,@JsonKey(name: 'required') int requiredCount, int left, int visits, List<LoyaltyReward> rewards, bool rewardReady, String rewardLabel, String? terms, bool active, bool appleAdded, bool googleAdded
});


@override $WalletProgramRefCopyWith<$Res> get program;@override $WalletCustomerRefCopyWith<$Res> get customer;@override $WalletDesignCopyWith<$Res> get design;

}
/// @nodoc
class __$WalletCardViewCopyWithImpl<$Res>
    implements _$WalletCardViewCopyWith<$Res> {
  __$WalletCardViewCopyWithImpl(this._self, this._then);

  final _WalletCardView _self;
  final $Res Function(_WalletCardView) _then;

/// Create a copy of WalletCardView
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? salon = null,Object? program = null,Object? customer = null,Object? design = null,Object? code = null,Object? url = null,Object? stamps = null,Object? requiredCount = null,Object? left = null,Object? visits = null,Object? rewards = null,Object? rewardReady = null,Object? rewardLabel = null,Object? terms = freezed,Object? active = null,Object? appleAdded = null,Object? googleAdded = null,}) {
  return _then(_WalletCardView(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,salon: null == salon ? _self.salon : salon // ignore: cast_nullable_to_non_nullable
as String,program: null == program ? _self.program : program // ignore: cast_nullable_to_non_nullable
as WalletProgramRef,customer: null == customer ? _self.customer : customer // ignore: cast_nullable_to_non_nullable
as WalletCustomerRef,design: null == design ? _self.design : design // ignore: cast_nullable_to_non_nullable
as WalletDesign,code: null == code ? _self.code : code // ignore: cast_nullable_to_non_nullable
as String,url: null == url ? _self.url : url // ignore: cast_nullable_to_non_nullable
as String,stamps: null == stamps ? _self.stamps : stamps // ignore: cast_nullable_to_non_nullable
as int,requiredCount: null == requiredCount ? _self.requiredCount : requiredCount // ignore: cast_nullable_to_non_nullable
as int,left: null == left ? _self.left : left // ignore: cast_nullable_to_non_nullable
as int,visits: null == visits ? _self.visits : visits // ignore: cast_nullable_to_non_nullable
as int,rewards: null == rewards ? _self._rewards : rewards // ignore: cast_nullable_to_non_nullable
as List<LoyaltyReward>,rewardReady: null == rewardReady ? _self.rewardReady : rewardReady // ignore: cast_nullable_to_non_nullable
as bool,rewardLabel: null == rewardLabel ? _self.rewardLabel : rewardLabel // ignore: cast_nullable_to_non_nullable
as String,terms: freezed == terms ? _self.terms : terms // ignore: cast_nullable_to_non_nullable
as String?,active: null == active ? _self.active : active // ignore: cast_nullable_to_non_nullable
as bool,appleAdded: null == appleAdded ? _self.appleAdded : appleAdded // ignore: cast_nullable_to_non_nullable
as bool,googleAdded: null == googleAdded ? _self.googleAdded : googleAdded // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

/// Create a copy of WalletCardView
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$WalletProgramRefCopyWith<$Res> get program {
  
  return $WalletProgramRefCopyWith<$Res>(_self.program, (value) {
    return _then(_self.copyWith(program: value));
  });
}/// Create a copy of WalletCardView
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$WalletCustomerRefCopyWith<$Res> get customer {
  
  return $WalletCustomerRefCopyWith<$Res>(_self.customer, (value) {
    return _then(_self.copyWith(customer: value));
  });
}/// Create a copy of WalletCardView
/// with the given fields replaced by the non-null parameter values.
@override
@pragma('vm:prefer-inline')
$WalletDesignCopyWith<$Res> get design {
  
  return $WalletDesignCopyWith<$Res>(_self.design, (value) {
    return _then(_self.copyWith(design: value));
  });
}
}


/// @nodoc
mixin _$WalletProgramRef {

 String get id; String get name;
/// Create a copy of WalletProgramRef
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$WalletProgramRefCopyWith<WalletProgramRef> get copyWith => _$WalletProgramRefCopyWithImpl<WalletProgramRef>(this as WalletProgramRef, _$identity);

  /// Serializes this WalletProgramRef to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as WalletProgramRef;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is WalletProgramRef&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.name, _this.name) || other.name == _this.name));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as WalletProgramRef;
  return Object.hash(runtimeType,_this.id,_this.name);
}

@override
String toString() {
  final _this = this as WalletProgramRef;
  return 'WalletProgramRef(id: ${_this.id}, name: ${_this.name})';
}


}

/// @nodoc
abstract mixin class $WalletProgramRefCopyWith<$Res>  {
  factory $WalletProgramRefCopyWith(WalletProgramRef value, $Res Function(WalletProgramRef) _then) = _$WalletProgramRefCopyWithImpl;
@useResult
$Res call({
 String id, String name
});




}
/// @nodoc
class _$WalletProgramRefCopyWithImpl<$Res>
    implements $WalletProgramRefCopyWith<$Res> {
  _$WalletProgramRefCopyWithImpl(this._self, this._then);

  final WalletProgramRef _self;
  final $Res Function(WalletProgramRef) _then;

/// Create a copy of WalletProgramRef
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? name = null,}) {
  return _then(WalletProgramRef(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,
  ));
}

}


/// Adds pattern-matching-related methods to [WalletProgramRef].
extension WalletProgramRefPatterns on WalletProgramRef {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _WalletProgramRef value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _WalletProgramRef() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _WalletProgramRef value)  $default,){
final _that = this;
switch (_that) {
case _WalletProgramRef():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _WalletProgramRef value)?  $default,){
final _that = this;
switch (_that) {
case _WalletProgramRef() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String name)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _WalletProgramRef() when $default != null:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String name)  $default,) {final _that = this;
switch (_that) {
case _WalletProgramRef():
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String name)?  $default,) {final _that = this;
switch (_that) {
case _WalletProgramRef() when $default != null:
return $default(_that.id,_that.name);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _WalletProgramRef implements WalletProgramRef {
  const _WalletProgramRef({required this.id, required this.name});
  factory _WalletProgramRef.fromJson(Map<String, dynamic> json) => _$WalletProgramRefFromJson(json);

@override final  String id;
@override final  String name;

/// Create a copy of WalletProgramRef
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$WalletProgramRefCopyWith<_WalletProgramRef> get copyWith => __$WalletProgramRefCopyWithImpl<_WalletProgramRef>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$WalletProgramRefToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _WalletProgramRef&&(identical(other.id, id) || other.id == id)&&(identical(other.name, name) || other.name == name));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,name);
}

@override
String toString() {
    return 'WalletProgramRef(id: $id, name: $name)';
}


}

/// @nodoc
abstract mixin class _$WalletProgramRefCopyWith<$Res> implements $WalletProgramRefCopyWith<$Res> {
  factory _$WalletProgramRefCopyWith(_WalletProgramRef value, $Res Function(_WalletProgramRef) _then) = __$WalletProgramRefCopyWithImpl;
@override @useResult
$Res call({
 String id, String name
});




}
/// @nodoc
class __$WalletProgramRefCopyWithImpl<$Res>
    implements _$WalletProgramRefCopyWith<$Res> {
  __$WalletProgramRefCopyWithImpl(this._self, this._then);

  final _WalletProgramRef _self;
  final $Res Function(_WalletProgramRef) _then;

/// Create a copy of WalletProgramRef
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? name = null,}) {
  return _then(_WalletProgramRef(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,
  ));
}


}


/// @nodoc
mixin _$WalletCustomerRef {

 String get id; String get name;
/// Create a copy of WalletCustomerRef
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$WalletCustomerRefCopyWith<WalletCustomerRef> get copyWith => _$WalletCustomerRefCopyWithImpl<WalletCustomerRef>(this as WalletCustomerRef, _$identity);

  /// Serializes this WalletCustomerRef to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as WalletCustomerRef;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is WalletCustomerRef&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.name, _this.name) || other.name == _this.name));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as WalletCustomerRef;
  return Object.hash(runtimeType,_this.id,_this.name);
}

@override
String toString() {
  final _this = this as WalletCustomerRef;
  return 'WalletCustomerRef(id: ${_this.id}, name: ${_this.name})';
}


}

/// @nodoc
abstract mixin class $WalletCustomerRefCopyWith<$Res>  {
  factory $WalletCustomerRefCopyWith(WalletCustomerRef value, $Res Function(WalletCustomerRef) _then) = _$WalletCustomerRefCopyWithImpl;
@useResult
$Res call({
 String id, String name
});




}
/// @nodoc
class _$WalletCustomerRefCopyWithImpl<$Res>
    implements $WalletCustomerRefCopyWith<$Res> {
  _$WalletCustomerRefCopyWithImpl(this._self, this._then);

  final WalletCustomerRef _self;
  final $Res Function(WalletCustomerRef) _then;

/// Create a copy of WalletCustomerRef
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? name = null,}) {
  return _then(WalletCustomerRef(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,
  ));
}

}


/// Adds pattern-matching-related methods to [WalletCustomerRef].
extension WalletCustomerRefPatterns on WalletCustomerRef {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _WalletCustomerRef value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _WalletCustomerRef() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _WalletCustomerRef value)  $default,){
final _that = this;
switch (_that) {
case _WalletCustomerRef():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _WalletCustomerRef value)?  $default,){
final _that = this;
switch (_that) {
case _WalletCustomerRef() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  String name)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _WalletCustomerRef() when $default != null:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  String name)  $default,) {final _that = this;
switch (_that) {
case _WalletCustomerRef():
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  String name)?  $default,) {final _that = this;
switch (_that) {
case _WalletCustomerRef() when $default != null:
return $default(_that.id,_that.name);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _WalletCustomerRef implements WalletCustomerRef {
  const _WalletCustomerRef({required this.id, required this.name});
  factory _WalletCustomerRef.fromJson(Map<String, dynamic> json) => _$WalletCustomerRefFromJson(json);

@override final  String id;
@override final  String name;

/// Create a copy of WalletCustomerRef
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$WalletCustomerRefCopyWith<_WalletCustomerRef> get copyWith => __$WalletCustomerRefCopyWithImpl<_WalletCustomerRef>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$WalletCustomerRefToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _WalletCustomerRef&&(identical(other.id, id) || other.id == id)&&(identical(other.name, name) || other.name == name));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,name);
}

@override
String toString() {
    return 'WalletCustomerRef(id: $id, name: $name)';
}


}

/// @nodoc
abstract mixin class _$WalletCustomerRefCopyWith<$Res> implements $WalletCustomerRefCopyWith<$Res> {
  factory _$WalletCustomerRefCopyWith(_WalletCustomerRef value, $Res Function(_WalletCustomerRef) _then) = __$WalletCustomerRefCopyWithImpl;
@override @useResult
$Res call({
 String id, String name
});




}
/// @nodoc
class __$WalletCustomerRefCopyWithImpl<$Res>
    implements _$WalletCustomerRefCopyWith<$Res> {
  __$WalletCustomerRefCopyWithImpl(this._self, this._then);

  final _WalletCustomerRef _self;
  final $Res Function(_WalletCustomerRef) _then;

/// Create a copy of WalletCustomerRef
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? name = null,}) {
  return _then(_WalletCustomerRef(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,
  ));
}


}


/// @nodoc
mixin _$WalletDesign {

 String get layout; String get icon; String get frame; String get emptyStyle; String get background; String get text; String get accent; String get stamp; String get empty; String? get wordmark; Map<String, String> get labelStamps; Map<String, String> get labelName; bool get showVisits; bool get showReward;
/// Create a copy of WalletDesign
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$WalletDesignCopyWith<WalletDesign> get copyWith => _$WalletDesignCopyWithImpl<WalletDesign>(this as WalletDesign, _$identity);

  /// Serializes this WalletDesign to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as WalletDesign;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is WalletDesign&&(identical(other.layout, _this.layout) || other.layout == _this.layout)&&(identical(other.icon, _this.icon) || other.icon == _this.icon)&&(identical(other.frame, _this.frame) || other.frame == _this.frame)&&(identical(other.emptyStyle, _this.emptyStyle) || other.emptyStyle == _this.emptyStyle)&&(identical(other.background, _this.background) || other.background == _this.background)&&(identical(other.text, _this.text) || other.text == _this.text)&&(identical(other.accent, _this.accent) || other.accent == _this.accent)&&(identical(other.stamp, _this.stamp) || other.stamp == _this.stamp)&&(identical(other.empty, _this.empty) || other.empty == _this.empty)&&(identical(other.wordmark, _this.wordmark) || other.wordmark == _this.wordmark)&&const DeepCollectionEquality().equals(other.labelStamps, _this.labelStamps)&&const DeepCollectionEquality().equals(other.labelName, _this.labelName)&&(identical(other.showVisits, _this.showVisits) || other.showVisits == _this.showVisits)&&(identical(other.showReward, _this.showReward) || other.showReward == _this.showReward));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as WalletDesign;
  return Object.hash(runtimeType,_this.layout,_this.icon,_this.frame,_this.emptyStyle,_this.background,_this.text,_this.accent,_this.stamp,_this.empty,_this.wordmark,const DeepCollectionEquality().hash(_this.labelStamps),const DeepCollectionEquality().hash(_this.labelName),_this.showVisits,_this.showReward);
}

@override
String toString() {
  final _this = this as WalletDesign;
  return 'WalletDesign(layout: ${_this.layout}, icon: ${_this.icon}, frame: ${_this.frame}, emptyStyle: ${_this.emptyStyle}, background: ${_this.background}, text: ${_this.text}, accent: ${_this.accent}, stamp: ${_this.stamp}, empty: ${_this.empty}, wordmark: ${_this.wordmark}, labelStamps: ${_this.labelStamps}, labelName: ${_this.labelName}, showVisits: ${_this.showVisits}, showReward: ${_this.showReward})';
}


}

/// @nodoc
abstract mixin class $WalletDesignCopyWith<$Res>  {
  factory $WalletDesignCopyWith(WalletDesign value, $Res Function(WalletDesign) _then) = _$WalletDesignCopyWithImpl;
@useResult
$Res call({
 String layout, String icon, String frame, String emptyStyle, String background, String text, String accent, String stamp, String empty, String? wordmark, Map<String, String> labelStamps, Map<String, String> labelName, bool showVisits, bool showReward
});




}
/// @nodoc
class _$WalletDesignCopyWithImpl<$Res>
    implements $WalletDesignCopyWith<$Res> {
  _$WalletDesignCopyWithImpl(this._self, this._then);

  final WalletDesign _self;
  final $Res Function(WalletDesign) _then;

/// Create a copy of WalletDesign
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? layout = null,Object? icon = null,Object? frame = null,Object? emptyStyle = null,Object? background = null,Object? text = null,Object? accent = null,Object? stamp = null,Object? empty = null,Object? wordmark = freezed,Object? labelStamps = null,Object? labelName = null,Object? showVisits = null,Object? showReward = null,}) {
  return _then(WalletDesign(
layout: null == layout ? _self.layout : layout // ignore: cast_nullable_to_non_nullable
as String,icon: null == icon ? _self.icon : icon // ignore: cast_nullable_to_non_nullable
as String,frame: null == frame ? _self.frame : frame // ignore: cast_nullable_to_non_nullable
as String,emptyStyle: null == emptyStyle ? _self.emptyStyle : emptyStyle // ignore: cast_nullable_to_non_nullable
as String,background: null == background ? _self.background : background // ignore: cast_nullable_to_non_nullable
as String,text: null == text ? _self.text : text // ignore: cast_nullable_to_non_nullable
as String,accent: null == accent ? _self.accent : accent // ignore: cast_nullable_to_non_nullable
as String,stamp: null == stamp ? _self.stamp : stamp // ignore: cast_nullable_to_non_nullable
as String,empty: null == empty ? _self.empty : empty // ignore: cast_nullable_to_non_nullable
as String,wordmark: freezed == wordmark ? _self.wordmark : wordmark // ignore: cast_nullable_to_non_nullable
as String?,labelStamps: null == labelStamps ? _self.labelStamps : labelStamps // ignore: cast_nullable_to_non_nullable
as Map<String, String>,labelName: null == labelName ? _self.labelName : labelName // ignore: cast_nullable_to_non_nullable
as Map<String, String>,showVisits: null == showVisits ? _self.showVisits : showVisits // ignore: cast_nullable_to_non_nullable
as bool,showReward: null == showReward ? _self.showReward : showReward // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

}


/// Adds pattern-matching-related methods to [WalletDesign].
extension WalletDesignPatterns on WalletDesign {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _WalletDesign value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _WalletDesign() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _WalletDesign value)  $default,){
final _that = this;
switch (_that) {
case _WalletDesign():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _WalletDesign value)?  $default,){
final _that = this;
switch (_that) {
case _WalletDesign() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String layout,  String icon,  String frame,  String emptyStyle,  String background,  String text,  String accent,  String stamp,  String empty,  String? wordmark,  Map<String, String> labelStamps,  Map<String, String> labelName,  bool showVisits,  bool showReward)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _WalletDesign() when $default != null:
return $default(_that.layout,_that.icon,_that.frame,_that.emptyStyle,_that.background,_that.text,_that.accent,_that.stamp,_that.empty,_that.wordmark,_that.labelStamps,_that.labelName,_that.showVisits,_that.showReward);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String layout,  String icon,  String frame,  String emptyStyle,  String background,  String text,  String accent,  String stamp,  String empty,  String? wordmark,  Map<String, String> labelStamps,  Map<String, String> labelName,  bool showVisits,  bool showReward)  $default,) {final _that = this;
switch (_that) {
case _WalletDesign():
return $default(_that.layout,_that.icon,_that.frame,_that.emptyStyle,_that.background,_that.text,_that.accent,_that.stamp,_that.empty,_that.wordmark,_that.labelStamps,_that.labelName,_that.showVisits,_that.showReward);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String layout,  String icon,  String frame,  String emptyStyle,  String background,  String text,  String accent,  String stamp,  String empty,  String? wordmark,  Map<String, String> labelStamps,  Map<String, String> labelName,  bool showVisits,  bool showReward)?  $default,) {final _that = this;
switch (_that) {
case _WalletDesign() when $default != null:
return $default(_that.layout,_that.icon,_that.frame,_that.emptyStyle,_that.background,_that.text,_that.accent,_that.stamp,_that.empty,_that.wordmark,_that.labelStamps,_that.labelName,_that.showVisits,_that.showReward);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _WalletDesign implements WalletDesign {
  const _WalletDesign({this.layout = 'rows_5', this.icon = 'scissors', this.frame = 'circle', this.emptyStyle = 'outline', this.background = '#0E0E10', this.text = '#F4EFE6', this.accent = '#C9A45C', this.stamp = '#C9A45C', this.empty = '#F4EFE6', this.wordmark,  Map<String, String> labelStamps = const <String, String>{},  Map<String, String> labelName = const <String, String>{}, this.showVisits = true, this.showReward = true}): _labelStamps = labelStamps,_labelName = labelName;
  factory _WalletDesign.fromJson(Map<String, dynamic> json) => _$WalletDesignFromJson(json);

@override@JsonKey() final  String layout;
@override@JsonKey() final  String icon;
@override@JsonKey() final  String frame;
@override@JsonKey() final  String emptyStyle;
@override@JsonKey() final  String background;
@override@JsonKey() final  String text;
@override@JsonKey() final  String accent;
@override@JsonKey() final  String stamp;
@override@JsonKey() final  String empty;
@override final  String? wordmark;
 final  Map<String, String> _labelStamps;
@override@JsonKey() Map<String, String> get labelStamps {
  if (_labelStamps is EqualUnmodifiableMapView) return _labelStamps;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_labelStamps);
}

 final  Map<String, String> _labelName;
@override@JsonKey() Map<String, String> get labelName {
  if (_labelName is EqualUnmodifiableMapView) return _labelName;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableMapView(_labelName);
}

@override@JsonKey() final  bool showVisits;
@override@JsonKey() final  bool showReward;

/// Create a copy of WalletDesign
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$WalletDesignCopyWith<_WalletDesign> get copyWith => __$WalletDesignCopyWithImpl<_WalletDesign>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$WalletDesignToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _WalletDesign&&(identical(other.layout, layout) || other.layout == layout)&&(identical(other.icon, icon) || other.icon == icon)&&(identical(other.frame, frame) || other.frame == frame)&&(identical(other.emptyStyle, emptyStyle) || other.emptyStyle == emptyStyle)&&(identical(other.background, background) || other.background == background)&&(identical(other.text, text) || other.text == text)&&(identical(other.accent, accent) || other.accent == accent)&&(identical(other.stamp, stamp) || other.stamp == stamp)&&(identical(other.empty, empty) || other.empty == empty)&&(identical(other.wordmark, wordmark) || other.wordmark == wordmark)&&const DeepCollectionEquality().equals(other.labelStamps, _labelStamps)&&const DeepCollectionEquality().equals(other.labelName, _labelName)&&(identical(other.showVisits, showVisits) || other.showVisits == showVisits)&&(identical(other.showReward, showReward) || other.showReward == showReward));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,layout,icon,frame,emptyStyle,background,text,accent,stamp,empty,wordmark,const DeepCollectionEquality().hash(_labelStamps),const DeepCollectionEquality().hash(_labelName),showVisits,showReward);
}

@override
String toString() {
    return 'WalletDesign(layout: $layout, icon: $icon, frame: $frame, emptyStyle: $emptyStyle, background: $background, text: $text, accent: $accent, stamp: $stamp, empty: $empty, wordmark: $wordmark, labelStamps: $labelStamps, labelName: $labelName, showVisits: $showVisits, showReward: $showReward)';
}


}

/// @nodoc
abstract mixin class _$WalletDesignCopyWith<$Res> implements $WalletDesignCopyWith<$Res> {
  factory _$WalletDesignCopyWith(_WalletDesign value, $Res Function(_WalletDesign) _then) = __$WalletDesignCopyWithImpl;
@override @useResult
$Res call({
 String layout, String icon, String frame, String emptyStyle, String background, String text, String accent, String stamp, String empty, String? wordmark, Map<String, String> labelStamps, Map<String, String> labelName, bool showVisits, bool showReward
});




}
/// @nodoc
class __$WalletDesignCopyWithImpl<$Res>
    implements _$WalletDesignCopyWith<$Res> {
  __$WalletDesignCopyWithImpl(this._self, this._then);

  final _WalletDesign _self;
  final $Res Function(_WalletDesign) _then;

/// Create a copy of WalletDesign
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? layout = null,Object? icon = null,Object? frame = null,Object? emptyStyle = null,Object? background = null,Object? text = null,Object? accent = null,Object? stamp = null,Object? empty = null,Object? wordmark = freezed,Object? labelStamps = null,Object? labelName = null,Object? showVisits = null,Object? showReward = null,}) {
  return _then(_WalletDesign(
layout: null == layout ? _self.layout : layout // ignore: cast_nullable_to_non_nullable
as String,icon: null == icon ? _self.icon : icon // ignore: cast_nullable_to_non_nullable
as String,frame: null == frame ? _self.frame : frame // ignore: cast_nullable_to_non_nullable
as String,emptyStyle: null == emptyStyle ? _self.emptyStyle : emptyStyle // ignore: cast_nullable_to_non_nullable
as String,background: null == background ? _self.background : background // ignore: cast_nullable_to_non_nullable
as String,text: null == text ? _self.text : text // ignore: cast_nullable_to_non_nullable
as String,accent: null == accent ? _self.accent : accent // ignore: cast_nullable_to_non_nullable
as String,stamp: null == stamp ? _self.stamp : stamp // ignore: cast_nullable_to_non_nullable
as String,empty: null == empty ? _self.empty : empty // ignore: cast_nullable_to_non_nullable
as String,wordmark: freezed == wordmark ? _self.wordmark : wordmark // ignore: cast_nullable_to_non_nullable
as String?,labelStamps: null == labelStamps ? _self._labelStamps : labelStamps // ignore: cast_nullable_to_non_nullable
as Map<String, String>,labelName: null == labelName ? _self._labelName : labelName // ignore: cast_nullable_to_non_nullable
as Map<String, String>,showVisits: null == showVisits ? _self.showVisits : showVisits // ignore: cast_nullable_to_non_nullable
as bool,showReward: null == showReward ? _self.showReward : showReward // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}


}


/// @nodoc
mixin _$NearbyStatus {

 bool get available; bool get consent; List<NearbyZoneRef> get zones;
/// Create a copy of NearbyStatus
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$NearbyStatusCopyWith<NearbyStatus> get copyWith => _$NearbyStatusCopyWithImpl<NearbyStatus>(this as NearbyStatus, _$identity);

  /// Serializes this NearbyStatus to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as NearbyStatus;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is NearbyStatus&&(identical(other.available, _this.available) || other.available == _this.available)&&(identical(other.consent, _this.consent) || other.consent == _this.consent)&&const DeepCollectionEquality().equals(other.zones, _this.zones));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as NearbyStatus;
  return Object.hash(runtimeType,_this.available,_this.consent,const DeepCollectionEquality().hash(_this.zones));
}

@override
String toString() {
  final _this = this as NearbyStatus;
  return 'NearbyStatus(available: ${_this.available}, consent: ${_this.consent}, zones: ${_this.zones})';
}


}

/// @nodoc
abstract mixin class $NearbyStatusCopyWith<$Res>  {
  factory $NearbyStatusCopyWith(NearbyStatus value, $Res Function(NearbyStatus) _then) = _$NearbyStatusCopyWithImpl;
@useResult
$Res call({
 bool available, bool consent, List<NearbyZoneRef> zones
});




}
/// @nodoc
class _$NearbyStatusCopyWithImpl<$Res>
    implements $NearbyStatusCopyWith<$Res> {
  _$NearbyStatusCopyWithImpl(this._self, this._then);

  final NearbyStatus _self;
  final $Res Function(NearbyStatus) _then;

/// Create a copy of NearbyStatus
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? available = null,Object? consent = null,Object? zones = null,}) {
  return _then(NearbyStatus(
available: null == available ? _self.available : available // ignore: cast_nullable_to_non_nullable
as bool,consent: null == consent ? _self.consent : consent // ignore: cast_nullable_to_non_nullable
as bool,zones: null == zones ? _self.zones : zones // ignore: cast_nullable_to_non_nullable
as List<NearbyZoneRef>,
  ));
}

}


/// Adds pattern-matching-related methods to [NearbyStatus].
extension NearbyStatusPatterns on NearbyStatus {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _NearbyStatus value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _NearbyStatus() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _NearbyStatus value)  $default,){
final _that = this;
switch (_that) {
case _NearbyStatus():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _NearbyStatus value)?  $default,){
final _that = this;
switch (_that) {
case _NearbyStatus() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( bool available,  bool consent,  List<NearbyZoneRef> zones)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _NearbyStatus() when $default != null:
return $default(_that.available,_that.consent,_that.zones);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( bool available,  bool consent,  List<NearbyZoneRef> zones)  $default,) {final _that = this;
switch (_that) {
case _NearbyStatus():
return $default(_that.available,_that.consent,_that.zones);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( bool available,  bool consent,  List<NearbyZoneRef> zones)?  $default,) {final _that = this;
switch (_that) {
case _NearbyStatus() when $default != null:
return $default(_that.available,_that.consent,_that.zones);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _NearbyStatus implements NearbyStatus {
  const _NearbyStatus({this.available = false, this.consent = false,  List<NearbyZoneRef> zones = const []}): _zones = zones;
  factory _NearbyStatus.fromJson(Map<String, dynamic> json) => _$NearbyStatusFromJson(json);

@override@JsonKey() final  bool available;
@override@JsonKey() final  bool consent;
 final  List<NearbyZoneRef> _zones;
@override@JsonKey() List<NearbyZoneRef> get zones {
  if (_zones is EqualUnmodifiableListView) return _zones;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_zones);
}


/// Create a copy of NearbyStatus
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$NearbyStatusCopyWith<_NearbyStatus> get copyWith => __$NearbyStatusCopyWithImpl<_NearbyStatus>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$NearbyStatusToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _NearbyStatus&&(identical(other.available, available) || other.available == available)&&(identical(other.consent, consent) || other.consent == consent)&&const DeepCollectionEquality().equals(other.zones, _zones));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,available,consent,const DeepCollectionEquality().hash(_zones));
}

@override
String toString() {
    return 'NearbyStatus(available: $available, consent: $consent, zones: $zones)';
}


}

/// @nodoc
abstract mixin class _$NearbyStatusCopyWith<$Res> implements $NearbyStatusCopyWith<$Res> {
  factory _$NearbyStatusCopyWith(_NearbyStatus value, $Res Function(_NearbyStatus) _then) = __$NearbyStatusCopyWithImpl;
@override @useResult
$Res call({
 bool available, bool consent, List<NearbyZoneRef> zones
});




}
/// @nodoc
class __$NearbyStatusCopyWithImpl<$Res>
    implements _$NearbyStatusCopyWith<$Res> {
  __$NearbyStatusCopyWithImpl(this._self, this._then);

  final _NearbyStatus _self;
  final $Res Function(_NearbyStatus) _then;

/// Create a copy of NearbyStatus
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? available = null,Object? consent = null,Object? zones = null,}) {
  return _then(_NearbyStatus(
available: null == available ? _self.available : available // ignore: cast_nullable_to_non_nullable
as bool,consent: null == consent ? _self.consent : consent // ignore: cast_nullable_to_non_nullable
as bool,zones: null == zones ? _self._zones : zones // ignore: cast_nullable_to_non_nullable
as List<NearbyZoneRef>,
  ));
}


}


/// @nodoc
mixin _$NearbyZoneRef {

 String get id; double get lat; double get lng;@JsonKey(name: 'radius_m') int get radiusM;
/// Create a copy of NearbyZoneRef
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$NearbyZoneRefCopyWith<NearbyZoneRef> get copyWith => _$NearbyZoneRefCopyWithImpl<NearbyZoneRef>(this as NearbyZoneRef, _$identity);

  /// Serializes this NearbyZoneRef to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as NearbyZoneRef;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is NearbyZoneRef&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.lat, _this.lat) || other.lat == _this.lat)&&(identical(other.lng, _this.lng) || other.lng == _this.lng)&&(identical(other.radiusM, _this.radiusM) || other.radiusM == _this.radiusM));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as NearbyZoneRef;
  return Object.hash(runtimeType,_this.id,_this.lat,_this.lng,_this.radiusM);
}

@override
String toString() {
  final _this = this as NearbyZoneRef;
  return 'NearbyZoneRef(id: ${_this.id}, lat: ${_this.lat}, lng: ${_this.lng}, radiusM: ${_this.radiusM})';
}


}

/// @nodoc
abstract mixin class $NearbyZoneRefCopyWith<$Res>  {
  factory $NearbyZoneRefCopyWith(NearbyZoneRef value, $Res Function(NearbyZoneRef) _then) = _$NearbyZoneRefCopyWithImpl;
@useResult
$Res call({
 String id, double lat, double lng,@JsonKey(name: 'radius_m') int radiusM
});




}
/// @nodoc
class _$NearbyZoneRefCopyWithImpl<$Res>
    implements $NearbyZoneRefCopyWith<$Res> {
  _$NearbyZoneRefCopyWithImpl(this._self, this._then);

  final NearbyZoneRef _self;
  final $Res Function(NearbyZoneRef) _then;

/// Create a copy of NearbyZoneRef
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? lat = null,Object? lng = null,Object? radiusM = null,}) {
  return _then(NearbyZoneRef(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,lat: null == lat ? _self.lat : lat // ignore: cast_nullable_to_non_nullable
as double,lng: null == lng ? _self.lng : lng // ignore: cast_nullable_to_non_nullable
as double,radiusM: null == radiusM ? _self.radiusM : radiusM // ignore: cast_nullable_to_non_nullable
as int,
  ));
}

}


/// Adds pattern-matching-related methods to [NearbyZoneRef].
extension NearbyZoneRefPatterns on NearbyZoneRef {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _NearbyZoneRef value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _NearbyZoneRef() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _NearbyZoneRef value)  $default,){
final _that = this;
switch (_that) {
case _NearbyZoneRef():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _NearbyZoneRef value)?  $default,){
final _that = this;
switch (_that) {
case _NearbyZoneRef() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  double lat,  double lng, @JsonKey(name: 'radius_m')  int radiusM)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _NearbyZoneRef() when $default != null:
return $default(_that.id,_that.lat,_that.lng,_that.radiusM);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  double lat,  double lng, @JsonKey(name: 'radius_m')  int radiusM)  $default,) {final _that = this;
switch (_that) {
case _NearbyZoneRef():
return $default(_that.id,_that.lat,_that.lng,_that.radiusM);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  double lat,  double lng, @JsonKey(name: 'radius_m')  int radiusM)?  $default,) {final _that = this;
switch (_that) {
case _NearbyZoneRef() when $default != null:
return $default(_that.id,_that.lat,_that.lng,_that.radiusM);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _NearbyZoneRef implements NearbyZoneRef {
  const _NearbyZoneRef({required this.id, required this.lat, required this.lng, @JsonKey(name: 'radius_m') required this.radiusM});
  factory _NearbyZoneRef.fromJson(Map<String, dynamic> json) => _$NearbyZoneRefFromJson(json);

@override final  String id;
@override final  double lat;
@override final  double lng;
@override@JsonKey(name: 'radius_m') final  int radiusM;

/// Create a copy of NearbyZoneRef
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$NearbyZoneRefCopyWith<_NearbyZoneRef> get copyWith => __$NearbyZoneRefCopyWithImpl<_NearbyZoneRef>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$NearbyZoneRefToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _NearbyZoneRef&&(identical(other.id, id) || other.id == id)&&(identical(other.lat, lat) || other.lat == lat)&&(identical(other.lng, lng) || other.lng == lng)&&(identical(other.radiusM, radiusM) || other.radiusM == radiusM));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,lat,lng,radiusM);
}

@override
String toString() {
    return 'NearbyZoneRef(id: $id, lat: $lat, lng: $lng, radiusM: $radiusM)';
}


}

/// @nodoc
abstract mixin class _$NearbyZoneRefCopyWith<$Res> implements $NearbyZoneRefCopyWith<$Res> {
  factory _$NearbyZoneRefCopyWith(_NearbyZoneRef value, $Res Function(_NearbyZoneRef) _then) = __$NearbyZoneRefCopyWithImpl;
@override @useResult
$Res call({
 String id, double lat, double lng,@JsonKey(name: 'radius_m') int radiusM
});




}
/// @nodoc
class __$NearbyZoneRefCopyWithImpl<$Res>
    implements _$NearbyZoneRefCopyWith<$Res> {
  __$NearbyZoneRefCopyWithImpl(this._self, this._then);

  final _NearbyZoneRef _self;
  final $Res Function(_NearbyZoneRef) _then;

/// Create a copy of NearbyZoneRef
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? lat = null,Object? lng = null,Object? radiusM = null,}) {
  return _then(_NearbyZoneRef(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,lat: null == lat ? _self.lat : lat // ignore: cast_nullable_to_non_nullable
as double,lng: null == lng ? _self.lng : lng // ignore: cast_nullable_to_non_nullable
as double,radiusM: null == radiusM ? _self.radiusM : radiusM // ignore: cast_nullable_to_non_nullable
as int,
  ));
}


}


/// @nodoc
mixin _$NearbyEntryResult {

 String get id; bool get notified;
/// Create a copy of NearbyEntryResult
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$NearbyEntryResultCopyWith<NearbyEntryResult> get copyWith => _$NearbyEntryResultCopyWithImpl<NearbyEntryResult>(this as NearbyEntryResult, _$identity);

  /// Serializes this NearbyEntryResult to a JSON map.
  Map<String, dynamic> toJson();


@override
bool operator ==(Object other) {
  final _this = this as NearbyEntryResult;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is NearbyEntryResult&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.notified, _this.notified) || other.notified == _this.notified));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
  final _this = this as NearbyEntryResult;
  return Object.hash(runtimeType,_this.id,_this.notified);
}

@override
String toString() {
  final _this = this as NearbyEntryResult;
  return 'NearbyEntryResult(id: ${_this.id}, notified: ${_this.notified})';
}


}

/// @nodoc
abstract mixin class $NearbyEntryResultCopyWith<$Res>  {
  factory $NearbyEntryResultCopyWith(NearbyEntryResult value, $Res Function(NearbyEntryResult) _then) = _$NearbyEntryResultCopyWithImpl;
@useResult
$Res call({
 String id, bool notified
});




}
/// @nodoc
class _$NearbyEntryResultCopyWithImpl<$Res>
    implements $NearbyEntryResultCopyWith<$Res> {
  _$NearbyEntryResultCopyWithImpl(this._self, this._then);

  final NearbyEntryResult _self;
  final $Res Function(NearbyEntryResult) _then;

/// Create a copy of NearbyEntryResult
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? notified = null,}) {
  return _then(NearbyEntryResult(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,notified: null == notified ? _self.notified : notified // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

}


/// Adds pattern-matching-related methods to [NearbyEntryResult].
extension NearbyEntryResultPatterns on NearbyEntryResult {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _NearbyEntryResult value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _NearbyEntryResult() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _NearbyEntryResult value)  $default,){
final _that = this;
switch (_that) {
case _NearbyEntryResult():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _NearbyEntryResult value)?  $default,){
final _that = this;
switch (_that) {
case _NearbyEntryResult() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  bool notified)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _NearbyEntryResult() when $default != null:
return $default(_that.id,_that.notified);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  bool notified)  $default,) {final _that = this;
switch (_that) {
case _NearbyEntryResult():
return $default(_that.id,_that.notified);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  bool notified)?  $default,) {final _that = this;
switch (_that) {
case _NearbyEntryResult() when $default != null:
return $default(_that.id,_that.notified);case _:
  return null;

}
}

}

/// @nodoc
@JsonSerializable()

class _NearbyEntryResult implements NearbyEntryResult {
  const _NearbyEntryResult({required this.id, this.notified = false});
  factory _NearbyEntryResult.fromJson(Map<String, dynamic> json) => _$NearbyEntryResultFromJson(json);

@override final  String id;
@override@JsonKey() final  bool notified;

/// Create a copy of NearbyEntryResult
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$NearbyEntryResultCopyWith<_NearbyEntryResult> get copyWith => __$NearbyEntryResultCopyWithImpl<_NearbyEntryResult>(this, _$identity);

@override
Map<String, dynamic> toJson() {
  return _$NearbyEntryResultToJson(this, );
}

@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _NearbyEntryResult&&(identical(other.id, id) || other.id == id)&&(identical(other.notified, notified) || other.notified == notified));
}

@JsonKey(includeFromJson: false, includeToJson: false)
@override
int get hashCode {
    return Object.hash(runtimeType,id,notified);
}

@override
String toString() {
    return 'NearbyEntryResult(id: $id, notified: $notified)';
}


}

/// @nodoc
abstract mixin class _$NearbyEntryResultCopyWith<$Res> implements $NearbyEntryResultCopyWith<$Res> {
  factory _$NearbyEntryResultCopyWith(_NearbyEntryResult value, $Res Function(_NearbyEntryResult) _then) = __$NearbyEntryResultCopyWithImpl;
@override @useResult
$Res call({
 String id, bool notified
});




}
/// @nodoc
class __$NearbyEntryResultCopyWithImpl<$Res>
    implements _$NearbyEntryResultCopyWith<$Res> {
  __$NearbyEntryResultCopyWithImpl(this._self, this._then);

  final _NearbyEntryResult _self;
  final $Res Function(_NearbyEntryResult) _then;

/// Create a copy of NearbyEntryResult
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? notified = null,}) {
  return _then(_NearbyEntryResult(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,notified: null == notified ? _self.notified : notified // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}


}

// dart format on
