import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/features/smart/home_smart_cards.dart';
import 'package:smartbarber_customer/features/smart/smart_providers.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

import 'fake_api.dart';
import 'fixtures.dart';

const en = Locale('en');
final AppLocalizations l = lookupAppLocalizations(en);
final SbLocalizations sb = lookupSbLocalizations(en);
const entryId = '01QUEUEENTRY00000000000000';

Map<String, Object?> insightJson({bool due = true}) => {
  'typical_interval_days': 28,
  'visits_counted': 4,
  'last_visit_on': '2026-11-01',
  'predicted_next_visit_on': '2026-11-29',
  'snoozed_until': null,
  'has_upcoming_booking': false,
  'due': due,
};

Map<String, Object?> entryJson({String status = 'waiting', int position = 3}) => {
  'id': entryId,
  'status': status,
  'priority': 'normal',
  'position': status == 'waiting' ? position : null,
  'ahead': status == 'waiting' ? position - 1 : 0,
  'estimated_start_at': '2026-11-27T08:20:00Z',
  'estimated_wait_minutes': 20,
  'duration_minutes': 35,
  'services': [
    {'id': haircutId, 'name': {'ar': 'قص الشعر', 'en': 'Haircut'}},
  ],
  'preferred_barber': null,
  'assigned_barber': status == 'waiting' ? null : {'id': barberAId, 'name': {'ar': 'يوسف', 'en': 'Yousef'}},
  'joined_at': '2026-11-27T07:40:00Z',
  'called_at': null,
  'started_at': null,
};

Map<String, Object?> overviewJson({Map<String, Object?>? entry}) => {
  'entry': entry,
  'branches': [
    {'id': branchId, 'name': {'ar': 'الخليج الغربي', 'en': 'West Bay'}, 'waiting': 2, 'wait_minutes': 25},
  ],
};

Future<FakeApi> pump(WidgetTester tester, FakeApi api, {String? location}) async {
  tester.view
    ..physicalSize = const Size(390, 1200)
    ..devicePixelRatio = 1;
  addTearDown(tester.view.reset);
  await tester.pumpWidget(await appWith(api, locale: en, extra: [queuePollProvider.overrideWithValue(const Duration(hours: 1))]));
  await tester.pumpAndSettle();
  if (location != null) {
    routerOf(tester).go(location);
    await tester.pumpAndSettle();
  }
  return api;
}

Future<void> settle(WidgetTester tester) async {
  for (var i = 0; i < 5; i++) {
    await tester.pump(const Duration(milliseconds: 20));
  }
  await tester.pumpAndSettle();
}

