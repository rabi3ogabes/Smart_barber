// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'notifications_screen.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning
/// Unread count for the bell on Home, for the current salon.

@ProviderFor(unreadNotifications)
final unreadNotificationsProvider = UnreadNotificationsProvider._();

/// Unread count for the bell on Home, for the current salon.

final class UnreadNotificationsProvider
    extends $FunctionalProvider<AsyncValue<int>, int, FutureOr<int>>
    with $FutureModifier<int>, $FutureProvider<int> {
  /// Unread count for the bell on Home, for the current salon.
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
    r'f587de472a8043e74b32edb32dd18109569f999c';

/// My notification centre at the current salon, newest first, loaded page by page.

@ProviderFor(NotificationFeed)
final notificationFeedProvider = NotificationFeedProvider._();

/// My notification centre at the current salon, newest first, loaded page by page.
final class NotificationFeedProvider
    extends $AsyncNotifierProvider<NotificationFeed, NotificationPage> {
  /// My notification centre at the current salon, newest first, loaded page by page.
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

String _$notificationFeedHash() => r'28bc3b74746e6a85c9ac603939a73c9b90950a51';

/// My notification centre at the current salon, newest first, loaded page by page.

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
