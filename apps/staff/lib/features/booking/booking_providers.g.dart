// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'booking_providers.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning

@ProviderFor(photoTaker)
final photoTakerProvider = PhotoTakerProvider._();

final class PhotoTakerProvider
    extends $FunctionalProvider<PhotoTaker, PhotoTaker, PhotoTaker>
    with $Provider<PhotoTaker> {
  PhotoTakerProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'photoTakerProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$photoTakerHash();

  @$internal
  @override
  $ProviderElement<PhotoTaker> $createElement($ProviderPointer pointer) =>
      $ProviderElement(pointer);

  @override
  PhotoTaker create(Ref ref) {
    return photoTaker(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(PhotoTaker value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<PhotoTaker>(value),
    );
  }
}

String _$photoTakerHash() => r'fed1be171ceed45268da070450c90e23268a3cd0';

@ProviderFor(hairStyles)
final hairStylesProvider = HairStylesProvider._();

final class HairStylesProvider
    extends
        $FunctionalProvider<
          AsyncValue<List<HairStyle>>,
          List<HairStyle>,
          FutureOr<List<HairStyle>>
        >
    with $FutureModifier<List<HairStyle>>, $FutureProvider<List<HairStyle>> {
  HairStylesProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'hairStylesProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$hairStylesHash();

  @$internal
  @override
  $FutureProviderElement<List<HairStyle>> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<List<HairStyle>> create(Ref ref) {
    return hairStyles(ref);
  }
}

String _$hairStylesHash() => r'49d001f028cb62fa0d2ab95ed7827baa0111fb66';

/// The branch menu (server prices) for "add a service / add-on".

@ProviderFor(branchMenu)
final branchMenuProvider = BranchMenuFamily._();

/// The branch menu (server prices) for "add a service / add-on".

final class BranchMenuProvider
    extends
        $FunctionalProvider<
          AsyncValue<ServiceMenu>,
          ServiceMenu,
          FutureOr<ServiceMenu>
        >
    with $FutureModifier<ServiceMenu>, $FutureProvider<ServiceMenu> {
  /// The branch menu (server prices) for "add a service / add-on".
  BranchMenuProvider._({
    required BranchMenuFamily super.from,
    required String super.argument,
  }) : super(
         retry: null,
         name: r'branchMenuProvider',
         isAutoDispose: true,
         dependencies: null,
         $allTransitiveDependencies: null,
       );

  @override
  String debugGetCreateSourceHash() => _$branchMenuHash();

  @override
  String toString() {
    return r'branchMenuProvider'
        ''
        '($argument)';
  }

  @$internal
  @override
  $FutureProviderElement<ServiceMenu> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<ServiceMenu> create(Ref ref) {
    final argument = this.argument as String;
    return branchMenu(ref, argument);
  }

  @override
  bool operator ==(Object other) {
    return other is BranchMenuProvider && other.argument == argument;
  }

  @override
  int get hashCode {
    return argument.hashCode;
  }
}

String _$branchMenuHash() => r'4d71e8acd06fe2f496b6cb8673179b6fc6790140';

/// The branch menu (server prices) for "add a service / add-on".

final class BranchMenuFamily extends $Family
    with $FunctionalFamilyOverride<FutureOr<ServiceMenu>, String> {
  BranchMenuFamily._()
    : super(
        retry: null,
        name: r'branchMenuProvider',
        dependencies: null,
        $allTransitiveDependencies: null,
        isAutoDispose: true,
      );

  /// The branch menu (server prices) for "add a service / add-on".

  BranchMenuProvider call(String branch) =>
      BranchMenuProvider._(argument: branch, from: this);

  @override
  String toString() => r'branchMenuProvider';
}