void main() {
  group('rebooking', () {
    testWidgets('Home shows "Time for a fresh cut?" when due; Remind me later snoozes it', (tester) async {
      var due = true;
      final api = salonApi()
        ..json('GET /customer/home', homeJson(rebooking: true))
        ..on('GET /customer/rebooking', (_) => FakeResponse.ok(insightJson(due: due)))
        ..on('POST /customer/rebooking/snooze', (_) {
          due = false;
          return FakeResponse.ok(insightJson(due: false));
        });
      await pump(tester, api);
      expect(find.text(l.rebookTitle), findsOneWidget);
      expect(find.text(l.rebookBody(28, '29 Nov')), findsOneWidget);

      await tester.tap(find.text(l.remindMeLater));
      await settle(tester);
      expect(api.sent('POST', '/customer/rebooking/snooze').single.query['salon'], 'elite');
      expect(find.text(l.remindLaterDone), findsOneWidget);
      expect(find.text(l.rebookTitle), findsNothing);
    });

    testWidgets('Book now opens "Same as last time" with free times', (tester) async {
      final api = salonApi()
        ..json('GET /customer/home', homeJson(rebooking: true))
        ..json('GET /customer/rebooking', insightJson())
        ..json('GET /customer/same-as-last-time', sameAsLastTimeJson);
      await pump(tester, api);
      await tester.tap(find.descendant(of: find.byType(RebookingCard), matching: find.text(l.bookNow)));
      await tester.pumpAndSettle();
      expect(find.text(l.sameAsLastTime), findsOneWidget);
      expect(find.textContaining('14:00'), findsOneWidget);
      expect(find.text(l.remindMeLater), findsOneWidget);
    });

    testWidgets('no card when nothing is due', (tester) async {
      final api = salonApi()
        ..json('GET /customer/home', homeJson(rebooking: true))
        ..json('GET /customer/rebooking', insightJson(due: false));
      await pump(tester, api);
      expect(find.text(l.rebookTitle), findsNothing);
    });
  });

  group('queue', () {
    testWidgets('join with a service: the wait first, then my live place; leave asks first', (tester) async {
      Map<String, Object?>? mine;
      final api = salonApi()
        ..json('GET /customer/home', homeJson(smartQueue: true))
        ..on('GET /customer/queue', (_) => FakeResponse.ok(overviewJson(entry: mine)))
        ..json('GET /customer/queue/estimate', {'wait_minutes': 35, 'waiting': 2})
        ..on('POST /customer/queue', (_) {
          mine = entryJson();
          return FakeResponse(201, {'success': true, 'message': null, 'data': mine, 'meta': <String, Object?>{}});
        })
        ..on('DELETE /customer/queue/$entryId', (_) {
          mine = null;
          return FakeResponse.ok(entryJson(status: 'left'));
        });
      await pump(tester, api);
      expect(find.text(l.queueWaitNow(25)), findsOneWidget); // Home card
      await tester.tap(find.text(l.queueWalkIn));
      await tester.pumpAndSettle();

      expect(find.text(l.queuePickService), findsOneWidget);
      await tester.tap(find.text('Haircut'));
      await tester.pumpAndSettle();
      expect(find.text(l.queueWaitIfJoin(35)), findsOneWidget);
      await tester.tap(find.text('Yousef'));
      await tester.pump();
      await tester.tap(find.widgetWithText(SbButton, l.queueJoin));
      await settle(tester);
      final join = api.sent('POST', '/customer/queue').single;
      expect(join.body, {'branch': branchId, 'services': [haircutId], 'barber': barberAId});
      expect(join.idempotencyKey, isNotNull);

      expect(find.text(l.queuePosition(3)), findsOneWidget);
      expect(find.text(l.queueAhead(2)), findsOneWidget);
      expect(find.text(l.queueEstimate('11:20', 20)), findsOneWidget);

      await tester.tap(find.text(l.queueLeave));
      await tester.pumpAndSettle();
      expect(find.text(l.queueLeaveBody), findsOneWidget);
      await tester.tap(find.text(l.queueLeave).last);
      await settle(tester);
      expect(api.sent('DELETE', '/customer/queue/$entryId'), hasLength(1));
      expect(find.text(l.queueJoinTitle), findsOneWidget);
    });

    testWidgets('when called it says whose chair to go to', (tester) async {
      final api = salonApi()..json('GET /customer/queue', overviewJson(entry: entryJson(status: 'called')));
      await pump(tester, api, location: '/home/queue');
      expect(find.text(l.queueYourTurn), findsOneWidget);
      expect(find.text(l.queueGoToBarber('Yousef')), findsOneWidget);
    });

    testWidgets('a closed queue shows the server’s message', (tester) async {
      final api = salonApi()
        ..json('GET /customer/queue', overviewJson())
        ..json('GET /customer/queue/estimate', {'wait_minutes': null, 'waiting': 0})
        ..on('POST /customer/queue', (_) => FakeResponse.error(409, 'QUEUE_CLOSED', message: 'The queue is closed for today. Please book a time instead.'));
      await pump(tester, api, location: '/home/queue');
      await tester.tap(find.text('Haircut'));
      await tester.pumpAndSettle();
      expect(find.text(l.queueClosedToday), findsOneWidget);
      await tester.tap(find.widgetWithText(SbButton, l.queueJoin));
      await settle(tester);
      expect(find.text('The queue is closed for today. Please book a time instead.'), findsOneWidget);
    });
  });

  testWidgets('the barber step shows each barber’s match and reasons, best first', (tester) async {
    final api = salonApi()
      ..json('GET /branches/$branchId/barbers', [
        ...barbersJson,
        {
          'id': barberBId,
          'display_name': {'ar': 'سالم', 'en': 'Salem'},
          'bio': <Object?>[],
          'specialties': ['classic_cut'],
          'years_experience': 3,
          'photo_url': null,
          'rating': null,
        },
      ])
      ..json('GET /customer/barber-matches', [
        {
          'barber': {'id': barberBId, 'name': {'ar': 'سالم', 'en': 'Salem'}},
          'score': 82,
          'reasons': {
            'en': ['Your preferred barber', 'Free at 14:00 today'],
            'ar': ['حلاقك المفضّل'],
          },
          'next_free': '2026-11-27T11:00:00Z',
        },
        {
          'barber': {'id': barberAId, 'name': {'ar': 'يوسف', 'en': 'Yousef'}},
          'score': 61,
          'reasons': {
            'en': ['Specialises in Fades'],
            'ar': <String>[],
          },
          'next_free': null,
        },
      ]);
    await pump(tester, api);
    await tester.tap(find.text(l.tabBook));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Haircut'));
    await tester.pumpAndSettle();
    await tester.tap(find.text(sb.continueLabel));
    await tester.pumpAndSettle();

    expect(api.sent('GET', '/customer/barber-matches').last.query, containsPair('services[]', haircutId));
    expect(find.text(l.matchNote), findsOneWidget);
    expect(find.text(l.bestMatch(82)), findsOneWidget);
    expect(find.text(l.matchScore(61)), findsOneWidget);
    expect(find.text('Your preferred barber · Free at 14:00 today'), findsOneWidget);
    expect(tester.getTopLeft(find.text('Salem')).dy, lessThan(tester.getTopLeft(find.text('Yousef')).dy));
  });
}
