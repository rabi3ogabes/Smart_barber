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

ResponseBody _ok(Object? data) => ResponseBody.fromString(jsonEncode({'success': true, 'message': null, 'data': data, 'meta': <String, Object?>{}}), 200, headers: {
  Headers.contentTypeHeader: [Headers.jsonContentType],
});

const env = AppEnv(flavor: Flavor.dev, apiBaseUrl: 'http://api.test/api/v1');

Dio _dio(_Adapter a) => ApiClient.bare(env: env, languageCode: () => 'en', adapter: a)..interceptors.add(IdempotencyInterceptor());

const Map<String, Object?> card = {
  'id': 'P1',
  'salon': 'Elite Barbers',
  'program': {'id': 'L1', 'name': 'Buy 5, get 1 free'},
  'customer': {'id': 'C1', 'name': 'Rashid'},
  'stamps': 2,
  'required': 5,
  'left': 3,
  'visits': 9,
  'rewards': [
    {'id': 'R1', 'expires_at': '2027-01-31T20:59:59Z'},
  ],
  'reward_ready': true,
  'reward_label': 'Free haircut',
  'terms': null,
  'design': {'layout': 'two_rows', 'empty_style': 'solid', 'label_stamps': {'en': 'Stamps'}, 'show_visits': false},
  'code': 'K7Q2-9XMB',
  'url': 'https://api.test/c/abc',
  'active': true,
  'apple_added': true,
  'google_added': false,
  'locale': 'en',
};

void main() {
  test('wallet card parses the server view; design falls back to the defaults', () {
    final c = WalletCardView.fromJson(card);
    expect(c.requiredCount, 5);
    expect(c.visits, 9);
    expect(c.rewards.single.expiresAt, DateTime.utc(2027, 1, 31, 20, 59, 59));
    expect(c.design.layout, 'two_rows');
    expect(c.design.emptyStyle, 'solid');
    expect(c.design.icon, 'scissors');
    expect(c.design.labelStamps, {'en': 'Stamps'});
    expect(c.design.showVisits, isFalse);
    expect(c.appleAdded, isTrue);
  });

  test('customer wallet: show and idempotent issue, scoped by salon', () async {
    final a = _Adapter((o) => _ok({'available': true, 'card': card, 'links': {'web': 'https://api.test/c/abc', 'apple': null, 'google': 'https://api.test/c/abc/google'}}));
    final repo = WalletRepository(_dio(a));
    final shown = (await repo.show('elite')).valueOrNull!;
    expect(shown.links!.google, 'https://api.test/c/abc/google');
    expect(shown.links!.apple, isNull);
    await repo.issue('elite', idempotencyKey: 'k-1');
    expect(a.requests.last.method, 'POST');
    expect(a.requests.last.queryParameters, {'salon': 'elite'});
    expect(a.requests.last.headers['Idempotency-Key'], 'k-1');
  });

  test('staff scan and stamp', () async {
    final a = _Adapter((o) => _ok(card));
    final repo = StaffWalletRepository(_dio(a));
    await repo.scan('K7Q2-9XMB');
    expect(a.requests.last.path, '/staff/wallet/scan');
    expect(a.requests.last.data, {'code': 'K7Q2-9XMB'});
    await repo.stamp('P1', idempotencyKey: 'k-2');
    expect(a.requests.last.path, '/staff/wallet/passes/P1/stamp');
    expect(a.requests.last.headers['Idempotency-Key'], 'k-2');
  });

  test('nearby: status, consent and entry reports', () async {
    final a = _Adapter((o) => switch (o.path) {
      '/customer/nearby/entries' => _ok({'id': '12', 'notified': false}),
      _ => _ok({'available': true, 'consent': true, 'zones': [{'id': 'Z1', 'lat': 25.2854, 'lng': 51.531, 'radius_m': 800}]}),
    });
    final repo = NearbyRepository(_dio(a));
    final status = (await repo.status('elite')).valueOrNull!;
    expect(status.zones.single.radiusM, 800);
    await repo.setConsent('elite', granted: true, platform: 'ios');
    expect(a.requests.last.method, 'PUT');
    expect(a.requests.last.data, {'granted': true, 'platform': 'ios'});
    final entry = (await repo.reportEntry('elite', zone: 'Z1', eventId: 'Z1-1')).valueOrNull!;
    expect(entry.notified, isFalse);
    expect(a.requests.last.data, {'zone': 'Z1', 'event_id': 'Z1-1'}); // no position: not sent
    await repo.opened('elite', '12');
    expect(a.requests.last.path, '/customer/nearby/events/12/opened');
  });
}
