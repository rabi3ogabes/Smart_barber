// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'loyalty.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

_LoyaltyCard _$LoyaltyCardFromJson(Map<String, dynamic> json) => _LoyaltyCard(
  enabled: json['enabled'] as bool? ?? false,
  programs:
      (json['programs'] as List<dynamic>?)
          ?.map((e) => LoyaltyProgramCard.fromJson(e as Map<String, dynamic>))
          .toList() ??
      const [],
);

Map<String, dynamic> _$LoyaltyCardToJson(_LoyaltyCard instance) =>
    <String, dynamic>{
      'enabled': instance.enabled,
      'programs': instance.programs.map((e) => e.toJson()).toList(),
    };

_LoyaltyProgramCard _$LoyaltyProgramCardFromJson(Map<String, dynamic> json) =>
    _LoyaltyProgramCard(
      id: json['id'] as String,
      type: json['type'] as String,
      name: const LocalizedConverter().fromJson(json['name']),
      points: (json['points'] as num?)?.toInt(),
      pointsValue: json['points_value'] == null
          ? null
          : Money.fromJson(json['points_value'] as Map<String, dynamic>),
      canRedeem: json['can_redeem'] as bool? ?? false,
      punches: (json['punches'] as num?)?.toInt(),
      requiredCount: (json['required'] as num?)?.toInt(),
      rewards:
          (json['rewards'] as List<dynamic>?)
              ?.map((e) => LoyaltyReward.fromJson(e as Map<String, dynamic>))
              .toList() ??
          const [],
      rewardReady: json['reward_ready'] as bool? ?? false,
      history:
          (json['history'] as List<dynamic>?)
              ?.map((e) => LoyaltyEntry.fromJson(e as Map<String, dynamic>))
              .toList() ??
          const [],
    );

Map<String, dynamic> _$LoyaltyProgramCardToJson(_LoyaltyProgramCard instance) =>
    <String, dynamic>{
      'id': instance.id,
      'type': instance.type,
      'name': const LocalizedConverter().toJson(instance.name),
      'points': instance.points,
      'points_value': instance.pointsValue?.toJson(),
      'can_redeem': instance.canRedeem,
      'punches': instance.punches,
      'required': instance.requiredCount,
      'rewards': instance.rewards.map((e) => e.toJson()).toList(),
      'reward_ready': instance.rewardReady,
      'history': instance.history.map((e) => e.toJson()).toList(),
    };

_LoyaltyReward _$LoyaltyRewardFromJson(Map<String, dynamic> json) =>
    _LoyaltyReward(
      id: json['id'] as String,
      expiresAt: const UtcDateTimeOrNullConverter().fromJson(
        json['expires_at'] as String?,
      ),
    );

Map<String, dynamic> _$LoyaltyRewardToJson(
  _LoyaltyReward instance,
) => <String, dynamic>{
  'id': instance.id,
  'expires_at': const UtcDateTimeOrNullConverter().toJson(instance.expiresAt),
};

_LoyaltyEntry _$LoyaltyEntryFromJson(Map<String, dynamic> json) =>
    _LoyaltyEntry(
      id: (json['id'] as num).toInt(),
      type: json['type'] as String,
      points: (json['points'] as num?)?.toInt() ?? 0,
      punches: (json['punches'] as num?)?.toInt() ?? 0,
      reason: json['reason'] as String?,
      at: const UtcDateTimeConverter().fromJson(json['at'] as String),
    );

Map<String, dynamic> _$LoyaltyEntryToJson(_LoyaltyEntry instance) =>
    <String, dynamic>{
      'id': instance.id,
      'type': instance.type,
      'points': instance.points,
      'punches': instance.punches,
      'reason': instance.reason,
      'at': const UtcDateTimeConverter().toJson(instance.at),
    };

_MembershipList _$MembershipListFromJson(Map<String, dynamic> json) =>
    _MembershipList(
      enabled: json['enabled'] as bool? ?? false,
      memberships:
          (json['memberships'] as List<dynamic>?)
              ?.map((e) => MembershipCard.fromJson(e as Map<String, dynamic>))
              .toList() ??
          const [],
    );

Map<String, dynamic> _$MembershipListToJson(_MembershipList instance) =>
    <String, dynamic>{
      'enabled': instance.enabled,
      'memberships': instance.memberships.map((e) => e.toJson()).toList(),
    };

_MembershipCard _$MembershipCardFromJson(Map<String, dynamic> json) =>
    _MembershipCard(
      id: json['id'] as String,
      plan: MembershipPlanRef.fromJson(json['plan'] as Map<String, dynamic>),
      status: json['status'] as String,
      endsOn: json['ends_on'] as String,
      renewAt: json['renew_at'] as String,
      cancelling: json['cancelling'] as bool? ?? false,
      pausedUntil: json['paused_until'] as String?,
      usesToday: (json['uses_today'] as num?)?.toInt() ?? 0,
      maxUsesPerDay: (json['max_uses_per_day'] as num?)?.toInt() ?? 1,
      services:
          (json['services'] as List<dynamic>?)
              ?.map(
                (e) => MembershipServiceUse.fromJson(e as Map<String, dynamic>),
              )
              .toList() ??
          const [],
    );

Map<String, dynamic> _$MembershipCardToJson(_MembershipCard instance) =>
    <String, dynamic>{
      'id': instance.id,
      'plan': instance.plan.toJson(),
      'status': instance.status,
      'ends_on': instance.endsOn,
      'renew_at': instance.renewAt,
      'cancelling': instance.cancelling,
      'paused_until': instance.pausedUntil,
      'uses_today': instance.usesToday,
      'max_uses_per_day': instance.maxUsesPerDay,
      'services': instance.services.map((e) => e.toJson()).toList(),
    };

_MembershipPlanRef _$MembershipPlanRefFromJson(Map<String, dynamic> json) =>
    _MembershipPlanRef(
      id: json['id'] as String,
      name: const LocalizedConverter().fromJson(json['name']),
      period: json['period'] as String,
    );

Map<String, dynamic> _$MembershipPlanRefToJson(_MembershipPlanRef instance) =>
    <String, dynamic>{
      'id': instance.id,
      'name': const LocalizedConverter().toJson(instance.name),
      'period': instance.period,
    };

_MembershipServiceUse _$MembershipServiceUseFromJson(
  Map<String, dynamic> json,
) => _MembershipServiceUse(
  name: const LocalizedConverter().fromJson(json['name']),
  unlimited: json['unlimited'] as bool? ?? false,
  allowance: (json['allowance'] as num?)?.toInt() ?? 0,
  used: (json['used'] as num?)?.toInt() ?? 0,
);

Map<String, dynamic> _$MembershipServiceUseToJson(
  _MembershipServiceUse instance,
) => <String, dynamic>{
  'name': const LocalizedConverter().toJson(instance.name),
  'unlimited': instance.unlimited,
  'allowance': instance.allowance,
  'used': instance.used,
};
