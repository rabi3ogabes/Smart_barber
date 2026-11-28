import 'dart:async';
import 'dart:io';
import 'dart:typed_data';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';
import 'package:path_provider/path_provider.dart';
import 'package:sb_api/sb_api.dart';
import 'package:sb_core/sb_core.dart';
import 'package:sb_ui/sb_ui.dart';
import 'package:share_plus/share_plus.dart';
import 'package:smartbarber_customer/app/current_salon.dart';
import 'package:smartbarber_customer/app/routes.dart';
import 'package:smartbarber_customer/features/ai_studio/ai_studio_providers.dart';
import 'package:smartbarber_customer/features/ai_studio/before_after_slider.dart';
import 'package:smartbarber_customer/features/ai_studio/studio_labels.dart';
import 'package:smartbarber_customer/features/booking/booking_draft.dart';
import 'package:smartbarber_customer/features/common/async_view.dart';
import 'package:smartbarber_customer/features/common/display.dart';
import 'package:smartbarber_customer/features/home/home_providers.dart';
import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

/// Hands the watermarked preview to the system share sheet; replaceable in tests.
final studioShareProvider = Provider<Future<void> Function(List<int> jpeg)>(
  (ref) => (jpeg) async {
    final dir = await getTemporaryDirectory();
    final file = File('${dir.path}/smart-barber-preview.jpg');
    await file.writeAsBytes(jpeg, flush: true);
    await SharePlus.instance.share(ShareParams(files: [XFile(file.path, mimeType: 'image/jpeg')]));
  },
);

/// AI Hair Studio: add a photo (with guidance) → pick a style → the preview is made on the
/// server → compare Before / After → try another, save, book or share. Plus "Which style suits
/// me?" and saved styles. Limits, styles and the booking mapping all come from the server.
class AiStudioTab extends ConsumerWidget {
  const new({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final overview = ref.watch(studioOverviewProvider);
    final notOffered = overview.error is ApiFailure && (overview.error! as ApiFailure).code == ApiErrorCode.featureNotAvailable;

    return Scaffold(
      appBar: AppBar(title: Text(l.aiStudioTitle)),
      body: notOffered
          ? SbEmptyState(icon: Icons.auto_awesome_outlined, title: l.aiNotOfferedTitle, body: l.aiNotOfferedBody)
          : RefreshIndicator(
              onRefresh: () => ref.refresh(studioOverviewProvider.future),
              child: AsyncView<StudioOverview>(
                value: overview,
                onRetry: () => ref.invalidate(studioOverviewProvider),
                loading: const Padding(padding: EdgeInsetsDirectional.all(SbSpace.lg), child: SbSkeletonList()),
                builder: (context, o) => ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsetsDirectional.all(SbSpace.lg),
                  children: [
                    if (o.usage != null) _UsageLine(usage: o.usage!),
                    const SizedBox(height: SbSpace.sm),
                    _FlowSection(overview: o),
                    const SizedBox(height: SbSpace.lg),
                    const _SuitsMeCard(),
                    if (o.saved.isNotEmpty) ...[const SizedBox(height: SbSpace.lg), _SavedStyles(saved: o.saved)],
                  ],
                ),
              ),
            ),
    );
  }
}

class _UsageLine extends StatelessWidget {
  const new({required this.usage});

  final StudioUsage usage;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    final (text, tone) = usage.salonQuotaReached
        ? (l.aiSalonQuotaReached, c.warning)
        : usage.remainingToday == 0
        ? (l.aiDailyLimitReached, c.warning)
        : usage.remainingToday == null
        ? (null, c.textSecondary)
        : (l.aiTriesLeft(usage.remainingToday!, usage.dailyLimit), c.textSecondary);
    if (text == null) return const SizedBox.shrink();
    return Row(
      children: [
        Icon(Icons.auto_awesome_outlined, size: SbSpace.md, color: tone),
        const SizedBox(width: SbSpace.xs),
        Expanded(
          child: Text(text, style: context.sbText.bodySmall?.copyWith(color: tone)),
        ),
      ],
    );
  }
}

