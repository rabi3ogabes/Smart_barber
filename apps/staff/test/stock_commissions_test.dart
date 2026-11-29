import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/session.dart';
import 'package:smartbarber_staff/features/stock/stock_check_screen.dart';
import 'package:smartbarber_staff/features/today/live_updates.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

import 'fake_api.dart';
import 'helpers.dart';
import 'work_fixtures.dart';

final AppLocalizations l = lookupAppLocalizations(const Locale('en'));

StaffMe me({List<String> permissions = const [], List<String> features = const ['inventory', 'commission']}) => StaffMe(
  user: barberMe.user,
  salon: barberMe.salon,
  roles: const ['barber'],
  permissions: ['booking.view', ...permissions],
  branches: barberMe.branches,
  features: features,
);

Map<String, Object?> money(int amount) => {'amount': amount, 'currency': 'QAR', 'formatted': 'QAR ${(amount / 100).toStringAsFixed(2)}'};

Map<String, Object?> waxJson({int onHand = 7, String usage = 'professional'}) => {
  'id': 'P1',
  'name': {'ar': 'شمع', 'en': 'Hair wax'},
  'sku': 'WAX-1',
  'barcode': '6281234567890',
  'usage': usage,
  'price': money(4500),
  'cost': money(2000),
  'is_active': true,
  'on_hand': onHand,
};

Map<String, Object?> statementJson({bool locked = true}) => {
  'id': 'ST1',
  'status': locked ? 'approved' : 'draft',
  'locked': locked,
  'barber': {'id': 'BR1', 'name': {'ar': 'يوسف', 'en': 'Yousef'}},
  'period': {'from': '2026-11-01', 'to': '2026-11-30'},
  'services': money(1200),
  'products': money(0),
  'tips': money(1000),
  'deductions': money(200),
  'total': money(2000),
  'approved_at': locked ? '2026-11-30T10:00:00Z' : null,
  'lines': [
    {'kind': 'service', 'type': 'earn', 'quantity': 1, 'item': {'ar': 'قص', 'en': 'Haircut'}, 'base': money(6000), 'commission': money(1200), 'calc': 'percent', 'rate': 2000, 'at': '2026-11-27T08:00:00Z'},
  ],
  'deduction_items': [
    {'id': 1, 'amount': money(200), 'reason': 'Uniform'},
  ],
};

class _Session extends StaffSession {
  new(this.me);

  final StaffMe me;

  @override
  Future<StaffSessionState> build() async => StaffSignedInState(me);
}

Future<void> pumpAs(WidgetTester tester, FakeApi api, StaffMe who, String location, {String? scanned, String locale = 'en', double height = 1200}) async {
  tester.view
    ..physicalSize = Size(390, height)
    ..devicePixelRatio = 1;
  addTearDown(tester.view.reset);
  final overrides = [
    ...await baseOverrides(locale: locale),
    staffSessionProvider.overrideWith(() => _Session(who)),
    apiDioProvider.overrideWithValue(api.dio()),
    clockProvider.overrideWithValue(() => testNow),
    realtimeProvider.overrideWith((_) async => null),
    bookingEventsProvider.overrideWith((_) => const Stream.empty()),
    scanLauncherProvider.overrideWithValue((_) async => scanned),
  ];
  await tester.pumpWidget(routedApp(overrides: overrides, locale: Locale(locale)));
  await tester.pumpAndSettle();
  GoRouter.of(tester.element(find.byType(Scaffold).first)).go(location);
  await tester.pumpAndSettle();
}

FakeApi stockApi() => workApi()..json('GET /staff/notifications/unread', {'unread': 0});

