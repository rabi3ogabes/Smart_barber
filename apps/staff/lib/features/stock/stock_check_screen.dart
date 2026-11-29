import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/app/session.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';
import 'package:smartbarber_staff/features/common/display.dart';
import 'package:smartbarber_staff/l10n/generated/app_localizations.dart';

part 'stock_check_screen.g.dart';

/// Opens the camera scanner and returns the code read (overridden in tests).
typedef ScanLauncher = Future<String?> Function(BuildContext context);

@Riverpod(keepAlive: true)
ScanLauncher scanLauncher(Ref ref) => (context) => Navigator.of(context).push<String>(MaterialPageRoute(builder: (_) => const BarcodeScanScreen()));

/// The branch stock is checked at: the first of mine until I pick another.
@riverpod
class StockBranch extends _$StockBranch {
  @override
  String? build() {
    final session = ref.watch(staffSessionProvider).value;
    return session is StaffSignedInState ? session.me.branches.firstOrNull?.id : null;
  }

  String? get branch => state;

  set branch(String? id) => state = id;
}

/// Scan or type a barcode / SKU: the product, its price and the branch's stock (ADR-018). Staff
/// who may adjust stock can record professional products used in a service.
class StockCheckScreen extends ConsumerStatefulWidget {
  const new({super.key});

  @override
  ConsumerState<StockCheckScreen> createState() => _StockCheckScreenState();
}

class _StockCheckScreenState extends ConsumerState<StockCheckScreen> {
  final _code = TextEditingController();
  AsyncValue<ScannedProduct>? _result;
  String? _useKey;

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _lookup([String? scanned]) async {
    final code = (scanned ?? _code.text).trim();
    if (code.isEmpty) return;
    _code.text = code;
    setState(() => _result = const AsyncLoading());
    final res = await ref.read(staffInventoryRepositoryProvider).lookup(code, branch: ref.read(stockBranchProvider));
    if (!mounted) return;
    setState(() => _result = switch (res) {
      Ok(:final value) => AsyncData(value),
      Err(:final failure) => AsyncError(failure, StackTrace.current),
    });
  }

  Future<void> _scan() async {
    final code = await ref.read(scanLauncherProvider)(context);
    if (code != null && mounted) await _lookup(code);
  }

