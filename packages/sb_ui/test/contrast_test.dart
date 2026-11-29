import 'dart:math' as math;
import 'dart:ui';

import 'package:flutter_test/flutter_test.dart';
import 'package:sb_ui/sb_ui.dart';

/// Phase 15 audit (MOB-04): every text-on-background pairing the design system uses meets WCAG AA
/// (4.5:1 for normal text), in light and dark. Computed from the tokens, so it is deterministic.
double _luminance(Color c) {
  double ch(double v) => v <= 0.03928 ? v / 12.92 : math.pow((v + 0.055) / 1.055, 2.4).toDouble();
  return 0.2126 * ch(c.r) + 0.7152 * ch(c.g) + 0.0722 * ch(c.b);
}

double contrast(Color a, Color b) {
  final la = _luminance(a);
  final lb = _luminance(b);
  return (math.max(la, lb) + 0.05) / (math.min(la, lb) + 0.05);
}

void main() {
  for (final (name, c) in [('light', SbColors.light), ('dark', SbColors.dark)]) {
    test('$name tokens meet WCAG AA for text', () {
      final pairs = <String, (Color, Color)>{
        'textPrimary/background': (c.textPrimary, c.background),
        'textPrimary/surface': (c.textPrimary, c.surface),
        'textSecondary/background': (c.textSecondary, c.background),
        'textSecondary/surface': (c.textSecondary, c.surface),
        'textSecondary/surfaceMuted': (c.textSecondary, c.surfaceMuted),
        'accent/surface': (c.accent, c.surface),
        'accent/background': (c.accent, c.background),
        'accent/accentSoft': (c.accent, c.accentSoft),
        'onPrimary/primary': (c.onPrimary, c.primary),
        'success/surface': (c.success, c.surface),
        'success/successSoft': (c.success, c.successSoft),
        'warning/surface': (c.warning, c.surface),
        'warning/warningSoft': (c.warning, c.warningSoft),
        'error/surface': (c.error, c.surface),
        'error/errorSoft': (c.error, c.errorSoft),
        'info/surface': (c.info, c.surface),
        'info/infoSoft': (c.info, c.infoSoft),
      };
      final failing = {for (final e in pairs.entries) if (contrast(e.value.$1, e.value.$2) < 4.5) e.key: contrast(e.value.$1, e.value.$2).toStringAsFixed(2)};
      expect(failing, isEmpty);
    });
  }
}
