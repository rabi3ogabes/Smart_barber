import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:smartbarber_customer/app/current_salon.dart';
import 'package:smartbarber_customer/app/providers.dart';
import 'package:smartbarber_customer/app/session.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';

part 'smart_providers.g.dart';

@riverpod
SmartRepository smartRepository(Ref ref) => SmartRepository(ref.watch(apiDioProvider));

String _salon(Ref ref) => ref.watch(currentSalonProvider)?.slug ?? (throw StateError('No salon selected'));

/// "Time for your next cut?" — null when the server has no prediction for me yet.
@riverpod
Future<RebookingInsight?> rebookingInsight(Ref ref) async => (await ref.watch(smartRepositoryProvider).rebooking(_salon(ref))).orThrow;

/// "Remind me later": hides the card until the snooze ends. Returns the failure, if any.
Future<AppFailure?> snoozeRebooking(WidgetRef ref) async {
  final salon = ref.read(currentSalonProvider)?.slug;
  if (salon == null) return null;
  final result = await ref.read(smartRepositoryProvider).snooze(salon);
  ref.invalidate(rebookingInsightProvider);
  return switch (result) {
    Ok() => null,
    Err(:final failure) => failure,
  };
}

/// How often the queue screen refreshes without a live event.
final queuePollProvider = Provider<Duration>((ref) => const Duration(seconds: 30));

/// My place in a line (if any) and the wait at each branch. Kept fresh by live events on my
/// private channel and a slow poll while someone is watching.
@riverpod
Future<QueueOverview> queueOverview(Ref ref) async {
  final timer = Timer(ref.watch(queuePollProvider), ref.invalidateSelf);
  ref.onDispose(timer.cancel);
  final sub = ref.watch(customerRealtimeProvider).value?.events.where((e) => e.name == 'queue.updated' || e.name == RealtimeEvent.restored).listen((_) => ref.invalidateSelf());
  ref.onDispose(() => sub?.cancel());
  return (await ref.watch(smartRepositoryProvider).queue(_salon(ref))).orThrow;
}

/// Family key for a set of services (families need value equality; a List has none).
String servicesKey(Iterable<String> ids) => (ids.toList()..sort()).join(',');

List<String> _ids(String key) => key.isEmpty ? const [] : key.split(',');

/// The wait if I joined now with these services ([services] = [servicesKey]).
@riverpod
Future<QueueEstimate> queueEstimate(Ref ref, String branch, String services) async =>
    (await ref.watch(smartRepositoryProvider).estimate(_salon(ref), branch: branch, services: _ids(services))).orThrow;

/// Barbers for this booking with a match and its reasons ([services] = [servicesKey]; empty for
/// bundles-only selections).
@riverpod
Future<List<BarberMatch>> barberMatches(Ref ref, String branch, String services) async {
  if (services.isEmpty) return const [];
  return (await ref.watch(smartRepositoryProvider).barberMatches(salon: _salon(ref), branch: branch, services: _ids(services))).orThrow;
}

/// Reverb for the signed-in customer: my private channel only. Null without a realtime server
/// (screens then poll and support pull-to-refresh).
@Riverpod(keepAlive: true)
Future<RealtimeClient?> customerRealtime(Ref ref) async {
  final session = ref.watch(customerSessionProvider).value;
  if (session is! SignedIn) return null;
  final dio = ref.watch(apiDioProvider);
  final config = switch (await MetaRepository(dio).appConfig()) {
    Ok(:final value) => value.realtime,
    Err() => null,
  };
  if (config == null) return null;
  final client = RealtimeClient.forReverb(
    scheme: config.scheme,
    host: config.host,
    port: config.port,
    key: config.key,
    authorize: (socketId, channel) async {
      final res = await dio.post<dynamic>('/customer/broadcasting/auth', data: {'socket_id': socketId, 'channel_name': channel});
      final body = res.data;
      return body is Map ? '${body['auth']}' : throw StateError('No auth');
    },
  )..subscribe('customer.${session.account.id}');
  ref.onDispose(client.dispose);
  return client;
}
