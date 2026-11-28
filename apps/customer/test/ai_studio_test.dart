import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/features/ai_studio/ai_studio_providers.dart';
import 'package:smartbarber_customer/features/ai_studio/ai_studio_tab.dart';
import 'package:smartbarber_customer/features/ai_studio/before_after_slider.dart';
import 'package:smartbarber_customer/features/booking/booking_draft.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

import 'fake_api.dart';
import 'fixtures.dart';

const en = Locale('en');
final AppLocalizations l = lookupAppLocalizations(en);

/// A 1×1 PNG.
final Uint8List photoBytes = base64Decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

const sessionId = '01AISESSION000000000000000';
const genId = '01AIGEN0000000000000000000';
const cropId = '01STYLECROP000000000000000';

Map<String, Object?> overviewJson({int used = 2, bool quota = false, List<Object?> sessions = const [], List<Object?> saved = const []}) => {
  'usage': {'daily_limit': 5, 'daily_used': used, 'salon_quota_reached': quota},
  'retention_days': 30,
  'sessions': sessions,
  'saved': saved,
};

final Map<String, Object?> sessionJson = {
  'id': sessionId,
  'status': 'active',
  'original_url': null,
  'delete_after': '2026-12-27T10:00:00Z',
  'created_at': '2026-11-27T10:00:00Z',
};

final Map<String, Object?> cropStyle = {'id': cropId, 'name': {'ar': 'قصة فرنسية', 'en': 'French crop'}, 'kind': 'hair', 'category': 'crop'};

final Map<String, Object?> styleBooking = {
  'service': {'id': haircutId, 'name': {'ar': 'قص الشعر', 'en': 'Haircut'}},
  'barber': {'id': barberAId, 'name': {'ar': 'يوسف', 'en': 'Yousef'}},
};

Map<String, Object?> genJson(String status, {bool saved = false}) => {
  'id': genId,
  'session': sessionId,
  'status': status,
  'params': {'hairstyle': cropId},
  'style': cropStyle,
  'result_url': status == 'succeeded' ? 'http://media.test/result.png' : null,
  'original_url': null,
  'error': status == 'failed' ? {'code': 'PROVIDER_ERROR', 'message': 'We couldn’t create this preview. Please try again.'} : null,
  'attempts': 1,
  'saved': saved,
  'booking': styleBooking,
  'created_at': '2026-11-27T10:00:00Z',
};

FakeApi studioApi() => salonApi()
  ..json('GET /customer/ai-studio', overviewJson())
  ..json('GET /customer/ai-studio/options', {
    'hair': [cropStyle],
    'beard': <Object?>[],
    'lengths': ['short', 'medium', 'long'],
    'fades': ['none', 'low'],
    'colours': ['natural'],
  })
  ..on('POST /customer/ai-studio/sessions', (_) => FakeResponse(201, {'success': true, 'message': null, 'data': sessionJson, 'meta': <String, Object?>{}}));

class Recorder {
  final List<List<int>> shared = [];
}

Future<(FakeApi, Recorder)> pumpStudio(WidgetTester tester, {FakeApi? api, String location = '/ai-studio'}) async {
  tester.view
    ..physicalSize = const Size(390, 1400)
    ..devicePixelRatio = 1;
  addTearDown(tester.view.reset);
  final fake = api ?? studioApi();
  final rec = Recorder();
  await tester.pumpWidget(
    await appWith(
      fake,
      locale: en,
      extra: [
        studioPhotoPickerProvider.overrideWithValue((_) async => photoBytes),
        studioShareProvider.overrideWithValue((jpeg) async => rec.shared.add(jpeg)),
        studioPollProvider.overrideWithValue((every: const Duration(seconds: 1), maxChecks: 20)),
      ],
    ),
  );
  await tester.pumpAndSettle();
  routerOf(tester).go(location);
  await tester.pumpAndSettle();
  return (fake, rec);
}

Future<void> addPhoto(WidgetTester tester, [AppLocalizations? loc]) async {
  final t = loc ?? l;
  await tester.tap(find.text(t.aiAddPhoto));
  await tester.pumpAndSettle();
  expect(find.text(t.aiGuideFace), findsOneWidget); // guidance before the camera
  await tester.tap(find.text(t.aiTakePhoto));
  await tester.pumpAndSettle();
}

