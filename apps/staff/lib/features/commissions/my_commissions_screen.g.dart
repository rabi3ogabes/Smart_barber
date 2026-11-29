// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'my_commissions_screen.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning

@ProviderFor(myCommissions)
final myCommissionsProvider = MyCommissionsProvider._();

final class MyCommissionsProvider
    extends
        $FunctionalProvider<
          AsyncValue<MyCommissions>,
          MyCommissions,
          FutureOr<MyCommissions>
        >
    with $FutureModifier<MyCommissions>, $FutureProvider<MyCommissions> {
  MyCommissionsProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'myCommissionsProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$myCommissionsHash();

  @$internal
  @override
  $FutureProviderElement<MyCommissions> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<MyCommissions> create(Ref ref) {
    return myCommissions(ref);
  }
}

String _$myCommissionsHash() => r'0283f0f791c11381e393a308d959a684d4dc91dc';

@ProviderFor(commissionStatement)
final commissionStatementProvider = CommissionStatementFamily._();

final class CommissionStatementProvider
    extends
        $FunctionalProvider<
          AsyncValue<CommissionStatement>,
          CommissionStatement,
          FutureOr<CommissionStatement>
        >
    with
        $FutureModifier<CommissionStatement>,
        $FutureProvider<CommissionStatement> {
  CommissionStatementProvider._({
    required CommissionStatementFamily super.from,
    required String super.argument,
  }) : super(
         retry: null,
         name: r'commissionStatementProvider',
         isAutoDispose: true,
         dependencies: null,
         $allTransitiveDependencies: null,
       );

  @override
  String debugGetCreateSourceHash() => _$commissionStatementHash();

  @override
  String toString() {
    return r'commissionStatementProvider'
        ''
        '($argument)';
  }

  @$internal
  @override
  $FutureProviderElement<CommissionStatement> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<CommissionStatement> create(Ref ref) {
    final argument = this.argument as String;
    return commissionStatement(ref, argument);
  }

  @override
  bool operator ==(Object other) {
    return other is CommissionStatementProvider && other.argument == argument;
  }

  @override
  int get hashCode {
    return argument.hashCode;
  }
}

String _$commissionStatementHash() =>
    r'8b8700d61c49e03b2a2301c6fce8778a021db21a';

final class CommissionStatementFamily extends $Family
    with $FunctionalFamilyOverride<FutureOr<CommissionStatement>, String> {
  CommissionStatementFamily._()
    : super(
        retry: null,
        name: r'commissionStatementProvider',
        dependencies: null,
        $allTransitiveDependencies: null,
        isAutoDispose: true,
      );

  CommissionStatementProvider call(String id) =>
      CommissionStatementProvider._(argument: id, from: this);

  @override
  String toString() => r'commissionStatementProvider';
}
