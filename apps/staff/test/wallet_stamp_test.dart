import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/session.dart';
import 'package:smartbarber_staff/features/stock/stock_check_screen.dart';
import 'package:smartbarber_staff/features/today/live_updates.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

import 'fake_api.dart';
import 'helpers.dart';
import 'work_fixtures.dart';

final AppLocalizations l = lookupAppLocalizations(const Locale('en'));

StaffMe me({List<String> permissions = const ['wallet.stamp'], List<String> features = const ['wallet_cards']}) => StaffMe(
  user: barberMe.user,
  salon: barberMe.salon,
  roles: const ['barber'],
  permissions: ['booking.view', ...permissions],
  branches: barberMe.branches,
  features: features,
);

Map<String, Object?> cardJson({int stamps = 3, bool rewardReady = false, bool active = true}) => {
  'id': '01PASS0000000000000000000A',
  'salon': 'Elite Barbers',
  'program': {'id': '01LOYALTYPUNCHCARD00000000', 'name': 'Buy 5, get 1 free'},
  'customer': {'id': '01CUSTOMER0000000000000000', 'name': 'Rashid'},
  'stamps': stamps,
  'required': 5,
  'left': 5 - stamps,
  'visits': 7,
  'rewards': rewardReady ? [{'id': '01REWARD000000000000000000', 'expires_at': null}] : <Object?>[],
  'reward_ready': rewardReady,
  'reward_label': 'Free haircut',
  'terms': null,
  'design': <String, Object?>{},
  'code': 'K7Q2-9XMB',
  'url': 'https://api.test/c/abc123',
  'active': active,
  'apple_added': false,
  'google_added': false,
};

class _Session extends StaffSession {
  new(this.me);

  final StaffMe me;

  @override
  Future<StaffSessionState> build() async => StaffSignedInState(me);
}

Future<void> pumpAs(WidgetTester tester, FakeApi api, StaffMe who, String location, {String? scanned}) async {
  tester.view
    ..physicalSize = const Size(390, 1200)
    ..devicePixelRatio = 1;
  addTearDown(tester.view.reset);
  final overrides = [
    ...await baseOverrides(locale: 'en'),
    staffSessionProvider.overrideWith(() => _Session(who)),
    apiDioProvider.overrideWithValue(api.dio()),
    clockProvider.overrideWithValue(() => testNow),
    realtimeProvider.overrideWith((_) async => null),
    bookingEventsProvider.overrideWith((_) => const Stream.empty()),
    scanLauncherProvider.overrideWithValue((_) async => scanned),
  ];
  await tester.pumpWidget(routedApp(overrides: overrides, locale: const Locale('en')));
  await tester.pumpAndSettle();
  GoRouter.of(tester.element(find.byType(Scaffold).first)).go(location);
  await tester.pumpAndSettle();
}

FakeApi walletApi() => workApi()..json('GET /staff/notifications/unread', {'unread': 0});

void main() {
  testWidgets('Me shows "Stamp a card" only with the add-on and wallet.stamp', (tester) async {
    await pumpAs(tester, walletApi(), me(), '/me');
    expect(find.text(l.walletStampTitle), findsOneWidget);
  });

  testWidgets('without the add-on or the permission, there is no entry', (tester) async {
    await pumpAs(tester, walletApi(), me(features: []), '/me');
    expect(find.text(l.walletStampTitle), findsNothing);
    await pumpAs(tester, walletApi(), me(permissions: []), '/me');
    expect(find.text(l.walletStampTitle), findsNothing);
  });

  testWidgets('scan → card → stamp with one retry-safe key → reward ready', (tester) async {
    final api = walletApi()
      ..json('POST /staff/wallet/scan', cardJson(stamps: 4))
      ..json('POST /staff/wallet/passes/01PASS0000000000000000000A/stamp', cardJson(stamps: 0, rewardReady: true));
    await pumpAs(tester, api, me(), '/me/wallet', scanned: 'https://api.test/c/abc123');
    expect(find.text(l.walletEmptyTitle), findsOneWidget);

    await tester.tap(find.byTooltip(l.walletScan));
    await tester.pumpAndSettle();
    expect(api.sent('POST', '/staff/wallet/scan').single.body, {'code': 'https://api.test/c/abc123'});
    expect(find.text('Rashid'), findsOneWidget);
    expect(find.text('4/5'), findsOneWidget);

    await tester.tap(find.text(l.walletStampVisit));
    await tester.pumpAndSettle();
    expect(api.sent('POST', '/staff/wallet/passes/01PASS0000000000000000000A/stamp').single.idempotencyKey, isNotEmpty);
    expect(find.text(l.walletStampedReward), findsOneWidget);
    expect(find.text(l.walletRewardReady), findsOneWidget);
    expect(find.text(l.walletRewardIs('Free haircut')), findsOneWidget);
    expect(find.text(l.walletStampVisit), findsNothing);
  });

  testWidgets('a typed desk code works; already stamped today says so', (tester) async {
    final api = walletApi()
      ..json('POST /staff/wallet/scan', cardJson())
      ..on('POST /staff/wallet/passes/01PASS0000000000000000000A/stamp', (_) => FakeResponse.error(409, 'WALLET_ALREADY_STAMPED'));
    await pumpAs(tester, api, me(), '/me/wallet');
    await tester.enterText(find.byType(TextField), 'K7Q2-9XMB');
    await tester.tap(find.text(l.walletFind));
    await tester.pumpAndSettle();
    await tester.tap(find.text(l.walletStampVisit));
    await tester.pumpAndSettle();
    expect(find.text(l.walletAlreadyStamped), findsOneWidget);
  });

  testWidgets('an unknown code shows the error with retry; a paused card cannot be stamped', (tester) async {
    final api = walletApi()..on('POST /staff/wallet/scan', (_) => FakeResponse.error(404, 'NOT_FOUND'));
    await pumpAs(tester, api, me(), '/me/wallet', scanned: 'nope');
    await tester.tap(find.byTooltip(l.walletScan));
    await tester.pumpAndSettle();
    expect(find.text('Rashid'), findsNothing);

    api.json('POST /staff/wallet/scan', cardJson(active: false));
    await tester.tap(find.text(l.walletFind));
    await tester.pumpAndSettle();
    expect(find.text(l.walletPaused), findsOneWidget);
    await tester.tap(find.text(l.walletStampVisit));
    await tester.pumpAndSettle();
    expect(api.sent('POST', '/staff/wallet/passes/01PASS0000000000000000000A/stamp'), isEmpty);
  });
}
