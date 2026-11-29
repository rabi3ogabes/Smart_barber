import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:sb_core/sb_core.dart';
import 'package:smartbarber_customer/app/app.dart';
import 'package:smartbarber_customer/app/providers.dart';

Future<void> bootstrap() async {
  final env = AppEnv.fromDefines();
  // Every error path is reported (Phase 15 audit, MOB-01); to Sentry when SENTRY_DSN is defined.
  await runGuarded(
    environment: env.flavor.name,
    sentryDsn: env.sentryDsn,
    release: env.release,
    body: () async {
      final prefs = await AppPreferences.load();
      runApp(
        ProviderScope(
          retry: noProviderRetry,
          overrides: [envProvider.overrideWithValue(env), preferencesProvider.overrideWithValue(prefs)],
          child: const CustomerApp(),
        ),
      );
    },
  );
}
