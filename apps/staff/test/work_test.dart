import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations_en.dart';

import 'fake_api.dart';
import 'work_fixtures.dart';

final l = AppLocalizationsEn();
final SbLocalizations sb = lookupSbLocalizations(const Locale('en'));

void main() {
  group('today', () {
    testWidgets('shows my takings, the customer in the chair, who is next and the timeline', (tester) async {
      final api = workApi();
      await pumpWork(tester, api: api);

      expect(find.text('QAR 145.00'), findsOneWidget);
      expect(find.text(l.tipsAmount('QAR 10.00')), findsOneWidget);
      expect(find.text(l.inTheChair), findsOneWidget);
      expect(find.text('Omar'), findsWidgets);
      expect(find.text(l.nextUp), findsOneWidget);
      expect(find.text('Ali'), findsWidgets);
      await tester.scrollUntilVisible(find.text('Hamad'), 200, scrollable: find.byType(Scrollable).first);
      expect(find.text('Hamad'), findsOneWidget);
      expect(api.sent('GET', '/staff/bookings').single.query['date'], '2026-11-28');
    });

    testWidgets('refetches when a live booking change arrives', (tester) async {
      final api = workApi();
      final events = StreamController<RealtimeEvent>();
      await pumpWork(tester, api: api, events: events.stream);
      expect(api.sent('GET', '/staff/bookings'), hasLength(1));

      events.add(const RealtimeEvent('salon.S1.branch.B1', 'booking.changed', {'booking': 'BK1', 'action': 'arrived'}));
      await tester.pumpAndSettle();
      expect(api.sent('GET', '/staff/bookings'), hasLength(2));
      await events.close();
    });

    testWidgets('shows an empty day and an error with retry, never a raw exception', (tester) async {
      var calls = 0;
      final api = workApi()
        ..on('GET /staff/bookings', (_) {
          calls++;
          return calls == 1 ? FakeResponse.error(500, 'SERVER_ERROR', message: 'SQLSTATE[42S22]') : FakeResponse.ok(<Object?>[]);
        });
      await pumpWork(tester, api: api);
      expect(find.textContaining('SQLSTATE'), findsNothing);
      await tester.tap(find.text(sb.retry));
      await tester.pumpAndSettle();
      expect(find.text(l.noBookingsToday), findsOneWidget);
    });
  });

  group('at the chair', () {
    testWidgets('arrived → start → complete → capture with consent and a photo → handed to reception', (tester) async {
      var status = 'confirmed';
      final api = workApi()
        ..on('GET /staff/bookings/BK1', (_) => FakeResponse.ok(bookingJson(status: status, actions: switch (status) {
          'confirmed' => ['arrive'],
          'arrived' => ['start'],
          'in_service' => ['complete'],
          _ => <String>[],
        })))
        ..on('POST /staff/bookings/BK1/arrive', (_) => FakeResponse.ok(bookingJson(status: status = 'arrived')))
        ..on('POST /staff/bookings/BK1/start', (_) => FakeResponse.ok(bookingJson(status: status = 'in_service')))
        ..on('POST /staff/bookings/BK1/complete', (_) => FakeResponse.ok(bookingJson(status: status = 'completed')))
        ..json('POST /staff/customers/C-BK1/photo-consent', {'granted': true, 'policy_version': '2026-11'})
        ..json('POST /staff/bookings/BK1/hair-history', recordJson())
        ..json('POST /staff/hair-history/HR1/photos', recordJson(photos: 1))
        ..json('POST /staff/bookings/BK1/sale', saleJson());
      await pumpWork(tester, api: api, location: '/today/booking/BK1');

      await tester.tap(find.text(l.actionArrived));
      await tester.pumpAndSettle();
      await tester.tap(find.text(l.actionStart));
      await tester.pumpAndSettle();
      await tester.tap(find.text(l.actionComplete));
      await tester.pumpAndSettle();

      expect(find.text(l.captureTitle), findsOneWidget);
      await tester.tap(find.text('Low fade'));
      await tester.pump();
      await tester.scrollUntilVisible(find.text(l.askPhotoConsent), 200, scrollable: find.byType(Scrollable).last);
      await tester.tap(find.text(l.askPhotoConsent));
      await tester.pumpAndSettle();
      await tester.tap(find.text(l.consentAgreed));
      await tester.pumpAndSettle();
      await tester.tap(find.text(l.takePhoto));
      await tester.pumpAndSettle();
      expect(find.text(l.takeAnotherPhoto(1)), findsOneWidget);
      await tester.tap(find.text(l.saveAndContinue));
      await tester.pumpAndSettle();

      expect(find.text(l.saleSentToReception), findsOneWidget);
      expect(find.text('QAR 60.00'), findsWidgets);
      // Every transition and write carried an Idempotency-Key; the style went to the server.
      for (final a in ['arrive', 'start', 'complete']) {
        expect(api.sent('POST', '/staff/bookings/BK1/$a').single.idempotencyKey, isNotNull);
      }
      final record = api.sent('POST', '/staff/bookings/BK1/hair-history').last;
      expect((record.body! as Map)['hair_style'], 'ST1');
      expect(api.sent('POST', '/staff/hair-history/HR1/photos').single.idempotencyKey, isNotNull);
    });

    testWidgets('a photo refused for missing consent switches the camera off', (tester) async {
      final api = workApi()
        ..json('GET /staff/bookings/BK1', bookingJson(status: 'completed', actions: []))
        ..json('GET /staff/customers/C-BK1/card', cardJson(consent: true))
        ..json('POST /staff/bookings/BK1/hair-history', recordJson())
        ..on('POST /staff/hair-history/HR1/photos', (_) => FakeResponse.error(409, 'PHOTO_CONSENT_REQUIRED', message: 'The customer hasn’t agreed to photos at this salon.'));
      await pumpWork(tester, api: api, location: '/today/booking/BK1');
      await tester.tap(find.text(l.recordStyle));
      await tester.pumpAndSettle();
      await tester.scrollUntilVisible(find.text(l.takePhoto), 200, scrollable: find.byType(Scrollable).last);
      await tester.tap(find.text(l.takePhoto));
      await tester.pumpAndSettle();
      expect(find.text('The customer hasn’t agreed to photos at this salon.'), findsOneWidget);
      expect(find.text(l.askPhotoConsent), findsOneWidget);
    });

    testWidgets('adds an add-on priced by the server', (tester) async {
      final api = workApi()
        ..json('GET /staff/bookings/BK1', bookingJson(status: 'in_service', actions: ['complete']))
        ..json('GET /branches/B1/services', {
          'services': [
            {'id': 'SV1', 'name': {'ar': 'قص شعر', 'en': 'Haircut'}, 'duration_minutes': 30, 'price': money(6000), 'addons': [{'id': 'AD1', 'name': {'ar': 'غسيل', 'en': 'Wash'}, 'price': money(1500), 'extra_minutes': 10}]},
          ],
          'bundles': <Object?>[],
        })
        ..json('POST /staff/bookings/BK1/sale/items', saleJson(total: 7500));
      await pumpWork(tester, api: api, location: '/today/booking/BK1');
      await tester.tap(find.text(l.addService));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Wash'));
      await tester.pumpAndSettle();
      final sent = api.sent('POST', '/staff/bookings/BK1/sale/items').single;
      expect(sent.body, {'type': 'addon', 'ref': 'AD1'});
      expect(sent.idempotencyKey, isNotNull);
      expect(find.text(l.addedToSale('QAR 75.00')), findsOneWidget);
    });
  });

  testWidgets('customer card: visits, last style, favourites, preferences, notes, loyalty and history', (tester) async {
    await pumpWork(tester, api: workApi(), location: '/customers/C-BK1');
    expect(find.text('Ali'), findsOneWidget);
    expect(find.text(l.visitsCount(4)), findsOneWidget);
    expect(find.text(l.noShowsCount(1)), findsOneWidget);
    expect(find.text(l.prefersBarber('Yousef')), findsOneWidget);
    expect(find.text(l.notesLabel('Likes it quiet')), findsOneWidget);
    expect(find.text('Low fade'), findsWidgets);
    expect(find.text('French crop'), findsOneWidget);
    await tester.scrollUntilVisible(find.textContaining('4 / 5'), 200, scrollable: find.byType(Scrollable).first);
    expect(find.text('Buy 5, get 1 free'), findsOneWidget);
    expect(find.text(l.privateNoteLine('Sensitive scalp')), findsWidgets);
  });

  testWidgets('time off: request whole days with a key', (tester) async {
    final api = workApi()
      ..json('GET /staff/time-off', <Object?>[])
      ..json('POST /staff/time-off', {'id': 'T1', 'starts_at': '2026-12-01T21:00:00Z', 'ends_at': '2026-12-03T21:00:00Z', 'type': 'annual', 'status': 'pending', 'reason': null});
    await pumpWork(tester, api: api, location: '/me/time-off');
    expect(find.text(l.noTimeOff), findsOneWidget);
    await tester.tap(find.text(l.requestTimeOff));
    await tester.pumpAndSettle();
    await tester.tap(find.text(l.sendRequest));
    await tester.pumpAndSettle();
    expect(find.text(l.pickValidDates), findsOneWidget);
    expect(api.sent('POST', '/staff/time-off'), isEmpty);
  });
}