/// Where the customer is in the try-on: no photo yet, choosing, generating, or the result.
class _FlowSection extends ConsumerWidget {
  const new({required this.overview});

  final StudioOverview overview;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final flow = ref.watch(studioFlowProvider);
    final g = flow.generation;
    if (flow.session == null) return _PhotoStart(overview: overview, flow: flow);
    if (g != null && g.succeeded) return _Result(generation: g, photo: flow.photo);
    if (flow.generating) return _Generating(flow: flow);
    return _Pickers(flow: flow, usage: overview.usage);
  }
}

/// Opens the photo guidance, then the camera or gallery, then uploads.
Future<void> addStudioPhoto(BuildContext context, WidgetRef ref) async {
  final l = AppLocalizations.of(context);
  final source = await showSbSheet<ImageSource>(context: context, title: l.aiGuideTitle, builder: (_) => const _PhotoGuide());
  if (source == null || !context.mounted) return;
  Uint8List? bytes;
  try {
    bytes = await ref.read(studioPhotoPickerProvider)(source);
  } on Object {
    if (context.mounted) showMessage(context, source == ImageSource.camera ? l.cameraUnavailable : l.aiPhotoReadError);
    return;
  }
  if (bytes == null) return;
  await ref.read(studioFlowProvider.notifier).upload(bytes);
}

class _PhotoStart extends ConsumerWidget {
  const new({required this.overview, required this.flow});

  final StudioOverview overview;
  final StudioFlowState flow;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    final last = overview.sessions.where((s) => s.originalUrl != null).firstOrNull;
    return SbCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              CircleAvatar(
                backgroundColor: c.accentSoft,
                child: Icon(Icons.add_a_photo_outlined, color: c.accent),
              ),
              const SizedBox(width: SbSpace.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l.aiPromoTitle, style: context.sbText.titleSmall),
                    Text(l.aiAddPhotoBody, style: context.sbText.bodySmall),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: SbSpace.md),
          if (flow.failure != null) ...[_FailureNote(failure: flow.failure!), const SizedBox(height: SbSpace.sm)],
          SbButton(
            label: flow.uploading ? l.aiUploading : l.aiAddPhoto,
            icon: Icons.photo_camera_outlined,
            loading: flow.uploading,
            onPressed: () => addStudioPhoto(context, ref),
          ),
          if (last != null && !flow.uploading) ...[
            const SizedBox(height: SbSpace.xs),
            SbButton(label: l.aiContinueLastPhoto, variant: SbButtonVariant.secondary, onPressed: () => ref.read(studioFlowProvider.notifier).resume(last)),
          ],
          const SizedBox(height: SbSpace.sm),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.lock_outline_rounded, size: SbSpace.md, color: c.textSecondary),
              const SizedBox(width: SbSpace.xs),
              Expanded(child: Text(l.aiPrivacyNote(overview.retentionDays), style: context.sbText.bodySmall)),
            ],
          ),
        ],
      ),
    );
  }
}

/// Guidance shown before the camera opens: an oval to frame the head, and three tips.
class _PhotoGuide extends StatelessWidget {
  const new();

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    Widget tip(IconData icon, String text) => Padding(
      padding: const EdgeInsetsDirectional.only(bottom: SbSpace.xs),
      child: Row(
        children: [
          Icon(icon, color: c.accent),
          const SizedBox(width: SbSpace.sm),
          Expanded(child: Text(text, style: context.sbText.bodyMedium)),
        ],
      ),
    );
    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Center(
          child: SizedBox(
            width: SbSpace.xxl * 3,
            height: SbSpace.xxl * 3.5,
            child: CustomPaint(
              painter: _FaceOval(color: c.accent, fill: c.accentSoft),
            ),
          ),
        ),
        const SizedBox(height: SbSpace.md),
        tip(Icons.face_retouching_natural_outlined, l.aiGuideFace),
        tip(Icons.wb_sunny_outlined, l.aiGuideLight),
        tip(Icons.no_photography_outlined, l.aiGuideClear),
        const SizedBox(height: SbSpace.md),
        SbButton(label: l.aiTakePhoto, icon: Icons.photo_camera_outlined, onPressed: () => Navigator.pop(context, ImageSource.camera)),
        const SizedBox(height: SbSpace.xs),
        SbButton(
          label: l.aiChoosePhoto,
          icon: Icons.photo_library_outlined,
          variant: SbButtonVariant.secondary,
          onPressed: () => Navigator.pop(context, ImageSource.gallery),
        ),
      ],
    );
  }
}

