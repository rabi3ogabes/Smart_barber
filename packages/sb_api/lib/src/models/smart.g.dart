// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'smart.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

_RebookingInsight _$RebookingInsightFromJson(Map<String, dynamic> json) =>
    _RebookingInsight(
      typicalIntervalDays: (json['typical_interval_days'] as num).toInt(),
      lastVisitOn: json['last_visit_on'] as String,
      predictedNextVisitOn: json['predicted_next_visit_on'] as String,
      visitsCounted: (json['visits_counted'] as num?)?.toInt() ?? 0,
      snoozedUntil: json['snoozed_until'] as String?,
      hasUpcomingBooking: json['has_upcoming_booking'] as bool? ?? false,
      due: json['due'] as bool? ?? false,
    );

Map<String, dynamic> _$RebookingInsightToJson(_RebookingInsight instance) =>
    <String, dynamic>{
      'typical_interval_days': instance.typicalIntervalDays,
      'last_visit_on': instance.lastVisitOn,
      'predicted_next_visit_on': instance.predictedNextVisitOn,
      'visits_counted': instance.visitsCounted,
      'snoozed_until': instance.snoozedUntil,
      'has_upcoming_booking': instance.hasUpcomingBooking,
      'due': instance.due,
    };

_BarberMatch _$BarberMatchFromJson(Map<String, dynamic> json) => _BarberMatch(
  barber: BookingBarber.fromJson(json['barber'] as Map<String, dynamic>),
  score: (json['score'] as num).toInt(),
  reasons:
      (json['reasons'] as Map<String, dynamic>?)?.map(
        (k, e) =>
            MapEntry(k, (e as List<dynamic>).map((e) => e as String).toList()),
      ) ??
      const {},
  nextFree: const UtcDateTimeOrNullConverter().fromJson(
    json['next_free'] as String?,
  ),
);

Map<String, dynamic> _$BarberMatchToJson(_BarberMatch instance) =>
    <String, dynamic>{
      'barber': instance.barber.toJson(),
      'score': instance.score,
      'reasons': instance.reasons,
      'next_free': const UtcDateTimeOrNullConverter().toJson(instance.nextFree),
    };

_QueueService _$QueueServiceFromJson(Map<String, dynamic> json) =>
    _QueueService(
      id: json['id'] as String,
      name: const LocalizedConverter().fromJson(json['name']),
    );

Map<String, dynamic> _$QueueServiceToJson(_QueueService instance) =>
    <String, dynamic>{
      'id': instance.id,
      'name': const LocalizedConverter().toJson(instance.name),
    };

_QueueEntry _$QueueEntryFromJson(Map<String, dynamic> json) => _QueueEntry(
  id: json['id'] as String,
  status: json['status'] as String,
  priority: json['priority'] as String? ?? 'normal',
  position: (json['position'] as num?)?.toInt(),
  ahead: (json['ahead'] as num?)?.toInt() ?? 0,
  estimatedStartAt: const UtcDateTimeOrNullConverter().fromJson(
    json['estimated_start_at'] as String?,
  ),
  estimatedWaitMinutes: (json['estimated_wait_minutes'] as num?)?.toInt(),
  durationMinutes: (json['duration_minutes'] as num?)?.toInt() ?? 0,
  services:
      (json['services'] as List<dynamic>?)
          ?.map((e) => QueueService.fromJson(e as Map<String, dynamic>))
          .toList() ??
      const [],
  preferredBarber: json['preferred_barber'] == null
      ? null
      : BookingBarber.fromJson(
          json['preferred_barber'] as Map<String, dynamic>,
        ),
  assignedBarber: json['assigned_barber'] == null
      ? null
      : BookingBarber.fromJson(json['assigned_barber'] as Map<String, dynamic>),
  likelyBarber: json['likely_barber'] == null
      ? null
      : BookingBarber.fromJson(json['likely_barber'] as Map<String, dynamic>),
  customer: json['customer'] == null
      ? null
      : QueueCustomer.fromJson(json['customer'] as Map<String, dynamic>),
  reorderReason: json['reorder_reason'] as String?,
  booking: json['booking'] as String?,
  calledAt: const UtcDateTimeOrNullConverter().fromJson(
    json['called_at'] as String?,
  ),
);

Map<String, dynamic> _$QueueEntryToJson(_QueueEntry instance) =>
    <String, dynamic>{
      'id': instance.id,
      'status': instance.status,
      'priority': instance.priority,
      'position': instance.position,
      'ahead': instance.ahead,
      'estimated_start_at': const UtcDateTimeOrNullConverter().toJson(
        instance.estimatedStartAt,
      ),
      'estimated_wait_minutes': instance.estimatedWaitMinutes,
      'duration_minutes': instance.durationMinutes,
      'services': instance.services.map((e) => e.toJson()).toList(),
      'preferred_barber': instance.preferredBarber?.toJson(),
      'assigned_barber': instance.assignedBarber?.toJson(),
      'likely_barber': instance.likelyBarber?.toJson(),
      'customer': instance.customer?.toJson(),
      'reorder_reason': instance.reorderReason,
      'booking': instance.booking,
      'called_at': const UtcDateTimeOrNullConverter().toJson(instance.calledAt),
    };

