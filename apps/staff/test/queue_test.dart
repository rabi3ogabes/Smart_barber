import 'dart:async';

import 'package:flutter_riverpod/misc.dart' show Override;
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/session.dart';
import 'package:smartbarber_staff/features/today/live_updates.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

import 'fake_api.dart';
import 'helpers.dart';
import 'work_fixtures.dart';

final AppLocalizations l = lookupAppLocalizations(const Locale('en'));

const receptionMe = StaffMe(
  user: StaffUser(id: 'U9', name: 'Mona', locale: 'en', twoFactorEnabled: false, email: 'mona@salon.qa'),
  salon: SalonSummary(id: 'S1', slug: 'salon-a', name: {'ar': 'صالون النخبة', 'en': 'Elite Barbers'}, currency: 'QAR', timezone: 'Asia/Qatar'),
  roles: ['receptionist'],
  permissions: ['queue.view', 'queue.manage'],
  branches: [BranchSummary(id: 'B1', name: {'ar': 'الخليج الغربي', 'en': 'West Bay'})],
  features: ['smart_queue'],
);

class ReceptionSession extends StaffSession {
  @override
  Future<StaffSessionState> build() async => const StaffSignedInState(receptionMe);
}

Map<String, Object?> barberJson(String id, String name, {String? busyUntil}) => {
  'id': id,
  'name': {'ar': name, 'en': name},
  'busy_until': busyUntil,
  'in_service': busyUntil != null,
};

Map<String, Object?> entryJson(String id, String name, {String status = 'waiting', int? position, String priority = 'normal', Map<String, Object?>? assigned, String? reason}) => {
  'id': id,
  'status': status,
  'priority': priority,
  'position': position,
  'estimated_start_at': status == 'waiting' ? '2026-11-28T06:35:00Z' : null,
  'estimated_wait_minutes': status == 'waiting' ? 35 : null,
  'duration_minutes': 35,
  'services': [
    {'id': 'SV1', 'name': {'ar': 'قص', 'en': 'Haircut'}},
  ],
  'preferred_barber': null,
  'assigned_barber': assigned,
  'likely_barber': status == 'waiting' && assigned == null ? {'id': 'BB', 'name': {'ar': 'سالم', 'en': 'Salem'}} : null,
  'customer': {'id': 'C-$id', 'name': name, 'phone': '+97455100001'},
  'reorder_reason': reason,
  'booking': null,
  'joined_at': '2026-11-28T05:50:00Z',
};

Map<String, Object?> boardJson({required bool manage, List<Map<String, Object?>>? entries}) => {
  'branch': {'id': 'B1', 'name': {'ar': 'الخليج الغربي', 'en': 'West Bay'}, 'timezone': 'Asia/Qatar'},
  'entries': entries ??
      [
        entryJson('Q0', 'Omar', status: 'in_service', assigned: {'id': 'BA', 'name': {'ar': 'يوسف', 'en': 'Yousef'}}),
        entryJson('Q1', 'Xavi', position: 1, priority: 'vip'),
        entryJson('Q2', 'Yusuf', position: 2, reason: 'Has a flight'),
      ],
  'barbers': [barberJson('BA', 'Yousef', busyUntil: '2026-11-28T06:30:00Z'), barberJson('BB', 'Salem')],
  'can': {'manage': manage, 'own_barber': manage ? null : 'BA'},
};

Future<void> pumpQueue(WidgetTester tester, FakeApi api, {required bool reception, Stream<RealtimeEvent>? events, String locale = 'en', double height = 1400}) async {
  tester.view
    ..physicalSize = Size(390, height)
    ..devicePixelRatio = 1;
  addTearDown(tester.view.reset);
  final overrides = <Override>[
    ...await baseOverrides(locale: locale),
    staffSessionProvider.overrideWith(reception ? ReceptionSession.new : BarberSession.new),
    apiDioProvider.overrideWithValue(api.dio()),
    clockProvider.overrideWithValue(() => testNow),
    realtimeProvider.overrideWith((_) async => null),
    bookingEventsProvider.overrideWith((_) => const Stream.empty()),
    queueEventsProvider.overrideWith((_) => events ?? const Stream.empty()),
  ];
  await tester.pumpWidget(routedApp(overrides: overrides, locale: Locale(locale)));
  await tester.pumpAndSettle();
  GoRouter.of(tester.element(find.byType(Scaffold).first)).go('/queue');
  await tester.pumpAndSettle();
}