class _FaceOval extends CustomPainter {
  const new({required this.color, required this.fill});

  final Color color;
  final Color fill;

  @override
  void paint(Canvas canvas, Size size) {
    final rect = Offset.zero & size;
    canvas
      ..drawOval(rect.deflate(4), Paint()..color = fill)
      ..drawOval(
        rect.deflate(4),
        Paint()
          ..color = color
          ..style = PaintingStyle.stroke
          ..strokeWidth = 3,
      );
  }

  @override
  bool shouldRepaint(_FaceOval old) => old.color != color || old.fill != fill;
}

class _FailureNote extends StatelessWidget {
  const new({required this.failure});

  final AppFailure failure;

  @override
  Widget build(BuildContext context) {
    final c = context.sbColors;
    return DecoratedBox(
      decoration: BoxDecoration(color: c.errorSoft, borderRadius: BorderRadius.circular(SbRadius.input)),
      child: Padding(
        padding: const EdgeInsetsDirectional.all(SbSpace.sm),
        child: Text(failureMessage(SbLocalizations.of(context), failure), style: context.sbText.bodySmall?.copyWith(color: c.error)),
      ),
    );
  }
}

/// The original photo: the picked bytes when we have them, else the server's signed URL.
Widget studioPhoto(BuildContext context, {Uint8List? bytes, String? url}) {
  final c = context.sbColors;
  Widget fallback(BuildContext _, Object _, StackTrace? _) => ColoredBox(
    color: c.surfaceMuted,
    child: Icon(Icons.person_outline_rounded, color: c.textSecondary),
  );
  if (bytes != null) return Image.memory(bytes, fit: BoxFit.cover, errorBuilder: fallback);
  if (url != null) return Image.network(url, fit: BoxFit.cover, errorBuilder: fallback);
  return fallback(context, const Object(), null);
}

class _Pickers extends ConsumerWidget {
  const new({required this.flow, required this.usage});

  final StudioFlowState flow;
  final StudioUsage? usage;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final notifier = ref.read(studioFlowProvider.notifier);
    final choice = flow.choice;
    final failed = flow.generation?.failed ?? false;
    final canTry = usage?.canTry ?? true;

