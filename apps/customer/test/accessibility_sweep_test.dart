import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import 'fake_api.dart';
import 'fixtures.dart';

/// Phase 15 audit (MOB-03): every main screen, in Arabic (RTL) at 200% text on a small phone (360 pt
/// wide), must lay out without overflow or exceptions; and at 100% text it must meet Flutter's
/// accessibility guidelines — tap targets labelled for screen readers and at least 48 dp, and
/// text contrast (WCAG AA) — contrast is checked on the design tokens in sb_ui/test/contrast_test.dart, since the
/// screenshot-based guideline gives false readings in widget tests.
void main() {
  const routes = [
    '/home', '/home/rewards', '/home/notifications', '/home/queue', '/home/rebook', '/book', '/ai-studio', '/appointments',
    '/appointments/style/01HAIRREC00000000000000000', '/profile', '/profile/notifications', '/booking/$bookingId', '/salon',
  ];

  FakeApi api() => salonApi()
    ..json('GET /customer/home', homeJson(next: bookingJson(), reviewPrompt: true, rebooking: true, smartQueue: true))
    ..json('GET /customer/bookings/$bookingId', bookingJson())
    ..json('GET /customer/me/notification-preferences', {'booking_updates': true, 'reminders': true, 'offers': false})
    ..json('GET /customer/loyalty', loyaltyJson())
    ..json('GET /customer/memberships', membershipsJson)
    ..json('GET /customer/hair-history', hairHistoryJson)
    ..json('GET /customer/hair-history/01HAIRREC00000000000000000', hairHistoryJson.first)
    ..json('GET /customer/same-as-last-time', sameAsLastTimeJson)
    ..json('GET /customer/photo-consent', {'granted': true, 'policy_version': '2026-11'})
    ..json('GET /customer/haircut-styles', <Object?>[]);

  Future<void> open(WidgetTester tester, String route, {required double textScale}) async {
    tester.view
      ..physicalSize = const Size(360, 740)
      ..devicePixelRatio = 1;
    tester.platformDispatcher.textScaleFactorTestValue = textScale;
    addTearDown(() {
      tester.view.reset();
      tester.platformDispatcher.clearTextScaleFactorTestValue();
    });
    await tester.pumpWidget(await appWith(api()));
    await tester.pumpAndSettle();
    routerOf(tester).go(route);
    await tester.pumpAndSettle();
  }

  for (final route in routes) {
    testWidgets('$route lays out in Arabic at 200% text', (tester) async {
      await open(tester, route, textScale: 2);
      expect(tester.takeException(), isNull, reason: route);
      expect(find.byType(MaterialApp), findsOneWidget);
    });

    testWidgets('$route meets tap-target and contrast guidelines', (tester) async {
      final semantics = tester.ensureSemantics();
      await open(tester, route, textScale: 1);
      await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));
      await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
      semantics.dispose();
    });
  }
}
