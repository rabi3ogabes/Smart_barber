import 'package:flutter/foundation.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:sb_core/sb_core.dart';

class _Recorder implements CrashReporter {
  final reports = <Object>[];

  @override
  Future<void> report(Object error, StackTrace? stack, {bool fatal = false}) async => reports.add(error);
}

void main() {
  test('runGuarded reports framework and uncaught async errors without a DSN', () async {
    final previousFlutter = FlutterError.onError;
    final previousPlatform = PlatformDispatcher.instance.onError;
    var ran = false;
    await runGuarded(environment: 'test', body: () async => ran = true);
    final recorder = _Recorder();
    crashReporter = recorder;

    FlutterError.onError!(FlutterErrorDetails(exception: StateError('build failed')));
    final handled = PlatformDispatcher.instance.onError!(StateError('async failed'), StackTrace.current);

    expect(ran, isTrue);
    expect(handled, isTrue);
    expect(recorder.reports.map((e) => '$e'), ['Bad state: build failed', 'Bad state: async failed']);
    FlutterError.onError = previousFlutter;
    PlatformDispatcher.instance.onError = previousPlatform;
  });
}
