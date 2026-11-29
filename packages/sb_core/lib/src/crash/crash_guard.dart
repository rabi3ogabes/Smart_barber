import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:sentry_flutter/sentry_flutter.dart';

/// Where uncaught errors go (Phase 15 audit, MOB-01).
abstract interface class CrashReporter {
  Future<void> report(Object error, StackTrace? stack, {bool fatal = false});
}

/// Debug builds and builds without a DSN: print, never send anything.
class DebugCrashReporter implements CrashReporter {
  const new();

  @override
  Future<void> report(
    Object error,
    StackTrace? stack, {
    bool fatal = false,
  }) async {
    debugPrint('Uncaught${fatal ? ' (fatal)' : ''}: $error\n$stack');
  }
}

/// Sentry, with no personal data: no IP, no user, no request bodies (sendDefaultPii = false).
class SentryCrashReporter implements CrashReporter {
  const new();

  @override
  Future<void> report(Object error, StackTrace? stack, {bool fatal = false}) =>
      Sentry.captureException(error, stackTrace: stack).then((_) {});
}

/// The reporter in use; set by [runGuarded].
CrashReporter crashReporter = const DebugCrashReporter();

/// Starts the app with every error path covered: Flutter framework errors, uncaught async errors
/// and platform errors are reported, and in release builds a widget that fails to build shows
/// nothing instead of the red/grey error box. With [sentryDsn] set (dart-define `SENTRY_DSN`),
/// errors go to Sentry; otherwise only to the debug log.
Future<void> runGuarded({
  required Future<void> Function() body,
  required String environment,
  String sentryDsn = '',
  String release = '',
}) async {
  void install() {
    final previous = FlutterError.onError;
    FlutterError.onError = (details) {
      previous?.call(details);
      unawaited(crashReporter.report(details.exception, details.stack));
    };
    PlatformDispatcher.instance.onError = (error, stack) {
      unawaited(crashReporter.report(error, stack, fatal: true));
      return true;
    };
    if (kReleaseMode) {
      ErrorWidget.builder = (_) => const SizedBox.shrink();
    }
  }

  if (sentryDsn.isEmpty) {
    crashReporter = const DebugCrashReporter();
    WidgetsFlutterBinding.ensureInitialized();
    install();
    await body();
    return;
  }
  crashReporter = const SentryCrashReporter();
  await SentryFlutter.init(
    (o) {
      o
        ..dsn = sentryDsn
        ..environment = environment
        ..release = release.isEmpty ? null : release
        ..sendDefaultPii = false
        ..tracesSampleRate =
            0.05 // app start and slow screens, sampled
        ..attachScreenshot =
            false // screens show customers' names and photos
        ..attachViewHierarchy = false;
    },
    appRunner: () async {
      install();
      await body();
    },
  );
}
