import 'dart:async';
import 'dart:typed_data';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:smartbarber_customer/app/current_salon.dart';
import 'package:smartbarber_customer/app/providers.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';

part 'ai_studio_providers.g.dart';

@riverpod
AiStudioRepository aiStudioRepository(Ref ref) => AiStudioRepository(ref.watch(apiDioProvider));

String _salon(Ref ref) => ref.watch(currentSalonProvider)?.slug ?? (throw StateError('No salon selected'));

/// Takes or picks a photo (camera or gallery); replaceable in tests.
final studioPhotoPickerProvider = Provider<Future<Uint8List?> Function(ImageSource source)>(
  (ref) => (source) async {
    final file = await ImagePicker().pickImage(source: source, preferredCameraDevice: CameraDevice.front, maxWidth: 1600, maxHeight: 1600, imageQuality: 90);
    return file == null ? null : await file.readAsBytes();
  },
);

/// How often a pending try-on is checked, and for how long (the server also sends a live event).
final studioPollProvider = Provider<({Duration every, int maxChecks})>((ref) => (every: const Duration(seconds: 2), maxChecks: 150));

/// My allowance, my last photos and saved styles at this salon.
@riverpod
Future<StudioOverview> studioOverview(Ref ref) async => (await ref.watch(aiStudioRepositoryProvider).overview(_salon(ref))).orThrow;

/// The salon's styles and the length / fade / colour choices.
@riverpod
Future<StudioOptions> studioOptions(Ref ref) async => (await ref.watch(aiStudioRepositoryProvider).options(_salon(ref))).orThrow;

/// The try-on in progress: one photo (session), the choices, and the current preview.
class StudioFlowState {
  const new({
    this.session,
    this.photo,
    this.choice = const TryOnRequest(),
    this.generation,
    this.uploading = false,
    this.submitting = false,
    this.slow = false,
    this.failure,
  });

  final StudioSession? session;

  /// The picked photo, shown as "Before" without another download.
  final Uint8List? photo;
  final TryOnRequest choice;
  final Generation? generation;
  final bool uploading;
  final bool submitting;

  /// Still pending after the usual time.
  final bool slow;
  final AppFailure? failure;

  bool get generating => submitting || (generation?.isPending ?? false);

  StudioFlowState copyWith({
    StudioSession? Function()? session,
    Uint8List? Function()? photo,
    TryOnRequest? choice,
    Generation? Function()? generation,
    bool? uploading,
    bool? submitting,
    bool? slow,
    AppFailure? Function()? failure,
  }) => StudioFlowState(
    session: session != null ? session() : this.session,
    photo: photo != null ? photo() : this.photo,
    choice: choice ?? this.choice,
    generation: generation != null ? generation() : this.generation,
    uploading: uploading ?? this.uploading,
    submitting: submitting ?? this.submitting,
    slow: slow ?? this.slow,
    failure: failure != null ? failure() : this.failure,
  );
}

@Riverpod(keepAlive: true)
class StudioFlow extends _$StudioFlow {
  Timer? _poll;
  String? _uploadKey;
  String? _generateKey;

  @override
  StudioFlowState build() {
    ref
      ..listen(currentSalonProvider, (prev, next) {
        if (prev?.id != next?.id) _reset();
      })
      ..onDispose(() => _poll?.cancel());
    return const StudioFlowState();
  }

  void _reset() {
    _poll?.cancel();
    _uploadKey = _generateKey = null;
    state = const StudioFlowState();
  }

  /// Uploads a photo and starts a session. A retry of the same upload reuses its key (rule 6).
  Future<void> upload(Uint8List bytes) async {
    _poll?.cancel();
    _uploadKey ??= Idempotency.newKey();
    state = StudioFlowState(photo: bytes, uploading: true, choice: state.choice);
    final result = await ref.read(aiStudioRepositoryProvider).startSession(_salon(ref), bytes, idempotencyKey: _uploadKey!);
    switch (result) {
      case Ok(:final value):
        _uploadKey = null;
        state = state.copyWith(session: () => value, uploading: false);
        ref.invalidate(studioOverviewProvider);
      case Err(:final failure):
        state = state.copyWith(uploading: false, failure: () => failure, photo: () => null);
    }
  }

