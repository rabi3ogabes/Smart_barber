import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:sb_api/sb_api.dart';
import 'package:smartbarber_customer/app/router.dart';
import 'package:smartbarber_customer/app/session.dart';
import 'package:smartbarber_customer/features/wallet/nearby_geofence.dart';
import 'package:smartbarber_customer/features/wallet/stamp_card.dart';
import 'package:smartbarber_customer/features/wallet/wallet_providers.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

import 'fake_api.dart';
import 'fixtures.dart';
import 'helpers.dart';

const en = Locale('en');
final AppLocalizations l = lookupAppLocalizations(en);

Map<String, Object?> cardJson({int stamps = 3, int visits = 7, bool rewardReady = false, bool active = true}) => {
  'id': '01PASS0000000000000000000A',
  'salon': 'Elite Barbers',
  'program': {'id': '01LOYALTYPUNCHCARD00000000', 'name': 'Buy 5, get 1 free'},
  'customer': {'id': '01CUSTOMER0000000000000000', 'name': 'Rashid'},
  'stamps': stamps,
  'required': 5,
  'left': 5 - stamps,
  'visits': visits,
  'rewards': rewardReady ? [{'id': '01REWARD000000000000000000', 'expires_at': null}] : <Object?>[],
  'reward_ready': rewardReady,
  'reward_label': 'Free haircut',
  'terms': 'One stamp per visit.',
  'design': {
    'layout': 'rows_5',
    'icon': 'scissors',
    'frame': 'circle',
    'empty_style': 'outline',
    'background': '#0E0E10',
    'text': '#F4EFE6',
    'accent': '#C9A45C',
    'stamp': '#C9A45C',
    'empty': '#F4EFE6',
    'wordmark': null,
    'label_stamps': {'en': 'Stamps', 'ar': 'الأختام'},
    'label_name': {'en': 'Member', 'ar': 'العضو'},
    'show_visits': true,
    'show_reward': true,
  },
  'code': 'K7Q2-9XMB',
  'url': 'https://api.test/c/abc123',
  'active': active,
  'apple_added': false,
  'google_added': false,
  'locale': 'en',
};

Map<String, Object?> walletJson({bool available = true, bool card = true, String? google = 'https://api.test/c/abc123/google'}) => {
  'available': available,
  'card': card ? cardJson() : null,
  'links': card ? {'web': 'https://api.test/c/abc123', 'apple': null, 'google': google} : null,
};

const List<Map<String, Object>> zones = [
  {'id': '01ZONE00000000000000000001', 'lat': 25.2854, 'lng': 51.531, 'radius_m': 1000},
];

/// Records what the screen asked of the OS geofence layer.
class FakeGeofence implements NearbyGeofence {
  NearbyPermission permission = NearbyPermission.denied;
  NearbyPermission onRequest = NearbyPermission.always;
  final List<String> calls = [];
  List<NearbyZoneRef> synced = [];

  @override
  Future<NearbyPermission> current() async => permission;

  @override
  Future<NearbyPermission> request() async {
    calls.add('request');
    return permission = onRequest;
  }

  @override
  Future<void> sync(String salon, List<NearbyZoneRef> zones) async {
    calls.add('sync:$salon');
    synced = zones;
  }

  @override
  Future<void> clear(String salon) async => calls.add('clear:$salon');

  @override
  Future<void> openSettings() async => calls.add('settings');
}

Future<({FakeApi api, FakeGeofence geo, List<Uri> opened})> pumpWallet(WidgetTester tester, FakeApi api, {FakeGeofence? geo, String location = '/home/rewards/card'}) async {
  tester.view
    ..physicalSize = const Size(390, 1600)
    ..devicePixelRatio = 1;
  addTearDown(tester.view.reset);
  final fakeGeo = geo ?? FakeGeofence();
  final opened = <Uri>[];
  await tester.pumpWidget(
    await appWith(
      api,
      locale: en,
      extra: [
        nearbyGeofenceProvider.overrideWithValue(fakeGeo),
        walletLinkOpenerProvider.overrideWithValue((uri) async {
          opened.add(uri);
          return true;
        }),
      ],
    ),
  );
  await tester.pumpAndSettle();
  routerOf(tester).go(location);
  await tester.pumpAndSettle();
  // Let Home's background loads (branches, home) finish before the test ends.
  await tester.pump(const Duration(milliseconds: 50));
  await tester.pumpAndSettle();
  return (api: api, geo: fakeGeo, opened: opened);
}

