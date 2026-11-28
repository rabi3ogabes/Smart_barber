import 'package:dio/dio.dart';
import 'package:sb_api/src/envelope.dart';
import 'package:sb_api/src/models/ai_studio.dart';
import 'package:sb_core/sb_core.dart';

/// AI Hair Studio at a salon. The server decides limits, runs the generation in a queue and keeps
/// the original photo private; the app only uploads, polls and shows.
class AiStudioRepository {
  const new(this._api);

  final Dio _api;

  Map<String, Object?> _q(String salon) => {'salon': salon};

  Future<Result<StudioOverview>> overview(String salon) => Result.guard(() async {
    return StudioOverview.fromJson(envelopeData(await _api.get<dynamic>('/customer/ai-studio', queryParameters: _q(salon))));
  });

  Future<Result<StudioOptions>> options(String salon) => Result.guard(() async {
    return StudioOptions.fromJson(envelopeData(await _api.get<dynamic>('/customer/ai-studio/options', queryParameters: _q(salon))));
  });

  /// Uploads a photo. [idempotencyKey] is reused if the same upload is retried (rule 6).
  Future<Result<StudioSession>> startSession(String salon, List<int> bytes, {required String idempotencyKey}) => Result.guard(() async {
    final form = FormData.fromMap({'photo': MultipartFile.fromBytes(bytes, filename: 'photo.jpg')});
    final res = await _api.post<dynamic>(
      '/customer/ai-studio/sessions',
      data: form,
      queryParameters: _q(salon),
      options: Idempotency.options(idempotencyKey),
    );
    return StudioSession.fromJson(envelopeData(res));
  });

  /// Deletes the photo and every try-on made from it.
  Future<Result<void>> deleteSession(String salon, String session) => Result.guard(() async {
    await _api.delete<dynamic>('/customer/ai-studio/sessions/$session', queryParameters: _q(salon));
  });

  Future<Result<Generation>> generate(String salon, String session, TryOnRequest request, {required String idempotencyKey}) => Result.guard(() async {
    final res = await _api.post<dynamic>(
      '/customer/ai-studio/sessions/$session/generations',
      data: request.toJson(),
      queryParameters: _q(salon),
      options: Idempotency.options(idempotencyKey),
    );
    return Generation.fromJson(envelopeData(res));
  });

  Future<Result<Generation>> generation(String salon, String id) => Result.guard(() async {
    return Generation.fromJson(envelopeData(await _api.get<dynamic>('/customer/ai-studio/generations/$id', queryParameters: _q(salon))));
  });

  Future<Result<Generation>> setSaved(String salon, String id, {required bool saved}) => Result.guard(() async {
    final path = '/customer/ai-studio/generations/$id/save';
    final res = saved ? await _api.post<dynamic>(path, queryParameters: _q(salon)) : await _api.delete<dynamic>(path, queryParameters: _q(salon));
    return Generation.fromJson(envelopeData(res));
  });

  /// The watermarked JPEG to share (the stored result stays unmarked and private).
  Future<Result<List<int>>> shareImage(String salon, String id) => Result.guard(() async {
    final res = await _api.get<List<int>>(
      '/customer/ai-studio/generations/$id/share',
      queryParameters: _q(salon),
      options: Options(responseType: ResponseType.bytes),
    );
    return res.data ?? const <int>[];
  });

  Future<Result<StyleRecommendation>> recommend(String salon, StyleQuestionnaire answers) => Result.guard(() async {
    final res = await _api.post<dynamic>('/customer/ai-studio/recommendations', data: answers.toJson(), queryParameters: _q(salon));
    return StyleRecommendation.fromJson(envelopeData(res));
  });
}