void main() {
  testWidgets('Me shows Stock check and My commissions only with the feature and permission', (tester) async {
    await pumpAs(tester, stockApi(), me(permissions: ['inventory.view', 'commission.view']), '/me');
    expect(find.text(l.stockTitle), findsOneWidget);
    expect(find.text(l.commissionsTitle), findsOneWidget);
  });

  testWidgets('without the plan features, Me has neither', (tester) async {
    await pumpAs(tester, stockApi(), me(permissions: ['inventory.view', 'commission.view'], features: []), '/me');
    expect(find.text(l.stockTitle), findsNothing);
    expect(find.text(l.commissionsTitle), findsNothing);
  });

  testWidgets('a scanned barcode shows the product and stock; use in a service sends one retry-safe key', (tester) async {
    var onHand = 7;
    final api = stockApi()
      ..on('GET /staff/products/lookup', (r) => FakeResponse.ok(waxJson(onHand: onHand)))
      ..on('POST /staff/inventory/service-use', (r) {
        onHand -= (r.body! as Map)['quantity'] as int;
        return FakeResponse.ok(<String, Object?>{});
      });
    await pumpAs(tester, api, me(permissions: ['inventory.view', 'inventory.adjust']), '/me/stock', scanned: '6281234567890');
    expect(find.text(l.stockEmptyTitle), findsOneWidget);

    await tester.tap(find.byTooltip(l.stockScan));
    await tester.pumpAndSettle();
    expect(find.text('Hair wax'), findsOneWidget);
    expect(find.text('7'), findsOneWidget);
    expect(api.sent('GET', '/staff/products/lookup').single.query, {'code': '6281234567890', 'branch': 'B1'});

    await tester.tap(find.text(l.stockUse));
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip(l.stockMore));
    await tester.pump();
    await tester.tap(find.text(l.stockRecord));
    await tester.pumpAndSettle();
    final use = api.sent('POST', '/staff/inventory/service-use').single;
    expect(use.body, {'branch': 'B1', 'product': 'P1', 'quantity': 2});
    expect(use.idempotencyKey, isNotNull);
    expect(find.text('5'), findsOneWidget);
  });

  testWidgets('without inventory.adjust, or for a retail product, there is no "used" button; not found shows the message', (tester) async {
    final api = stockApi()..on('GET /staff/products/lookup', (r) => FakeResponse.ok(waxJson(usage: 'retail')));
    await pumpAs(tester, api, me(permissions: ['inventory.view', 'inventory.adjust']), '/me/stock');
    await tester.enterText(find.byType(TextField), 'WAX-1');
    await tester.tap(find.text(l.stockFind));
    await tester.pumpAndSettle();
    expect(find.text('Hair wax'), findsOneWidget);
    expect(find.text(l.stockUse), findsNothing);

    api.on('GET /staff/products/lookup', (_) => FakeResponse.error(404, 'PRODUCT_NOT_FOUND', message: 'No product with that barcode or SKU.'));
    await tester.tap(find.text(l.stockFind));
    await tester.pumpAndSettle();
    expect(find.text('No product with that barcode or SKU.'), findsOneWidget);
  });

  testWidgets('my commissions: this month, statements, and a locked statement with its lines and deductions', (tester) async {
    final api = stockApi()
      ..json('GET /staff/me/commissions', {
        'this_month': {'from': '2026-11-01', 'to': '2026-11-30', 'services': money(600), 'products': money(0), 'tips': money(500), 'total': money(1100)},
        'statements': [statementJson()],
      })
      ..json('GET /staff/me/commissions/ST1', statementJson());
    await pumpAs(tester, api, me(permissions: ['commission.view']), '/me/commissions');
    expect(find.text('QAR 11.00'), findsOneWidget);
    expect(find.text(l.commissionsApproved), findsOneWidget);
    await tester.tap(find.text('QAR 20.00'));
    await tester.pumpAndSettle();
    expect(find.text('Haircut'), findsOneWidget);
    expect(find.text('Uniform'), findsOneWidget);
    expect(find.text(l.commissionsLockedNote), findsOneWidget);
  });

  testWidgets('a failed commissions load offers retry', (tester) async {
    var fail = true;
    final api = stockApi()
      ..on('GET /staff/me/commissions', (_) => fail
          ? FakeResponse.error(503, 'SERVICE_UNAVAILABLE')
          : FakeResponse.ok({'this_month': {'from': '2026-11-01', 'to': '2026-11-30', 'services': money(0), 'products': money(0), 'tips': money(0), 'total': money(0)}, 'statements': <Object?>[]}));
    await pumpAs(tester, api, me(permissions: ['commission.view']), '/me/commissions');
    fail = false;
    await tester.tap(find.text(lookupSbLocalizations(const Locale('en')).retry));
    await tester.pumpAndSettle();
    expect(find.text(l.commissionsEmptyTitle), findsOneWidget);
  });

  // Goldens (also the report's screenshots). Regenerate with --update-goldens.
  for (final lang in ['en', 'ar']) {
    testWidgets('golden stock check $lang', (tester) async {
      final api = stockApi()..on('GET /staff/products/lookup', (_) => FakeResponse.ok(waxJson()));
      await pumpAs(tester, api, me(permissions: ['inventory.view', 'inventory.adjust']), '/me/stock', scanned: '6281234567890', locale: lang, height: 844);
      await tester.tap(find.byIcon(Icons.qr_code_scanner_rounded));
      await tester.pumpAndSettle();
      await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/stock_check_$lang.png'));
    });
    testWidgets('golden statement $lang', (tester) async {
      final api = stockApi()..json('GET /staff/me/commissions/ST1', statementJson());
      await pumpAs(tester, api, me(permissions: ['commission.view']), '/me/commissions/ST1', locale: lang, height: 844);
      await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/commission_statement_$lang.png'));
    });
  }
}
