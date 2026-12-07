import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:smartbarber_customer/app/current_salon.dart';
import 'package:smartbarber_customer/features/wallet/wallet_providers.dart';

/// Reports once that the customer opened a nearby welcome, so a booking made now is attributed to
/// it in the salon's report. Fire-and-forget: the screen never waits for it or shows its errors.
class NearbyOpened extends ConsumerStatefulWidget {
  const new({required this.event, required this.child, super.key});

  final String event;
  final Widget child;

  @override
  ConsumerState<NearbyOpened> createState() => _NearbyOpenedState();
}

class _NearbyOpenedState extends ConsumerState<NearbyOpened> {
  @override
  void initState() {
    super.initState();
    final salon = ref.read(currentSalonProvider)?.slug;
    if (salon != null && RegExp(r'^\d{1,20}$').hasMatch(widget.event)) {
      unawaited(ref.read(nearbyRepositoryProvider).opened(salon, widget.event));
    }
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
