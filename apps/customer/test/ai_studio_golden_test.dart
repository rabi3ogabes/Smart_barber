import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:smartbarber_customer/features/ai_studio/ai_studio_providers.dart';
import 'package:smartbarber_customer/features/ai_studio/ai_studio_tab.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

import 'ai_studio_test.dart' show addPhoto, cropStyle, genJson, photoBytes, sessionId, settleRequests, studioApi, styleBooking;
import 'fake_api.dart';
import 'fixtures.dart';

/// Goldens for the Phase 9 AI Studio screens (also the report's screenshots). Regenerate with
/// `flutter test --update-goldens test/ai_studio_golden_test.dart`.
void main() {
  Future<void> pump(WidgetTester tester, Locale locale, {String location = '/ai-studio'}) async {
    tester.view
      ..physicalSize = const Size(390, 844)
      ..devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    final api = studioApi()
      ..on('POST /customer/ai-studio/sessions/$sessionId/generations', (_) => FakeResponse(202, {'success': true, 'message': null, 'data': genJson('succeeded'), 'meta': <String, Object?>{}}))
      ..json('POST /customer/ai-studio/recommendations', {
        'label': {'en': 'Suggested based on your preferences and the photo provided', 'ar': 'مقترحة بناءً على تفضيلاتك والصورة المرسلة'},
        'top': {
          'style': cropStyle,
          'score': 7,
          'reasons': {
            'en': ['Short, like you asked', 'Easy to look after day to day', 'A modern look'],
            'ar': ['قصيرة كما طلبت', 'سهلة العناية يومياً', 'مظهر عصري'],
          },
          'booking': styleBooking,
        },
        'alternatives': <Object?>[],
      });
    await tester.pumpWidget(
      await appWith(
        api,
        locale: locale,
        extra: [
          studioPhotoPickerProvider.overrideWithValue((_) async => photoBytes),
          studioShareProvider.overrideWithValue((_) async {}),
        ],
      ),
    );
    await tester.pumpAndSettle();
    routerOf(tester).go(location);
    await tester.pumpAndSettle();
  }

  Future<void> shot(WidgetTester tester, String name) => expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/$name.png'));

  for (final locale in const [Locale('en'), Locale('ar')]) {
    final lang = locale.languageCode;
    final t = lookupAppLocalizations(locale);
    testWidgets('studio start $lang', (tester) async {
      await pump(tester, locale);
      await shot(tester, 'ai_studio_start_$lang');
    });

    testWidgets('studio result $lang', (tester) async {
      await pump(tester, locale);
      await addPhoto(tester, t);
      await tester.tap(find.text(lang == 'en' ? 'French crop' : 'قصة فرنسية'));
      await tester.pump();
      await tester.tap(find.text(t.aiTryItOn));
      await settleRequests(tester);
      await tester.pumpAndSettle();
      await shot(tester, 'ai_studio_result_$lang');
    });

    testWidgets('studio suggestions $lang', (tester) async {
      await pump(tester, locale, location: '/ai-studio/suits-me');
      for (final answer in [t.aiMaintenanceLow, t.aiLengthShort, t.aiVibeModern]) {
        await tester.tap(find.text(answer).first);
      }
      await tester.pump();
      await tester.tap(find.text(t.aiShowSuggestions));
      await tester.pumpAndSettle();
      await tester.drag(find.byType(Scrollable).first, const Offset(0, -300));
      await tester.pumpAndSettle();
      await shot(tester, 'ai_studio_suggestions_$lang');
    });
  }
}
