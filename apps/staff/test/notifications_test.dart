import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_core/sb_core.dart';
import 'package:smartbarber_staff/features/notifications/notifications_screen.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

import 'fake_api.dart';
import 'work_fixtures.dart';

final AppLocalizations l = lookupAppLocalizations(const Locale('en'));

Map<String, Object?> note(String id, {String event = 'staff.new_booking', String? link = '/booking/BK1', bool read = false}) => {
  'id': id,
  'event': event,
  'title': 'New booking',
  'body': 'Rashid booked a Haircut on Sat 28 Nov at 11:00.',
  'link': link,
  'data': <String, Object?>{},
  'read': read,
  'created_at': '2026-11-27T07:00:00Z',
};

String path(WidgetTester tester) => GoRouter.of(tester.element(find.byType(Scaffold).last)).state.uri.path;

void main() {
  test('server links map onto staff screens; dashboard-only links stay put', () {
    expect(staffLinkPath('/booking/BK1'), '/today/booking/BK1');
    expect(staffLinkPath('/me/schedule'), '/me/schedule');
    expect(staffLinkPath('/time-off'), isNull);
    expect(staffLinkPath('https://x.example'), isNull);
  });

  testWidgets('the bell on Today shows unread and refreshes when a booking changes live', (tester) async {
    var unread = 1;
    final events = StreamController<RealtimeEvent>();
    addTearDown(events.close);
    final api = workApi()..on('GET /staff/notifications/unread', (_) => FakeResponse.ok({'unread': unread}));
    await pumpWork(tester, api: api, events: events.stream);
    expect(find.text('1'), findsOneWidget);

    unread = 2;
    events.add(const RealtimeEvent('private-salon.1', 'booking.changed', {}));
    await tester.pumpAndSettle();
    expect(find.text('2'), findsOneWidget);
  });

  testWidgets('opening a new-booking notification marks it read and opens the booking', (tester) async {
    final api = workApi()
      ..json('GET /staff/notifications', [note('N1'), note('N2', event: 'staff.time_off_requested', link: '/time-off')], meta: {'next_cursor': null, 'unread': 2})
      ..json('POST /staff/notifications/N1/read', note('N1', read: true))
      ..json('POST /staff/notifications/read-all', {'marked': 1});
    await pumpWork(tester, api: api, location: '/today/notifications');
    await tester.tap(find.text('New booking').first);
    await tester.pumpAndSettle();
    expect(api.sent('POST', '/staff/notifications/N1/read'), hasLength(1));
    expect(path(tester), '/today/booking/BK1');

    GoRouter.of(tester.element(find.byType(Scaffold).last)).pop();
    await tester.pumpAndSettle();
    await tester.tap(find.text(l.notificationsReadAll));
    await tester.pumpAndSettle();
    expect(api.sent('POST', '/staff/notifications/read-all'), hasLength(1));
    expect(find.text(l.notificationsReadAll), findsNothing);
  });

  testWidgets('empty centre', (tester) async {
    final api = workApi()..json('GET /staff/notifications', <Object?>[], meta: {'next_cursor': null, 'unread': 0});
    await pumpWork(tester, api: api, location: '/today/notifications');
    expect(find.text(l.notificationsEmptyTitle), findsOneWidget);
  });
}
