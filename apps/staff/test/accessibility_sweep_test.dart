import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import 'work_fixtures.dart';

/// Phase 15 audit (MOB-03): every main staff screen, in Arabic (RTL) at 200% text on a small phone
/// (360 pt wide), lays out without overflow or exceptions, and at 100% text has labelled tap targets
/// of at least 48 dp. (Colour contrast is checked on the tokens: sb_ui/test/contrast_test.dart.)
void main() {
  const routes = ['/today', '/today/notifications', '/queue', '/customers', '/customers/C-BK1', '/pos', '/me', '/me/schedule', '/me/time-off'];

  Future<void> open(WidgetTester tester, String route, {required double textScale}) async {
    tester.view
      ..physicalSize = const Size(360, 740)
      ..devicePixelRatio = 1;
    tester.platformDispatcher.textScaleFactorTestValue = textScale;
    addTearDown(() {
      tester.view.reset();
      tester.platformDispatcher.clearTextScaleFactorTestValue();
    });
    await pumpWork(tester, api: workApi(), location: route, locale: const Locale('ar'));
  }

  for (final route in routes) {
    testWidgets('$route lays out in Arabic at 200% text', (tester) async {
      await open(tester, route, textScale: 2);
      expect(tester.takeException(), isNull, reason: route);
    });

    testWidgets('$route has labelled 48 dp tap targets', (tester) async {
      final semantics = tester.ensureSemantics();
      await open(tester, route, textScale: 1);
      await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));
      await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
      semantics.dispose();
    });
  }
}
