// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'wallet_providers.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning

@ProviderFor(walletRepository)
final walletRepositoryProvider = WalletRepositoryProvider._();

final class WalletRepositoryProvider
    extends
        $FunctionalProvider<
          WalletRepository,
          WalletRepository,
          WalletRepository
        >
    with $Provider<WalletRepository> {
  WalletRepositoryProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'walletRepositoryProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$walletRepositoryHash();

  @$internal
  @override
  $ProviderElement<WalletRepository> $createElement($ProviderPointer pointer) =>
      $ProviderElement(pointer);

  @override
  WalletRepository create(Ref ref) {
    return walletRepository(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(WalletRepository value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<WalletRepository>(value),
    );
  }
}

String _$walletRepositoryHash() => r'51fd0fa7813cd028873dfcdd561523d8847d5549';

@ProviderFor(nearbyRepository)
final nearbyRepositoryProvider = NearbyRepositoryProvider._();

final class NearbyRepositoryProvider
    extends
        $FunctionalProvider<
          NearbyRepository,
          NearbyRepository,
          NearbyRepository
        >
    with $Provider<NearbyRepository> {
  NearbyRepositoryProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'nearbyRepositoryProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$nearbyRepositoryHash();

  @$internal
  @override
  $ProviderElement<NearbyRepository> $createElement($ProviderPointer pointer) =>
      $ProviderElement(pointer);

  @override
  NearbyRepository create(Ref ref) {
    return nearbyRepository(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(NearbyRepository value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<NearbyRepository>(value),
    );
  }
}

String _$nearbyRepositoryHash() => r'450805a9f45e4471167dfe75e9a7c095a7455f36';

@ProviderFor(walletLinkOpener)
final walletLinkOpenerProvider = WalletLinkOpenerProvider._();

final class WalletLinkOpenerProvider
    extends
        $FunctionalProvider<
          WalletLinkOpener,
          WalletLinkOpener,
          WalletLinkOpener
        >
    with $Provider<WalletLinkOpener> {
  WalletLinkOpenerProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'walletLinkOpenerProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$walletLinkOpenerHash();

  @$internal
  @override
  $ProviderElement<WalletLinkOpener> $createElement($ProviderPointer pointer) =>
      $ProviderElement(pointer);

  @override
  WalletLinkOpener create(Ref ref) {
    return walletLinkOpener(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(WalletLinkOpener value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<WalletLinkOpener>(value),
    );
  }
}

String _$walletLinkOpenerHash() => r'8c14ef15adf88e720d465af30ce85121abc47443';

/// The OS geofence layer (overridden in tests).

@ProviderFor(nearbyGeofence)
final nearbyGeofenceProvider = NearbyGeofenceProvider._();

/// The OS geofence layer (overridden in tests).

final class NearbyGeofenceProvider
    extends $FunctionalProvider<NearbyGeofence, NearbyGeofence, NearbyGeofence>
    with $Provider<NearbyGeofence> {
  /// The OS geofence layer (overridden in tests).
  NearbyGeofenceProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'nearbyGeofenceProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$nearbyGeofenceHash();

  @$internal
  @override
  $ProviderElement<NearbyGeofence> $createElement($ProviderPointer pointer) =>
      $ProviderElement(pointer);

  @override
  NearbyGeofence create(Ref ref) {
    return nearbyGeofence(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(NearbyGeofence value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<NearbyGeofence>(value),
    );
  }
}

String _$nearbyGeofenceHash() => r'9c8018af04e405f48ae32fbfd4e4ac30a15604ee';

/// The customer's stamp card at the current salon. Every figure is the server's.

@ProviderFor(customerWallet)
final customerWalletProvider = CustomerWalletProvider._();

/// The customer's stamp card at the current salon. Every figure is the server's.

final class CustomerWalletProvider
    extends
        $FunctionalProvider<
          AsyncValue<CustomerWallet>,
          CustomerWallet,
          FutureOr<CustomerWallet>
        >
    with $FutureModifier<CustomerWallet>, $FutureProvider<CustomerWallet> {
  /// The customer's stamp card at the current salon. Every figure is the server's.
  CustomerWalletProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'customerWalletProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$customerWalletHash();

  @$internal
  @override
  $FutureProviderElement<CustomerWallet> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<CustomerWallet> create(Ref ref) {
    return customerWallet(ref);
  }
}

String _$customerWalletHash() => r'0b79c0cab153460cc351e3df9dc1f2bfacd1a43d';

/// Creates the card on first use. The idempotency key lives as long as the screen, so a retried
/// tap after a timeout never creates a second request effect.

@ProviderFor(WalletIssue)
final walletIssueProvider = WalletIssueProvider._();

/// Creates the card on first use. The idempotency key lives as long as the screen, so a retried
/// tap after a timeout never creates a second request effect.
final class WalletIssueProvider
    extends $NotifierProvider<WalletIssue, AsyncValue<void>> {
  /// Creates the card on first use. The idempotency key lives as long as the screen, so a retried
  /// tap after a timeout never creates a second request effect.
  WalletIssueProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'walletIssueProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$walletIssueHash();

  @$internal
  @override
  WalletIssue create() => WalletIssue();

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(AsyncValue<void> value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<AsyncValue<void>>(value),
    );
  }
}

String _$walletIssueHash() => r'eeb5302ba3cdfb9871b94d060d9dfd063f4dbd1e';

/// Creates the card on first use. The idempotency key lives as long as the screen, so a retried
/// tap after a timeout never creates a second request effect.

abstract class _$WalletIssue extends $Notifier<AsyncValue<void>> {
  AsyncValue<void> build();
  @$mustCallSuper
  @override
  WhenComplete runBuild() {
    final ref = this.ref as $Ref<AsyncValue<void>, AsyncValue<void>>;
    final element =
        ref.element
            as $ClassProviderElement<
              AnyNotifier<AsyncValue<void>, AsyncValue<void>>,
              AsyncValue<void>,
              Object?,
              Object?
            >;
    return element.handleCreate(ref, build);
  }
}

@ProviderFor(Nearby)
final nearbyProvider = NearbyProvider._();

final class NearbyProvider extends $AsyncNotifierProvider<Nearby, NearbyView> {
  NearbyProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'nearbyProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$nearbyHash();

  @$internal
  @override
  Nearby create() => Nearby();
}

String _$nearbyHash() => r'9bea5fd7e65e5492a8872a74fa9e5dad9917e4a2';

abstract class _$Nearby extends $AsyncNotifier<NearbyView> {
  FutureOr<NearbyView> build();
  @$mustCallSuper
  @override
  WhenComplete runBuild() {
    final ref = this.ref as $Ref<AsyncValue<NearbyView>, NearbyView>;
    final element =
        ref.element
            as $ClassProviderElement<
              AnyNotifier<AsyncValue<NearbyView>, NearbyView>,
              AsyncValue<NearbyView>,
              Object?,
              Object?
            >;
    return element.handleCreate(ref, build);
  }
}