_QueueCustomer _$QueueCustomerFromJson(Map<String, dynamic> json) =>
    _QueueCustomer(
      id: json['id'] as String,
      name: json['name'] as String,
      phone: json['phone'] as String?,
    );

Map<String, dynamic> _$QueueCustomerToJson(_QueueCustomer instance) =>
    <String, dynamic>{
      'id': instance.id,
      'name': instance.name,
      'phone': instance.phone,
    };

_QueueBranch _$QueueBranchFromJson(Map<String, dynamic> json) => _QueueBranch(
  id: json['id'] as String,
  name: const LocalizedConverter().fromJson(json['name']),
  waiting: (json['waiting'] as num?)?.toInt() ?? 0,
  waitMinutes: (json['wait_minutes'] as num?)?.toInt(),
);

Map<String, dynamic> _$QueueBranchToJson(_QueueBranch instance) =>
    <String, dynamic>{
      'id': instance.id,
      'name': const LocalizedConverter().toJson(instance.name),
      'waiting': instance.waiting,
      'wait_minutes': instance.waitMinutes,
    };

_QueueOverview _$QueueOverviewFromJson(Map<String, dynamic> json) =>
    _QueueOverview(
      entry: json['entry'] == null
          ? null
          : QueueEntry.fromJson(json['entry'] as Map<String, dynamic>),
      branches:
          (json['branches'] as List<dynamic>?)
              ?.map((e) => QueueBranch.fromJson(e as Map<String, dynamic>))
              .toList() ??
          const [],
    );

Map<String, dynamic> _$QueueOverviewToJson(_QueueOverview instance) =>
    <String, dynamic>{
      'entry': instance.entry?.toJson(),
      'branches': instance.branches.map((e) => e.toJson()).toList(),
    };

_QueueEstimate _$QueueEstimateFromJson(Map<String, dynamic> json) =>
    _QueueEstimate(
      waitMinutes: (json['wait_minutes'] as num?)?.toInt(),
      waiting: (json['waiting'] as num?)?.toInt() ?? 0,
    );

Map<String, dynamic> _$QueueEstimateToJson(_QueueEstimate instance) =>
    <String, dynamic>{
      'wait_minutes': instance.waitMinutes,
      'waiting': instance.waiting,
    };

_QueueBarber _$QueueBarberFromJson(Map<String, dynamic> json) => _QueueBarber(
  id: json['id'] as String,
  name: const LocalizedConverter().fromJson(json['name']),
  busyUntil: const UtcDateTimeOrNullConverter().fromJson(
    json['busy_until'] as String?,
  ),
  inService: json['in_service'] as bool? ?? false,
);

Map<String, dynamic> _$QueueBarberToJson(
  _QueueBarber instance,
) => <String, dynamic>{
  'id': instance.id,
  'name': const LocalizedConverter().toJson(instance.name),
  'busy_until': const UtcDateTimeOrNullConverter().toJson(instance.busyUntil),
  'in_service': instance.inService,
};

_QueuePermissions _$QueuePermissionsFromJson(Map<String, dynamic> json) =>
    _QueuePermissions(
      manage: json['manage'] as bool? ?? false,
      ownBarber: json['own_barber'] as String?,
    );

Map<String, dynamic> _$QueuePermissionsToJson(_QueuePermissions instance) =>
    <String, dynamic>{
      'manage': instance.manage,
      'own_barber': instance.ownBarber,
    };

_QueueBoard _$QueueBoardFromJson(Map<String, dynamic> json) => _QueueBoard(
  entries:
      (json['entries'] as List<dynamic>?)
          ?.map((e) => QueueEntry.fromJson(e as Map<String, dynamic>))
          .toList() ??
      const [],
  barbers:
      (json['barbers'] as List<dynamic>?)
          ?.map((e) => QueueBarber.fromJson(e as Map<String, dynamic>))
          .toList() ??
      const [],
  can: json['can'] == null
      ? const QueuePermissions()
      : QueuePermissions.fromJson(json['can'] as Map<String, dynamic>),
);

Map<String, dynamic> _$QueueBoardToJson(_QueueBoard instance) =>
    <String, dynamic>{
      'entries': instance.entries.map((e) => e.toJson()).toList(),
      'barbers': instance.barbers.map((e) => e.toJson()).toList(),
      'can': instance.can.toJson(),
    };
