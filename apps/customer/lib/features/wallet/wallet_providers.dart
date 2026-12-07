import 'package:flutter/foundation.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:smartbarber_customer/app/current_salon.dart';
import 'package:smartbarber_customer/app/providers.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';
import 'package:smartbarber_customer/features/wallet/nearby_geofence.dart';
import 'package:url_launcher/url_launcher.dart';

part 'wallet_providers.g.dart';

@Riverpod(keepAlive: true)
WalletRepository walletRepository(Ref ref) => WalletRepository(ref.watch(apiDioProvider));

@Riverpod(keepAlive: true)
NearbyRepository nearbyRepository(Ref ref) => NearbyRepository(ref.watch(apiDioProvider));

/// Opens wallet links outside the app so Apple Wallet / Google Wallet take over.
typedef WalletLinkOpener = Future<bool> Function(Uri uri);

@Riverpod(keepAlive: true)
WalletLinkOpener walletLinkOpener(Ref ref) => (uri) => launchUrl(uri, mode: LaunchMode.externalApplication);

/// The OS geofence layer (overridden in tests).
@Riverpod(keepAlive: true)
NearbyGeofence nearbyGeofence(Ref ref) => const NativeNearbyGeofence();

String _salon(Ref ref) => ref.watch(currentSalonProvider)?.slug ?? (throw StateError('No salon selected'));

/// The customer's stamp card at the current salon. Every figure is the server's.
@riverpod
Future<CustomerWallet> customerWallet(Ref ref) async => (await ref.watch(walletRepositoryProvider).show(_salon(ref))).orThrow;

/// Creates the card on first use. The idempotency key lives as long as the screen, so a retried
/// tap after a timeout never creates a second request effect.
@riverpod
class WalletIssue extends _$WalletIssue {
  String? _key;

  @override
  AsyncValue<void> build() => const AsyncData(null);

  Future<void> issue() async {
    if (state.isLoading) return;
    final salon = _salon(ref);
    _key ??= Idempotency.newKey();
    state = const AsyncLoading();
    final result = await ref.read(walletRepositoryProvider).issue(salon, idempotencyKey: _key!);
    if (!ref.mounted) return;
    switch (result) {
      case Ok():
        _key = null;
        state = const AsyncData(null);
        ref.invalidate(customerWalletProvider);
      case Err(:final failure):
        state = AsyncError(failure, StackTrace.current);
    }
  }
}

/// Nearby alerts for the current salon: what the server offers, what the customer chose, and what
/// the phone allows.
typedef NearbyView = ({NearbyStatus status, NearbyPermission permission});

@riverpod
class Nearby extends _$Nearby {
  @override
  Future<NearbyView> build() async {
    final salon = _salon(ref);
    final status = (await ref.watch(nearbyRepositoryProvider).status(salon)).orThrow;
    final geo = ref.read(nearbyGeofenceProvider);
    final permission = await geo.current();
    await _apply(geo, salon, status, permission);
    return (status: status, permission: permission);
  }

  /// Opt in: location permission first (so the customer is never opted in without it), then the
  /// server consent, then the OS geofences for the zones the server returns. A refused permission
  /// comes back as the outcome; a server failure as [AppFailure] (the screen shows it).
  Future<({NearbyPermission permission, AppFailure? failure})> enable() async {
    final salon = _salon(ref);
    final permission = await ref.read(nearbyGeofenceProvider).request();
    if (permission == NearbyPermission.denied || permission == NearbyPermission.blocked) {
      final current = state.value;
      if (current != null && ref.mounted) state = AsyncData((status: current.status, permission: permission));
      return (permission: permission, failure: null);
    }
    return (permission: permission, failure: await _consent(salon, granted: true, permission: permission));
  }

  /// Opt out: the server stops at once; the geofences are removed from the phone.
  Future<AppFailure?> disable() => _consent(_salon(ref), granted: false, permission: state.value?.permission ?? NearbyPermission.denied);

  Future<void> openSettings() => ref.read(nearbyGeofenceProvider).openSettings();

  Future<AppFailure?> _consent(String salon, {required bool granted, required NearbyPermission permission}) async {
    final platform = defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android';
    final result = await ref.read(nearbyRepositoryProvider).setConsent(salon, granted: granted, platform: platform);
    switch (result) {
      case Ok(:final value):
        await _apply(ref.read(nearbyGeofenceProvider), salon, value, permission);
        if (ref.mounted) state = AsyncData((status: value, permission: permission));
        return null;
      case Err(:final failure):
        return failure;
    }
  }

  /// The phone follows the server: zones only while consent stands and location is allowed.
  static Future<void> _apply(NearbyGeofence geo, String salon, NearbyStatus status, NearbyPermission permission) async {
    try {
      if (status.consent && status.zones.isNotEmpty && permission != NearbyPermission.denied && permission != NearbyPermission.blocked) {
        await geo.sync(salon, status.zones);
      } else {
        await geo.clear(salon);
      }
    } on Object catch (e) {
      // The OS refused (e.g. location turned off): the screen still shows the server's state.
      debugPrint('nearby: geofences not updated ($e)');
    }
  }
}
