// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'notifications_screen.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning
/// Unread count for the bell on Today; rechecked when a live booking change arrives.

@ProviderFor(unreadNotifications)
final unreadNotificationsProvider = UnreadNotificationsProvider._();

/// Unread count for the bell on Today; rechecked when a live booking change arrives.

final class UnreadNotificationsProvider
    extends $FunctionalProvider<AsyncValue<int>, int, FutureOr<int>>
    with $FutureModifier<int>, $FutureProvider<int> {
  /// Unread count for the bell on Today; rechecked when a live booking change arrives.
  UnreadNotificationsProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'unreadNotificationsProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$unreadNotificationsHash();

  @$internal
  @override
  $FutureProviderElement<int> $createElement($ProviderPointer pointer) =>
      $FutureProviderElement(pointer);

  @override
  FutureOr<int> create(Ref ref) {
    return unreadNotifications(ref);
  }
}

String _$unreadNotificationsHash() =>
    r'c4da7e51995cd25857dec6d7b1393dd4c29b93e6';

/// My notifications in this salon (new bookings, time-off requests and decisions), newest first.

@ProviderFor(NotificationFeed)
final notificationFeedProvider = NotificationFeedProvider._();

/// My notifications in this salon (new bookings, time-off requests and decisions), newest first.
final class NotificationFeedProvider
    extends $AsyncNotifierProvider<NotificationFeed, NotificationPage> {
  /// My notifications in this salon (new bookings, time-off requests and decisions), newest first.
  NotificationFeedProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'notificationFeedProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$notificationFeedHash();

  @$internal
  @override
  NotificationFeed create() => NotificationFeed();
}

String _$notificationFeedHash() => r'8c2968d178b28067ed7697b52105ee9cb2c5f3cf';

/// My notifications in this salon (new bookings, time-off requests and decisions), newest first.

abstract class _$NotificationFeed extends $AsyncNotifier<NotificationPage> {
  FutureOr<NotificationPage> build();
  @$mustCallSuper
  @override
  WhenComplete runBuild() {
    final ref =
        this.ref as $Ref<AsyncValue<NotificationPage>, NotificationPage>;
    final element =
        ref.element
            as $ClassProviderElement<
              AnyNotifier<AsyncValue<NotificationPage>, NotificationPage>,
              AsyncValue<NotificationPage>,
              Object?,
              Object?
            >;
    return element.handleCreate(ref, build);
  }
}
