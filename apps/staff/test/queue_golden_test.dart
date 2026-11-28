import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import 'queue_test.dart' show boardJson, pumpQueue;
import 'work_fixtures.dart';

/// Goldens for the Phase 10 queue board (also the report's screenshots). Regenerate with
/// `flutter test --update-goldens test/queue_golden_test.dart`.
void main() {
  for (final lang in ['en', 'ar']) {
    testWidgets('queue board reception $lang', (tester) async {
      await pumpQueue(tester, workApi()..json('GET /staff/queue', boardJson(manage: true)), reception: true, locale: lang, height: 844);
      await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/queue_board_$lang.png'));
    });
  }
}
