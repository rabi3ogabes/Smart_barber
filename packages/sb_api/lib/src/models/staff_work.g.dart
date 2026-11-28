// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'staff_work.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

_StaffBooking _$StaffBookingFromJson(
  Map<String, dynamic> json,
) => _StaffBooking(
  id: json['id'] as String,
  status: json['status'] as String,
  startsAt: const UtcDateTimeConverter().fromJson(json['starts_at'] as String),
  endsAt: const UtcDateTimeConverter().fromJson(json['ends_at'] as String),
  total: Money.fromJson(json['total'] as Map<String, dynamic>),
  branch: json['branch'] as String?,
  barber: json['barber'] == null
      ? null
      : BookingBarber.fromJson(json['barber'] as Map<String, dynamic>),
  customer: json['customer'] == null
      ? null
      : StaffBookingCustomer.fromJson(json['customer'] as Map<String, dynamic>),
  items:
      (json['items'] as List<dynamic>?)
          ?.map((e) => BookingItem.fromJson(e as Map<String, dynamic>))
          .toList() ??
      const [],
  actions:
      (json['actions'] as List<dynamic>?)?.map((e) => e as String).toList() ??
      const [],
  customerNotes: json['customer_notes'] as String?,
  internalNotes: json['internal_notes'] as String?,
);

Map<String, dynamic> _$StaffBookingToJson(_StaffBooking instance) =>
    <String, dynamic>{
      'id': instance.id,
      'status': instance.status,
      'starts_at': const UtcDateTimeConverter().toJson(instance.startsAt),
      'ends_at': const UtcDateTimeConverter().toJson(instance.endsAt),
      'total': instance.total.toJson(),
      'branch': instance.branch,
      'barber': instance.barber?.toJson(),
      'customer': instance.customer?.toJson(),
      'items': instance.items.map((e) => e.toJson()).toList(),
      'actions': instance.actions,
      'customer_notes': instance.customerNotes,
      'internal_notes': instance.internalNotes,
    };

_StaffBookingCustomer _$StaffBookingCustomerFromJson(
  Map<String, dynamic> json,
) => _StaffBookingCustomer(
  id: json['id'] as String,
  name: json['name'] as String,
  phone: json['phone'] as String,
  visits: (json['visits'] as num?)?.toInt() ?? 0,
  noShows: (json['no_shows'] as num?)?.toInt() ?? 0,
);

Map<String, dynamic> _$StaffBookingCustomerToJson(
  _StaffBookingCustomer instance,
) => <String, dynamic>{
  'id': instance.id,
  'name': instance.name,
  'phone': instance.phone,
  'visits': instance.visits,
  'no_shows': instance.noShows,
};

_StaffRevenue _$StaffRevenueFromJson(Map<String, dynamic> json) =>
    _StaffRevenue(
      date: json['date'] as String,
      sales: Money.fromJson(json['sales'] as Map<String, dynamic>),
      tips: Money.fromJson(json['tips'] as Map<String, dynamic>),
      services: (json['services'] as num?)?.toInt() ?? 0,
    );

Map<String, dynamic> _$StaffRevenueToJson(_StaffRevenue instance) =>
    <String, dynamic>{
      'date': instance.date,
      'sales': instance.sales.toJson(),
      'tips': instance.tips.toJson(),
      'services': instance.services,
    };

_CustomerHit _$CustomerHitFromJson(Map<String, dynamic> json) => _CustomerHit(
  id: json['id'] as String,
  name: json['name'] as String,
  phone: json['phone'] as String,
  visits: (json['visits'] as num?)?.toInt() ?? 0,
  noShows: (json['no_shows'] as num?)?.toInt() ?? 0,
);

Map<String, dynamic> _$CustomerHitToJson(_CustomerHit instance) =>
    <String, dynamic>{
      'id': instance.id,
      'name': instance.name,
      'phone': instance.phone,
      'visits': instance.visits,
      'no_shows': instance.noShows,
    };

_CustomerCard _$CustomerCardFromJson(Map<String, dynamic> json) =>
    _CustomerCard(
      id: json['id'] as String,
      name: json['name'] as String,
      phone: json['phone'] as String,
      visits: (json['visits'] as num?)?.toInt() ?? 0,
      noShows: (json['no_shows'] as num?)?.toInt() ?? 0,
      lastVisit: json['last_visit'] == null
          ? null
          : CardLastVisit.fromJson(json['last_visit'] as Map<String, dynamic>),
      lastStyle: json['last_style'] == null
          ? null
          : HairRecord.fromJson(json['last_style'] as Map<String, dynamic>),
      favouriteStyles:
          (json['favourite_styles'] as List<dynamic>?)
              ?.map((e) => HairStyle.fromJson(e as Map<String, dynamic>))
              .toList() ??
          const [],
      preferredBarber: const LocalizedOrNullConverter().fromJson(
        json['preferred_barber'],
      ),
      notes: json['notes'] as String?,
      tags:
          (json['tags'] as List<dynamic>?)?.map((e) => e as String).toList() ??
          const [],
      balanceOwed: json['balance_owed'] == null
          ? null
          : Money.fromJson(json['balance_owed'] as Map<String, dynamic>),
      photoConsent: json['photo_consent'] as bool? ?? false,
    );

Map<String, dynamic> _$CustomerCardToJson(
  _CustomerCard instance,
) => <String, dynamic>{
  'id': instance.id,
  'name': instance.name,
  'phone': instance.phone,
  'visits': instance.visits,
  'no_shows': instance.noShows,
  'last_visit': instance.lastVisit?.toJson(),
  'last_style': instance.lastStyle?.toJson(),
  'favourite_styles': instance.favouriteStyles.map((e) => e.toJson()).toList(),
  'preferred_barber': const LocalizedOrNullConverter().toJson(
    instance.preferredBarber,
  ),
  'notes': instance.notes,
  'tags': instance.tags,
  'balance_owed': instance.balanceOwed?.toJson(),
  'photo_consent': instance.photoConsent,
};

