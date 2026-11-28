import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:smartbarber_customer/features/smart/smart_providers.dart';

import 'fake_api.dart';
import 'fixtures.dart';
import 'smart_test.dart' show entryJson, insightJson, overviewJson;

/// Goldens for the Phase 10 screens (also the report's screenshots). Regenerate with
/// `flutter test --update-goldens test/smart_golden_test.dart`.
void main() {
  Future<void> capture(WidgetTester tester, String name, Locale locale, {String? location, Map<String, Object?>? entry}) async {
    tester.view
      ..physicalSize = const Size(390, 844)
      ..devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    final api = salonApi()
      ..json('GET /customer/home', homeJson(rebooking: true, smartQueue: true, bookAgain: false))
      ..json('GET /customer/rebooking', insightJson())
      ..json('GET /customer/queue', overviewJson(entry: entry))
      ..json('GET /customer/queue/estimate', {'wait_minutes': 35, 'waiting': 2});
    await tester.pumpWidget(await appWith(api, locale: locale, extra: [queuePollProvider.overrideWithValue(const Duration(hours: 1))]));
    await tester.pumpAndSettle();
    if (location != null) {
      routerOf(tester).go(location);
      await tester.pumpAndSettle();
    }
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/$name.png'));
  }

  for (final locale in const [Locale('en'), Locale('ar')]) {
    final lang = locale.languageCode;
    testWidgets('home smart cards $lang', (t) => capture(t, 'home_smart_$lang', locale));
    testWidgets('queue place $lang', (t) => capture(t, 'queue_place_$lang', locale, location: '/home/queue', entry: entryJson()));
    testWidgets('queue join $lang', (t) => capture(t, 'queue_join_$lang', locale, location: '/home/queue'));
  }
}
