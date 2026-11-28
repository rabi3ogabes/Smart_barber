// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'history_providers.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning

@ProviderFor(hairRepository)
final hairRepositoryProvider = HairRepositoryProvider._();

final class HairRepositoryProvider
    extends $FunctionalProvider<HairRepository, HairRepository, HairRepository>
    with $Provider<HairRepository> {
  HairRepositoryProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'hairRepositoryProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$hairRepositoryHash();

  @$internal
  @override
  $ProviderElement<HairRepository> $createElement($ProviderPointer pointer) =>
      $ProviderElement(pointer);

  @override
  HairRepository create(Ref ref) {
    return hairRepository(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(HairRepository value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<HairRepository>(value),
    );
  }
}

String _$hairRepositoryHash() => r'a30e95f6551c9a37596e38294500acbaa1634fa9';

/// My haircut history at the current salon (newest first).

@ProviderFor(hairHistory)
final hairHistoryProvider = HairHistoryProvider._();

/// My haircut history at the current salon (newest first).

final class HairHistoryProvider
    extends
        $FunctionalProvider<
          AsyncValue<List<HairRecord>>,
          List<HairRecord>,
          FutureOr<List<HairRecord>>
        >
    with $FutureModifier<List<HairRecord>>, $FutureProvider<List<HairRecord>> {
  /// My haircut history at the current salon (newest first).
  HairHistoryProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'hairHistoryProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$hairHistoryHash();

  @$internal
  @override
  $FutureProviderElement<List<HairRecord>> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<List<HairRecord>> create(Ref ref) {
    return hairHistory(ref);
  }
}

String _$hairHistoryHash() => r'ab7ff60c2534e67a30dec0752c519bbb3ef8789c';

@ProviderFor(hairRecord)
final hairRecordProvider = HairRecordFamily._();

final class HairRecordProvider
    extends
        $FunctionalProvider<
          AsyncValue<HairRecord>,
          HairRecord,
          FutureOr<HairRecord>
        >
    with $FutureModifier<HairRecord>, $FutureProvider<HairRecord> {
  HairRecordProvider._({
    required HairRecordFamily super.from,
    required String super.argument,
  }) : super(
         retry: null,
         name: r'hairRecordProvider',
         isAutoDispose: true,
         dependencies: null,
         $allTransitiveDependencies: null,
       );

  @override
  String debugGetCreateSourceHash() => _$hairRecordHash();

  @override
  String toString() {
    return r'hairRecordProvider'
        ''
        '($argument)';
  }

  @$internal
  @override
  $FutureProviderElement<HairRecord> $createElement($ProviderPointer pointer) =>
      $FutureProviderElement(pointer);

  @override
  FutureOr<HairRecord> create(Ref ref) {
    final argument = this.argument as String;
    return hairRecord(ref, argument);
  }

  @override
  bool operator ==(Object other) {
    return other is HairRecordProvider && other.argument == argument;
  }

  @override
  int get hashCode {
    return argument.hashCode;
  }
}

String _$hairRecordHash() => r'68926b08a51f074d537faf53b4ca2b5cb2b6bfb8';

final class HairRecordFamily extends $Family
    with $FunctionalFamilyOverride<FutureOr<HairRecord>, String> {
  HairRecordFamily._()
    : super(
        retry: null,
        name: r'hairRecordProvider',
        dependencies: null,
        $allTransitiveDependencies: null,
        isAutoDispose: true,
      );

  HairRecordProvider call(String id) =>
      HairRecordProvider._(argument: id, from: this);

  @override
  String toString() => r'hairRecordProvider';
}

/// "Same as last time" — null when there is no completed visit to repeat yet.

@ProviderFor(sameAsLastTime)
final sameAsLastTimeProvider = SameAsLastTimeProvider._();

/// "Same as last time" — null when there is no completed visit to repeat yet.

final class SameAsLastTimeProvider
    extends
        $FunctionalProvider<
          AsyncValue<SameAsLastTime?>,
          SameAsLastTime?,
          FutureOr<SameAsLastTime?>
        >
    with $FutureModifier<SameAsLastTime?>, $FutureProvider<SameAsLastTime?> {
  /// "Same as last time" — null when there is no completed visit to repeat yet.
  SameAsLastTimeProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'sameAsLastTimeProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$sameAsLastTimeHash();

  @$internal
  @override
  $FutureProviderElement<SameAsLastTime?> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<SameAsLastTime?> create(Ref ref) {
    return sameAsLastTime(ref);
  }
}

String _$sameAsLastTimeHash() => r'bea2998087ddcdb93a22decb87515744e50c45a0';

/// Styles with my favourites marked.

@ProviderFor(StyleFavourites)
final styleFavouritesProvider = StyleFavouritesProvider._();

/// Styles with my favourites marked.
final class StyleFavouritesProvider
    extends $AsyncNotifierProvider<StyleFavourites, List<HairStyle>> {
  /// Styles with my favourites marked.
  StyleFavouritesProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'styleFavouritesProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$styleFavouritesHash();

  @$internal
  @override
  StyleFavourites create() => StyleFavourites();
}

String _$styleFavouritesHash() => r'ef7034a761ef64e73c6825f2ea0741375426cfa4';

/// Styles with my favourites marked.

abstract class _$StyleFavourites extends $AsyncNotifier<List<HairStyle>> {
  FutureOr<List<HairStyle>> build();
  @$mustCallSuper
  @override
  WhenComplete runBuild() {
    final ref = this.ref as $Ref<AsyncValue<List<HairStyle>>, List<HairStyle>>;
    final element =
        ref.element
            as $ClassProviderElement<
              AnyNotifier<AsyncValue<List<HairStyle>>, List<HairStyle>>,
              AsyncValue<List<HairStyle>>,
              Object?,
              Object?
            >;
    return element.handleCreate(ref, build);
  }
}

/// My photo consent at this salon.

@ProviderFor(PhotoConsentSetting)
final photoConsentSettingProvider = PhotoConsentSettingProvider._();

/// My photo consent at this salon.
final class PhotoConsentSettingProvider
    extends $AsyncNotifierProvider<PhotoConsentSetting, PhotoConsent> {
  /// My photo consent at this salon.
  PhotoConsentSettingProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'photoConsentSettingProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$photoConsentSettingHash();

  @$internal
  @override
  PhotoConsentSetting create() => PhotoConsentSetting();
}

String _$photoConsentSettingHash() =>
    r'bd88c2ea00217725dfb9d49cef6f203390776163';

/// My photo consent at this salon.

abstract class _$PhotoConsentSetting extends $AsyncNotifier<PhotoConsent> {
  FutureOr<PhotoConsent> build();
  @$mustCallSuper
  @override
  WhenComplete runBuild() {
    final ref = this.ref as $Ref<AsyncValue<PhotoConsent>, PhotoConsent>;
    final element =
        ref.element
            as $ClassProviderElement<
              AnyNotifier<AsyncValue<PhotoConsent>, PhotoConsent>,
              AsyncValue<PhotoConsent>,
              Object?,
              Object?
            >;
    return element.handleCreate(ref, build);
  }
}
