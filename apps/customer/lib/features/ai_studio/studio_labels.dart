import 'package:smartbarber_customer/l10n/generated/app_localizations.dart';

/// Local text for the option codes the server sends (length, fade, colour, quiz answers).
extension StudioLabels on AppLocalizations {
  String studioLength(String code) => switch (code) {
    'short' => aiLengthShort,
    'medium' => aiLengthMedium,
    'long' => aiLengthLong,
    _ => code,
  };

  String studioFade(String code) => switch (code) {
    'none' => aiFadeNone,
    'low' => aiFadeLow,
    'mid' => aiFadeMid,
    'high' => aiFadeHigh,
    'skin' => aiFadeSkin,
    _ => code,
  };

  String studioColour(String code) => switch (code) {
    'natural' => aiColourNatural,
    'black' => aiColourBlack,
    'dark_brown' => aiColourDarkBrown,
    'light_brown' => aiColourLightBrown,
    'grey' => aiColourGrey,
    _ => code,
  };

  String studioMaintenance(String code) => switch (code) {
    'low' => aiMaintenanceLow,
    'medium' => aiMaintenanceMedium,
    'high' => aiMaintenanceHigh,
    _ => code,
  };

  String studioVibe(String code) => switch (code) {
    'classic' => aiVibeClassic,
    'modern' => aiVibeModern,
    'bold' => aiVibeBold,
    'natural' => aiVibeNatural,
    _ => code,
  };
}