    return SbCard(
      child: AsyncView<StudioOptions>(
        value: ref.watch(studioOptionsProvider),
        onRetry: () => ref.invalidate(studioOptionsProvider),
        loading: const SbSkeletonList(),
        builder: (context, o) => Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(SbRadius.input),
                  child: SizedBox.square(
                    dimension: SbSpace.xxl + SbSpace.md,
                    child: studioPhoto(context, bytes: flow.photo, url: flow.session?.originalUrl),
                  ),
                ),
                const SizedBox(width: SbSpace.md),
                Expanded(child: Text(l.aiPromoTitle, style: context.sbText.titleSmall)),
              ],
            ),
            if (o.hair.isNotEmpty)
              _ChoiceRow(
                title: l.aiPickHairStyle,
                scroll: true,
                options: [for (final s in o.hair) (s.id, context.tr(s.name))],
                selected: choice.hairstyle,
                onSelect: (v) => notifier.choose(_with(choice, hairstyle: () => v)),
              ),
            if (o.beard.isNotEmpty)
              _ChoiceRow(
                title: l.aiPickBeard,
                scroll: true,
                options: [for (final s in o.beard) (s.id, context.tr(s.name))],
                selected: choice.beard,
                onSelect: (v) => notifier.choose(_with(choice, beard: () => v)),
              ),
            _ChoiceRow(
              title: l.aiPickLength,
              options: [for (final v in o.lengths) (v, l.studioLength(v))],
              selected: choice.length,
              onSelect: (v) => notifier.choose(_with(choice, length: () => v)),
            ),
            _ChoiceRow(
              title: l.aiPickFade,
              options: [for (final v in o.fades) (v, l.studioFade(v))],
              selected: choice.fade,
              onSelect: (v) => notifier.choose(_with(choice, fade: () => v)),
            ),
            _ChoiceRow(
              title: l.aiPickColour,
              options: [for (final v in o.colours) (v, l.studioColour(v))],
              selected: choice.colour,
              onSelect: (v) => notifier.choose(_with(choice, colour: () => v)),
            ),
            const SizedBox(height: SbSpace.md),
            if (failed) ...[
              _FailureNote(
                failure: ApiFailure(code: flow.generation!.error?.code ?? 'PROVIDER_ERROR', status: 500, message: flow.generation!.error?.message),
              ),
              const SizedBox(height: SbSpace.sm),
            ],
            if (flow.failure != null) ...[_FailureNote(failure: flow.failure!), const SizedBox(height: SbSpace.sm)],
            if (choice.isEmpty)
              Padding(
                padding: const EdgeInsetsDirectional.only(bottom: SbSpace.xs),
                child: Text(l.aiChooseSomething, style: context.sbText.bodySmall),
              ),
            SbButton(
              label: failed ? l.aiRetry : l.aiTryItOn,
              icon: Icons.auto_awesome_rounded,
              variant: SbButtonVariant.accent,
              onPressed: choice.isEmpty || !canTry ? null : notifier.tryOn,
            ),
            const SizedBox(height: SbSpace.xs),
            Wrap(
              alignment: WrapAlignment.spaceBetween,
              children: [
                TextButton.icon(onPressed: () => addStudioPhoto(context, ref), icon: const Icon(Icons.photo_camera_outlined), label: Text(l.aiUseAnotherPhoto)),
                TextButton.icon(
                  onPressed: () => confirmDeleteStudioPhoto(context, ref, flow.session!.id),
                  icon: const Icon(Icons.delete_outline_rounded),
                  label: Text(l.aiDeletePhoto),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  static TryOnRequest _with(
    TryOnRequest c, {
    String? Function()? hairstyle,
    String? Function()? beard,
    String? Function()? length,
    String? Function()? fade,
    String? Function()? colour,
  }) => TryOnRequest(
    hairstyle: hairstyle != null ? hairstyle() : c.hairstyle,
    beard: beard != null ? beard() : c.beard,
    length: length != null ? length() : c.length,
    fade: fade != null ? fade() : c.fade,
    colour: colour != null ? colour() : c.colour,
  );
}

Future<void> confirmDeleteStudioPhoto(BuildContext context, WidgetRef ref, String sessionId) async {
  final l = AppLocalizations.of(context);
  final ok = await showDialog<bool>(
    context: context,
    builder: (context) => AlertDialog(
      title: Text(l.aiDeletePhotoTitle),
      content: Text(l.aiDeletePhotoBody),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context, false), child: Text(SbLocalizations.of(context).cancel)),
        TextButton(onPressed: () => Navigator.pop(context, true), child: Text(l.aiDeletePhoto)),
      ],
    ),
  );
  if (!(ok ?? false) || !context.mounted) return;
  final failure = await ref.read(studioFlowProvider.notifier).deleteSession(sessionId);
  if (!context.mounted) return;
  failure == null ? showMessage(context, l.aiDeleted) : showFailure(context, failure);
}

/// A titled row of chips with "Keep as is" first; [scroll] makes it a horizontal carousel.
class _ChoiceRow extends StatelessWidget {
  const new({required this.title, required this.options, required this.selected, required this.onSelect, this.scroll = false});

  final String title;
  final List<(String, String)> options;
  final String? selected;
  final ValueChanged<String?> onSelect;
  final bool scroll;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    if (options.isEmpty) return const SizedBox.shrink();
    final chips = [
      SbChip(label: l.aiKeepAsIs, selected: selected == null, onTap: () => onSelect(null)),
      for (final (id, label) in options) SbChip(label: label, selected: selected == id, onTap: () => onSelect(id)),
    ];
    return Padding(
      padding: const EdgeInsetsDirectional.only(top: SbSpace.md),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: context.sbText.labelLarge),
          const SizedBox(height: SbSpace.xs),
          if (scroll)
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  for (final c in chips)
                    Padding(
                      padding: const EdgeInsetsDirectional.only(end: SbSpace.xs),
                      child: c,
                    ),
                ],
              ),
            )
          else
            Wrap(spacing: SbSpace.xs, runSpacing: SbSpace.xs, children: chips),
        ],
      ),
    );
  }
}

