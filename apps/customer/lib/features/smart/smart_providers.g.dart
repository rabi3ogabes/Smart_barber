// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'smart_providers.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning

@ProviderFor(smartRepository)
final smartRepositoryProvider = SmartRepositoryProvider._();

final class SmartRepositoryProvider
    extends
        $FunctionalProvider<SmartRepository, SmartRepository, SmartRepository>
    with $Provider<SmartRepository> {
  SmartRepositoryProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'smartRepositoryProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$smartRepositoryHash();

  @$internal
  @override
  $ProviderElement<SmartRepository> $createElement($ProviderPointer pointer) =>
      $ProviderElement(pointer);

  @override
  SmartRepository create(Ref ref) {
    return smartRepository(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(SmartRepository value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<SmartRepository>(value),
    );
  }
}

String _$smartRepositoryHash() => r'9102b30c0a1f44255f17e2f4e9cef19117f12585';

/// "Time for your next cut?" — null when the server has no prediction for me yet.

@ProviderFor(rebookingInsight)
final rebookingInsightProvider = RebookingInsightProvider._();

/// "Time for your next cut?" — null when the server has no prediction for me yet.

final class RebookingInsightProvider
    extends
        $FunctionalProvider<
          AsyncValue<RebookingInsight?>,
          RebookingInsight?,
          FutureOr<RebookingInsight?>
        >
    with
        $FutureModifier<RebookingInsight?>,
        $FutureProvider<RebookingInsight?> {
  /// "Time for your next cut?" — null when the server has no prediction for me yet.
  RebookingInsightProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'rebookingInsightProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$rebookingInsightHash();

  @$internal
  @override
  $FutureProviderElement<RebookingInsight?> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<RebookingInsight?> create(Ref ref) {
    return rebookingInsight(ref);
  }
}

String _$rebookingInsightHash() => r'c973a0299af04e211ccd01d42fe367ccd5fda439';

/// My place in a line (if any) and the wait at each branch. Kept fresh by live events on my
/// private channel and a slow poll while someone is watching.

@ProviderFor(queueOverview)
final queueOverviewProvider = QueueOverviewProvider._();

/// My place in a line (if any) and the wait at each branch. Kept fresh by live events on my
/// private channel and a slow poll while someone is watching.

final class QueueOverviewProvider
    extends
        $FunctionalProvider<
          AsyncValue<QueueOverview>,
          QueueOverview,
          FutureOr<QueueOverview>
        >
    with $FutureModifier<QueueOverview>, $FutureProvider<QueueOverview> {
  /// My place in a line (if any) and the wait at each branch. Kept fresh by live events on my
  /// private channel and a slow poll while someone is watching.
  QueueOverviewProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'queueOverviewProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$queueOverviewHash();

  @$internal
  @override
  $FutureProviderElement<QueueOverview> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<QueueOverview> create(Ref ref) {
    return queueOverview(ref);
  }
}

String _$queueOverviewHash() => r'9e917401c56882af72c3f8ffef8508018555a7fe';

/// The wait if I joined now with these services ([services] = [servicesKey]).

@ProviderFor(queueEstimate)
final queueEstimateProvider = QueueEstimateFamily._();

/// The wait if I joined now with these services ([services] = [servicesKey]).

final class QueueEstimateProvider
    extends
        $FunctionalProvider<
          AsyncValue<QueueEstimate>,
          QueueEstimate,
          FutureOr<QueueEstimate>
        >
    with $FutureModifier<QueueEstimate>, $FutureProvider<QueueEstimate> {
  /// The wait if I joined now with these services ([services] = [servicesKey]).
  QueueEstimateProvider._({
    required QueueEstimateFamily super.from,
    required (String, String) super.argument,
  }) : super(
         retry: null,
         name: r'queueEstimateProvider',
         isAutoDispose: true,
         dependencies: null,
         $allTransitiveDependencies: null,
       );

  @override
  String debugGetCreateSourceHash() => _$queueEstimateHash();

  @override
  String toString() {
    return r'queueEstimateProvider'
        ''
        '$argument';
  }

  @$internal
  @override
  $FutureProviderElement<QueueEstimate> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<QueueEstimate> create(Ref ref) {
    final argument = this.argument as (String, String);
    return queueEstimate(ref, argument.$1, argument.$2);
  }

  @override
  bool operator ==(Object other) {
    return other is QueueEstimateProvider && other.argument == argument;
  }

  @override
  int get hashCode {
    return argument.hashCode;
  }
}

String _$queueEstimateHash() => r'd556da794ac25fe449f5db298095add40d2f2978';

/// The wait if I joined now with these services ([services] = [servicesKey]).

final class QueueEstimateFamily extends $Family
    with $FunctionalFamilyOverride<FutureOr<QueueEstimate>, (String, String)> {
  QueueEstimateFamily._()
    : super(
        retry: null,
        name: r'queueEstimateProvider',
        dependencies: null,
        $allTransitiveDependencies: null,
        isAutoDispose: true,
      );

  /// The wait if I joined now with these services ([services] = [servicesKey]).

  QueueEstimateProvider call(String branch, String services) =>
      QueueEstimateProvider._(argument: (branch, services), from: this);

  @override
  String toString() => r'queueEstimateProvider';
}

/// Barbers for this booking with a match and its reasons ([services] = [servicesKey]; empty for
/// bundles-only selections).

@ProviderFor(barberMatches)
final barberMatchesProvider = BarberMatchesFamily._();

/// Barbers for this booking with a match and its reasons ([services] = [servicesKey]; empty for
/// bundles-only selections).

final class BarberMatchesProvider
    extends
        $FunctionalProvider<
          AsyncValue<List<BarberMatch>>,
          List<BarberMatch>,
          FutureOr<List<BarberMatch>>
        >
    with
        $FutureModifier<List<BarberMatch>>,
        $FutureProvider<List<BarberMatch>> {
  /// Barbers for this booking with a match and its reasons ([services] = [servicesKey]; empty for
  /// bundles-only selections).
  BarberMatchesProvider._({
    required BarberMatchesFamily super.from,
    required (String, String) super.argument,
  }) : super(
         retry: null,
         name: r'barberMatchesProvider',
         isAutoDispose: true,
         dependencies: null,
         $allTransitiveDependencies: null,
       );

  @override
  String debugGetCreateSourceHash() => _$barberMatchesHash();

  @override
  String toString() {
    return r'barberMatchesProvider'
        ''
        '$argument';
  }

  @$internal
  @override
  $FutureProviderElement<List<BarberMatch>> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<List<BarberMatch>> create(Ref ref) {
    final argument = this.argument as (String, String);
    return barberMatches(ref, argument.$1, argument.$2);
  }

  @override
  bool operator ==(Object other) {
    return other is BarberMatchesProvider && other.argument == argument;
  }

  @override
  int get hashCode {
    return argument.hashCode;
  }
}

String _$barberMatchesHash() => r'5f0ca8c7b80f137d9b09bcdd6c8a65e60a6b9c1e';

/// Barbers for this booking with a match and its reasons ([services] = [servicesKey]; empty for
/// bundles-only selections).

final class BarberMatchesFamily extends $Family
    with
        $FunctionalFamilyOverride<
          FutureOr<List<BarberMatch>>,
          (String, String)
        > {
  BarberMatchesFamily._()
    : super(
        retry: null,
        name: r'barberMatchesProvider',
        dependencies: null,
        $allTransitiveDependencies: null,
        isAutoDispose: true,
      );

  /// Barbers for this booking with a match and its reasons ([services] = [servicesKey]; empty for
  /// bundles-only selections).

  BarberMatchesProvider call(String branch, String services) =>
      BarberMatchesProvider._(argument: (branch, services), from: this);

  @override
  String toString() => r'barberMatchesProvider';
}

/// Reverb for the signed-in customer: my private channel only. Null without a realtime server
/// (screens then poll and support pull-to-refresh).

@ProviderFor(customerRealtime)
final customerRealtimeProvider = CustomerRealtimeProvider._();

/// Reverb for the signed-in customer: my private channel only. Null without a realtime server
/// (screens then poll and support pull-to-refresh).

final class CustomerRealtimeProvider
    extends
        $FunctionalProvider<
          AsyncValue<RealtimeClient?>,
          RealtimeClient?,
          FutureOr<RealtimeClient?>
        >
    with $FutureModifier<RealtimeClient?>, $FutureProvider<RealtimeClient?> {
  /// Reverb for the signed-in customer: my private channel only. Null without a realtime server
  /// (screens then poll and support pull-to-refresh).
  CustomerRealtimeProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'customerRealtimeProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$customerRealtimeHash();

  @$internal
  @override
  $FutureProviderElement<RealtimeClient?> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<RealtimeClient?> create(Ref ref) {
    return customerRealtime(ref);
  }
}

String _$customerRealtimeHash() => r'06a89277999890325fac2b3e65fe531302e8707a';
