import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import 'work_fixtures.dart';

/// Goldens for the Phase 8 staff screens (also the report's screenshots). Regenerate with
/// `flutter test --update-goldens test/work_golden_test.dart`.
void main() {
  Future<void> capture(WidgetTester tester, String name, {required Locale locale, String location = '/today', Future<void> Function()? then}) async {
    tester.view
      ..physicalSize = const Size(390, 844)
      ..devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    final api = workApi()..json('GET /staff/bookings/BK1', bookingJson(status: 'completed', actions: []));
    await pumpWork(tester, api: api, location: location, locale: locale);
    await then?.call();
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/$name.png'));
  }

  testWidgets('today en', (t) => capture(t, 'today_en', locale: const Locale('en')));
  testWidgets('today ar', (t) => capture(t, 'today_ar', locale: const Locale('ar')));
  testWidgets('customer card ar', (t) => capture(t, 'customer_card_ar', locale: const Locale('ar'), location: '/customers/C-BK1'));
  testWidgets('customer card en', (t) => capture(t, 'customer_card_en', locale: const Locale('en'), location: '/customers/C-BK1'));
  testWidgets('capture sheet ar', (t) async {
    await capture(
      t,
      'capture_ar',
      locale: const Locale('ar'),
      location: '/today/booking/BK1',
      then: () async {
        await t.tap(find.byIcon(Icons.style_outlined));
        await t.pumpAndSettle();
        await t.tap(find.text('تدريج منخفض'));
        await t.pumpAndSettle();
      },
    );
  });
}
