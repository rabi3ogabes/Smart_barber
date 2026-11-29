import 'dart:async';
import 'dart:convert';
import 'dart:math';

import 'package:web_socket_channel/web_socket_channel.dart';

/// A live event on a private channel. Payloads carry ids only (the app refetches through the
/// authorised API), so nothing private travels on the socket.
class RealtimeEvent {
  const new(this.channel, this.name, this.data);

  /// Synthetic event after a reconnect: whatever was missed while offline must be refetched.
  static const restored = 'connection.restored';

  final String channel;
  final String name;
  final Map<String, Object?> data;
}

/// One open socket, as the client needs it.
class RealtimeSocket {
  const new({required this.messages, required this.send, required this.close});

  final Stream<String> messages;
  final void Function(String message) send;
  final Future<void> Function() close;
}

typedef RealtimeConnector = RealtimeSocket Function(Uri uri);

/// Signs a private-channel subscription: returns the `auth` string from
/// `POST /{staff|customer}/broadcasting/auth` (the server decides who may listen).
typedef RealtimeAuthorizer = Future<String> Function(String socketId, String channel);

/// Minimal Reverb / Pusher-protocol client for private channels: connects, authorises each
/// channel through the API, answers pings and reconnects with backoff. Live updates are a bonus —
/// screens still pull-to-refresh, so a dropped socket never loses data.
class RealtimeClient {
  new({required this.uri, required this.authorize, RealtimeConnector? connector}) : _connect = connector ?? _webSocket;

  /// `ws(s)://host:port/app/{key}?protocol=7&client=sb&version=1`.
  factory forReverb({required String scheme, required String host, required int port, required String key, required RealtimeAuthorizer authorize}) =>
      RealtimeClient(
        uri: Uri(scheme: scheme == 'https' ? 'wss' : 'ws', host: host, port: port, path: '/app/$key', queryParameters: {'protocol': '7', 'client': 'sb', 'version': '1'}),
        authorize: authorize,
      );

  final Uri uri;
  final RealtimeAuthorizer authorize;
  final RealtimeConnector _connect;

  final _events = StreamController<RealtimeEvent>.broadcast();
  final Set<String> _channels = {};
  RealtimeSocket? _socket;
  StreamSubscription<String>? _sub;
  String? _socketId;
  int _attempt = 0;
  Timer? _retry;
  bool _closed = false;
  bool _dropped = false;

  /// Events from every subscribed channel.
  Stream<RealtimeEvent> get events => _events.stream;

  /// Subscribes to `private-{channel}`; connects on first use.
  void subscribe(String channel) {
    final name = channel.startsWith('private-') ? channel : 'private-$channel';
    if (!_channels.add(name)) return;
    if (_socket == null) {
      _open();
    } else if (_socketId != null) {
      unawaited(_join(name));
    }
  }

  Future<void> dispose() async {
    _closed = true;
    _retry?.cancel();
    await _sub?.cancel();
    await _socket?.close();
    await _events.close();
  }

  void _open() {
    if (_closed) return;
    try {
      _socket = _connect(uri);
    } on Object {
      _scheduleReconnect();
      return;
    }
    _sub = _socket!.messages.listen(_onMessage, onDone: _onDrop, onError: (Object _) => _onDrop(), cancelOnError: true);
  }

  void _onMessage(String raw) {
    final Map<String, Object?> msg;
    try {
      msg = (jsonDecode(raw) as Map).cast<String, Object?>();
    } on Object {
      return;
    }
    final event = msg['event'] as String? ?? '';
    final data = _decode(msg['data']);
    switch (event) {
      case 'pusher:connection_established':
        _socketId = data['socket_id'] as String?;
        // After a drop, events may have been missed: tell listeners to refetch (Phase 15, REL-04).
        if (_dropped) _events.add(const RealtimeEvent('', RealtimeEvent.restored, {}));
        _dropped = false;
        _attempt = 0;
        for (final c in _channels) {
          unawaited(_join(c));
        }
      case 'pusher:ping':
        _socket?.send(jsonEncode({'event': 'pusher:pong', 'data': <String, Object?>{}}));
      case 'pusher:error' || 'pusher_internal:subscription_succeeded':
        break;
      default:
        final channel = msg['channel'] as String?;
        if (channel != null && !event.startsWith('pusher')) {
          final name = event.startsWith('.') ? event.substring(1) : event;
          _events.add(RealtimeEvent(channel.replaceFirst('private-', ''), name, data));
        }
    }
  }

  Future<void> _join(String channel) async {
    final socketId = _socketId;
    if (socketId == null) return;
    try {
      final auth = await authorize(socketId, channel);
      _socket?.send(jsonEncode({'event': 'pusher:subscribe', 'data': {'channel': channel, 'auth': auth}}));
    } on Object {
      // Not allowed or offline: the screen keeps working without live updates.
    }
  }

  void _onDrop() {
    _dropped = true;
    _socketId = null;
    _socket = null;
    _scheduleReconnect();
  }

  void _scheduleReconnect() {
    if (_closed) return;
    _attempt++;
    final delay = Duration(seconds: min(60, pow(2, min(_attempt, 6)).toInt()));
    _retry?.cancel();
    _retry = Timer(delay, _open);
  }

  static Map<String, Object?> _decode(Object? data) {
    if (data is Map) return data.cast<String, Object?>();
    if (data is String && data.isNotEmpty) {
      try {
        final decoded = jsonDecode(data);
        if (decoded is Map) return decoded.cast<String, Object?>();
      } on Object {
        return const {};
      }
    }
    return const {};
  }

  static RealtimeSocket _webSocket(Uri uri) {
    final channel = WebSocketChannel.connect(uri);
    return RealtimeSocket(
      messages: channel.stream.map((m) => '$m'),
      send: channel.sink.add,
      close: () => channel.sink.close().then((_) {}),
    );
  }
}