Future<void> settle(WidgetTester tester) async {
  for (var i = 0; i < 5; i++) {
    await tester.pump(const Duration(milliseconds: 20));
  }
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('a barber sees the line and calls the next person to their own chair only', (tester) async {
    final api = workApi()
      ..json('GET /staff/queue', boardJson(manage: false))
      ..json('POST /staff/queue/call-next', entryJson('Q1', 'Xavi', status: 'called', assigned: {'id': 'BA', 'name': {'ar': 'يوسف', 'en': 'Yousef'}}));
    await pumpQueue(tester, api, reception: false);

    expect(find.text(l.queueBookedUntil('09:30')), findsNothing); // in service, not "booked"
    expect(find.text(l.queueInChairUntil('09:30')), findsOneWidget);
    expect(find.text(l.queueFreeNow), findsOneWidget);
    expect(find.text('Xavi'), findsOneWidget);
    expect(find.text(l.queueVip), findsOneWidget);
    expect(find.text('${l.queueEstimate('09:35', 35)} · ${l.queueLikely('Salem')}'), findsWidgets);
    expect(find.text(l.queueMovedBecause('Has a flight')), findsOneWidget);
    expect(find.text(l.queueCallNext), findsOneWidget); // only for Yousef's own chair
    expect(find.text(l.queueAddWalkIn), findsNothing);
    expect(find.text(l.queueMove), findsNothing);
    expect(find.text(l.queueFinish), findsOneWidget); // Omar is in Yousef's chair

    await tester.tap(find.text(l.queueCallNext));
    await settle(tester);
    final call = api.sent('POST', '/staff/queue/call-next').single;
    expect(call.body, {'branch': 'B1', 'barber': 'BA'});
    expect(call.idempotencyKey, isNotNull);
    expect(api.sent('GET', '/staff/queue').length, greaterThanOrEqualTo(2));
  });

  testWidgets('reception adds a walk-in with services, barber and priority', (tester) async {
    final api = workApi()
      ..json('GET /staff/queue', boardJson(manage: true, entries: []))
      ..json('GET /branches/B1/services', {
        'services': [
          {'id': 'SV1', 'category': null, 'name': {'ar': 'قص', 'en': 'Haircut'}, 'description': <Object?>[], 'image_url': null, 'price': money(6000), 'duration_minutes': 30, 'addons': <Object?>[]},
        ],
        'bundles': <Object?>[],
      })
      ..on('POST /staff/queue', (_) => FakeResponse(201, {'success': true, 'message': null, 'data': entryJson('Q3', 'Zaid', position: 1), 'meta': <String, Object?>{}}));
    await pumpQueue(tester, api, reception: true);
    expect(find.text(l.queueEmptyTitle), findsOneWidget);

    await tester.tap(find.text(l.queueAddWalkIn));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField).at(0), 'Zaid');
    await tester.enterText(find.byType(TextField).at(1), '55100003');
    await tester.tap(find.text('Haircut'));
    await tester.tap(find.text('Salem').last);
    await tester.tap(find.text(l.queueVip));
    await tester.pump();
    await tester.tap(find.text(l.queueAdd));
    await settle(tester);
    final add = api.sent('POST', '/staff/queue').single;
    expect(add.body, {'branch': 'B1', 'name': 'Zaid', 'phone': '55100003', 'services': ['SV1'], 'barber': 'BB', 'priority': 'vip'});
    expect(add.idempotencyKey, isNotNull);
    expect(find.text(l.queueAdded), findsOneWidget);
  });

  testWidgets('moving someone needs a reason', (tester) async {
    final api = workApi()
      ..json('GET /staff/queue', boardJson(manage: true))
      ..json('POST /staff/queue/Q2/reorder', entryJson('Q2', 'Yusuf', position: 1, reason: 'Elderly customer'));
    await pumpQueue(tester, api, reception: true);
    await tester.tap(find.text(l.queueMove));
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(SbButton, l.queueMove));
    await tester.pumpAndSettle();
    expect(find.text(l.queueReasonRequired), findsOneWidget);
    expect(api.sent('POST', '/staff/queue/Q2/reorder'), isEmpty);

    await tester.enterText(find.byType(TextField), 'Elderly customer');
    await tester.tap(find.widgetWithText(SbButton, l.queueMove));
    await settle(tester);
    expect(api.sent('POST', '/staff/queue/Q2/reorder').single.body, {'position': 1, 'reason': 'Elderly customer'});
  });

  testWidgets('a live queue event refetches the board', (tester) async {
    final events = StreamController<RealtimeEvent>();
    addTearDown(events.close);
    final api = workApi()..json('GET /staff/queue', boardJson(manage: true));
    await pumpQueue(tester, api, reception: true, events: events.stream);
    final before = api.sent('GET', '/staff/queue').length;
    events.add(const RealtimeEvent('private-salon.S1.branch.B1', 'queue.changed', {'branch': 'B1'}));
    await settle(tester);
    expect(api.sent('GET', '/staff/queue').length, before + 1);
  });

  testWidgets('a failed load offers a retry', (tester) async {
    final api = workApi()..on('GET /staff/queue', (_) => FakeResponse.error(500, 'SERVER_ERROR'));
    await pumpQueue(tester, api, reception: true);
    expect(find.text(SbLocalizations.of(tester.element(find.byType(Scaffold).first)).retry), findsOneWidget);
  });
}
