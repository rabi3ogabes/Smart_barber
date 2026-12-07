import 'dart:async';

import 'package:flutter/widgets.dart';
import 'package:native_geofence/native_geofence.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// What the OS allows for nearby alerts.
enum NearbyPermission {
  /// "Always" (background) location: geofences work while the app is closed.
  always,

  /// Only while the app is open: geofences cannot fire in the background.
  whileInUse,

  /// Refused (the customer can still allow it in Settings).
  denied,

  /// Refused for good or restricted: only the system Settings can change it.
  blocked,
}

/// The OS geofence layer, behind an interface so tests never touch the platform (rule 9 spirit).
/// The app only reports that the customer entered a zone; the server decides whether an alert goes
/// out (limits, quiet hours, cooldown, consent), so nothing here sends a notification itself.
abstract interface class NearbyGeofence {
  /// Asks for location in the order the platforms require: when-in-use first, then always.
  Future<NearbyPermission> request();

  /// Current permission without prompting.
  Future<NearbyPermission> current();

  /// Replaces this salon's registered zones with [zones] (other salons' zones stay).
  Future<void> sync(String salon, List<NearbyZoneRef> zones);

  /// Removes every zone of this salon.
  Future<void> clear(String salon);

  /// Opens the system settings page for the app.
  Future<void> openSettings();
}

/// iOS monitors at most 20 regions per app; the salon list stays well under it.
const nearbyMaxZones = 18;

/// Geofence ids carry the salon and the zone so the background callback needs no other state:
/// `sbn|{salon slug}|{zone id}`.
String nearbyGeofenceId(String salon, String zone) => 'sbn|$salon|$zone';

/// The salon and zone of a geofence id, or null for ids that are not ours.
({String salon, String zone})? parseNearbyGeofenceId(String id) {
  final parts = id.split('|');
  if (parts.length != 3 || parts[0] != 'sbn' || parts[1].isEmpty || parts[2].isEmpty) return null;
  return (salon: parts[1], zone: parts[2]);
}

/// Unique per OS event, so a retried report is counted once by the server (`[A-Za-z0-9_-]`, ≤ 64).
String nearbyEventId(String zone, DateTime at) => '$zone-${at.toUtc().millisecondsSinceEpoch}';

/// native_geofence + permission_handler.
class NativeNearbyGeofence implements NearbyGeofence {
  const new();

  @override
  Future<NearbyPermission> current() async {
    if (await Permission.locationAlways.isGranted) return NearbyPermission.always;
    final whenInUse = await Permission.locationWhenInUse.status;
    if (whenInUse.isGranted || whenInUse.isLimited) return NearbyPermission.whileInUse;
    if (whenInUse.isPermanentlyDenied || whenInUse.isRestricted) return NearbyPermission.blocked;
    return NearbyPermission.denied;
  }

  @override
  Future<NearbyPermission> request() async {
    final whenInUse = await Permission.locationWhenInUse.request();
    if (whenInUse.isPermanentlyDenied || whenInUse.isRestricted) return NearbyPermission.blocked;
    if (!whenInUse.isGranted && !whenInUse.isLimited) return NearbyPermission.denied;
    final always = await Permission.locationAlways.request();
    return always.isGranted ? NearbyPermission.always : NearbyPermission.whileInUse;
  }

  @override
  Future<void> sync(String salon, List<NearbyZoneRef> zones) async {
    final manager = NativeGeofenceManager.instance;
    await manager.initialize();
    final wanted = {for (final z in zones.take(nearbyMaxZones)) nearbyGeofenceId(salon, z.id): z};
    final registered = (await manager.getRegisteredGeofenceIds()).where((id) => parseNearbyGeofenceId(id)?.salon == salon).toSet();
    for (final id in registered.difference(wanted.keys.toSet())) {
      await manager.removeGeofenceById(id);
    }
    for (final MapEntry(key: id, value: z) in wanted.entries) {
      // Re-created every time: a changed radius or position replaces the old fence.
      await manager.createGeofence(
        Geofence(
          id: id,
          location: Location(latitude: z.lat, longitude: z.lng),
          radiusMeters: z.radiusM.toDouble(),
          triggers: const {GeofenceEvent.enter},
          iosSettings: const IosGeofenceSettings(),
          androidSettings: const AndroidGeofenceSettings(
            initialTriggers: {},
            expiration: Duration(days: 365),
            loiteringDelay: Duration(minutes: 1),
            notificationResponsiveness: Duration(minutes: 2),
          ),
        ),
        nearbyGeofenceTriggered,
      );
    }
  }

  @override
  Future<void> clear(String salon) async {
    final manager = NativeGeofenceManager.instance;
    await manager.initialize();
    for (final id in await manager.getRegisteredGeofenceIds()) {
      if (parseNearbyGeofenceId(id)?.salon == salon) await manager.removeGeofenceById(id);
    }
  }

  @override
  Future<void> openSettings() async {
    await openAppSettings();
  }
}

/// Runs in a background isolate when the OS reports a zone entry (the app may be closed). It only
/// reports the entry to the API with the stored session; iOS gives the callback about 30 seconds,
/// so every request has a short timeout and failures are dropped quietly (the next entry retries).
@pragma('vm:entry-point')
Future<void> nearbyGeofenceTriggered(GeofenceCallbackParams params) async {
  WidgetsFlutterBinding.ensureInitialized();
  if (params.event != GeofenceEvent.enter) return;
  try {
    final env = AppEnv.fromDefines();
    final prefs = await SharedPreferences.getInstance();
    final language = prefs.getString('sb.locale') ?? 'ar';
    final bare = ApiClient.bare(env: env, languageCode: () => language);
    final api = ApiClient.create(
      env: env,
      tokenStore: SecureTokenStore(key: 'sb.customer.tokens'),
      refresher: (refresh) => CustomerAuthRepository(api: bare, bare: bare).refresh(refresh),
      languageCode: () => language,
      onSessionExpired: () {},
      retryDelays: const [],
    );
    api.options
      ..connectTimeout = const Duration(seconds: 8)
      ..receiveTimeout = const Duration(seconds: 8)
      ..sendTimeout = const Duration(seconds: 8);
    await reportNearbyEntries(NearbyRepository(api), params.geofences.map((g) => g.id), at: params.triggeredAt ?? DateTime.now(), lat: params.location?.latitude, lng: params.location?.longitude);
  } on Object catch (e) {
    debugPrint('nearby: entry not reported ($e)');
  }
}

/// Reports each of our zones in [geofenceIds] (unit-tested without the platform).
@visibleForTesting
Future<int> reportNearbyEntries(NearbyRepository repo, Iterable<String> geofenceIds, {required DateTime at, double? lat, double? lng}) async {
  var reported = 0;
  for (final id in geofenceIds) {
    final ref = parseNearbyGeofenceId(id);
    if (ref == null) continue;
    final result = await repo.reportEntry(ref.salon, zone: ref.zone, eventId: nearbyEventId(ref.zone, at), lat: lat, lng: lng).timeout(const Duration(seconds: 20));
    if (result is Ok) reported++;
  }
  return reported;
}
