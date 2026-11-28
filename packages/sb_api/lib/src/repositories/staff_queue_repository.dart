import 'package:dio/dio.dart';
import 'package:sb_api/src/envelope.dart';
import 'package:sb_api/src/models/smart.dart';
import 'package:sb_core/sb_core.dart';

/// The walk-in board in the staff app. Who may do what (barbers: their own chair) is enforced by
/// the server; estimates and order come from it after every action.
class StaffQueueRepository {
  const new(this._api);

  final Dio _api;

  Future<Result<QueueBoard>> board(String branch) => Result.guard(() async {
    return QueueBoard.fromJson(envelopeData(await _api.get<dynamic>('/staff/queue', queryParameters: {'branch': branch})));
  });

  Future<Result<QueueEntry>> addWalkIn({
    required String branch,
    required String name,
    required String phone,
    required List<String> services,
    required String idempotencyKey,
    String? barber,
    String priority = 'normal',
  }) => Result.guard(() async {
    final res = await _api.post<dynamic>(
      '/staff/queue',
      data: {'branch': branch, 'name': name, 'phone': phone, 'services': services, 'barber': ?barber, 'priority': priority},
      options: Idempotency.options(idempotencyKey),
    );
    return QueueEntry.fromJson(envelopeData(res));
  });

  /// Null when nobody in line can be served by that barber.
  Future<Result<QueueEntry?>> callNext({required String branch, required String idempotencyKey, String? barber}) => Result.guard(() async {
    final data = (await _api.post<dynamic>('/staff/queue/call-next', data: {'branch': branch, 'barber': ?barber}, options: Idempotency.options(idempotencyKey))).data;
    final body = data is Map ? data['data'] : null;
    return body is Map<String, Object?> && body.isNotEmpty ? QueueEntry.fromJson(body) : null;
  });

  Future<Result<QueueEntry>> call(String entry, {String? barber}) => _post(entry, 'call', {'barber': ?barber});

  Future<Result<QueueEntry>> assign(String entry, String? barber) => _post(entry, 'assign', {'barber': barber});

  Future<Result<QueueEntry>> start(String entry) => _post(entry, 'start', const {});

  Future<Result<QueueEntry>> finish(String entry) => _post(entry, 'finish', const {});

  Future<Result<QueueEntry>> markLeft(String entry) => _post(entry, 'left', const {});

  /// Moves a waiting walk-in to [position] (1 = front). A [reason] is required and audited.
  Future<Result<QueueEntry>> reorder(String entry, {required int position, required String reason}) =>
      _post(entry, 'reorder', {'position': position, 'reason': reason});

  Future<Result<QueueEntry>> _post(String entry, String action, Map<String, Object?> body) => Result.guard(() async {
    return QueueEntry.fromJson(envelopeData(await _api.post<dynamic>('/staff/queue/$entry/$action', data: body)));
  });
}
