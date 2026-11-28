import 'package:freezed_annotation/freezed_annotation.dart';
import 'package:sb_api/src/models/converters.dart';
import 'package:sb_api/src/models/localized.dart';
import 'package:sb_api/src/models/money.dart';

part 'loyalty.freezed.dart';
part 'loyalty.g.dart';

/// The customer's loyalty at one salon (GET /customer/loyalty). Balances, progress and history are
/// the server's ledger figures; the app only displays them.
@freezed
abstract class LoyaltyCard with _$LoyaltyCard {
  const factory({@Default(false) bool enabled, @Default([]) List<LoyaltyProgramCard> programs}) = _LoyaltyCard;

  factory fromJson(Map<String, Object?> json) => _$LoyaltyCardFromJson(json);
}

@freezed
abstract class LoyaltyProgramCard with _$LoyaltyProgramCard {
  const factory({
    required String id,

    /// `punch_card` or `points`.
    required String type,
    @LocalizedConverter() required LocalizedText name,
    int? points,
    Money? pointsValue,
    @Default(false) bool canRedeem,
    int? punches,
    @JsonKey(name: 'required') int? requiredCount,
    @Default([]) List<LoyaltyReward> rewards,
    @Default(false) bool rewardReady,
    @Default([]) List<LoyaltyEntry> history,
  }) = _LoyaltyProgramCard;

  const LoyaltyProgramCard._();

  factory fromJson(Map<String, Object?> json) => _$LoyaltyProgramCardFromJson(json);

  bool get isPunchCard => type == 'punch_card';
}

@freezed
abstract class LoyaltyReward with _$LoyaltyReward {
  const factory({required String id, @UtcDateTimeOrNullConverter() DateTime? expiresAt}) = _LoyaltyReward;

  factory fromJson(Map<String, Object?> json) => _$LoyaltyRewardFromJson(json);
}

/// One ledger row: earn, redeem, expire, adjust or reverse (signed points / punches).
@freezed
abstract class LoyaltyEntry with _$LoyaltyEntry {
  const factory({
    required int id,
    required String type,
    @Default(0) int points,
    @Default(0) int punches,
    String? reason,
    @UtcDateTimeConverter() required DateTime at,
  }) = _LoyaltyEntry;

  factory fromJson(Map<String, Object?> json) => _$LoyaltyEntryFromJson(json);
}

/// The customer's memberships at one salon (GET /customer/memberships).
@freezed
abstract class MembershipList with _$MembershipList {
  const factory({@Default(false) bool enabled, @Default([]) List<MembershipCard> memberships}) = _MembershipList;

  factory fromJson(Map<String, Object?> json) => _$MembershipListFromJson(json);
}

@freezed
abstract class MembershipCard with _$MembershipCard {
  const factory({
    required String id,
    required MembershipPlanRef plan,

    /// active, paused, cancelled or expired.
    required String status,
    required String endsOn,
    required String renewAt,
    @Default(false) bool cancelling,
    String? pausedUntil,
    @Default(0) int usesToday,
    @Default(1) int maxUsesPerDay,
    @Default([]) List<MembershipServiceUse> services,
  }) = _MembershipCard;

  factory fromJson(Map<String, Object?> json) => _$MembershipCardFromJson(json);
}

@freezed
abstract class MembershipPlanRef with _$MembershipPlanRef {
  const factory({required String id, @LocalizedConverter() required LocalizedText name, required String period}) = _MembershipPlanRef;

  factory fromJson(Map<String, Object?> json) => _$MembershipPlanRefFromJson(json);
}

@freezed
abstract class MembershipServiceUse with _$MembershipServiceUse {
  const factory({@LocalizedConverter() required LocalizedText name, @Default(false) bool unlimited, @Default(0) int allowance, @Default(0) int used}) =
      _MembershipServiceUse;

  factory fromJson(Map<String, Object?> json) => _$MembershipServiceUseFromJson(json);
}
