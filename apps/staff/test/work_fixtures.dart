import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/misc.dart' show Override;
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/session.dart';
import 'package:smartbarber_staff/features/booking/booking_providers.dart';
import 'package:smartbarber_staff/features/today/live_updates.dart';

import 'fake_api.dart';
import 'helpers.dart';

/// 09:00 in Qatar on 28 Nov 2026.
final testNow = DateTime.utc(2026, 11, 28, 6);

const barberMe = StaffMe(
  user: StaffUser(id: 'U1', name: 'Yousef', locale: 'ar', twoFactorEnabled: false, email: 'yousef@salon.qa'),
  salon: SalonSummary(id: 'S1', slug: 'salon-a', name: {'ar': 'صالون النخبة', 'en': 'Elite Barbers'}, currency: 'QAR', timezone: 'Asia/Qatar'),
  roles: ['barber'],
  permissions: ['booking.view', 'hair_history.view', 'hair_history.record', 'loyalty.view'],
  branches: [BranchSummary(id: 'B1', name: {'ar': 'الخليج الغربي', 'en': 'West Bay'})],
  features: ['loyalty'],
);

class BarberSession extends StaffSession {
  @override
  Future<StaffSessionState> build() async => const StaffSignedInState(barberMe);
}

Map<String, Object?> money(int amount) => {'amount': amount, 'currency': 'QAR', 'formatted': 'QAR ${(amount / 100).toStringAsFixed(2)}'};

Map<String, Object?> bookingJson({String id = 'BK1', String status = 'confirmed', int hour = 7, String name = 'Ali', List<String> actions = const ['arrive']}) => {
  'id': id,
  'status': status,
  'source': 'app',
  'starts_at': DateTime.utc(2026, 11, 28, hour).toIso8601String(),
  'ends_at': DateTime.utc(2026, 11, 28, hour, 30).toIso8601String(),
  'blocked_until': DateTime.utc(2026, 11, 28, hour, 35).toIso8601String(),
  'branch': 'B1',
  'barber': {'id': 'BR1', 'name': {'ar': 'يوسف', 'en': 'Yousef'}},
  'items': [
    {'type': 'service', 'service': 'SV1', 'name': {'ar': 'قص شعر', 'en': 'Haircut'}, 'duration_minutes': 30, 'total': money(6000)},
  ],
  'subtotal': money(6000),
  'discount': money(0),
  'tax': money(0),
  'total': money(6000),
  'customer_notes': null,
  'customer': {'id': 'C-$id', 'name': name, 'phone': '+97455000001', 'visits': 4, 'no_shows': 0},
  'internal_notes': null,
  'actions': actions,
  'history': null,
};

final List<Map<String, Object?>> stylesJson = [
  {'id': 'ST1', 'name': {'ar': 'تدريج منخفض', 'en': 'Low fade'}, 'kind': 'hair', 'category': 'fade'},
  {'id': 'ST2', 'name': {'ar': 'قصة فرنسية', 'en': 'French crop'}, 'kind': 'hair', 'category': 'crop'},
  {'id': 'ST3', 'name': {'ar': 'لحية خفيفة', 'en': 'Stubble'}, 'kind': 'beard', 'category': 'beard_trim'},
];

Map<String, Object?> recordJson({int photos = 0}) => {
  'id': 'HR1',
  'at': DateTime.utc(2026, 11, 28, 7).toIso8601String(),
  'barber': {'id': 'BR1', 'name': {'ar': 'يوسف', 'en': 'Yousef'}},
  'hair_style': stylesJson[0],
  'beard_style': null,
  'guard_numbers': {'sides': 1, 'top': 4},
  'length_notes': null,
  'products_used': ['Matte wax'],
  'notes_visible': 'Grow the top two weeks',
  'notes_private': 'Sensitive scalp',
  'photos': <Object?>[],
  'photo_count': photos,
  'booking': 'BK1',
};

Map<String, Object?> cardJson({bool consent = false}) => {
  'id': 'C-BK1',
  'name': 'Ali',
  'phone': '+97455000001',
  'visits': 4,
  'no_shows': 1,
  'first_visit_at': null,
  'last_visit': {'at': DateTime.utc(2026, 11, 1, 7).toIso8601String(), 'barber': {'ar': 'يوسف', 'en': 'Yousef'}, 'services': [{'ar': 'قص شعر', 'en': 'Haircut'}], 'total': money(6000)},
  'last_style': recordJson(),
  'favourite_styles': [stylesJson[1]],
  'preferred_barber': {'ar': 'يوسف', 'en': 'Yousef'},
  'notes': 'Likes it quiet',
  'tags': ['VIP'],
  'balance_owed': money(0),
  'photo_consent': consent,
};

Map<String, Object?> saleJson({bool canCheckout = false, int total = 6000}) => {
  'id': 'PO1',
  'status': 'draft',
  'items': [
    {'id': 1, 'type': 'service', 'name': {'ar': 'قص شعر', 'en': 'Haircut'}, 'quantity': 1, 'total': money(6000)},
    if (total > 6000) {'id': 2, 'type': 'addon', 'name': {'ar': 'غسيل', 'en': 'Wash'}, 'quantity': 1, 'total': money(total - 6000)},
  ],
  'totals': {'subtotal': money(total), 'discount': money(0), 'total': money(total), 'due': money(total)},
  'handoff': {'can_checkout': canCheckout},
};

FakeApi workApi() => FakeApi()
  ..json('GET /staff/bookings', [
    bookingJson(id: 'BK0', status: 'in_service', hour: 6, name: 'Omar', actions: ['complete']),
    bookingJson(),
    bookingJson(id: 'BK2', status: 'completed', hour: 5, name: 'Hamad', actions: []),
  ])
  ..json('GET /staff/me/revenue', {'date': '2026-11-28', 'sales': money(14500), 'tips': money(1000), 'services': 2})
  ..json('GET /staff/haircut-styles', stylesJson)
  ..json('GET /staff/notifications/unread', {'unread': 0})
  ..json('GET /staff/customers/C-BK1/card', cardJson())
  ..json('GET /staff/customers/C-BK1/hair-history', [recordJson()])
  ..json('GET /staff/customers/C-BK1/loyalty', [
    {'id': 'LP1', 'type': 'punch_card', 'name': {'ar': 'بطاقة', 'en': 'Buy 5, get 1 free'}, 'punches': 4, 'required': 5, 'rules': <String, Object?>{}, 'rewards': <Object?>[], 'reward_ready': false, 'history': <Object?>[]},
  ]);

/// The signed-in barber's app on [location], against [api]. Live updates come from [events].
Future<void> pumpWork(
  WidgetTester tester, {
  required FakeApi api,
  String location = '/today',
  Locale locale = const Locale('en'),
  Stream<RealtimeEvent>? events,
  Future<Uint8List?> Function()? photo,
}) async {
  final overrides = <Override>[
    ...await baseOverrides(locale: locale.languageCode),
    staffSessionProvider.overrideWith(BarberSession.new),
    apiDioProvider.overrideWithValue(api.dio()),
    clockProvider.overrideWithValue(() => testNow),
    realtimeProvider.overrideWith((_) async => null),
    bookingEventsProvider.overrideWith((_) => events ?? const Stream.empty()),
    photoTakerProvider.overrideWithValue(photo ?? () async => Uint8List.fromList(const [1, 2, 3])),
  ];
  await tester.pumpWidget(routedApp(overrides: overrides, locale: locale));
  await tester.pumpAndSettle();
  if (location != '/today') {
    GoRouter.of(tester.element(find.byType(Scaffold).first)).go(location);
    await tester.pumpAndSettle();
  }
}
