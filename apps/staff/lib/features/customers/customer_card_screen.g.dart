// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'customer_card_screen.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning

@ProviderFor(customerCard)
final customerCardProvider = CustomerCardFamily._();

final class CustomerCardProvider
    extends
        $FunctionalProvider<
          AsyncValue<CustomerCard>,
          CustomerCard,
          FutureOr<CustomerCard>
        >
    with $FutureModifier<CustomerCard>, $FutureProvider<CustomerCard> {
  CustomerCardProvider._({
    required CustomerCardFamily super.from,
    required String super.argument,
  }) : super(
         retry: null,
         name: r'customerCardProvider',
         isAutoDispose: true,
         dependencies: null,
         $allTransitiveDependencies: null,
       );

  @override
  String debugGetCreateSourceHash() => _$customerCardHash();

  @override
  String toString() {
    return r'customerCardProvider'
        ''
        '($argument)';
  }

  @$internal
  @override
  $FutureProviderElement<CustomerCard> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<CustomerCard> create(Ref ref) {
    final argument = this.argument as String;
    return customerCard(ref, argument);
  }

  @override
  bool operator ==(Object other) {
    return other is CustomerCardProvider && other.argument == argument;
  }

  @override
  int get hashCode {
    return argument.hashCode;
  }
}

String _$customerCardHash() => r'bb157f65f11a78a416fe828a50c0e7fc295dc58b';

final class CustomerCardFamily extends $Family
    with $FunctionalFamilyOverride<FutureOr<CustomerCard>, String> {
  CustomerCardFamily._()
    : super(
        retry: null,
        name: r'customerCardProvider',
        dependencies: null,
        $allTransitiveDependencies: null,
        isAutoDispose: true,
      );

  CustomerCardProvider call(String id) =>
      CustomerCardProvider._(argument: id, from: this);

  @override
  String toString() => r'customerCardProvider';
}

@ProviderFor(customerHairHistory)
final customerHairHistoryProvider = CustomerHairHistoryFamily._();

final class CustomerHairHistoryProvider
    extends
        $FunctionalProvider<
          AsyncValue<List<HairRecord>>,
          List<HairRecord>,
          FutureOr<List<HairRecord>>
        >
    with $FutureModifier<List<HairRecord>>, $FutureProvider<List<HairRecord>> {
  CustomerHairHistoryProvider._({
    required CustomerHairHistoryFamily super.from,
    required String super.argument,
  }) : super(
         retry: null,
         name: r'customerHairHistoryProvider',
         isAutoDispose: true,
         dependencies: null,
         $allTransitiveDependencies: null,
       );

  @override
  String debugGetCreateSourceHash() => _$customerHairHistoryHash();

  @override
  String toString() {
    return r'customerHairHistoryProvider'
        ''
        '($argument)';
  }

  @$internal
  @override
  $FutureProviderElement<List<HairRecord>> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<List<HairRecord>> create(Ref ref) {
    final argument = this.argument as String;
    return customerHairHistory(ref, argument);
  }

  @override
  bool operator ==(Object other) {
    return other is CustomerHairHistoryProvider && other.argument == argument;
  }

  @override
  int get hashCode {
    return argument.hashCode;
  }
}

String _$customerHairHistoryHash() =>
    r'09ba3919915b477eee675929b573e61216ac336d';

final class CustomerHairHistoryFamily extends $Family
    with $FunctionalFamilyOverride<FutureOr<List<HairRecord>>, String> {
  CustomerHairHistoryFamily._()
    : super(
        retry: null,
        name: r'customerHairHistoryProvider',
        dependencies: null,
        $allTransitiveDependencies: null,
        isAutoDispose: true,
      );

  CustomerHairHistoryProvider call(String id) =>
      CustomerHairHistoryProvider._(argument: id, from: this);

  @override
  String toString() => r'customerHairHistoryProvider';
}

@ProviderFor(customerLoyalty)
final customerLoyaltyProvider = CustomerLoyaltyFamily._();

final class CustomerLoyaltyProvider
    extends
        $FunctionalProvider<
          AsyncValue<List<LoyaltyProgramCard>>,
          List<LoyaltyProgramCard>,
          FutureOr<List<LoyaltyProgramCard>>
        >
    with
        $FutureModifier<List<LoyaltyProgramCard>>,
        $FutureProvider<List<LoyaltyProgramCard>> {
  CustomerLoyaltyProvider._({
    required CustomerLoyaltyFamily super.from,
    required String super.argument,
  }) : super(
         retry: null,
         name: r'customerLoyaltyProvider',
         isAutoDispose: true,
         dependencies: null,
         $allTransitiveDependencies: null,
       );

  @override
  String debugGetCreateSourceHash() => _$customerLoyaltyHash();

  @override
  String toString() {
    return r'customerLoyaltyProvider'
        ''
        '($argument)';
  }

  @$internal
  @override
  $FutureProviderElement<List<LoyaltyProgramCard>> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<List<LoyaltyProgramCard>> create(Ref ref) {
    final argument = this.argument as String;
    return customerLoyalty(ref, argument);
  }

  @override
  bool operator ==(Object other) {
    return other is CustomerLoyaltyProvider && other.argument == argument;
  }

  @override
  int get hashCode {
    return argument.hashCode;
  }
}

String _$customerLoyaltyHash() => r'3c98313939a6be47caabca8bd489e3803ef2e422';

final class CustomerLoyaltyFamily extends $Family
    with $FunctionalFamilyOverride<FutureOr<List<LoyaltyProgramCard>>, String> {
  CustomerLoyaltyFamily._()
    : super(
        retry: null,
        name: r'customerLoyaltyProvider',
        dependencies: null,
        $allTransitiveDependencies: null,
        isAutoDispose: true,
      );

  CustomerLoyaltyProvider call(String id) =>
      CustomerLoyaltyProvider._(argument: id, from: this);

  @override
  String toString() => r'customerLoyaltyProvider';
}
