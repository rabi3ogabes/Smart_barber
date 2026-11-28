import 'package:dio/dio.dart';
import 'package:sb_api/src/envelope.dart';
import 'package:sb_api/src/models/smart.dart';
import 'package:sb_core/sb_core.dart';

/// Smart features for the customer app: barber matches for a booking, "time for your next cut?",
/// and the walk-in queue. Predictions, scores, places and estimates are all the server's.
class SmartRepository {
  const new(this._api);

  final Dio _api;

  Future<Result<List<BarberMatch>>> barberMatches({required String salon, required String branch, required List<String> services, String? date}) =>
      Result.guard(() async {
        final res = await _api.get<dynamic>('/customer/barber-matches', queryParameters: {'salon': salon, 'branch': branch, 'services[]': services, 'date': ?date});
        return envelopeList(res).map(BarberMatch.fromJson).toList();
      });

  /// Null when the server has no prediction for me yet.
  Future<Result<RebookingInsight?>> rebooking(String salon) => Result.guard(() async {
    final data = (await _api.get<dynamic>('/customer/rebooking', queryParameters: {'salon': salon})).data;
    final body = data is Map ? data['data'] : null;
    return body is Map<String, Object?> && body.isNotEmpty ? RebookingInsight.fromJson(body) : null;
  });

  /// "Remind me later".
  Future<Result<RebookingInsight?>> snooze(String salon, {int? days}) => Result.guard(() async {
    final data = (await _api.post<dynamic>('/customer/rebooking/snooze', queryParameters: {'salon': salon}, data: {'days': ?days})).data;
    final body = data is Map ? data['data'] : null;
    return body is Map<String, Object?> && body.isNotEmpty ? RebookingInsight.fromJson(body) : null;
  });

  Future<Result<QueueOverview>> queue(String salon) => Result.guard(() async {
    return QueueOverview.fromJson(envelopeData(await _api.get<dynamic>('/customer/queue', queryParameters: {'salon': salon})));
  });

  Future<Result<QueueEstimate>> estimate(String salon, {required String branch, required List<String> services}) => Result.guard(() async {
    final res = await _api.get<dynamic>('/customer/queue/estimate', queryParameters: {'salon': salon, 'branch': branch, 'services[]': services});
    return QueueEstimate.fromJson(envelopeData(res));
  });

  /// [idempotencyKey] is reused if the same join is retried (rule 6).
  Future<Result<QueueEntry>> join(String salon, {required String branch, required List<String> services, required String idempotencyKey, String? barber}) =>
      Result.guard(() async {
        final res = await _api.post<dynamic>(
          '/customer/queue',
          queryParameters: {'salon': salon},
          data: {'branch': branch, 'services': services, 'barber': ?barber},
          options: Idempotency.options(idempotencyKey),
        );
        return QueueEntry.fromJson(envelopeData(res));
      });

  Future<Result<QueueEntry>> leave(String salon, String entry) => Result.guard(() async {
    return QueueEntry.fromJson(envelopeData(await _api.delete<dynamic>('/customer/queue/$entry', queryParameters: {'salon': salon})));
  });
}
