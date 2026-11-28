import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/session.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/today/live_updates.dart';

part 'queue_providers.g.dart';

@Riverpod(keepAlive: true)
StaffQueueRepository staffQueueRepository(Ref ref) => StaffQueueRepository(ref.watch(apiDioProvider));

/// The branch whose line is shown (the first of mine until I pick another).
@riverpod
class QueueBranchChoice extends _$QueueBranchChoice {
  @override
  String? build() {
    final session = ref.watch(staffSessionProvider).value;
    return session is StaffSignedInState ? session.me.branches.firstOrNull?.id : null;
  }

  String? get selected => state;

  set selected(String? id) => state = id;
}

/// How often the board refreshes without a live event.
final queueBoardPollProvider = Provider<Duration>((ref) => const Duration(seconds: 30));

/// The board: refetched on every live queue or booking change, and on a slow poll.
@riverpod
Future<QueueBoard?> queueBoard(Ref ref) async {
  final branch = ref.watch(queueBranchChoiceProvider);
  if (branch == null) return null;
  ref.listen(queueEventsProvider, (_, _) => ref.invalidateSelf());
  final timer = Timer(ref.watch(queueBoardPollProvider), ref.invalidateSelf);
  ref.onDispose(timer.cancel);
  return (await ref.watch(staffQueueRepositoryProvider).board(branch)).orThrow;
}

/// The branch's services, for adding a walk-in.
@riverpod
Future<ServiceMenu> queueMenu(Ref ref, String branch) async => (await ref.watch(catalogRepositoryProvider).menu(branch)).orThrow;