class _Generating extends StatelessWidget {
  const new({required this.flow});

  final StudioFlowState flow;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final status = flow.generation?.status ?? 'queued';
    final detail = flow.slow ? l.aiGeneratingSlow : (status == 'processing' ? l.aiGeneratingProcessing : l.aiGeneratingQueued);
    return SbCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(SbRadius.card),
            child: AspectRatio(
              aspectRatio: 4 / 5,
              child: Opacity(
                opacity: 0.6,
                child: studioPhoto(context, bytes: flow.photo, url: flow.session?.originalUrl),
              ),
            ),
          ),
          const SizedBox(height: SbSpace.md),
          Text(l.aiGeneratingTitle, style: context.sbText.titleSmall),
          const SizedBox(height: SbSpace.xs),
          LinearProgressIndicator(value: status == 'processing' ? null : 0.15, semanticsLabel: l.aiGeneratingTitle),
          const SizedBox(height: SbSpace.xs),
          Text(detail, style: context.sbText.bodySmall),
        ],
      ),
    );
  }
}

class _Result extends ConsumerStatefulWidget {
  const new({required this.generation, required this.photo});

  final Generation generation;
  final Uint8List? photo;

  @override
  ConsumerState<_Result> createState() => _ResultState();
}

class _ResultState extends ConsumerState<_Result> {
  bool _saving = false;
  bool _sharing = false;

  Future<void> _toggleSave() async {
    setState(() => _saving = true);
    final failure = await ref.read(studioFlowProvider.notifier).setSaved(widget.generation, saved: !widget.generation.saved);
    if (!mounted) return;
    setState(() => _saving = false);
    if (failure != null) showFailure(context, failure);
  }

  Future<void> _share() async {
    setState(() => _sharing = true);
    final salon = ref.read(currentSalonProvider)!.slug;
    final result = await ref.read(aiStudioRepositoryProvider).shareImage(salon, widget.generation.id);
    if (!mounted) return;
    switch (result) {
      case Ok(:final value):
        await ref.read(studioShareProvider)(value);
      case Err(:final failure):
        showFailure(context, failure);
    }
    if (mounted) setState(() => _sharing = false);
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final g = widget.generation;
    final c = context.sbColors;
    return SbCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          BeforeAfterSlider(
            before: studioPhoto(context, bytes: widget.photo, url: g.originalUrl),
            after: Image.network(
              g.resultUrl!,
              fit: BoxFit.cover,
              errorBuilder: (_, _, _) => ColoredBox(color: c.surfaceMuted),
            ),
          ),
          const SizedBox(height: SbSpace.sm),
          if (g.style != null) Text(context.tr(g.style!.name), style: context.sbText.titleSmall),
          Text(l.aiPreviewDisclaimer, style: context.sbText.bodySmall),
          const SizedBox(height: SbSpace.md),
          BookStyleButton(booking: g.booking),
          const SizedBox(height: SbSpace.xs),
          Row(
            children: [
              Expanded(
                child: SbButton(
                  label: g.saved ? l.aiSaved : l.aiSave,
                  icon: g.saved ? Icons.bookmark_rounded : Icons.bookmark_border_rounded,
                  variant: SbButtonVariant.secondary,
                  loading: _saving,
                  onPressed: _toggleSave,
                ),
              ),
              const SizedBox(width: SbSpace.xs),
              Expanded(
                child: SbButton(label: l.aiShare, icon: Icons.ios_share_rounded, variant: SbButtonVariant.secondary, loading: _sharing, onPressed: _share),
              ),
            ],
          ),
          const SizedBox(height: SbSpace.xs),
          SbButton(
            label: l.aiTryAnother,
            icon: Icons.refresh_rounded,
            variant: SbButtonVariant.ghost,
            onPressed: ref.read(studioFlowProvider.notifier).tryAnother,
          ),
        ],
      ),
    );
  }
}