/// Lets in-flight fake requests finish without waiting for the progress animation to stop.
Future<void> settleRequests(WidgetTester tester) async {
  for (var i = 0; i < 5; i++) {
    await tester.pump(const Duration(milliseconds: 10));
  }
}

ProviderContainer containerOf(WidgetTester tester) => ProviderScope.containerOf(tester.element(find.byType(MaterialApp)));

void main() {
  testWidgets('says plainly when the salon doesn’t offer AI Studio', (tester) async {
    final api = studioApi()..on('GET /customer/ai-studio', (_) => FakeResponse.error(403, 'FEATURE_NOT_AVAILABLE'));
    await pumpStudio(tester, api: api);
    expect(find.text(l.aiNotOfferedTitle), findsOneWidget);
    expect(find.text(l.aiAddPhoto), findsNothing);
  });

  testWidgets('photo → style → queued preview → Before/After, save and share', (tester) async {
    var polls = 0;
    final api = studioApi()
      ..on('POST /customer/ai-studio/sessions/$sessionId/generations', (_) => FakeResponse(202, {'success': true, 'message': null, 'data': genJson('queued'), 'meta': <String, Object?>{}}))
      ..on('GET /customer/ai-studio/generations/$genId', (_) => FakeResponse.ok(genJson(++polls < 2 ? 'processing' : 'succeeded')))
      ..json('POST /customer/ai-studio/generations/$genId/save', genJson('succeeded', saved: true))
      ..on('GET /customer/ai-studio/generations/$genId/share', (_) => const FakeResponse(200, [1, 2, 3]));
    final (_, rec) = await pumpStudio(tester, api: api);

    expect(find.text(l.aiTriesLeft(3, 5)), findsOneWidget);
    expect(find.text(l.aiPrivacyNote(30)), findsOneWidget);
    await addPhoto(tester);
    final upload = api.sent('POST', '/customer/ai-studio/sessions').single;
    expect(upload.query['salon'], 'elite');
    expect(upload.idempotencyKey, isNotNull);

    // Nothing chosen yet: the button waits.
    expect(find.text(l.aiChooseSomething), findsOneWidget);
    expect(tester.widget<SbButton>(find.widgetWithText(SbButton, l.aiTryItOn)).onPressed, isNull);
    await tester.tap(find.text('French crop'));
    await tester.pump();
    await tester.tap(find.text(l.aiTryItOn));
    await settleRequests(tester);
    final gen = api.sent('POST', '/customer/ai-studio/sessions/$sessionId/generations').single;
    expect(gen.body, {'hairstyle': cropId});
    expect(gen.idempotencyKey, isNotNull);
    expect(find.text(l.aiGeneratingTitle), findsOneWidget);
    expect(find.text(l.aiGeneratingQueued), findsOneWidget);

    await tester.pump(const Duration(seconds: 1));
    await tester.pump();
    expect(find.text(l.aiGeneratingProcessing), findsOneWidget);
    await tester.pump(const Duration(seconds: 1));
    await tester.pumpAndSettle();
    expect(find.byType(BeforeAfterSlider), findsOneWidget);
    expect(find.text(l.aiPreviewDisclaimer), findsOneWidget);

    await tester.tap(find.text(l.aiSave));
    await tester.pumpAndSettle();
    expect(find.text(l.aiSaved), findsOneWidget);
    await tester.tap(find.text(l.aiShare));
    await tester.pumpAndSettle();
    expect(rec.shared, [
      [1, 2, 3],
    ]);

    await tester.tap(find.text(l.aiTryAnother));
    await tester.pumpAndSettle();
    expect(find.text(l.aiTryItOn), findsOneWidget); // same photo, back to the pickers
  });

  testWidgets('Book this style opens booking with the mapped service and barber', (tester) async {
    final api = studioApi()
      ..on('POST /customer/ai-studio/sessions/$sessionId/generations', (_) => FakeResponse(202, {'success': true, 'message': null, 'data': genJson('succeeded'), 'meta': <String, Object?>{}}));
    await pumpStudio(tester, api: api);
    await addPhoto(tester);
    await tester.tap(find.text(l.aiLengthShort));
    await tester.pump();
    await tester.tap(find.text(l.aiTryItOn));
    await tester.pumpAndSettle();
    await tester.tap(find.text(l.aiBookThisStyle));
    await tester.pumpAndSettle();
    final draft = containerOf(tester).read(bookingDraftProvider);
    expect(draft.services, {haircutId});
    expect(draft.barber, barberAId);
    expect(draft.step, BookingStep.time);
  });

  testWidgets('a failed preview shows the server’s friendly message and can be retried', (tester) async {
    final api = studioApi()
      ..on('POST /customer/ai-studio/sessions/$sessionId/generations', (_) => FakeResponse(202, {'success': true, 'message': null, 'data': genJson('queued'), 'meta': <String, Object?>{}}))
      ..json('GET /customer/ai-studio/generations/$genId', genJson('failed'));
    await pumpStudio(tester, api: api);
    await addPhoto(tester);
    await tester.tap(find.text('French crop'));
    await tester.pump();
    await tester.tap(find.text(l.aiTryItOn));
    await tester.pump();
    await tester.pump(const Duration(seconds: 1));
    await tester.pumpAndSettle();
    expect(find.text('We couldn’t create this preview. Please try again.'), findsOneWidget);
    await tester.tap(find.text(l.aiRetry));
    await settleRequests(tester);
    final keys = api.sent('POST', '/customer/ai-studio/sessions/$sessionId/generations').map((r) => r.idempotencyKey).toList();
    expect(keys, hasLength(2));
    expect(keys.toSet(), hasLength(2)); // a new attempt is a new request
    await tester.pump(const Duration(seconds: 1));
    await tester.pumpAndSettle();
  });

  testWidgets('the daily limit is shown and the try-on button waits', (tester) async {
    final api = studioApi()..json('GET /customer/ai-studio', overviewJson(used: 5));
    await pumpStudio(tester, api: api);
    expect(find.text(l.aiDailyLimitReached), findsOneWidget);
    await addPhoto(tester);
    await tester.tap(find.text('French crop'));
    await tester.pump();
    expect(tester.widget<SbButton>(find.widgetWithText(SbButton, l.aiTryItOn)).onPressed, isNull);
  });

  testWidgets('a limit reached on the server shows its message', (tester) async {
    final api = studioApi()
      ..on(
        'POST /customer/ai-studio/sessions/$sessionId/generations',
        (_) => FakeResponse.error(429, 'AI_STUDIO_DAILY_LIMIT', message: 'You’ve used today’s AI try-ons.'),
      );
    await pumpStudio(tester, api: api);
    await addPhoto(tester);
    await tester.tap(find.text('French crop'));
    await tester.pump();
    await tester.tap(find.text(l.aiTryItOn));
    await tester.pumpAndSettle();
    expect(find.text('You’ve used today’s AI try-ons.'), findsOneWidget);
  });

  testWidgets('deleting my photo asks first, then removes it on the server', (tester) async {
    final api = studioApi()..json('DELETE /customer/ai-studio/sessions/$sessionId', {'deleted': true});
    await pumpStudio(tester, api: api);
    await addPhoto(tester);
    await tester.tap(find.text(l.aiDeletePhoto));
    await tester.pumpAndSettle();
    expect(find.text(l.aiDeletePhotoBody), findsOneWidget);
    await tester.tap(find.text(l.aiDeletePhoto).last);
    await tester.pumpAndSettle();
    expect(api.sent('DELETE', '/customer/ai-studio/sessions/$sessionId'), hasLength(1));
    expect(find.text(l.aiDeleted), findsOneWidget);
    expect(find.text(l.aiAddPhoto), findsOneWidget);
  });

  testWidgets('"Which style suits me?" shows labelled suggestions; Try it on picks the style', (tester) async {
    final api = studioApi()
      ..json('POST /customer/ai-studio/recommendations', {
        'label': {'en': 'Suggested based on your preferences and the photo provided', 'ar': 'مقترحة بناءً على تفضيلاتك والصورة المرسلة'},
        'top': {
          'style': cropStyle,
          'score': 7,
          'reasons': {
            'en': ['Short, like you asked', 'Easy to look after day to day'],
            'ar': ['قصيرة كما طلبت'],
          },
          'booking': styleBooking,
        },
        'alternatives': <Object?>[],
      });
    await pumpStudio(tester, api: api, location: '/ai-studio/suits-me');
    expect(tester.widget<SbButton>(find.widgetWithText(SbButton, l.aiShowSuggestions)).onPressed, isNull);
    await tester.tap(find.text(l.aiMaintenanceLow));
    await tester.tap(find.text(l.aiLengthShort));
    await tester.tap(find.text(l.aiVibeModern));
    await tester.pump();
    await tester.tap(find.text(l.aiShowSuggestions));
    await tester.pumpAndSettle();
    expect(api.sent('POST', '/customer/ai-studio/recommendations').single.body, {'maintenance': 'low', 'length': 'short', 'vibe': 'modern'});
    expect(find.text('Suggested based on your preferences and the photo provided'), findsOneWidget);
    expect(find.text(l.aiTopPick), findsOneWidget);
    expect(find.text('Short, like you asked'), findsOneWidget);
    expect(find.text(l.aiWithBarber('Yousef')), findsOneWidget);

    await tester.tap(find.text(l.aiTryThis));
    await tester.pumpAndSettle();
    expect(containerOf(tester).read(studioFlowProvider).choice.hairstyle, cropId);
    expect(find.text(l.aiAddPhoto), findsOneWidget);
  });

  testWidgets('no close match says so instead of inventing one', (tester) async {
    final api = studioApi()
      ..json('POST /customer/ai-studio/recommendations', {
        'label': {'en': 'Suggested based on your preferences and the photo provided', 'ar': '…'},
        'top': null,
        'alternatives': <Object?>[],
      });
    await pumpStudio(tester, api: api, location: '/ai-studio/suits-me');
    await tester.tap(find.text(l.aiMaintenanceHigh));
    await tester.tap(find.text(l.aiLengthLong));
    await tester.tap(find.text(l.aiVibeBold));
    await tester.pump();
    await tester.tap(find.text(l.aiShowSuggestions));
    await tester.pumpAndSettle();
    expect(find.text(l.aiNoSuggestionTitle), findsOneWidget);
  });

  group('Before/After slider', () {
    Future<void> pumpSlider(WidgetTester tester, TextDirection dir) async {
      await tester.pumpWidget(
        MaterialApp(
          locale: en,
          localizationsDelegates: AppLocalizations.localizationsDelegates,
          supportedLocales: AppLocalizations.supportedLocales,
          theme: SbTheme.build(Brightness.light, languageCode: 'en'),
          home: Directionality(
            textDirection: dir,
            child: const Center(
              child: SizedBox(width: 200, child: BeforeAfterSlider(before: SizedBox.expand(), after: SizedBox.expand(), aspectRatio: 1)),
            ),
          ),
        ),
      );
    }

    String value(WidgetTester tester) => tester.getSemantics(find.bySemanticsLabel(RegExp('Drag to compare'))).value;

    testWidgets('measures from the start side in LTR and RTL', (tester) async {
      final handle = tester.ensureSemantics();
      await pumpSlider(tester, TextDirection.ltr);
      final box = tester.getRect(find.byType(BeforeAfterSlider));
      await tester.tapAt(Offset(box.left + box.width * 0.25, box.center.dy));
      await tester.pump();
      expect(value(tester), '25%');

      await pumpSlider(tester, TextDirection.rtl);
      await tester.tapAt(Offset(box.left + box.width * 0.25, box.center.dy));
      await tester.pump();
      expect(value(tester), '75%'); // the start side is on the right in Arabic

      // Dragging towards the end (left in RTL) shows more "Before".
      await tester.drag(find.byKey(const ValueKey('before-after-handle')), const Offset(-60, 0));
      await tester.pump();
      expect(int.parse(value(tester).replaceAll('%', '')), greaterThan(75));
      handle.dispose();
    });
  });
}
