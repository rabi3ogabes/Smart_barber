import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';
import 'package:smartbarber_customer/features/common/display.dart';
import 'package:smartbarber_customer/features/history/history_tab.dart';
import 'package:smartbarber_customer/features/smart/smart_providers.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

/// "Time for your next cut?" — opened from the reminder (smartbarber://rebook) or Home's card:
/// my usual gap, "Same as last time" with free times, and "Remind me later".
class RebookScreen extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(l.rebookTitle)),
      body: AsyncView<RebookingInsight?>(
        value: ref.watch(rebookingInsightProvider),
        onRetry: () => ref.invalidate(rebookingInsightProvider),
        loading: const Padding(padding: EdgeInsetsDirectional.all(SbSpace.lg), child: SbSkeletonList()),
        builder: (context, insight) => ListView(
          padding: const EdgeInsetsDirectional.all(SbSpace.lg),
          children: [
            if (insight != null) ...[
              Text(rebookLine(context, insight), style: context.sbText.bodyLarge),
              const SizedBox(height: SbSpace.lg),
            ],
            const SameAsLastTimeCard(),
            if (insight != null && !insight.hasUpcomingBooking) ...[
              const SizedBox(height: SbSpace.md),
              SbButton(label: l.remindMeLater, variant: SbButtonVariant.ghost, icon: Icons.snooze_rounded, onPressed: () => remindLater(context, ref)),
            ],
          ],
        ),
      ),
    );
  }
}

/// "You usually come every 28 days — we expected you around 29 Mar."
String rebookLine(BuildContext context, RebookingInsight i) {
  final l = AppLocalizations.of(context);
  final date = DateFormat.MMMd(context.lang == 'ar' ? 'ar' : 'en_GB').format(DateTime.parse(i.predictedNextVisitOn));
  return l.rebookBody(i.typicalIntervalDays, date);
}

Future<void> remindLater(BuildContext context, WidgetRef ref) async {
  final l = AppLocalizations.of(context);
  final failure = await snoozeRebooking(ref);
  if (!context.mounted) return;
  failure == null ? showMessage(context, l.remindLaterDone) : showFailure(context, failure);
}