/// "Book this style": opens booking with the mapped service and barber when the salon has them.
class BookStyleButton extends ConsumerWidget {
  const new({required this.booking, super.key, this.variant = SbButtonVariant.primary});

  final StyleBooking booking;
  final SbButtonVariant variant;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final branch = ref.watch(activeBranchProvider);
    return SbButton(
      label: l.aiBookThisStyle,
      icon: Icons.event_available_rounded,
      variant: variant,
      loading: branch.isLoading && !branch.hasValue,
      onPressed: () {
        final b = branch.value;
        if (b == null) {
          showMessage(context, l.noBranchesTitle);
          return;
        }
        ref.read(bookingDraftProvider.notifier).bookStyle(b.id, booking);
        const BookRoute().go(context);
      },
    );
  }
}

class _SuitsMeCard extends StatelessWidget {
  const new();

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    return SbCard(
      onTap: () => const StyleQuizRoute().push<void>(context),
      child: Row(
        children: [
          CircleAvatar(
            backgroundColor: c.accentSoft,
            child: Icon(Icons.quiz_outlined, color: c.accent),
          ),
          const SizedBox(width: SbSpace.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(l.aiSuitsMeTitle, style: context.sbText.titleSmall),
                Text(l.aiSuitsMeBody, style: context.sbText.bodySmall),
              ],
            ),
          ),
          const SbDirectionalIcon(Icons.chevron_right_rounded),
        ],
      ),
    );
  }
}

class _SavedStyles extends ConsumerWidget {
  const new({required this.saved});

  final List<Generation> saved;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    const size = SbSpace.xxl * 2;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(l.aiSavedStyles, style: context.sbText.titleSmall),
        const SizedBox(height: SbSpace.xs),
        SizedBox(
          height: size,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: saved.length,
            separatorBuilder: (_, _) => const SizedBox(width: SbSpace.xs),
            itemBuilder: (context, i) {
              final g = saved[i];
              return Semantics(
                button: true,
                label: g.style == null ? l.aiSavedStyles : context.tr(g.style!.name),
                child: InkWell(
                  borderRadius: BorderRadius.circular(SbRadius.input),
                  onTap: () => _open(context, g),
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(SbRadius.input),
                    child: SizedBox.square(
                      dimension: size,
                      child: g.resultUrl == null
                          ? ColoredBox(color: c.surfaceMuted)
                          : Image.network(
                              g.resultUrl!,
                              fit: BoxFit.cover,
                              errorBuilder: (_, _, _) => ColoredBox(color: c.surfaceMuted),
                            ),
                    ),
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  void _open(BuildContext context, Generation g) {
    final l = AppLocalizations.of(context);
    final c = context.sbColors;
    unawaited(
      showSbSheet<void>(
        context: context,
        title: g.style == null ? l.aiSavedStyles : context.tr(g.style!.name),
        builder: (sheet) => Consumer(
          builder: (sheet, ref, _) => Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              BeforeAfterSlider(
                aspectRatio: 1,
                before: studioPhoto(sheet, url: g.originalUrl),
                after: Image.network(
                  g.resultUrl ?? '',
                  fit: BoxFit.cover,
                  errorBuilder: (_, _, _) => ColoredBox(color: c.surfaceMuted),
                ),
              ),
              const SizedBox(height: SbSpace.md),
              BookStyleButton(booking: g.booking),
              const SizedBox(height: SbSpace.xs),
              SbButton(
                label: l.aiRemoveSaved,
                icon: Icons.bookmark_remove_outlined,
                variant: SbButtonVariant.ghost,
                onPressed: () async {
                  final failure = await ref.read(studioFlowProvider.notifier).setSaved(g, saved: false);
                  if (!sheet.mounted) return;
                  if (failure != null) {
                    showFailure(sheet, failure);
                  } else {
                    Navigator.pop(sheet);
                  }
                },
              ),
            ],
          ),
        ),
      ),
    );
  }
}
