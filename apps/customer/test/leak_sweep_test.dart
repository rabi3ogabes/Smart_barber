import 'package:flutter_test/flutter_test.dart';
import 'package:leak_tracker_flutter_testing/leak_tracker_flutter_testing.dart';
import 'package:material_ui/material_ui.dart';

import 'fake_api.dart';
import 'fixtures.dart';

/// Phase 15 audit (MOB-05): visiting every main screen leaks no disposable objects (controllers,
/// focus nodes, image streams) — the cause of slow growth on long sessions.
void main() {
  const routes = ['/home', '/home/rewards', '/home/notifications', '/book', '/ai-studio', '/appointments', '/profile', '/profile/notifications', '/booking/$bookingId'];

  FakeApi api() => salonApi()
    ..json('GET /customer/home', homeJson(next: bookingJson(), reviewPrompt: true))
    ..json('GET /customer/bookings/$bookingId', bookingJson())
    ..json('GET /customer/me/notification-preferences', {'booking_updates': true, 'reminders': true, 'offers': false})
    ..json('GET /customer/loyalty', loyaltyJson())
    ..json('GET /customer/memberships', membershipsJson)
    ..json('GET /customer/hair-history', hairHistoryJson)
    ..json('GET /customer/same-as-last-time', sameAsLastTimeJson)
    ..json('GET /customer/photo-consent', {'granted': true, 'policy_version': '2026-11'})
    ..json('GET /customer/haircut-styles', <Object?>[]);

  testWidgets('navigating through every main screen leaks nothing', experimentalLeakTesting: LeakTesting.settings.withTrackedAll().withIgnored(createdByTestHelpers: true), (tester) async {
    await tester.pumpWidget(await appWith(api()));
    await tester.pumpAndSettle();
    for (final route in routes) {
      routerOf(tester).go(route);
      await tester.pumpAndSettle();
    }
    expect(find.byType(MaterialApp), findsOneWidget);
  });
}
