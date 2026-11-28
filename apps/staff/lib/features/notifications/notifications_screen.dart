import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/router.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/common/display.dart';
import 'package:smartbarber_staff/features/today/live_updates.dart';
import 'package:smartbarber_staff/features/today/today_providers.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

part 'notifications_screen.g.dart';

/// Unread count for the bell on Today; rechecked when a live booking change arrives.
@riverpod
Future<int> unreadNotifications(Ref ref) async {
  ref.listen(bookingEventsProvider, (_, _) => ref.invalidateSelf());
  return (await ref.watch(notificationRepositoryProvider).unread()).orThrow;
}

/// My notifications in this salon (new bookings, time-off requests and decisions), newest first.
@riverpod
class NotificationFeed extends _$NotificationFeed {
  bool _loadingMore = false;

  @override
  Future<NotificationPage> build() async => (await ref.watch(notificationRepositoryProvider).list()).orThrow;

  Future<void> loadMore() async {
    final page = state.value;
    if (page == null || page.nextCursor == null || _loadingMore) return;
    _loadingMore = true;
    final next = await ref.read(notificationRepositoryProvider).list(cursor: page.nextCursor);
    _loadingMore = false;
    if (next case Ok(:final value)) {
      state = AsyncData(page.copyWith(items: [...page.items, ...value.items], nextCursor: value.nextCursor, unread: value.unread));
    }
  }

  Future<void> open(AppNotification n) async {
    final page = state.value;
    if (page == null || n.read) return;
    state = AsyncData(page.copyWith(items: [for (final i in page.items) i.copyWith(read: i.read || i.id == n.id)], unread: (page.unread - 1).clamp(0, 1 << 30)));
    await ref.read(notificationRepositoryProvider).markRead(n.id);
    ref.invalidate(unreadNotificationsProvider);
  }

  Future<AppFailure?> readAll() async {
    final page = state.value;
    if (page == null) return null;
    final result = await ref.read(notificationRepositoryProvider).markAllRead();
    if (result case Err(:final failure)) return failure;
    state = AsyncData(page.copyWith(items: [for (final i in page.items) i.copyWith(read: true)], unread: 0));
    ref.invalidate(unreadNotificationsProvider);
    return null;
  }
}

/// Server links are app paths: `/booking/{id}` opens the booking from Today, `/me/schedule` my
/// schedule. Links meant for the dashboard (e.g. `/time-off`) stay in the list only.
String? staffLinkPath(String? link) {
  if (link == null) return null;
  final booking = RegExp(r'^/booking/([A-Za-z0-9]+)$').firstMatch(link);
  if (booking != null) return '/today/booking/${booking.group(1)}';
  return link == '/me/schedule' ? link : null;
}

class NotificationsScreen extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final feed = ref.watch(notificationFeedProvider);
    final tz = ref.watch(salonTimezoneProvider);
    final unread = feed.value?.unread ?? 0;

    return Scaffold(
      appBar: AppBar(
        title: Text(l.notificationsTitle),
        actions: [
          if (unread > 0)
            TextButton(
              onPressed: () async {
                final failure = await ref.read(notificationFeedProvider.notifier).readAll();
                if (failure != null && context.mounted) showFailure(context, failure);
              },
              child: Text(l.notificationsReadAll),
            ),
        ],
      ),
      body: AsyncView<NotificationPage>(
        value: feed,
        onRetry: () => ref.invalidate(notificationFeedProvider),
        loading: const Padding(padding: EdgeInsetsDirectional.all(SbSpace.lg), child: SbSkeletonList(lines: 6)),
        isEmpty: (p) => p.items.isEmpty,
        empty: SbEmptyState(icon: Icons.notifications_none_rounded, title: l.notificationsEmptyTitle, body: l.notificationsEmptyBody),
        builder: (context, page) => RefreshIndicator(
          onRefresh: () => ref.refresh(notificationFeedProvider.future),
          child: NotificationListener<ScrollEndNotification>(
            onNotification: (n) {
              if (n.metrics.extentAfter < 200) unawaited(ref.read(notificationFeedProvider.notifier).loadMore());
              return false;
            },
            child: ListView.separated(
              itemCount: page.items.length,
              separatorBuilder: (_, _) => const Divider(height: 1),
              itemBuilder: (context, i) {
                final n = page.items[i];
                final at = n.createdAt;
                return SbNotificationTile(
                  title: n.title,
                  body: n.body,
                  time: at == null ? '' : '${SbZonedTime.day(at, tz, context.lang)} · ${SbZonedTime.time(at, tz, context.lang)}',
                  read: n.read,
                  icon: n.event == 'staff.new_booking' ? Icons.event_available_outlined : Icons.beach_access_outlined,
                  onTap: () {
                    unawaited(ref.read(notificationFeedProvider.notifier).open(n));
                    final path = staffLinkPath(n.link);
                    if (path != null) unawaited(ref.read(routerProvider).push<void>(path));
                  },
                );
              },
            ),
          ),
        ),
      ),
    );
  }
}
