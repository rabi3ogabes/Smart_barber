// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'live_updates.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning
/// Reverb connection for the signed-in staff member: one private channel per branch they work in
/// (the server authorises each). Null when the server has no realtime driver or nobody is signed
/// in — screens then rely on pull-to-refresh.

@ProviderFor(realtime)
final realtimeProvider = RealtimeProvider._();

/// Reverb connection for the signed-in staff member: one private channel per branch they work in
/// (the server authorises each). Null when the server has no realtime driver or nobody is signed
/// in — screens then rely on pull-to-refresh.

final class RealtimeProvider
    extends
        $FunctionalProvider<
          AsyncValue<RealtimeClient?>,
          RealtimeClient?,
          FutureOr<RealtimeClient?>
        >
    with $FutureModifier<RealtimeClient?>, $FutureProvider<RealtimeClient?> {
  /// Reverb connection for the signed-in staff member: one private channel per branch they work in
  /// (the server authorises each). Null when the server has no realtime driver or nobody is signed
  /// in — screens then rely on pull-to-refresh.
  RealtimeProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'realtimeProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$realtimeHash();

  @$internal
  @override
  $FutureProviderElement<RealtimeClient?> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<RealtimeClient?> create(Ref ref) {
    return realtime(ref);
  }
}

String _$realtimeHash() => r'b4c8b35467b9b5ef939ae4fb497ff53e4d9396e5';

/// Booking changes in the staff member's branches (ids only; screens refetch).

@ProviderFor(bookingEvents)
final bookingEventsProvider = BookingEventsProvider._();

/// Booking changes in the staff member's branches (ids only; screens refetch).

final class BookingEventsProvider
    extends
        $FunctionalProvider<
          AsyncValue<RealtimeEvent>,
          RealtimeEvent,
          Stream<RealtimeEvent>
        >
    with $FutureModifier<RealtimeEvent>, $StreamProvider<RealtimeEvent> {
  /// Booking changes in the staff member's branches (ids only; screens refetch).
  BookingEventsProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'bookingEventsProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$bookingEventsHash();

  @$internal
  @override
  $StreamProviderElement<RealtimeEvent> $createElement(
    $ProviderPointer pointer,
  ) => $StreamProviderElement(pointer);

  @override
  Stream<RealtimeEvent> create(Ref ref) {
    return bookingEvents(ref);
  }
}

String _$bookingEventsHash() => r'77f41fe59a1cafe15c9d48751d167a8be02003e5';

/// Walk-in queue and booking changes in the staff member's branches (the board refetches).

@ProviderFor(queueEvents)
final queueEventsProvider = QueueEventsProvider._();

/// Walk-in queue and booking changes in the staff member's branches (the board refetches).

final class QueueEventsProvider
    extends
        $FunctionalProvider<
          AsyncValue<RealtimeEvent>,
          RealtimeEvent,
          Stream<RealtimeEvent>
        >
    with $FutureModifier<RealtimeEvent>, $StreamProvider<RealtimeEvent> {
  /// Walk-in queue and booking changes in the staff member's branches (the board refetches).
  QueueEventsProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'queueEventsProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$queueEventsHash();

  @$internal
  @override
  $StreamProviderElement<RealtimeEvent> $createElement(
    $ProviderPointer pointer,
  ) => $StreamProviderElement(pointer);

  @override
  Stream<RealtimeEvent> create(Ref ref) {
    return queueEvents(ref);
  }
}

String _$queueEventsHash() => r'982e99c980c2a98b8fb7f9231b125948c4648086';
