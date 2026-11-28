// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'today_providers.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning
/// The salon's time zone (falls back to Qatar).

@ProviderFor(salonTimezone)
final salonTimezoneProvider = SalonTimezoneProvider._();

/// The salon's time zone (falls back to Qatar).

final class SalonTimezoneProvider
    extends $FunctionalProvider<String, String, String>
    with $Provider<String> {
  /// The salon's time zone (falls back to Qatar).
  SalonTimezoneProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'salonTimezoneProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$salonTimezoneHash();

  @$internal
  @override
  $ProviderElement<String> $createElement($ProviderPointer pointer) =>
      $ProviderElement(pointer);

  @override
  String create(Ref ref) {
    return salonTimezone(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(String value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<String>(value),
    );
  }
}

String _$salonTimezoneHash() => r'f5ac77466765469c133bf841cb55eb329aaa682f';

/// Today's bookings the signed-in user may see (a barber: their own — decided by the server).
/// Refetches on every live booking change.

@ProviderFor(todayBookings)
final todayBookingsProvider = TodayBookingsProvider._();

/// Today's bookings the signed-in user may see (a barber: their own — decided by the server).
/// Refetches on every live booking change.

final class TodayBookingsProvider
    extends
        $FunctionalProvider<
          AsyncValue<List<StaffBooking>>,
          List<StaffBooking>,
          FutureOr<List<StaffBooking>>
        >
    with
        $FutureModifier<List<StaffBooking>>,
        $FutureProvider<List<StaffBooking>> {
  /// Today's bookings the signed-in user may see (a barber: their own — decided by the server).
  /// Refetches on every live booking change.
  TodayBookingsProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'todayBookingsProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$todayBookingsHash();

  @$internal
  @override
  $FutureProviderElement<List<StaffBooking>> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<List<StaffBooking>> create(Ref ref) {
    return todayBookings(ref);
  }
}

String _$todayBookingsHash() => r'dff8f9cbf7e2e851935e3f985c4e1efbaedf7c22';

@ProviderFor(todayRevenue)
final todayRevenueProvider = TodayRevenueProvider._();

final class TodayRevenueProvider
    extends
        $FunctionalProvider<
          AsyncValue<StaffRevenue>,
          StaffRevenue,
          FutureOr<StaffRevenue>
        >
    with $FutureModifier<StaffRevenue>, $FutureProvider<StaffRevenue> {
  TodayRevenueProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'todayRevenueProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$todayRevenueHash();

  @$internal
  @override
  $FutureProviderElement<StaffRevenue> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<StaffRevenue> create(Ref ref) {
    return todayRevenue(ref);
  }
}

String _$todayRevenueHash() => r'a79fe10834185b9dc13b30861f301b4f219ed31b';

@ProviderFor(staffBooking)
final staffBookingProvider = StaffBookingFamily._();

final class StaffBookingProvider
    extends
        $FunctionalProvider<
          AsyncValue<StaffBooking>,
          StaffBooking,
          FutureOr<StaffBooking>
        >
    with $FutureModifier<StaffBooking>, $FutureProvider<StaffBooking> {
  StaffBookingProvider._({
    required StaffBookingFamily super.from,
    required String super.argument,
  }) : super(
         retry: null,
         name: r'staffBookingProvider',
         isAutoDispose: true,
         dependencies: null,
         $allTransitiveDependencies: null,
       );

  @override
  String debugGetCreateSourceHash() => _$staffBookingHash();

  @override
  String toString() {
    return r'staffBookingProvider'
        ''
        '($argument)';
  }

  @$internal
  @override
  $FutureProviderElement<StaffBooking> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<StaffBooking> create(Ref ref) {
    final argument = this.argument as String;
    return staffBooking(ref, argument);
  }

  @override
  bool operator ==(Object other) {
    return other is StaffBookingProvider && other.argument == argument;
  }

  @override
  int get hashCode {
    return argument.hashCode;
  }
}

String _$staffBookingHash() => r'afa629e2f1ca6dafefd2ce6a4b834b59b43a39e9';

final class StaffBookingFamily extends $Family
    with $FunctionalFamilyOverride<FutureOr<StaffBooking>, String> {
  StaffBookingFamily._()
    : super(
        retry: null,
        name: r'staffBookingProvider',
        dependencies: null,
        $allTransitiveDependencies: null,
        isAutoDispose: true,
      );

  StaffBookingProvider call(String id) =>
      StaffBookingProvider._(argument: id, from: this);

  @override
  String toString() => r'staffBookingProvider';
}
