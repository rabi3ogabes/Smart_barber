import 'dart:async';
import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:sb_core/sb_core.dart';

void main() {
  test('connects, authorises the private channel through the API, answers pings and emits events', () async {
    final incoming = StreamController<String>();
    final sent = <Map<String, Object?>>[];
    final authorised = <String>[];
    final client = RealtimeClient(
      uri: Uri.parse('ws://reverb.test:8080/app/key'),
      authorize: (socketId, channel) async {
        authorised.add('$socketId|$channel');
        return 'key:signature';
      },
      connector: (uri) => RealtimeSocket(
        messages: incoming.stream,
        send: (m) => sent.add((jsonDecode(m) as Map).cast<String, Object?>()),
        close: () async {},
      ),
    );
    final events = <RealtimeEvent>[];
    client.events.listen(events.add);

    client.subscribe('salon.S1.branch.B1');
    incoming.add(jsonEncode({'event': 'pusher:connection_established', 'data': jsonEncode({'socket_id': '123.456'})}));
    await Future<void>.delayed(Duration.zero);
    expect(authorised, ['123.456|private-salon.S1.branch.B1']);
    expect(sent.single['event'], 'pusher:subscribe');
    expect((sent.single['data']! as Map)['auth'], 'key:signature');

    incoming
      ..add(jsonEncode({'event': 'pusher:ping', 'data': '{}'}))
      ..add(jsonEncode({'event': 'booking.changed', 'channel': 'private-salon.S1.branch.B1', 'data': jsonEncode({'booking': 'BK1', 'action': 'arrived'})}));
    await Future<void>.delayed(Duration.zero);
    expect(sent.last['event'], 'pusher:pong');
    expect(events.single.name, 'booking.changed');
    expect(events.single.channel, 'salon.S1.branch.B1');
    expect(events.single.data['booking'], 'BK1');
    await client.dispose();
  });

  test('ignores garbage and keeps working when authorisation fails', () async {
    final incoming = StreamController<String>();
    final client = RealtimeClient(
      uri: Uri.parse('ws://x/app/k'),
      authorize: (_, _) async => throw StateError('403'),
      connector: (uri) => RealtimeSocket(messages: incoming.stream, send: (_) {}, close: () async {}),
    )..subscribe('salon.S1.branch.B1');
    incoming
      ..add('not json')
      ..add(jsonEncode({'event': 'pusher:connection_established', 'data': {'socket_id': '1.2'}}));
    await Future<void>.delayed(Duration.zero);
    await client.dispose();
  });

  test('reconnects after a drop, rejoins its channels and tells listeners to refetch what was missed', () async {
    final sockets = <StreamController<String>>[];
    final authorised = <String>[];
    final client = RealtimeClient(
      uri: Uri.parse('ws://reverb.test:8080/app/key'),
      authorize: (socketId, channel) async {
        authorised.add('$socketId|$channel');
        return 'key:sig';
      },
      connector: (uri) {
        final c = StreamController<String>();
        sockets.add(c);
        return RealtimeSocket(messages: c.stream, send: (_) {}, close: () async {});
      },
    );
    final events = <RealtimeEvent>[];
    client.events.listen(events.add);
    client.subscribe('customer.C1');
    sockets.last.add(jsonEncode({'event': 'pusher:connection_established', 'data': jsonEncode({'socket_id': '1.1'})}));
    await Future<void>.delayed(Duration.zero);
    expect(events, isEmpty); // the first connection is not a "restore"

    await sockets.last.close(); // network drop
    await Future<void>.delayed(const Duration(milliseconds: 2200)); // first backoff is 2 s
    expect(sockets, hasLength(2));
    sockets.last.add(jsonEncode({'event': 'pusher:connection_established', 'data': jsonEncode({'socket_id': '2.2'})}));
    await Future<void>.delayed(Duration.zero);

    expect(authorised, ['1.1|private-customer.C1', '2.2|private-customer.C1']);
    expect(events.single.name, RealtimeEvent.restored);
    await client.dispose();
  });
}
