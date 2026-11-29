// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'inventory.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

_ScannedProduct _$ScannedProductFromJson(Map<String, dynamic> json) =>
    _ScannedProduct(
      id: json['id'] as String,
      name: const LocalizedConverter().fromJson(json['name']),
      sku: json['sku'] as String,
      price: Money.fromJson(json['price'] as Map<String, dynamic>),
      barcode: json['barcode'] as String?,
      usage: json['usage'] as String? ?? 'retail',
      onHand: (json['on_hand'] as num?)?.toInt(),
    );

Map<String, dynamic> _$ScannedProductToJson(_ScannedProduct instance) =>
    <String, dynamic>{
      'id': instance.id,
      'name': const LocalizedConverter().toJson(instance.name),
      'sku': instance.sku,
      'price': instance.price.toJson(),
      'barcode': instance.barcode,
      'usage': instance.usage,
      'on_hand': instance.onHand,
    };

_CommissionStatement _$CommissionStatementFromJson(Map<String, dynamic> json) =>
    _CommissionStatement(
      id: json['id'] as String,
      status: json['status'] as String,
      period: CommissionPeriod.fromJson(json['period'] as Map<String, dynamic>),
      services: Money.fromJson(json['services'] as Map<String, dynamic>),
      products: Money.fromJson(json['products'] as Map<String, dynamic>),
      tips: Money.fromJson(json['tips'] as Map<String, dynamic>),
      deductions: Money.fromJson(json['deductions'] as Map<String, dynamic>),
      total: Money.fromJson(json['total'] as Map<String, dynamic>),
      locked: json['locked'] as bool? ?? false,
      approvedAt: const UtcDateTimeOrNullConverter().fromJson(
        json['approved_at'] as String?,
      ),
      lines:
          (json['lines'] as List<dynamic>?)
              ?.map((e) => CommissionLine.fromJson(e as Map<String, dynamic>))
              .toList() ??
          const [],
      deductionItems:
          (json['deduction_items'] as List<dynamic>?)
              ?.map(
                (e) =>
                    CommissionDeductionItem.fromJson(e as Map<String, dynamic>),
              )
              .toList() ??
          const [],
    );

Map<String, dynamic> _$CommissionStatementToJson(
  _CommissionStatement instance,
) => <String, dynamic>{
  'id': instance.id,
  'status': instance.status,
  'period': instance.period.toJson(),
  'services': instance.services.toJson(),
  'products': instance.products.toJson(),
  'tips': instance.tips.toJson(),
  'deductions': instance.deductions.toJson(),
  'total': instance.total.toJson(),
  'locked': instance.locked,
  'approved_at': const UtcDateTimeOrNullConverter().toJson(instance.approvedAt),
  'lines': instance.lines.map((e) => e.toJson()).toList(),
  'deduction_items': instance.deductionItems.map((e) => e.toJson()).toList(),
};

_CommissionPeriod _$CommissionPeriodFromJson(Map<String, dynamic> json) =>
    _CommissionPeriod(from: json['from'] as String, to: json['to'] as String);

Map<String, dynamic> _$CommissionPeriodToJson(_CommissionPeriod instance) =>
    <String, dynamic>{'from': instance.from, 'to': instance.to};

_CommissionLine _$CommissionLineFromJson(Map<String, dynamic> json) =>
    _CommissionLine(
      kind: json['kind'] as String,
      type: json['type'] as String,
      quantity: (json['quantity'] as num).toInt(),
      base: Money.fromJson(json['base'] as Map<String, dynamic>),
      commission: Money.fromJson(json['commission'] as Map<String, dynamic>),
      item: const LocalizedOrNullConverter().fromJson(json['item']),
      at: const UtcDateTimeOrNullConverter().fromJson(json['at'] as String?),
    );

Map<String, dynamic> _$CommissionLineToJson(_CommissionLine instance) =>
    <String, dynamic>{
      'kind': instance.kind,
      'type': instance.type,
      'quantity': instance.quantity,
      'base': instance.base.toJson(),
      'commission': instance.commission.toJson(),
      'item': const LocalizedOrNullConverter().toJson(instance.item),
      'at': const UtcDateTimeOrNullConverter().toJson(instance.at),
    };

_CommissionDeductionItem _$CommissionDeductionItemFromJson(
  Map<String, dynamic> json,
) => _CommissionDeductionItem(
  id: (json['id'] as num).toInt(),
  amount: Money.fromJson(json['amount'] as Map<String, dynamic>),
  reason: json['reason'] as String,
);

Map<String, dynamic> _$CommissionDeductionItemToJson(
  _CommissionDeductionItem instance,
) => <String, dynamic>{
  'id': instance.id,
  'amount': instance.amount.toJson(),
  'reason': instance.reason,
};

_MyCommissions _$MyCommissionsFromJson(Map<String, dynamic> json) =>
    _MyCommissions(
      thisMonth: ThisMonthCommissions.fromJson(
        json['this_month'] as Map<String, dynamic>,
      ),
      statements:
          (json['statements'] as List<dynamic>?)
              ?.map(
                (e) => CommissionStatement.fromJson(e as Map<String, dynamic>),
              )
              .toList() ??
          const [],
    );

Map<String, dynamic> _$MyCommissionsToJson(_MyCommissions instance) =>
    <String, dynamic>{
      'this_month': instance.thisMonth.toJson(),
      'statements': instance.statements.map((e) => e.toJson()).toList(),
    };

_ThisMonthCommissions _$ThisMonthCommissionsFromJson(
  Map<String, dynamic> json,
) => _ThisMonthCommissions(
  from: json['from'] as String,
  to: json['to'] as String,
  services: Money.fromJson(json['services'] as Map<String, dynamic>),
  products: Money.fromJson(json['products'] as Map<String, dynamic>),
  tips: Money.fromJson(json['tips'] as Map<String, dynamic>),
  total: Money.fromJson(json['total'] as Map<String, dynamic>),
);

Map<String, dynamic> _$ThisMonthCommissionsToJson(
  _ThisMonthCommissions instance,
) => <String, dynamic>{
  'from': instance.from,
  'to': instance.to,
  'services': instance.services.toJson(),
  'products': instance.products.toJson(),
  'tips': instance.tips.toJson(),
  'total': instance.total.toJson(),
};
