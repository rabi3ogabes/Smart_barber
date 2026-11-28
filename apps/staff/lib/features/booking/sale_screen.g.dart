// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'sale_screen.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning
/// Opens (or returns) the booking's sale at the till.

@ProviderFor(bookingSale)
final bookingSaleProvider = BookingSaleFamily._();

/// Opens (or returns) the booking's sale at the till.

final class BookingSaleProvider
    extends
        $FunctionalProvider<
          AsyncValue<SaleOrder>,
          SaleOrder,
          FutureOr<SaleOrder>
        >
    with $FutureModifier<SaleOrder>, $FutureProvider<SaleOrder> {
  /// Opens (or returns) the booking's sale at the till.
  BookingSaleProvider._({
    required BookingSaleFamily super.from,
    required String super.argument,
  }) : super(
         retry: null,
         name: r'bookingSaleProvider',
         isAutoDispose: true,
         dependencies: null,
         $allTransitiveDependencies: null,
       );

  @override
  String debugGetCreateSourceHash() => _$bookingSaleHash();

  @override
  String toString() {
    return r'bookingSaleProvider'
        ''
        '($argument)';
  }

  @$internal
  @override
  $FutureProviderElement<SaleOrder> $createElement($ProviderPointer pointer) =>
      $FutureProviderElement(pointer);

  @override
  FutureOr<SaleOrder> create(Ref ref) {
    final argument = this.argument as String;
    return bookingSale(ref, argument);
  }

  @override
  bool operator ==(Object other) {
    return other is BookingSaleProvider && other.argument == argument;
  }

  @override
  int get hashCode {
    return argument.hashCode;
  }
}

String _$bookingSaleHash() => r'12ebfcd9c4ea30cd794c9d5b81d8340db5fbcc35';

/// Opens (or returns) the booking's sale at the till.

final class BookingSaleFamily extends $Family
    with $FunctionalFamilyOverride<FutureOr<SaleOrder>, String> {
  BookingSaleFamily._()
    : super(
        retry: null,
        name: r'bookingSaleProvider',
        dependencies: null,
        $allTransitiveDependencies: null,
        isAutoDispose: true,
      );

  /// Opens (or returns) the booking's sale at the till.

  BookingSaleProvider call(String booking) =>
      BookingSaleProvider._(argument: booking, from: this);

  @override
  String toString() => r'bookingSaleProvider';
}
