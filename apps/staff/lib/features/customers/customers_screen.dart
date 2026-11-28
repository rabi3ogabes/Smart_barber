import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/routes.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

/// Find a customer by name or phone (the server limits what each role may see).
class CustomersScreen extends ConsumerStatefulWidget {
  const new({super.key});

  @override
  ConsumerState<CustomersScreen> createState() => _CustomersScreenState();
}

class _CustomersScreenState extends ConsumerState<CustomersScreen> {
  final _query = TextEditingController();
  Timer? _debounce;
  AsyncValue<List<CustomerHit>>? _hits;

  @override
  void dispose() {
    _debounce?.cancel();
    _query.dispose();
    super.dispose();
  }

  void _search(String q) {
    _debounce?.cancel();
    if (q.trim().length < 2) {
      setState(() => _hits = null);
      return;
    }
    _debounce = Timer(const Duration(milliseconds: 300), () async {
      setState(() => _hits = const AsyncLoading());
      final result = await ref.read(staffWorkRepositoryProvider).searchCustomers(q.trim());
      if (!mounted) return;
      setState(() => _hits = switch (result) {
        Ok(:final value) => AsyncData(value),
        Err(:final failure) => AsyncError(failure, StackTrace.current),
      });
    });
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final hits = _hits;
    return Scaffold(
      appBar: AppBar(title: Text(l.tabCustomers)),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsetsDirectional.all(SbSpace.md),
            child: SbTextField(label: l.searchCustomers, hint: l.searchCustomersHint, controller: _query, onChanged: _search, textInputAction: TextInputAction.search),
          ),
          Expanded(
            child: hits == null
                ? SbEmptyState(icon: Icons.badge_outlined, title: l.customersHintTitle, body: l.customersHintBody)
                : AsyncView<List<CustomerHit>>(
                    value: hits,
                    onRetry: () => _search(_query.text),
                    isEmpty: (list) => list.isEmpty,
                    empty: SbEmptyState(icon: Icons.person_search_outlined, title: l.noCustomersFound),
                    builder: (context, list) => ListView.separated(
                      itemCount: list.length,
                      separatorBuilder: (_, _) => const Divider(height: 1),
                      itemBuilder: (context, i) => ListTile(
                        title: Text(list[i].name),
                        subtitle: Text(list[i].phone, textDirection: TextDirection.ltr, textAlign: TextAlign.start),
                        trailing: Text(l.visitsCount(list[i].visits), style: context.sbText.bodySmall),
                        onTap: () => CustomerCardRoute(id: list[i].id).go(context),
                      ),
                    ),
                  ),
          ),
        ],
      ),
    );
  }
}
