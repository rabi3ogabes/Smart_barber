import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/features/notifications/notifications_screen.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

import 'fake_api.dart';
import 'fixtures.dart';

const en = Locale('en');
final AppLocalizations l = lookupAppLocalizations(en);
const bookingId = '01BOOKING00000000000000000';

Map<String, Object?> note(String id, {bool read = false, String? link}) => {
  'id': id,
  'event': 'booking.confirmed',
  'title': 'Booking confirmed',
  'body': 'See you Saturday at 10:00 with Yousef.',
  'link': link,
  'data': <String, Object?>{},
  'read': read,
  'created_at': '2026-11-27T07:00:00Z',
};

Future<FakeApi> pump(WidgetTester tester, FakeApi api, {String location = '/home'}) async {
  tester.view
    ..physicalSize = const Size(390, 1200)
    ..devicePixelRatio = 1;
  addTearDown(tester.view.reset);
  await tester.pumpWidget(await appWith(api, locale: en));
  await tester.pumpAndSettle();
  routerOf(tester).go(location);
  await tester.pumpAndSettle();
  return api;
}

void main() {
  test('deep links follow only the app scheme', () {
    expect(deepLinkPath('smartbarber://booking/abc'), '/booking/abc');
    expect(deepLinkPath('smartbarber://queue'), '/queue');
    expect(deepLinkPath('https://evil.example/x'), isNull);
    expect(deepLinkPath(null), isNull);
  });

  testWidgets('Home bell shows the unread count and opens the centre', (tester) async {
    final api = salonApi()
      ..json('GET /customer/notifications/unread', {'unread': 3})
      ..json('GET /customer/notifications', [note('n1')], meta: {'next_cursor': null, 'unread': 3});
    await pump(tester, api);
    expect(find.text('3'), findsOneWidget);
    await tester.tap(find.byTooltip(l.notificationsTitle));
    await tester.pumpAndSettle();
    expect(find.text('Booking confirmed'), findsOneWidget);
    expect(api.sent('GET', '/customer/notifications').single.query['salon'], 'elite');
  });

  testWidgets('tapping a notification marks it read and follows its link; mark all read', (tester) async {
    final api = salonApi()
      ..json('GET /customer/notifications', [note('n1', link: 'smartbarber://booking/$bookingId'), note('n2')], meta: {'next_cursor': null, 'unread': 2})
      ..on('POST /customer/notifications/n1/read', (_) => FakeResponse.ok(note('n1', read: true)))
      ..json('POST /customer/notifications/read-all', {'marked': 1})
      ..json('GET /customer/bookings/$bookingId', bookingJson());
    await pump(tester, api, location: '/home/notifications');
    expect(find.text(l.notificationsReadAll), findsOneWidget);
    await tester.tap(find.text('Booking confirmed').first);
    await tester.pumpAndSettle();
    expect(api.sent('POST', '/customer/notifications/n1/read'), hasLength(1));
    expect(routerOf(tester).state.uri.path, '/booking/$bookingId');

    routerOf(tester).pop();
    await tester.pumpAndSettle();
    await tester.tap(find.text(l.notificationsReadAll));
    await tester.pumpAndSettle();
    expect(api.sent('POST', '/customer/notifications/read-all'), hasLength(1));
    expect(find.text(l.notificationsReadAll), findsNothing);
  });

  testWidgets('empty centre explains what will appear', (tester) async {
    final api = salonApi()..json('GET /customer/notifications', <Object?>[], meta: {'next_cursor': null, 'unread': 0});
    await pump(tester, api, location: '/home/notifications');
    expect(find.text(l.notificationsEmptyTitle), findsOneWidget);
  });

  testWidgets('a failed load offers retry', (tester) async {
    final api = salonApi()..on('GET /customer/notifications', (_) => FakeResponse.error(503, 'SERVICE_UNAVAILABLE'));
    await pump(tester, api, location: '/home/notifications');
    final retry = find.text(lookupSbLocalizations(en).retry);
    expect(retry, findsOneWidget);
    await tester.tap(retry);
    await tester.pumpAndSettle();
    expect(api.sent('GET', '/customer/notifications'), hasLength(2));
  });

  testWidgets('WhatsApp opt-ins save to the server and revert when refused', (tester) async {
    var fail = false;
    final api = salonApi()
      ..json('GET /customer/me/notification-preferences', {'booking_updates': true, 'reminders': true, 'offers': false})
      ..json('GET /customer/communication-consents', {'whatsapp_available': true, 'whatsapp_updates': false, 'whatsapp_offers': false, 'sms_offers': false})
      ..on('PUT /customer/communication-consents', (r) => fail ? FakeResponse.error(503, 'SERVICE_UNAVAILABLE') : FakeResponse.ok({'whatsapp_available': true, ...(r.body! as Map).cast<String, Object?>()}));
    await pump(tester, api, location: '/profile/notifications');
    await tester.scrollUntilVisible(find.text(l.consentWhatsappOffers), 200);
    await tester.tap(find.text(l.consentWhatsappOffers));
    await tester.pumpAndSettle();
    final sent = api.sent('PUT', '/customer/communication-consents').single;
    expect(sent.query['salon'], 'elite');
    expect((sent.body! as Map)['whatsapp_offers'], true);
    expect(tester.widget<SwitchListTile>(find.widgetWithText(SwitchListTile, l.consentWhatsappOffers)).value, true);

    fail = true;
    await tester.tap(find.text(l.consentWhatsappUpdates));
    await tester.pumpAndSettle();
    expect(tester.widget<SwitchListTile>(find.widgetWithText(SwitchListTile, l.consentWhatsappUpdates)).value, false);
  });

  testWidgets('without a WhatsApp number the salon says so', (tester) async {
    final api = salonApi()..json('GET /customer/me/notification-preferences', {'booking_updates': true, 'reminders': true, 'offers': false});
    await pump(tester, api, location: '/profile/notifications');
    await tester.scrollUntilVisible(find.text(l.consentWhatsappUnavailable), 200);
    expect(find.text(l.consentWhatsappUpdates), findsNothing);
  });
}
