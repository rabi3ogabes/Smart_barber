<?php

namespace App\Modules\AiStudio\Support;

/**
 * Marks a shared result as an AI preview: a bottom band with "AI preview · {salon}". Applied only
 * to the copy the customer shares; the stored result is untouched.
 */
final class Watermark
{
    public static function apply(string $jpeg, string $label): string
    {
        $image = @imagecreatefromstring($jpeg);
        if ($image === false) {
            return $jpeg;
        }
        [$w, $h] = [imagesx($image), imagesy($image)];
        $band = max(28, (int) round($h * 0.06));
        $shade = imagecolorallocatealpha($image, 0, 0, 0, 60);
        $white = imagecolorallocate($image, 255, 255, 255);
        if ($shade !== false && $white !== false) {
            imagefilledrectangle($image, 0, $h - $band, $w, $h, $shade);
            $font = 5;
            $text = substr(preg_replace('/[^\x20-\x7E]/', '', $label) ?? '', 0, 80);
            imagestring($image, $font, 12, $h - (int) (($band + imagefontheight($font)) / 2), $text, $white);
        }
        ob_start();
        imagejpeg($image, null, 88);

        return (string) ob_get_clean();
    }
}