_CardLastVisit _$CardLastVisitFromJson(Map<String, dynamic> json) =>
    _CardLastVisit(
      at: const UtcDateTimeConverter().fromJson(json['at'] as String),
      total: Money.fromJson(json['total'] as Map<String, dynamic>),
      barber: const LocalizedOrNullConverter().fromJson(json['barber']),
      services: json['services'] == null
          ? const []
          : const LocalizedListConverter().fromJson(json['services']),
    );

Map<String, dynamic> _$CardLastVisitToJson(_CardLastVisit instance) =>
    <String, dynamic>{
      'at': const UtcDateTimeConverter().toJson(instance.at),
      'total': instance.total.toJson(),
      'barber': const LocalizedOrNullConverter().toJson(instance.barber),
      'services': const LocalizedListConverter().toJson(instance.services),
    };

_SaleOrder _$SaleOrderFromJson(Map<String, dynamic> json) => _SaleOrder(
  id: json['id'] as String,
  status: json['status'] as String,
  totals: SaleTotals.fromJson(json['totals'] as Map<String, dynamic>),
  items:
      (json['items'] as List<dynamic>?)
          ?.map((e) => SaleLine.fromJson(e as Map<String, dynamic>))
          .toList() ??
      const [],
  handoff: json['handoff'] == null
      ? null
      : SaleHandoff.fromJson(json['handoff'] as Map<String, dynamic>),
);

Map<String, dynamic> _$SaleOrderToJson(_SaleOrder instance) =>
    <String, dynamic>{
      'id': instance.id,
      'status': instance.status,
      'totals': instance.totals.toJson(),
      'items': instance.items.map((e) => e.toJson()).toList(),
      'handoff': instance.handoff?.toJson(),
    };

_SaleLine _$SaleLineFromJson(Map<String, dynamic> json) => _SaleLine(
  id: (json['id'] as num).toInt(),
  type: json['type'] as String,
  name: const LocalizedConverter().fromJson(json['name']),
  total: Money.fromJson(json['total'] as Map<String, dynamic>),
  quantity: (json['quantity'] as num?)?.toInt() ?? 1,
);

Map<String, dynamic> _$SaleLineToJson(_SaleLine instance) => <String, dynamic>{
  'id': instance.id,
  'type': instance.type,
  'name': const LocalizedConverter().toJson(instance.name),
  'total': instance.total.toJson(),
  'quantity': instance.quantity,
};

_SaleTotals _$SaleTotalsFromJson(Map<String, dynamic> json) => _SaleTotals(
  subtotal: Money.fromJson(json['subtotal'] as Map<String, dynamic>),
  discount: Money.fromJson(json['discount'] as Map<String, dynamic>),
  total: Money.fromJson(json['total'] as Map<String, dynamic>),
  due: Money.fromJson(json['due'] as Map<String, dynamic>),
);

Map<String, dynamic> _$SaleTotalsToJson(_SaleTotals instance) =>
    <String, dynamic>{
      'subtotal': instance.subtotal.toJson(),
      'discount': instance.discount.toJson(),
      'total': instance.total.toJson(),
      'due': instance.due.toJson(),
    };

_SaleHandoff _$SaleHandoffFromJson(Map<String, dynamic> json) =>
    _SaleHandoff(canCheckout: json['can_checkout'] as bool? ?? false);

Map<String, dynamic> _$SaleHandoffToJson(_SaleHandoff instance) =>
    <String, dynamic>{'can_checkout': instance.canCheckout};

_BranchSchedule _$BranchScheduleFromJson(Map<String, dynamic> json) =>
    _BranchSchedule(
      branch: json['branch'] as String,
      intervals:
          (json['intervals'] as List<dynamic>?)
              ?.map((e) => WorkInterval.fromJson(e as Map<String, dynamic>))
              .toList() ??
          const [],
    );

Map<String, dynamic> _$BranchScheduleToJson(_BranchSchedule instance) =>
    <String, dynamic>{
      'branch': instance.branch,
      'intervals': instance.intervals.map((e) => e.toJson()).toList(),
    };

_WorkInterval _$WorkIntervalFromJson(Map<String, dynamic> json) =>
    _WorkInterval(
      start: const UtcDateTimeConverter().fromJson(json['start'] as String),
      end: const UtcDateTimeConverter().fromJson(json['end'] as String),
    );

Map<String, dynamic> _$WorkIntervalToJson(_WorkInterval instance) =>
    <String, dynamic>{
      'start': const UtcDateTimeConverter().toJson(instance.start),
      'end': const UtcDateTimeConverter().toJson(instance.end),
    };

_TimeOffRequest _$TimeOffRequestFromJson(Map<String, dynamic> json) =>
    _TimeOffRequest(
      id: json['id'] as String,
      startsAt: const UtcDateTimeConverter().fromJson(
        json['starts_at'] as String,
      ),
      endsAt: const UtcDateTimeConverter().fromJson(json['ends_at'] as String),
      type: json['type'] as String,
      status: json['status'] as String,
      reason: json['reason'] as String?,
    );

Map<String, dynamic> _$TimeOffRequestToJson(_TimeOffRequest instance) =>
    <String, dynamic>{
      'id': instance.id,
      'starts_at': const UtcDateTimeConverter().toJson(instance.startsAt),
      'ends_at': const UtcDateTimeConverter().toJson(instance.endsAt),
      'type': instance.type,
      'status': instance.status,
      'reason': instance.reason,
    };
