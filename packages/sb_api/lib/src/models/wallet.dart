import 'package:freezed_annotation/freezed_annotation.dart';
import 'package:sb_api/src/models/loyalty.dart';

part 'wallet.freezed.dart';
part 'wallet.g.dart';

/// The customer's digital stamp card at a salon (GET/POST /customer/wallet, ADR-021). It is a view
/// of the loyalty punch-card ledger: stamps, visits and rewards are the server's figures.
@freezed
abstract class CustomerWallet with _$CustomerWallet {
  const factory({@Default(false) bool available, WalletCardView? card, WalletLinks? links}) = _CustomerWallet;

  factory fromJson(Map<String, Object?> json) => _$CustomerWalletFromJson(json);
}

/// Where the card can be opened: the web card always, Apple / Google only when the platform has
/// set them up (null otherwise).
@freezed
abstract class WalletLinks with _$WalletLinks {
  const factory({required String web, String? apple, String? google}) = _WalletLinks;

  factory fromJson(Map<String, Object?> json) => _$WalletLinksFromJson(json);
}

/// One card as the server draws it (PassView::toArray). Also what the staff scan returns.
@freezed
abstract class WalletCardView with _$WalletCardView {
  const factory({
    required String id,
    required String salon,
    required WalletProgramRef program,
    required WalletCustomerRef customer,
    required WalletDesign design,
    required String code,
    required String url,
    @Default(0) int stamps,
    @JsonKey(name: 'required') @Default(0) int requiredCount,
    @Default(0) int left,
    @Default(0) int visits,
    @Default([]) List<LoyaltyReward> rewards,
    @Default(false) bool rewardReady,
    @Default('') String rewardLabel,
    String? terms,
    @Default(true) bool active,
    @Default(false) bool appleAdded,
    @Default(false) bool googleAdded,
  }) = _WalletCardView;

  factory fromJson(Map<String, Object?> json) => _$WalletCardViewFromJson(json);
}

@freezed
abstract class WalletProgramRef with _$WalletProgramRef {
  const factory({required String id, required String name}) = _WalletProgramRef;

  factory fromJson(Map<String, Object?> json) => _$WalletProgramRefFromJson(json);
}

@freezed
abstract class WalletCustomerRef with _$WalletCustomerRef {
  const factory({required String id, required String name}) = _WalletCustomerRef;

  factory fromJson(Map<String, Object?> json) => _$WalletCustomerRefFromJson(json);
}

/// The salon's card design (CardDesign::normalize). Colours are `#RRGGBB` strings chosen by the
/// salon; the apps draw the card with them, never with their own colours.
@freezed
abstract class WalletDesign with _$WalletDesign {
  const factory({
    @Default('rows_5') String layout,
    @Default('scissors') String icon,
    @Default('circle') String frame,
    @Default('outline') String emptyStyle,
    @Default('#0E0E10') String background,
    @Default('#F4EFE6') String text,
    @Default('#C9A45C') String accent,
    @Default('#C9A45C') String stamp,
    @Default('#F4EFE6') String empty,
    String? wordmark,
    @Default(<String, String>{}) Map<String, String> labelStamps,
    @Default(<String, String>{}) Map<String, String> labelName,
    @Default(true) bool showVisits,
    @Default(true) bool showReward,
  }) = _WalletDesign;

  factory fromJson(Map<String, Object?> json) => _$WalletDesignFromJson(json);
}

/// Nearby alerts for the customer (GET /customer/nearby). Zones are handed over only after the
/// customer opted in; the reason an alert was or was not sent never leaves the server.
@freezed
abstract class NearbyStatus with _$NearbyStatus {
  const factory({@Default(false) bool available, @Default(false) bool consent, @Default([]) List<NearbyZoneRef> zones}) = _NearbyStatus;

  factory fromJson(Map<String, Object?> json) => _$NearbyStatusFromJson(json);
}

@freezed
abstract class NearbyZoneRef with _$NearbyZoneRef {
  const factory({required String id, required double lat, required double lng, @JsonKey(name: 'radius_m') required int radiusM}) = _NearbyZoneRef;

  factory fromJson(Map<String, Object?> json) => _$NearbyZoneRefFromJson(json);
}

@freezed
abstract class NearbyEntryResult with _$NearbyEntryResult {
  const factory({required String id, @Default(false) bool notified}) = _NearbyEntryResult;

  factory fromJson(Map<String, Object?> json) => _$NearbyEntryResultFromJson(json);
}
