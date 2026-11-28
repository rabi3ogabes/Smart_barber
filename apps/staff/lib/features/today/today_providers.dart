import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/session.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/today/live_updates.dart';

part 'today_providers.g.dart';

/// The salon's time zone (falls back to Qatar).
@riverpod
String salonTimezone(Ref ref) {
  final session = ref.watch(staffSessionProvider).value;
  return session is StaffSignedInState ? session.me.salon?.timezone ?? 'Asia/Qatar' : 'Asia/Qatar';
}

/// Today's bookings the signed-in user may see (a barber: their own — decided by the server).
/// Refetches on every live booking change.
@riverpod
Future<List<StaffBooking>> todayBookings(Ref ref) async {
  ref.listen(bookingEventsProvider, (_, _) => ref.invalidateSelf());
  final today = SbZonedTime.today(ref.watch(clockProvider)().toUtc(), ref.watch(salonTimezoneProvider));
  final list = (await ref.watch(staffWorkRepositoryProvider).bookings(date: today)).orThrow;
  return [...list]..sort((a, b) => a.startsAt.compareTo(b.startsAt));
}

@riverpod
Future<StaffRevenue> todayRevenue(Ref ref) async {
  ref.listen(bookingEventsProvider, (_, _) => ref.invalidateSelf());
  return (await ref.watch(staffWorkRepositoryProvider).revenue()).orThrow;
}

@riverpod
Future<StaffBooking> staffBooking(Ref ref, String id) async {
  ref.listen(bookingEventsProvider, (_, next) {
    if (next.value?.data['booking'] == id) ref.invalidateSelf();
  });
  return (await ref.watch(staffWorkRepositoryProvider).booking(id)).orThrow;
}

/// The chair right now: the booking in service, else the customer who has arrived.
StaffBooking? currentBooking(List<StaffBooking> list) =>
    list.where((b) => b.status == 'in_service').firstOrNull ?? list.where((b) => b.status == 'arrived').firstOrNull;

/// The next booking still to come.
StaffBooking? nextBooking(List<StaffBooking> list, DateTime nowUtc) => list
    .where((b) => (b.status == 'confirmed' || b.status == 'pending') && b.endsAt.isAfter(nowUtc))
    .firstOrNull;
