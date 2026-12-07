// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'wallet.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

_CustomerWallet _$CustomerWalletFromJson(Map<String, dynamic> json) =>
    _CustomerWallet(
      available: json['available'] as bool? ?? false,
      card: json['card'] == null
          ? null
          : WalletCardView.fromJson(json['card'] as Map<String, dynamic>),
      links: json['links'] == null
          ? null
          : WalletLinks.fromJson(json['links'] as Map<String, dynamic>),
    );

Map<String, dynamic> _$CustomerWalletToJson(_CustomerWallet instance) =>
    <String, dynamic>{
      'available': instance.available,
      'card': instance.card?.toJson(),
      'links': instance.links?.toJson(),
    };

_WalletLinks _$WalletLinksFromJson(Map<String, dynamic> json) => _WalletLinks(
  web: json['web'] as String,
  apple: json['apple'] as String?,
  google: json['google'] as String?,
);

Map<String, dynamic> _$WalletLinksToJson(_WalletLinks instance) =>
    <String, dynamic>{
      'web': instance.web,
      'apple': instance.apple,
      'google': instance.google,
    };

_WalletCardView _$WalletCardViewFromJson(Map<String, dynamic> json) =>
    _WalletCardView(
      id: json['id'] as String,
      salon: json['salon'] as String,
      program: WalletProgramRef.fromJson(
        json['program'] as Map<String, dynamic>,
      ),
      customer: WalletCustomerRef.fromJson(
        json['customer'] as Map<String, dynamic>,
      ),
      design: WalletDesign.fromJson(json['design'] as Map<String, dynamic>),
      code: json['code'] as String,
      url: json['url'] as String,
      stamps: (json['stamps'] as num?)?.toInt() ?? 0,
      requiredCount: (json['required'] as num?)?.toInt() ?? 0,
      left: (json['left'] as num?)?.toInt() ?? 0,
      visits: (json['visits'] as num?)?.toInt() ?? 0,
      rewards:
          (json['rewards'] as List<dynamic>?)
              ?.map((e) => LoyaltyReward.fromJson(e as Map<String, dynamic>))
              .toList() ??
          const [],
      rewardReady: json['reward_ready'] as bool? ?? false,
      rewardLabel: json['reward_label'] as String? ?? '',
      terms: json['terms'] as String?,
      active: json['active'] as bool? ?? true,
      appleAdded: json['apple_added'] as bool? ?? false,
      googleAdded: json['google_added'] as bool? ?? false,
    );

Map<String, dynamic> _$WalletCardViewToJson(_WalletCardView instance) =>
    <String, dynamic>{
      'id': instance.id,
      'salon': instance.salon,
      'program': instance.program.toJson(),
      'customer': instance.customer.toJson(),
      'design': instance.design.toJson(),
      'code': instance.code,
      'url': instance.url,
      'stamps': instance.stamps,
      'required': instance.requiredCount,
      'left': instance.left,
      'visits': instance.visits,
      'rewards': instance.rewards.map((e) => e.toJson()).toList(),
      'reward_ready': instance.rewardReady,
      'reward_label': instance.rewardLabel,
      'terms': instance.terms,
      'active': instance.active,
      'apple_added': instance.appleAdded,
      'google_added': instance.googleAdded,
    };

_WalletProgramRef _$WalletProgramRefFromJson(Map<String, dynamic> json) =>
    _WalletProgramRef(id: json['id'] as String, name: json['name'] as String);

Map<String, dynamic> _$WalletProgramRefToJson(_WalletProgramRef instance) =>
    <String, dynamic>{'id': instance.id, 'name': instance.name};

_WalletCustomerRef _$WalletCustomerRefFromJson(Map<String, dynamic> json) =>
    _WalletCustomerRef(id: json['id'] as String, name: json['name'] as String);

Map<String, dynamic> _$WalletCustomerRefToJson(_WalletCustomerRef instance) =>
    <String, dynamic>{'id': instance.id, 'name': instance.name};

_WalletDesign _$WalletDesignFromJson(Map<String, dynamic> json) =>
    _WalletDesign(
      layout: json['layout'] as String? ?? 'rows_5',
      icon: json['icon'] as String? ?? 'scissors',
      frame: json['frame'] as String? ?? 'circle',
      emptyStyle: json['empty_style'] as String? ?? 'outline',
      background: json['background'] as String? ?? '#0E0E10',
      text: json['text'] as String? ?? '#F4EFE6',
      accent: json['accent'] as String? ?? '#C9A45C',
      stamp: json['stamp'] as String? ?? '#C9A45C',
      empty: json['empty'] as String? ?? '#F4EFE6',
      wordmark: json['wordmark'] as String?,
      labelStamps:
          (json['label_stamps'] as Map<String, dynamic>?)?.map(
            (k, e) => MapEntry(k, e as String),
          ) ??
          const <String, String>{},
      labelName:
          (json['label_name'] as Map<String, dynamic>?)?.map(
            (k, e) => MapEntry(k, e as String),
          ) ??
          const <String, String>{},
      showVisits: json['show_visits'] as bool? ?? true,
      showReward: json['show_reward'] as bool? ?? true,
    );

Map<String, dynamic> _$WalletDesignToJson(_WalletDesign instance) =>
    <String, dynamic>{
      'layout': instance.layout,
      'icon': instance.icon,
      'frame': instance.frame,
      'empty_style': instance.emptyStyle,
      'background': instance.background,
      'text': instance.text,
      'accent': instance.accent,
      'stamp': instance.stamp,
      'empty': instance.empty,
      'wordmark': instance.wordmark,
      'label_stamps': instance.labelStamps,
      'label_name': instance.labelName,
      'show_visits': instance.showVisits,
      'show_reward': instance.showReward,
    };

_NearbyStatus _$NearbyStatusFromJson(Map<String, dynamic> json) =>
    _NearbyStatus(
      available: json['available'] as bool? ?? false,
      consent: json['consent'] as bool? ?? false,
      zones:
          (json['zones'] as List<dynamic>?)
              ?.map((e) => NearbyZoneRef.fromJson(e as Map<String, dynamic>))
              .toList() ??
          const [],
    );

Map<String, dynamic> _$NearbyStatusToJson(_NearbyStatus instance) =>
    <String, dynamic>{
      'available': instance.available,
      'consent': instance.consent,
      'zones': instance.zones.map((e) => e.toJson()).toList(),
    };

_NearbyZoneRef _$NearbyZoneRefFromJson(Map<String, dynamic> json) =>
    _NearbyZoneRef(
      id: json['id'] as String,
      lat: (json['lat'] as num).toDouble(),
      lng: (json['lng'] as num).toDouble(),
      radiusM: (json['radius_m'] as num).toInt(),
    );

Map<String, dynamic> _$NearbyZoneRefToJson(_NearbyZoneRef instance) =>
    <String, dynamic>{
      'id': instance.id,
      'lat': instance.lat,
      'lng': instance.lng,
      'radius_m': instance.radiusM,
    };

_NearbyEntryResult _$NearbyEntryResultFromJson(Map<String, dynamic> json) =>
    _NearbyEntryResult(
      id: json['id'] as String,
      notified: json['notified'] as bool? ?? false,
    );

Map<String, dynamic> _$NearbyEntryResultToJson(_NearbyEntryResult instance) =>
    <String, dynamic>{'id': instance.id, 'notified': instance.notified};
