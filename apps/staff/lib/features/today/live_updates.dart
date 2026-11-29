import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_core/sb_core.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/session.dart';

part 'live_updates.g.dart';

/// Reverb connection for the signed-in staff member: one private channel per branch they work in
/// (the server authorises each). Null when the server has no realtime driver or nobody is signed
/// in — screens then rely on pull-to-refresh.
@Riverpod(keepAlive: true)
Future<RealtimeClient?> realtime(Ref ref) async {
  final session = ref.watch(staffSessionProvider).value;
  if (session is! StaffSignedInState || session.me.salon == null) return null;
  final config = switch (await ref.watch(metaRepositoryProvider).appConfig()) {
    Ok(:final value) => value.realtime,
    Err() => null,
  };
  if (config == null) return null;
  final dio = ref.watch(apiDioProvider);
  final client = RealtimeClient.forReverb(
    scheme: config.scheme,
    host: config.host,
    port: config.port,
    key: config.key,
    authorize: (socketId, channel) async {
      final res = await dio.post<dynamic>('/staff/broadcasting/auth', data: {'socket_id': socketId, 'channel_name': channel});
      final body = res.data;
      return body is Map ? '${body['auth']}' : throw StateError('No auth');
    },
  );
  for (final branch in session.me.branches) {
    client.subscribe('salon.${session.me.salon!.id}.branch.${branch.id}');
  }
  ref.onDispose(client.dispose);
  return client;
}

/// Booking changes in the staff member's branches (ids only; screens refetch).
@Riverpod(keepAlive: true)
Stream<RealtimeEvent> bookingEvents(Ref ref) async* {
  final client = await ref.watch(realtimeProvider.future);
  if (client == null) return;
  yield* client.events.where((e) => e.name == 'booking.changed' || e.name == RealtimeEvent.restored);
}

/// Walk-in queue and booking changes in the staff member's branches (the board refetches).
@Riverpod(keepAlive: true)
Stream<RealtimeEvent> queueEvents(Ref ref) async* {
  final client = await ref.watch(realtimeProvider.future);
  if (client == null) return;
  yield* client.events.where((e) => e.name == 'queue.changed' || e.name == 'booking.changed' || e.name == RealtimeEvent.restored);
}
