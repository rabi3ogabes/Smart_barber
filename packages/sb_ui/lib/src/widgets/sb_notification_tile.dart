import 'package:material_ui/material_ui.dart';
import 'package:sb_ui/src/theme/sb_theme.dart';
import 'package:sb_ui/src/tokens/sb_tokens.g.dart';

/// One row of a notification centre (customer and staff apps). Unread rows carry an accent icon
/// and a dot at the end edge; read rows are muted; text arrives already rendered and translated by the server.
class SbNotificationTile extends StatelessWidget {
  const new({required this.title, required this.body, required this.time, required this.read, super.key, this.icon = Icons.notifications_none_rounded, this.onTap});

  final String title;
  final String body;
  final String time;
  final bool read;
  final IconData icon;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.sbColors;
    final t = context.sbText;
    return Semantics(
      button: onTap != null,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsetsDirectional.symmetric(horizontal: SbSpace.lg, vertical: SbSpace.md),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              CircleAvatar(radius: 20, backgroundColor: read ? c.surfaceMuted : c.accentSoft, child: Icon(icon, size: 20, color: read ? c.textSecondary : c.accent)),
              const SizedBox(width: SbSpace.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(child: Text(title, style: read ? t.titleSmall?.copyWith(color: c.textSecondary) : t.titleSmall)),
                        if (!read) ...[
                          const SizedBox(width: SbSpace.xs),
                          Container(width: 8, height: 8, decoration: BoxDecoration(color: c.accent, shape: BoxShape.circle)),
                        ],
                      ],
                    ),
                    const SizedBox(height: SbSpace.xxs),
                    Text(body, style: t.bodyMedium?.copyWith(color: c.textSecondary)),
                    const SizedBox(height: SbSpace.xxs),
                    Text(time, style: t.labelSmall?.copyWith(color: c.textSecondary)),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// A bell icon button with an unread count badge (hidden at zero).
class SbBellButton extends StatelessWidget {
  const new({required this.unread, required this.tooltip, required this.onPressed, super.key});

  final int unread;
  final String tooltip;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) => IconButton(
    tooltip: tooltip,
    onPressed: onPressed,
    icon: Badge(
      isLabelVisible: unread > 0,
      backgroundColor: context.sbColors.accent,
      label: Text(unread > 99 ? '99+' : '$unread'),
      child: Icon(unread > 0 ? Icons.notifications_rounded : Icons.notifications_none_rounded),
    ),
  );
}
