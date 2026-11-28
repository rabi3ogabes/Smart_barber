// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'notifications.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

_AppNotification _$AppNotificationFromJson(Map<String, dynamic> json) =>
    _AppNotification(
      id: json['id'] as String,
      event: json['event'] as String,
      title: json['title'] as String,
      body: json['body'] as String,
      link: json['link'] as String?,
      read: json['read'] as bool? ?? false,
      createdAt: const UtcDateTimeOrNullConverter().fromJson(
        json['created_at'] as String?,
      ),
    );

Map<String, dynamic> _$AppNotificationToJson(
  _AppNotification instance,
) => <String, dynamic>{
  'id': instance.id,
  'event': instance.event,
  'title': instance.title,
  'body': instance.body,
  'link': instance.link,
  'read': instance.read,
  'created_at': const UtcDateTimeOrNullConverter().toJson(instance.createdAt),
};

_CommunicationConsents _$CommunicationConsentsFromJson(
  Map<String, dynamic> json,
) => _CommunicationConsents(
  whatsappAvailable: json['whatsapp_available'] as bool? ?? false,
  whatsappUpdates: json['whatsapp_updates'] as bool? ?? false,
  whatsappOffers: json['whatsapp_offers'] as bool? ?? false,
  smsOffers: json['sms_offers'] as bool? ?? false,
);

Map<String, dynamic> _$CommunicationConsentsToJson(
  _CommunicationConsents instance,
) => <String, dynamic>{
  'whatsapp_available': instance.whatsappAvailable,
  'whatsapp_updates': instance.whatsappUpdates,
  'whatsapp_offers': instance.whatsappOffers,
  'sms_offers': instance.smsOffers,
};
