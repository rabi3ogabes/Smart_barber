// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'ai_studio_providers.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning

@ProviderFor(aiStudioRepository)
final aiStudioRepositoryProvider = AiStudioRepositoryProvider._();

final class AiStudioRepositoryProvider
    extends
        $FunctionalProvider<
          AiStudioRepository,
          AiStudioRepository,
          AiStudioRepository
        >
    with $Provider<AiStudioRepository> {
  AiStudioRepositoryProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'aiStudioRepositoryProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$aiStudioRepositoryHash();

  @$internal
  @override
  $ProviderElement<AiStudioRepository> $createElement(
    $ProviderPointer pointer,
  ) => $ProviderElement(pointer);

  @override
  AiStudioRepository create(Ref ref) {
    return aiStudioRepository(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(AiStudioRepository value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<AiStudioRepository>(value),
    );
  }
}

String _$aiStudioRepositoryHash() =>
    r'a1c79ca6dc217494dbd11cdd4fe6822c5fc458f8';

/// My allowance, my last photos and saved styles at this salon.

@ProviderFor(studioOverview)
final studioOverviewProvider = StudioOverviewProvider._();

/// My allowance, my last photos and saved styles at this salon.

final class StudioOverviewProvider
    extends
        $FunctionalProvider<
          AsyncValue<StudioOverview>,
          StudioOverview,
          FutureOr<StudioOverview>
        >
    with $FutureModifier<StudioOverview>, $FutureProvider<StudioOverview> {
  /// My allowance, my last photos and saved styles at this salon.
  StudioOverviewProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'studioOverviewProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$studioOverviewHash();

  @$internal
  @override
  $FutureProviderElement<StudioOverview> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<StudioOverview> create(Ref ref) {
    return studioOverview(ref);
  }
}

String _$studioOverviewHash() => r'791803c630df07ded079219fedbf71ae0f7eb712';

/// The salon's styles and the length / fade / colour choices.

@ProviderFor(studioOptions)
final studioOptionsProvider = StudioOptionsProvider._();

/// The salon's styles and the length / fade / colour choices.

final class StudioOptionsProvider
    extends
        $FunctionalProvider<
          AsyncValue<StudioOptions>,
          StudioOptions,
          FutureOr<StudioOptions>
        >
    with $FutureModifier<StudioOptions>, $FutureProvider<StudioOptions> {
  /// The salon's styles and the length / fade / colour choices.
  StudioOptionsProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'studioOptionsProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$studioOptionsHash();

  @$internal
  @override
  $FutureProviderElement<StudioOptions> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<StudioOptions> create(Ref ref) {
    return studioOptions(ref);
  }
}

String _$studioOptionsHash() => r'03b2ca8722291bd1188ab687a1790b5539ce16f0';

@ProviderFor(StudioFlow)
final studioFlowProvider = StudioFlowProvider._();

final class StudioFlowProvider
    extends $NotifierProvider<StudioFlow, StudioFlowState> {
  StudioFlowProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'studioFlowProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$studioFlowHash();

  @$internal
  @override
  StudioFlow create() => StudioFlow();

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(StudioFlowState value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<StudioFlowState>(value),
    );
  }
}

String _$studioFlowHash() => r'731fb1f3195be6c8c75d33bccd74011d9828f08f';

abstract class _$StudioFlow extends $Notifier<StudioFlowState> {
  StudioFlowState build();
  @$mustCallSuper
  @override
  WhenComplete runBuild() {
    final ref = this.ref as $Ref<StudioFlowState, StudioFlowState>;
    final element =
        ref.element
            as $ClassProviderElement<
              AnyNotifier<StudioFlowState, StudioFlowState>,
              StudioFlowState,
              Object?,
              Object?
            >;
    return element.handleCreate(ref, build);
  }
}

/// "Which style suits me?" answers → suggestions from the salon's styles.

@ProviderFor(styleRecommendation)
final styleRecommendationProvider = StyleRecommendationFamily._();

/// "Which style suits me?" answers → suggestions from the salon's styles.

final class StyleRecommendationProvider
    extends
        $FunctionalProvider<
          AsyncValue<StyleRecommendation>,
          StyleRecommendation,
          FutureOr<StyleRecommendation>
        >
    with
        $FutureModifier<StyleRecommendation>,
        $FutureProvider<StyleRecommendation> {
  /// "Which style suits me?" answers → suggestions from the salon's styles.
  StyleRecommendationProvider._({
    required StyleRecommendationFamily super.from,
    required (String, String, String) super.argument,
  }) : super(
         retry: null,
         name: r'styleRecommendationProvider',
         isAutoDispose: true,
         dependencies: null,
         $allTransitiveDependencies: null,
       );

  @override
  String debugGetCreateSourceHash() => _$styleRecommendationHash();

  @override
  String toString() {
    return r'styleRecommendationProvider'
        ''
        '$argument';
  }

  @$internal
  @override
  $FutureProviderElement<StyleRecommendation> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<StyleRecommendation> create(Ref ref) {
    final argument = this.argument as (String, String, String);
    return styleRecommendation(ref, argument.$1, argument.$2, argument.$3);
  }

  @override
  bool operator ==(Object other) {
    return other is StyleRecommendationProvider && other.argument == argument;
  }

  @override
  int get hashCode {
    return argument.hashCode;
  }
}

String _$styleRecommendationHash() =>
    r'9d91ae88802a814b991fe4a57cf450ca4cbf1b45';

/// "Which style suits me?" answers → suggestions from the salon's styles.

final class StyleRecommendationFamily extends $Family
    with
        $FunctionalFamilyOverride<
          FutureOr<StyleRecommendation>,
          (String, String, String)
        > {
  StyleRecommendationFamily._()
    : super(
        retry: null,
        name: r'styleRecommendationProvider',
        dependencies: null,
        $allTransitiveDependencies: null,
        isAutoDispose: true,
      );

  /// "Which style suits me?" answers → suggestions from the salon's styles.

  StyleRecommendationProvider call(
    String maintenance,
    String length,
    String vibe,
  ) => StyleRecommendationProvider._(
    argument: (maintenance, length, vibe),
    from: this,
  );

  @override
  String toString() => r'styleRecommendationProvider';
}
