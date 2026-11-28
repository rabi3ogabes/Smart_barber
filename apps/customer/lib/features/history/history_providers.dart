import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:smartbarber_customer/app/current_salon.dart';
import 'package:smartbarber_customer/app/providers.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';

part 'history_providers.g.dart';

@riverpod
HairRepository hairRepository(Ref ref) => HairRepository(ref.watch(apiDioProvider));

String _salon(Ref ref) => ref.watch(currentSalonProvider)?.slug ?? (throw StateError('No salon selected'));

/// My haircut history at the current salon (newest first).
@riverpod
Future<List<HairRecord>> hairHistory(Ref ref) async => (await ref.watch(hairRepositoryProvider).history(_salon(ref))).orThrow;

@riverpod
Future<HairRecord> hairRecord(Ref ref, String id) async => (await ref.watch(hairRepositoryProvider).record(_salon(ref), id)).orThrow;

/// "Same as last time" — null when there is no completed visit to repeat yet.
@riverpod
Future<SameAsLastTime?> sameAsLastTime(Ref ref) async {
  final result = await ref.watch(hairRepositoryProvider).sameAsLastTime(_salon(ref));
  return switch (result) {
    Ok(:final value) => value,
    Err(:final failure) when failure is ApiFailure && failure.code == ApiErrorCode.nothingToRepeat => null,
    Err(:final failure) => throw failure,
  };
}

/// Styles with my favourites marked.
@riverpod
class StyleFavourites extends _$StyleFavourites {
  @override
  Future<List<HairStyle>> build() async => (await ref.watch(hairRepositoryProvider).styles(_salon(ref))).orThrow;

  /// Shows the change at once; puts it back if the server refuses.
  Future<AppFailure?> toggle(String styleId, {required bool favourite}) async {
    final previous = state.value;
    if (previous != null) {
      state = AsyncData([
        for (final s in previous)
          if (s.id == styleId) s.copyWith(favourite: favourite) else s,
      ]);
    }
    final result = await ref.read(hairRepositoryProvider).setFavourite(_salon(ref), styleId, favourite: favourite);
    if (result case Err(:final failure)) {
      if (previous != null) state = AsyncData(previous);
      return failure;
    }
    return null;
  }
}

/// My photo consent at this salon.
@riverpod
class PhotoConsentSetting extends _$PhotoConsentSetting {
  @override
  Future<PhotoConsent> build() async => (await ref.watch(hairRepositoryProvider).consent(_salon(ref))).orThrow;

  Future<AppFailure?> set({required bool granted}) async {
    final result = await ref.read(hairRepositoryProvider).setConsent(_salon(ref), granted: granted);
    switch (result) {
      case Ok(:final value):
        state = AsyncData(value);
        if (!granted) ref.invalidate(hairHistoryProvider); // photos were removed
        return null;
      case Err(:final failure):
        return failure;
    }
  }
}