void main() {
  group('pure helpers', () {
    test('geofence ids carry the salon and zone; foreign ids are ignored', () {
      expect(nearbyGeofenceId('elite', '01Z'), 'sbn|elite|01Z');
      expect(parseNearbyGeofenceId('sbn|elite|01Z'), (salon: 'elite', zone: '01Z'));
      expect(parseNearbyGeofenceId('other|elite|01Z'), isNull);
      expect(parseNearbyGeofenceId('sbn||01Z'), isNull);
      expect(parseNearbyGeofenceId('sbn|elite'), isNull);
    });

    test('event ids are unique per entry and fit the server rule', () {
      final id = nearbyEventId('01ZONE00000000000000000001', DateTime.utc(2026, 12, 14, 11));
      expect(id, '01ZONE00000000000000000001-1797246000000');
      expect(RegExp(r'^[A-Za-z0-9\-_]{1,64}$').hasMatch(id), isTrue);
    });

    test('stamps per row follow the salon layout', () {
      expect(stampsPerRow('rows_5', 10), 5);
      expect(stampsPerRow('rows_4', 10), 4);
      expect(stampsPerRow('two_rows', 9), 5);
      expect(stampsPerRow('one_row', 8), 8);
      expect(stampsPerRow('rows_5', 3), 3);
      expect(stampsPerRow('rows_5', 0), 1);
    });

    test('design colours parse #RRGGBB and fall back on bad input', () {
      expect(designColor('#C9A45C', const Color(0xFF000000)), const Color(0xFFC9A45C));
      expect(designColor('oops', const Color(0xFF123456)), const Color(0xFF123456));
    });

    test('app links keep their query (nearby attribution)', () {
      expect(appLinkLocation(Uri.parse('smartbarber://book?nearby=42')), '/book?nearby=42');
      expect(appLinkLocation(Uri.parse('smartbarber://booking/01B')), '/booking/01B');
      expect(customerRedirect(uri: Uri.parse('smartbarber://book?nearby=42'), session: const AsyncData(SignedIn(testAccount)), localeChosen: true), '/book?nearby=42');
    });
  });

  group('background entry report', () {
    test('reports only our zones, with the salon, zone, event id and position', () async {
      final api = FakeApi()..json('POST /customer/nearby/entries', {'id': '9', 'notified': true});
      final at = DateTime.utc(2026, 12, 14, 11);
      final n = await reportNearbyEntries(NearbyRepository(api.dio()), ['sbn|elite|01ZONE00000000000000000001', 'someone-else'], at: at, lat: 25.28, lng: 51.53);
      expect(n, 1);
      final sent = api.sent('POST', '/customer/nearby/entries').single;
      expect(sent.query['salon'], 'elite');
      expect(sent.body, {'zone': '01ZONE00000000000000000001', 'event_id': nearbyEventId('01ZONE00000000000000000001', at), 'lat': 25.28, 'lng': 51.53});
    });

    test('a refused report is not counted and does not throw', () async {
      final api = FakeApi()..on('POST /customer/nearby/entries', (_) => FakeResponse.error(401, 'UNAUTHENTICATED'));
      expect(await reportNearbyEntries(NearbyRepository(api.dio()), ['sbn|elite|01Z'], at: DateTime.utc(2026)), 0);
    });
  });

  group('wallet screen', () {
    testWidgets('shows the card, haircuts so far, wallet buttons, QR and desk code', (tester) async {
      final api = salonApi()
        ..json('GET /customer/wallet', walletJson())
        ..json('GET /customer/nearby', {'available': false, 'consent': false, 'zones': <Object?>[]});
      final r = await pumpWallet(tester, api);

      expect(find.text(l.walletTitle), findsOneWidget);
      expect(find.byType(StampCard), findsOneWidget);
      expect(find.text('3/5'), findsOneWidget);
      expect(find.text(l.walletHaircuts(7)), findsOneWidget);
      expect(find.text(l.walletStampsLeft(2)), findsOneWidget);
      expect(find.byType(QrImageView), findsOneWidget);
      expect(find.text('K7Q2-9XMB'), findsOneWidget);
      expect(find.text('One stamp per visit.'), findsOneWidget);
      expect(find.text(l.nearbyTitle), findsNothing); // the salon doesn't offer it
      expect(api.sent('GET', '/customer/wallet').single.query['salon'], 'elite');

      // Android in tests: Google Wallet first, the web card always.
      await tester.tap(find.text(l.walletAddGoogle));
      await tester.pumpAndSettle();
      await tester.tap(find.text(l.walletOpenWeb));
      await tester.pumpAndSettle();
      expect(r.opened, [Uri.parse('https://api.test/c/abc123/google'), Uri.parse('https://api.test/c/abc123')]);
    });

    testWidgets('without wallet providers the web card is the main action', (tester) async {
      final api = salonApi()
        ..json('GET /customer/wallet', walletJson(google: null))
        ..json('GET /customer/nearby', {'available': false, 'consent': false, 'zones': <Object?>[]});
      await pumpWallet(tester, api);
      expect(find.text(l.walletAddGoogle), findsNothing);
      expect(find.text(l.walletOpenWeb), findsOneWidget);
      expect(find.text(l.walletWebHint), findsOneWidget);
    });

    testWidgets('first visit: "Get my card" creates it once with an idempotency key', (tester) async {
      var issued = false;
      final api = salonApi()
        ..on('GET /customer/wallet', (_) => FakeResponse.ok(walletJson(card: issued)))
        ..on('POST /customer/wallet', (_) {
          issued = true;
          return FakeResponse.ok(walletJson());
        })
        ..json('GET /customer/nearby', {'available': false, 'consent': false, 'zones': <Object?>[]});
      await pumpWallet(tester, api);
      expect(find.text(l.walletGetTitle), findsOneWidget);
      await tester.tap(find.text(l.walletGetCta));
      await tester.pumpAndSettle();
      final post = api.sent('POST', '/customer/wallet').single;
      expect(post.idempotencyKey, isNotEmpty);
      expect(post.query['salon'], 'elite');
      expect(find.text(l.walletHaircuts(7)), findsOneWidget);
    });

    testWidgets('a salon without digital cards shows the empty state', (tester) async {
      final api = salonApi()..json('GET /customer/wallet', walletJson(available: false, card: false));
      await pumpWallet(tester, api);
      expect(find.text(l.walletUnavailableTitle), findsOneWidget);
    });

    testWidgets('a failed load shows the error with retry', (tester) async {
      final api = salonApi()..on('GET /customer/wallet', (_) => FakeResponse.error(500, 'SERVER_ERROR'));
      await pumpWallet(tester, api);
      expect(find.byType(StampCard), findsNothing);
      expect(find.byIcon(Icons.refresh_rounded), findsWidgets);
    });

    testWidgets('a paused card says so and keeps the stamps', (tester) async {
      final api = salonApi()
        ..json('GET /customer/wallet', {...walletJson(), 'card': cardJson(active: false)})
        ..json('GET /customer/nearby', {'available': false, 'consent': false, 'zones': <Object?>[]});
      await pumpWallet(tester, api);
      expect(find.text(l.walletInactive), findsOneWidget);
      expect(find.text('3/5'), findsOneWidget);
    });

    testWidgets('the rewards screen links to the card when the salon offers it', (tester) async {
      final api = salonApi()
        ..json('GET /customer/loyalty', loyaltyJson())
        ..json('GET /customer/memberships', {'enabled': true, 'memberships': <Object?>[]})
        ..json('GET /customer/wallet', walletJson())
        ..json('GET /customer/nearby', {'available': false, 'consent': false, 'zones': <Object?>[]});
      await pumpWallet(tester, api, location: '/home/rewards');
      await tester.tap(find.text(l.walletEntryTitle));
      await tester.pumpAndSettle();
      expect(find.byType(StampCard), findsOneWidget);
    });
  });

  group('nearby opt-in', () {
    FakeApi nearbyApi({required bool Function() consent}) => salonApi()
      ..json('GET /customer/wallet', walletJson())
      ..on('GET /customer/nearby', (_) => FakeResponse.ok({'available': true, 'consent': consent(), 'zones': consent() ? zones : <Object?>[]}))
      ..on('PUT /customer/nearby/consent', (r) {
        final granted = (r.body! as Map)['granted'] == true;
        return FakeResponse.ok({'available': true, 'consent': granted, 'zones': granted ? zones : <Object?>[]});
      });

    testWidgets('asks location first, then opts in on the server and registers the zones', (tester) async {
      final api = nearbyApi(consent: () => false);
      final r = await pumpWallet(tester, api);
      expect(find.text(l.nearbyTitle), findsOneWidget);
      expect(r.geo.calls, ['clear:elite']); // nothing registered without consent

      await tester.tap(find.byType(Switch));
      await tester.pumpAndSettle();
      expect(r.geo.calls, ['clear:elite', 'request', 'sync:elite']);
      expect(r.geo.synced.single.radiusM, 1000);
      final put = api.sent('PUT', '/customer/nearby/consent').single;
      expect(put.body, {'granted': true, 'platform': 'android'});
      expect(find.text(l.nearbyOnToast), findsOneWidget);
      expect(tester.widget<Switch>(find.byType(Switch)).value, isTrue);
    });

    testWidgets('a refused permission never opts in', (tester) async {
      final api = nearbyApi(consent: () => false);
      final geo = FakeGeofence()..onRequest = NearbyPermission.denied;
      await pumpWallet(tester, api, geo: geo);
      await tester.tap(find.byType(Switch));
      await tester.pumpAndSettle();
      expect(api.sent('PUT', '/customer/nearby/consent'), isEmpty);
      expect(find.text(l.nearbyPermissionNeeded), findsOneWidget);
      expect(tester.widget<Switch>(find.byType(Switch)).value, isFalse);
    });

    testWidgets('while-in-use only: on, with a hint to allow "Always"', (tester) async {
      final api = nearbyApi(consent: () => true);
      final geo = FakeGeofence()..permission = NearbyPermission.whileInUse;
      final r = await pumpWallet(tester, api, geo: geo);
      expect(find.text(l.nearbyNeedsAlways), findsOneWidget);
      await tester.tap(find.text(l.nearbyOpenSettings));
      await tester.pumpAndSettle();
      expect(r.geo.calls.last, 'settings');
    });

    testWidgets('turning it off stops the server and removes the zones', (tester) async {
      final api = nearbyApi(consent: () => true);
      final geo = FakeGeofence()..permission = NearbyPermission.always;
      final r = await pumpWallet(tester, api, geo: geo);
      expect(r.geo.calls, ['sync:elite']);
      await tester.tap(find.byType(Switch));
      await tester.pumpAndSettle();
      expect(api.sent('PUT', '/customer/nearby/consent').single.body, {'granted': false, 'platform': 'android'});
      expect(r.geo.calls.last, 'clear:elite');
      expect(find.text(l.nearbyOffToast), findsOneWidget);
    });

    testWidgets('a server refusal (add-on off) is shown and nothing is registered', (tester) async {
      final api = nearbyApi(consent: () => false)..on('PUT /customer/nearby/consent', (_) => FakeResponse.error(409, 'NEARBY_NOT_AVAILABLE'));
      final r = await pumpWallet(tester, api);
      await tester.tap(find.byType(Switch));
      await tester.pumpAndSettle();
      expect(r.geo.calls.where((c) => c.startsWith('sync')), isEmpty);
      expect(tester.widget<Switch>(find.byType(Switch)).value, isFalse);
    });
  });

  testWidgets('opening a nearby welcome reports it once for attribution', (tester) async {
    final api = salonApi()..json('POST /customer/nearby/events/42/opened', null);
    await pumpWallet(tester, api, location: '/book?nearby=42');
    expect(api.sent('POST', '/customer/nearby/events/42/opened').single.query['salon'], 'elite');
  });
}