  Future<void> _use(ScannedProduct p) async {
    final l = AppLocalizations.of(context);
    final quantity = await showDialog<int>(context: context, builder: (_) => _QuantityDialog(title: l.stockUseTitle(context.tr(p.name))));
    if (quantity == null || !mounted) return;
    final branch = ref.read(stockBranchProvider);
    if (branch == null) return;
    _useKey ??= Idempotency.newKey();
    final res = await ref.read(staffInventoryRepositoryProvider).useInService(branch: branch, product: p.id, quantity: quantity, idempotencyKey: _useKey!);
    if (!mounted) return;
    switch (res) {
      case Ok():
        _useKey = null;
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l.stockUsed)));
        await _lookup(p.sku);
      case Err(:final failure):
        showFailure(context, failure);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final session = ref.watch(staffSessionProvider).value;
    final me = session is StaffSignedInState ? session.me : null;
    final branch = ref.watch(stockBranchProvider);
    final canUse = me?.can('inventory.adjust') ?? false;

    return Scaffold(
      appBar: AppBar(title: Text(l.stockTitle)),
      body: ListView(
        padding: const EdgeInsetsDirectional.all(SbSpace.lg),
        children: [
          if ((me?.branches.length ?? 0) > 1)
            Wrap(
              spacing: SbSpace.xs,
              children: [
                for (final b in me!.branches)
                  SbChip(
                    label: localize(b.name, context.lang),
                    selected: b.id == branch,
                    onTap: () {
                      ref.read(stockBranchProvider.notifier).branch = b.id;
                      unawaited(_lookup());
                    },
                  ),
              ],
            ),
          const SizedBox(height: SbSpace.md),
          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Expanded(
                child: SbTextField(
                  controller: _code,
                  label: l.stockCode,
                  hint: l.stockCodeHint,
                  textInputAction: TextInputAction.search,
                  onSubmitted: (_) => _lookup(),
                ),
              ),
              const SizedBox(width: SbSpace.sm),
              IconButton.filledTonal(tooltip: l.stockScan, onPressed: _scan, icon: const Icon(Icons.qr_code_scanner_rounded)),
            ],
          ),
          const SizedBox(height: SbSpace.sm),
          SbButton(label: l.stockFind, variant: SbButtonVariant.secondary, onPressed: _lookup),
          const SizedBox(height: SbSpace.lg),
          if (_result == null)
            SbEmptyState(icon: Icons.inventory_2_outlined, title: l.stockEmptyTitle, body: l.stockEmptyBody)
          else
            AsyncView<ScannedProduct>(
              value: _result!,
              onRetry: _lookup,
              builder: (context, p) => SbCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(context.tr(p.name), style: context.sbText.titleLarge),
                    Text([p.sku, ?p.barcode].join(' · '), textDirection: TextDirection.ltr, style: context.sbText.bodySmall?.copyWith(color: context.sbColors.textSecondary)),
                    const SizedBox(height: SbSpace.md),
                    Row(
                      children: [
                        Expanded(child: _Fact(label: l.stockPrice, value: p.price.formatted)),
                        if (p.onHand != null) Expanded(child: _Fact(label: l.stockOnHand, value: '${p.onHand}', warn: p.onHand! <= 0)),
                      ],
                    ),
                    if (p.professional) ...[const SizedBox(height: SbSpace.sm), SbBadge(label: l.stockProfessional, tone: SbTone.info)],
                    if (canUse && p.professional && branch != null) ...[
                      const SizedBox(height: SbSpace.lg),
                      SbButton(label: l.stockUse, icon: Icons.content_cut_rounded, expand: true, onPressed: () => _use(p)),
                    ],
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _Fact extends StatelessWidget {
  const new({required this.label, required this.value, this.warn = false});

  final String label;
  final String value;
  final bool warn;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(label, style: context.sbText.labelSmall?.copyWith(color: context.sbColors.textSecondary)),
      Text(value, textDirection: TextDirection.ltr, style: context.sbText.headlineSmall?.copyWith(color: warn ? context.sbColors.error : null)),
    ],
  );
}

class _QuantityDialog extends StatefulWidget {
  const new({required this.title});

  final String title;

  @override
  State<_QuantityDialog> createState() => _QuantityDialogState();
}

class _QuantityDialogState extends State<_QuantityDialog> {
  int _quantity = 1;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final sb = SbLocalizations.of(context);
    return AlertDialog(
      title: Text(widget.title),
      content: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          IconButton(tooltip: l.stockLess, onPressed: _quantity > 1 ? () => setState(() => _quantity--) : null, icon: const Icon(Icons.remove_rounded)),
          Text('$_quantity', style: context.sbText.headlineMedium),
          IconButton(tooltip: l.stockMore, onPressed: () => setState(() => _quantity++), icon: const Icon(Icons.add_rounded)),
        ],
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context), child: Text(sb.cancel)),
        TextButton(onPressed: () => Navigator.pop(context, _quantity), child: Text(l.stockRecord)),
      ],
    );
  }
}

/// Camera barcode scanner; pops with the first code it reads.
class BarcodeScanScreen extends StatefulWidget {
  const new({super.key});

  @override
  State<BarcodeScanScreen> createState() => _BarcodeScanScreenState();
}

class _BarcodeScanScreenState extends State<BarcodeScanScreen> {
  bool _done = false;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(l.stockScan)),
      body: MobileScanner(
        onDetect: (capture) {
          final value = capture.barcodes.map((b) => b.rawValue).whereType<String>().firstOrNull;
          if (_done || value == null || value.isEmpty) return;
          _done = true;
          context.pop(value);
        },
        errorBuilder: (context, error) => SbEmptyState(
          icon: Icons.no_photography_outlined,
          title: error.errorCode == MobileScannerErrorCode.permissionDenied ? l.cameraPermissionTitle : l.cameraUnavailable,
          body: l.cameraPermissionBody,
        ),
      ),
    );
  }
}
