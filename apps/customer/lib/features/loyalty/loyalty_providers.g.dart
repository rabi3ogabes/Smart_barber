// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'loyalty_providers.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning

@ProviderFor(loyaltyRepository)
final loyaltyRepositoryProvider = LoyaltyRepositoryProvider._();

final class LoyaltyRepositoryProvider
    extends
        $FunctionalProvider<
          LoyaltyRepository,
          LoyaltyRepository,
          LoyaltyRepository
        >
    with $Provider<LoyaltyRepository> {
  LoyaltyRepositoryProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'loyaltyRepositoryProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$loyaltyRepositoryHash();

  @$internal
  @override
  $ProviderElement<LoyaltyRepository> $createElement(
    $ProviderPointer pointer,
  ) => $ProviderElement(pointer);

  @override
  LoyaltyRepository create(Ref ref) {
    return loyaltyRepository(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(LoyaltyRepository value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<LoyaltyRepository>(value),
    );
  }
}

String _$loyaltyRepositoryHash() => r'33291cecb6620fad0eb3c880ba7528aee81a13e0';

/// The card and the memberships for the current salon, loaded together. Every figure is the
/// server's; the app never counts punches or points itself.

@ProviderFor(loyaltyOverview)
final loyaltyOverviewProvider = LoyaltyOverviewProvider._();

/// The card and the memberships for the current salon, loaded together. Every figure is the
/// server's; the app never counts punches or points itself.

final class LoyaltyOverviewProvider
    extends
        $FunctionalProvider<
          AsyncValue<({LoyaltyCard card, MembershipList memberships})>,
          ({LoyaltyCard card, MembershipList memberships}),
          FutureOr<({LoyaltyCard card, MembershipList memberships})>
        >
    with
        $FutureModifier<({LoyaltyCard card, MembershipList memberships})>,
        $FutureProvider<({LoyaltyCard card, MembershipList memberships})> {
  /// The card and the memberships for the current salon, loaded together. Every figure is the
  /// server's; the app never counts punches or points itself.
  LoyaltyOverviewProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'loyaltyOverviewProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$loyaltyOverviewHash();

  @$internal
  @override
  $FutureProviderElement<({LoyaltyCard card, MembershipList memberships})>
  $createElement($ProviderPointer pointer) => $FutureProviderElement(pointer);

  @override
  FutureOr<({LoyaltyCard card, MembershipList memberships})> create(Ref ref) {
    return loyaltyOverview(ref);
  }
}

String _$loyaltyOverviewHash() => r'4e22e0ddc067becf043b476cc01d00e87416afaa';
