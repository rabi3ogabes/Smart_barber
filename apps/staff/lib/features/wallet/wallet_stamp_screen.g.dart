// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'wallet_stamp_screen.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning

@ProviderFor(staffWalletRepository)
final staffWalletRepositoryProvider = StaffWalletRepositoryProvider._();

final class StaffWalletRepositoryProvider
    extends
        $FunctionalProvider<
          StaffWalletRepository,
          StaffWalletRepository,
          StaffWalletRepository
        >
    with $Provider<StaffWalletRepository> {
  StaffWalletRepositoryProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'staffWalletRepositoryProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$staffWalletRepositoryHash();

  @$internal
  @override
  $ProviderElement<StaffWalletRepository> $createElement(
    $ProviderPointer pointer,
  ) => $ProviderElement(pointer);

  @override
  StaffWalletRepository create(Ref ref) {
    return staffWalletRepository(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(StaffWalletRepository value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<StaffWalletRepository>(value),
    );
  }
}

String _$staffWalletRepositoryHash() =>
    r'66d53abe2c4c5a8434807479ecffb39e0e13b153';
