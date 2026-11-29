import 'package:freezed_annotation/freezed_annotation.dart';
import 'package:sb_api/src/models/converters.dart';
import 'package:sb_api/src/models/localized.dart';
import 'package:sb_api/src/models/money.dart';

part 'inventory.freezed.dart';
part 'inventory.g.dart';

/// A product found by barcode or SKU. [onHand] is the branch's stock from the ledger, or null when
/// this user may not see stock.
@freezed
abstract class ScannedProduct with _$ScannedProduct {
  const factory({
    required String id,
    @LocalizedConverter() required LocalizedText name,
    required String sku,
    required Money price,
    String? barcode,
    @Default('retail') String usage,
    int? onHand,
  }) = _ScannedProduct;

  const new _();

  factory fromJson(Map<String, Object?> json) => _$ScannedProductFromJson(json);

  bool get professional => usage != 'retail';
}

/// A commission statement (or its summary). Amounts are the server's; nothing is computed here.
@freezed
abstract class CommissionStatement with _$CommissionStatement {
  const factory({
    required String id,
    required String status,
    required CommissionPeriod period,
    required Money services,
    required Money products,
    required Money tips,
    required Money deductions,
    required Money total,
    @Default(false) bool locked,
    @UtcDateTimeOrNullConverter() DateTime? approvedAt,
    @Default([]) List<CommissionLine> lines,
    @Default([]) List<CommissionDeductionItem> deductionItems,
  }) = _CommissionStatement;

  factory fromJson(Map<String, Object?> json) => _$CommissionStatementFromJson(json);
}

@freezed
abstract class CommissionPeriod with _$CommissionPeriod {
  const factory({required String from, required String to}) = _CommissionPeriod;

  factory fromJson(Map<String, Object?> json) => _$CommissionPeriodFromJson(json);
}

@freezed
abstract class CommissionLine with _$CommissionLine {
  const factory({
    required String kind,
    required String type,
    required int quantity,
    required Money base,
    required Money commission,
    @LocalizedOrNullConverter() LocalizedText? item,
    @UtcDateTimeOrNullConverter() DateTime? at,
  }) = _CommissionLine;

  factory fromJson(Map<String, Object?> json) => _$CommissionLineFromJson(json);
}

@freezed
abstract class CommissionDeductionItem with _$CommissionDeductionItem {
  const factory({required int id, required Money amount, required String reason}) = _CommissionDeductionItem;

  factory fromJson(Map<String, Object?> json) => _$CommissionDeductionItemFromJson(json);
}

/// My commissions: this month so far (not yet on a statement) and my statements.
@freezed
abstract class MyCommissions with _$MyCommissions {
  const factory({required ThisMonthCommissions thisMonth, @Default([]) List<CommissionStatement> statements}) = _MyCommissions;

  factory fromJson(Map<String, Object?> json) => _$MyCommissionsFromJson(json);
}

@freezed
abstract class ThisMonthCommissions with _$ThisMonthCommissions {
  const factory({required String from, required String to, required Money services, required Money products, required Money tips, required Money total}) =
      _ThisMonthCommissions;

  factory fromJson(Map<String, Object?> json) => _$ThisMonthCommissionsFromJson(json);
}
