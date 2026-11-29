import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';

class _Adapter implements HttpClientAdapter {
  new(this.handler);

  final ResponseBody Function(RequestOptions o) handler;
  final List<RequestOptions> requests = [];

  @override
  Future<ResponseBody> fetch(RequestOptions o, Stream<Uint8List>? _, Future<void>? _) async {
    requests.add(o);
    return handler(o);
  }

  @override
  void close({bool force = false}) {}
}

ResponseBody _json(int status, Object body) => ResponseBody.fromString(jsonEncode(body), status, headers: {
  Headers.contentTypeHeader: [Headers.jsonContentType],
});

const Map<String, Object> _tokens = {'token_type': 'Bearer', 'access_token': '1|abc', 'expires_in': 3600, 'refresh_token': 'r', 'refresh_expires_in': 5184000};
const env = AppEnv(flavor: Flavor.dev, apiBaseUrl: 'http://api.test/api/v1');

Dio _dio(_Adapter a) => ApiClient.bare(env: env, languageCode: () => 'ar', adapter: a);

void main() {
  group('StaffAuthRepository', () {
    test('turns 409 envelopes into the next sign-in step', () async {
      final adapter = _Adapter((o) => switch (o.path) {
        '/staff/auth/login' => _json(409, {
          'success': false, 'message': '', 'code': 'TWO_FACTOR_REQUIRED', 'errors': <String, Object?>{},
          'data': {'challenge_token': 'ch'},
        }),
        '/staff/auth/2fa' => _json(409, {
          'success': false, 'message': '', 'code': 'SALON_SELECTION_REQUIRED', 'errors': <String, Object?>{},
          'data': {
            'selection_token': 'sel',
            'memberships': [
              {'salon': 'S1', 'slug': 'salon-a', 'name': {'ar': 'صالون النخبة', 'en': 'Elite Barbers'}},
              {'salon': 'S2', 'slug': 'salon-b', 'name': {'ar': 'صالون اللؤلؤة', 'en': 'Pearl Grooming'}},
            ],
          },
        }),
        _ => _json(200, {'success': true, 'message': '', 'data': {'tokens': _tokens, 'salon': 'S2'}, 'meta': <String, Object?>{}}),
      });
      final repo = StaffAuthRepository(api: _dio(adapter), bare: _dio(adapter));

      final login = (await repo.login(email: 'a@b.c', password: 'x', deviceName: 'd')).valueOrNull;
      expect(login, isA<StaffTwoFactorRequired>().having((s) => s.challengeToken, 'token', 'ch'));

      final twoFactor = (await repo.verifyTwoFactor(challengeToken: 'ch', code: '123456')).valueOrNull;
      expect(twoFactor, isA<StaffSalonSelectionRequired>());
      final selection = twoFactor! as StaffSalonSelectionRequired;
      expect(selection.memberships.map((m) => localize(m.name, 'en')), ['Elite Barbers', 'Pearl Grooming']);

      final signedIn = (await repo.selectSalon(selectionToken: 'sel', salonId: 'S2')).valueOrNull;
      expect(signedIn, isA<StaffSignedIn>().having((s) => s.salonId, 'salon', 'S2'));
      expect((signedIn! as StaffSignedIn).tokens.accessToken, '1|abc');
      expect(adapter.requests.every((r) => !r.headers.containsKey('Authorization')), isTrue);
    });

    test('keeps real errors as failures', () async {
      final adapter = _Adapter((_) => _json(422, {'success': false, 'message': 'x', 'code': 'INVALID_CREDENTIALS', 'errors': <String, Object?>{}}));
      final repo = StaffAuthRepository(api: _dio(adapter), bare: _dio(adapter));

      final failure = (await repo.login(email: 'a@b.c', password: 'x', deviceName: 'd')).failureOrNull;
      expect(failure, isA<ApiFailure>().having((f) => f.code, 'code', 'INVALID_CREDENTIALS'));
    });

    test('parses /staff/me as the backend sends it', () async {
      final adapter = _Adapter((_) => _json(200, {
        'success': true, 'message': '', 'meta': <String, Object?>{},
        'data': {
          'user': {'id': 'U1', 'name': 'Barber', 'email': 'b@x.qa', 'phone': null, 'locale': 'ar', 'two_factor_enabled': false},
          'salon': {'id': 'S1', 'slug': 'salon-a', 'name': {'ar': 'صالون', 'en': 'Salon'}, 'currency': 'QAR', 'timezone': 'Asia/Qatar'},
          'roles': ['barber'],
          'permissions': ['dashboard.view', 'booking.view'],
          'branches': [{'id': 'B1', 'name': {'ar': 'فرع', 'en': 'West Bay'}}],
          'features': <String>[],
        },
      }));
      final me = (await StaffAuthRepository(api: _dio(adapter), bare: _dio(adapter)).me()).valueOrNull!;

      expect(me.salon!.currency, 'QAR');
      expect(me.can('booking.view'), isTrue);
      expect(me.can('payment.refund'), isFalse);
      expect(localize(me.branches.single.name, 'ar'), 'فرع');
    });
  });

  group('CustomerAuthRepository', () {
    test('requests and verifies a code', () async {
      final adapter = _Adapter((o) => o.path.endsWith('/otp')
          ? _json(200, {'success': true, 'message': '', 'data': {'expires_in': 300, 'retry_after': 60}, 'meta': <String, Object?>{}})
          : _json(200, {
              'success': true, 'message': '', 'meta': <String, Object?>{},
              'data': {
                'tokens': _tokens,
                'account': {'id': 'C1', 'phone': '+97455123456', 'name': null, 'email': null, 'locale': 'ar', 'profile_complete': false},
                'is_new': true,
              },
            }));
      final repo = CustomerAuthRepository(api: _dio(adapter), bare: _dio(adapter));

      expect((await repo.requestOtp('+97455123456')).valueOrNull, const OtpSent(expiresIn: 300, retryAfter: 60));
      final signIn = (await repo.verifyOtp(phone: '+97455123456', code: '123456', deviceName: 'Pixel')).valueOrNull!;
      expect(signIn.isNew, isTrue);
      expect(signIn.account.profileComplete, isFalse);
      expect(adapter.requests.last.data, {'phone': '+97455123456', 'code': '123456', 'device_name': 'Pixel'});
    });
  });

  test('localize falls back to the other language', () {
    expect(localize({'en': 'Only English'}, 'ar'), 'Only English');
    expect(localize(null, 'ar'), '');
  });

  group('NotificationRepository', () {
    test('customer calls carry the salon; the page reads cursor and unread from meta', () async {
      final adapter = _Adapter((o) => switch (o.path) {
        '/customer/notifications' => _json(200, {
          'success': true, 'message': '', 'meta': {'next_cursor': 'c2', 'unread': 4},
          'data': [
            {'id': 'N1', 'event': 'booking.confirmed', 'title': 'تم تأكيد حجزك', 'body': 'نراك السبت', 'link': 'smartbarber://booking/B1', 'data': <String, Object?>{}, 'read': false, 'created_at': '2026-11-27T07:00:00Z'},
          ],
        }),
        _ => _json(200, {'success': true, 'message': '', 'data': {'whatsapp_available': true, 'whatsapp_updates': true, 'whatsapp_offers': false, 'sms_offers': false}, 'meta': <String, Object?>{}}),
      });
      final page = (await NotificationRepository.customer(_dio(adapter)).list(salon: 'elite')).valueOrNull!;
      expect(page.nextCursor, 'c2');
      expect(page.unread, 4);
      expect(page.items.single.createdAt, DateTime.utc(2026, 11, 27, 7));
      expect(adapter.requests.single.queryParameters['salon'], 'elite');

      final consents = (await ConsentRepository(_dio(adapter)).save('elite', const CommunicationConsents(whatsappUpdates: true))).valueOrNull!;
      expect(consents.whatsappAvailable, isTrue);
      expect(adapter.requests.last.method, 'PUT');
      expect((adapter.requests.last.data as Map)['whatsapp_updates'], isTrue);
    });

    test('staff calls are scoped by the token, not a salon parameter', () async {
      final adapter = _Adapter((o) => _json(200, {'success': true, 'message': '', 'data': {'unread': 2}, 'meta': <String, Object?>{}}));
      expect((await NotificationRepository.staff(_dio(adapter)).unread()).valueOrNull, 2);
      expect(adapter.requests.single.path, '/staff/notifications/unread');
      expect(adapter.requests.single.queryParameters, isEmpty);
    });
  });

  group('StaffInventoryRepository', () {
    Map<String, Object?> m(int a) => {'amount': a, 'currency': 'QAR', 'formatted': 'QAR ${(a / 100).toStringAsFixed(2)}'};

    test('looks up a barcode at a branch and sends an idempotency key when recording use', () async {
      final adapter = _Adapter((o) => switch (o.path) {
        '/staff/products/lookup' => _json(200, {
          'success': true, 'message': '', 'meta': <String, Object?>{},
          'data': {'id': 'P1', 'name': {'ar': 'شمع', 'en': 'Wax'}, 'sku': 'WAX-1', 'barcode': '628', 'usage': 'both', 'price': m(4500), 'on_hand': -1},
        }),
        _ => _json(201, {'success': true, 'message': '', 'data': <String, Object?>{}, 'meta': <String, Object?>{}}),
      });
      final repo = StaffInventoryRepository(_dio(adapter));
      final p = (await repo.lookup('628', branch: 'B1')).valueOrNull!;
      expect(p.onHand, -1);
      expect(p.professional, isTrue);
      expect(adapter.requests.single.queryParameters, {'code': '628', 'branch': 'B1'});

      await repo.useInService(branch: 'B1', product: 'P1', quantity: 2, idempotencyKey: 'k-1');
      expect(adapter.requests.last.extra[Idempotency.extraKey], 'k-1'); // the app's client turns this into the Idempotency-Key header
    });

    test('reads my commissions and a statement with its lines', () async {
      final statement = {
        'id': 'S1', 'status': 'approved', 'locked': true, 'period': {'from': '2026-11-01', 'to': '2026-11-30'},
        'services': m(1200), 'products': m(0), 'tips': m(0), 'deductions': m(0), 'total': m(1200), 'approved_at': '2026-11-30T10:00:00Z',
        'lines': [
          {'kind': 'service', 'type': 'reverse', 'quantity': -1, 'item': {'en': 'Haircut'}, 'base': m(-6000), 'commission': m(-1200), 'at': '2026-11-29T10:00:00Z'},
        ],
        'deduction_items': <Object?>[],
      };
      final adapter = _Adapter((o) => _json(200, {
        'success': true, 'message': '', 'meta': <String, Object?>{},
        'data': o.path.endsWith('/S1') ? statement : {
          'this_month': {'from': '2026-11-01', 'to': '2026-11-30', 'services': m(0), 'products': m(0), 'tips': m(0), 'total': m(0)},
          'statements': [statement],
        },
      }));
      final repo = StaffInventoryRepository(_dio(adapter));
      expect((await repo.myCommissions()).valueOrNull!.statements.single.locked, isTrue);
      expect((await repo.statement('S1')).valueOrNull!.lines.single.commission.amount, -1200);
    });
  });
}
