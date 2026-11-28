import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:smartbarber_customer/app/current_salon.dart';
import 'package:smartbarber_customer/app/providers.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';

part 'loyalty_providers.g.dart';

@riverpod
LoyaltyRepository loyaltyRepository(Ref ref) => LoyaltyRepository(ref.watch(apiDioProvider));

/// The card and the memberships for the current salon, loaded together. Every figure is the
/// server's; the app never counts punches or points itself.
@riverpod
Future<({LoyaltyCard card, MembershipList memberships})> loyaltyOverview(Ref ref) async {
  final salon = ref.watch(currentSalonProvider);
  if (salon == null) throw StateError('No salon selected');
  final repo = ref.watch(loyaltyRepositoryProvider);
  final (card, memberships) = await (repo.card(salon.slug), repo.memberships(salon.slug)).wait;
  return (card: card.orThrow, memberships: memberships.orThrow);
}