  /// Continues with a photo uploaded earlier (still within the retention days).
  void resume(StudioSession session) {
    _poll?.cancel();
    state = StudioFlowState(session: session, choice: state.choice);
  }

  void choose(TryOnRequest choice) => state = state.copyWith(choice: choice, failure: () => null);

  /// Asks for a preview and follows it until it is ready or has failed.
  Future<void> tryOn() async {
    final session = state.session;
    if (session == null || state.choice.isEmpty || state.generating) return;
    _generateKey ??= Idempotency.newKey();
    state = state.copyWith(submitting: true, failure: () => null, generation: () => null, slow: false);
    final result = await ref.read(aiStudioRepositoryProvider).generate(_salon(ref), session.id, state.choice, idempotencyKey: _generateKey!);
    switch (result) {
      case Ok(:final value):
        _generateKey = null;
        state = state.copyWith(submitting: false, generation: () => value);
        ref.invalidate(studioOverviewProvider);
        if (value.isPending) _follow(value.id);
      case Err(:final failure):
        if (failure is ApiFailure) _generateKey = null; // the server answered; a new tap is a new request
        state = state.copyWith(submitting: false, failure: () => failure);
    }
  }

  void _follow(String id) {
    _poll?.cancel();
    final poll = ref.read(studioPollProvider);
    var checks = 0;
    _poll = Timer.periodic(poll.every, (timer) async {
      checks++;
      if (checks > poll.maxChecks) {
        timer.cancel();
        return;
      }
      if (checks == 15) state = state.copyWith(slow: true);
      final result = await ref.read(aiStudioRepositoryProvider).generation(_salon(ref), id);
      if (!timer.isActive || state.generation?.id != id) return;
      if (result case Ok(:final value)) {
        state = state.copyWith(generation: () => value);
        if (!value.isPending) {
          timer.cancel();
          ref.invalidate(studioOverviewProvider);
        }
      }
    });
  }

  /// Back to the pickers with the same photo.
  void tryAnother() {
    _poll?.cancel();
    state = state.copyWith(generation: () => null, slow: false, failure: () => null);
  }

  Future<AppFailure?> setSaved(Generation g, {required bool saved}) async {
    final result = await ref.read(aiStudioRepositoryProvider).setSaved(_salon(ref), g.id, saved: saved);
    switch (result) {
      case Ok(:final value):
        if (state.generation?.id == value.id) state = state.copyWith(generation: () => value);
        ref.invalidate(studioOverviewProvider);
        return null;
      case Err(:final failure):
        return failure;
    }
  }

  /// Deletes the photo and everything made from it.
  Future<AppFailure?> deleteSession(String sessionId) async {
    final result = await ref.read(aiStudioRepositoryProvider).deleteSession(_salon(ref), sessionId);
    if (result case Err(:final failure)) return failure;
    if (state.session?.id == sessionId) _reset();
    ref.invalidate(studioOverviewProvider);
    return null;
  }

  /// Starts from a suggestion: that haircut picked, the rest as is.
  void tryStyle(String styleId) {
    tryAnother();
    state = state.copyWith(choice: TryOnRequest(hairstyle: styleId));
  }
}

/// "Which style suits me?" answers → suggestions from the salon's styles.
@riverpod
Future<StyleRecommendation> styleRecommendation(Ref ref, String maintenance, String length, String vibe) async {
  final answers = StyleQuestionnaire(maintenance: maintenance, length: length, vibe: vibe);
  return (await ref.watch(aiStudioRepositoryProvider).recommend(_salon(ref), answers)).orThrow;
}
