// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'stock_check_screen.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning

@ProviderFor(scanLauncher)
final scanLauncherProvider = ScanLauncherProvider._();

final class ScanLauncherProvider
    extends $FunctionalProvider<ScanLauncher, ScanLauncher, ScanLauncher>
    with $Provider<ScanLauncher> {
  ScanLauncherProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'scanLauncherProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$scanLauncherHash();

  @$internal
  @override
  $ProviderElement<ScanLauncher> $createElement($ProviderPointer pointer) =>
      $ProviderElement(pointer);

  @override
  ScanLauncher create(Ref ref) {
    return scanLauncher(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(ScanLauncher value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<ScanLauncher>(value),
    );
  }
}

String _$scanLauncherHash() => r'01b30f51dfb94fa61b6587d7ebe90b2b5f2f6cce';

/// The branch stock is checked at: the first of mine until I pick another.

@ProviderFor(StockBranch)
final stockBranchProvider = StockBranchProvider._();

/// The branch stock is checked at: the first of mine until I pick another.
final class StockBranchProvider
    extends $NotifierProvider<StockBranch, String?> {
  /// The branch stock is checked at: the first of mine until I pick another.
  StockBranchProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'stockBranchProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$stockBranchHash();

  @$internal
  @override
  StockBranch create() => StockBranch();

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(String? value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<String?>(value),
    );
  }
}

String _$stockBranchHash() => r'010dc610cbe1d1cb11c163543859be64f6dad580';

/// The branch stock is checked at: the first of mine until I pick another.

abstract class _$StockBranch extends $Notifier<String?> {
  String? build();
  @$mustCallSuper
  @override
  WhenComplete runBuild() {
    final ref = this.ref as $Ref<String?, String?>;
    final element =
        ref.element
            as $ClassProviderElement<
              AnyNotifier<String?, String?>,
              String?,
              Object?,
              Object?
            >;
    return element.handleCreate(ref, build);
  }
}
