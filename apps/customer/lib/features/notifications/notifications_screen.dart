import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/app/current_salon.dart';
import 'package:smartbarber_customer/app/providers.dart';
import 'package:smartbarber_customer/app/router.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';
import 'package:smartbarber_customer/features/common/display.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

part 'notifications_screen.g.dart';

/// Unread count for the bell on Home, for the current salon.
@riverpod
Future<int> unreadNotifications(Ref ref) async {
  final salon = ref.watch(currentSalonProvider);
  if (salon == null) return 0;
  return (await ref.watch(notificationRepositoryProvider).unread(salon: salon.slug)).orThrow;
}

/// My notification centre at the current salon, newest first, loaded page by page.
@riverpod
class NotificationFeed extends _$NotificationFeed {
  bool _loadingMore = false;

  String? get _salon => ref.read(currentSalonProvider)?.slug;

  @override
  Future<NotificationPage> build() async {
    final salon = ref.watch(currentSalonProvider);
    if (salon == null) return const NotificationPage(items: []);
    return (await ref.watch(notificationRepositoryProvider).list(salon: salon.slug)).orThrow;
  }

  Future<void> loadMore() async {
    final page = state.value;
    if (page == null || page.nextCursor == null || _loadingMore) return;
    _loadingMore = true;
    final next = await ref.read(notificationRepositoryProvider).list(salon: _salon, cursor: page.nextCursor);
    _loadingMore = false;
    if (next case Ok(:final value)) {
      state = AsyncData(page.copyWith(items: [...page.items, ...value.items], nextCursor: value.nextCursor, unread: value.unread));
    }
  }

  /// Marks one read locally at once; the server confirms.
  Future<void> open(AppNotification n) async {
    final page = state.value;
    if (page == null || n.read) return;
    state = AsyncData(page.copyWith(items: [for (final i in page.items) i.copyWith(read: i.read || i.id == n.id)], unread: (page.unread - 1).clamp(0, 1 << 30)));
    await ref.read(notificationRepositoryProvider).markRead(n.id, salon: _salon);
    ref.invalidate(unreadNotificationsProvider);
  }

  Future<AppFailure?> readAll() async {
    final page = state.value;
    if (page == null) return null;
    final result = await ref.read(notificationRepositoryProvider).markAllRead(salon: _salon);
    if (result case Err(:final failure)) return failure;
    state = AsyncData(page.copyWith(items: [for (final i in page.items) i.copyWith(read: true)], unread: 0));
    ref.invalidate(unreadNotificationsProvider);
    return null;
  }
}

IconData notificationIcon(String event) => switch (event.split('.').first) {
  'booking' => Icons.event_available_outlined,
  'queue' => Icons.groups_outlined,
  'smart' => Icons.content_cut_rounded,
  'membership' => Icons.card_membership_outlined,
  'loyalty' => Icons.redeem_outlined,
  'pos' => Icons.receipt_long_outlined,
  'marketing' => Icons.local_offer_outlined,
  _ => Icons.notifications_none_rounded,
};

class NotificationsScreen extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final feed = ref.watch(notificationFeedProvider);
    final unread = feed.value?.unread ?? 0;
    final fmt = DateFormat.MMMd(context.lang == 'ar' ? 'ar' : 'en_GB').add_Hm();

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
                return SbNotificationTile(
                  title: n.title,
                  body: n.body,
                  time: n.createdAt == null ? '' : fmt.format(n.createdAt!.toLocal()),
                  read: n.read,
                  icon: notificationIcon(n.event),
                  onTap: () {
                    unawaited(ref.read(notificationFeedProvider.notifier).open(n));
                    final path = deepLinkPath(n.link);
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

/// `smartbarber://booking/{id}` → `/booking/{id}`. Only the app's own scheme is followed.
String? deepLinkPath(String? link) {
  final uri = link == null ? null : Uri.tryParse(link);
  if (uri == null || uri.scheme != 'smartbarber' || uri.host.isEmpty) return null;
  return '/${uri.host}${uri.path}';
}
