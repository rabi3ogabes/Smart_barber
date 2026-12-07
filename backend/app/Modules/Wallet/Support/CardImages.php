<?php

namespace App\Modules\Wallet\Support;

use App\Core\Media\Media;
use App\Core\Tenancy\Models\Salon;
use GdImage;
use Illuminate\Support\Facades\Storage;

/**
 * PNGs for the wallet passes, drawn with GD: the stamp strip (Apple strip / Google hero), the
 * logo and the square icon. Drawn 3× larger and downsampled so circles come out smooth.
 */
final class CardImages
{
    private const SS = 3;

    private const FONT = 'vendor/mpdf/mpdf/ttfonts/DejaVuSansCondensed-Bold.ttf';

    /** @param array<string, mixed> $design */
    public function strip(array $design, int $stamps, int $required, int $width, int $height): string
    {
        $required = max(1, min(50, $required));
        $rows = CardDesign::rows((string) $design['layout'], $required);
        $W = $width * self::SS;
        $H = $height * self::SS;
        $img = $this->truecolor($W, $H);
        $bg = CardDesign::rgb((string) $design['background']);
        imagefilledrectangle($img, 0, 0, $W, $H, $this->col($img, $bg));

        $perRow = CardDesign::perRow((string) $design['layout'], $required);
        $nRows = count($rows);
        $padY = (int) round($H * 0.12);
        $gapY = (int) round($H * 0.08);
        $padX = (int) round($W * 0.06);
        $gapX = (int) round($W * 0.035);
        $slot = (int) min(
            floor(($H - 2 * $padY - ($nRows - 1) * $gapY) / $nRows),
            floor(($W - 2 * $padX - ($perRow - 1) * $gapX) / $perRow),
        );
        $slot = max(6, $slot);
        $blockH = $nRows * $slot + ($nRows - 1) * $gapY;
        $y = (int) round(($H - $blockH) / 2);
        foreach ($rows as $row) {
            $rowW = count($row) * $slot + (count($row) - 1) * $gapX;
            $x = (int) round(($W - $rowW) / 2);
            foreach ($row as $n) {
                $this->slot($img, $x, $y, $slot, $n <= $stamps, $design, $bg, $n === $required);
                $x += $slot + $gapX;
            }
            $y += $slot + $gapY;
        }

        return $this->png($this->downsample($img, $width, $height));
    }

    /**
     * The card logo fitted in $w×$h on transparent, or null when there is none.
     *
     * @param  array<string, mixed>  $design
     */
    public function logo(array $design, Salon $salon, int $w, int $h): ?string
    {
        $src = $this->source($design, $salon);
        if ($src === null) {
            return null;
        }
        $img = $this->transparent($w, $h);
        $this->fit($img, $src, 0, 0, $w, $h, false);

        return $this->png($img);
    }

    /**
     * A square icon: the logo on the card colour, or the salon's monogram.
     *
     * @param  array<string, mixed>  $design
     */
    public function icon(array $design, Salon $salon, int $size): string
    {
        $img = $this->truecolor($size, $size);
        imagefilledrectangle($img, 0, 0, $size, $size, $this->col($img, CardDesign::rgb((string) $design['background'])));
        $src = $this->source($design, $salon);
        if ($src !== null) {
            $pad = (int) round($size * 0.14);
            $this->fit($img, $src, $pad, $pad, $size - 2 * $pad, $size - 2 * $pad, true);
        } else {
            $name = (string) ($design['wordmark'] ?? $salon->getTranslation('name', 'en', false));
            $latin = preg_replace('/[^\p{Latin}0-9]/u', '', $name);
            $letter = mb_strtoupper(mb_substr(is_string($latin) && $latin !== '' ? $latin : 'S', 0, 1));
            $font = base_path(self::FONT);
            $pt = $size * 0.42;
            $box = imagettfbbox($pt, 0, $font, $letter);
            if ($box !== false) {
                $x = (int) round(($size - ($box[2] - $box[0])) / 2 - $box[0]);
                $y = (int) round(($size - ($box[1] - $box[7])) / 2 - $box[7]);
                imagettftext($img, $pt, 0, $x, $y, $this->col($img, CardDesign::rgb((string) $design['accent'])), $font, $letter);
            }
        }

        return $this->png($img);
    }

    /**
     * Re-encodes an uploaded logo as PNG (drops metadata, rejects anything GD cannot read).
     */
    public function sanitizeLogo(string $bytes): ?string
    {
        $img = @imagecreatefromstring($bytes);
        if (! $img instanceof GdImage) {
            return null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, 960 / max($w, $h));
        $out = $this->transparent(max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
        imagecopyresampled($out, $img, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);

        return $this->png($out);
    }

    /**
     * @param  array<string, mixed>  $d
     * @param  array{0:int,1:int,2:int}  $bg
     */
    private function slot(GdImage $img, int $x, int $y, int $size, bool $on, array $d, array $bg, bool $last): void
    {
        $frame = (string) $d['frame'];
        $stamp = CardDesign::rgb((string) $d['stamp']);
        $empty = CardDesign::rgb((string) $d['empty']);
        $line = max(3, (int) round($size * 0.05));
        if ($on) {
            if ($frame !== 'none') {
                $this->shape($img, $frame, $x, $y, $size, $stamp);
                $this->icon_($img, (string) $d['icon'], $x, $y, $size, 0.6, $bg);
            } else {
                $this->icon_($img, (string) $d['icon'], $x, $y, $size, 0.9, $stamp);
            }

            return;
        }
        $style = (string) $d['empty_style'];
        $ring = $this->mix($empty, $bg, $last ? 0.9 : 0.55);
        if ($style === 'solid') {
            $this->shape($img, $frame === 'none' ? 'circle' : $frame, $x, $y, $size, $this->mix($empty, $bg, 0.18));
        } elseif ($frame !== 'none') {
            $this->shape($img, $frame, $x, $y, $size, $ring);
            $this->shape($img, $frame, $x + $line, $y + $line, $size - 2 * $line, $bg);
        }
        if ($style === 'faded' || $frame === 'none' || $last) {
            $tint = $last ? CardDesign::rgb((string) $d['accent']) : $this->mix($empty, $bg, 0.28);
            $this->icon_($img, $last ? 'star' : (string) $d['icon'], $x, $y, $size, $frame === 'none' ? 0.9 : 0.5, $tint);
        }
    }

    /** @param array{0:int,1:int,2:int} $rgb */
    private function shape(GdImage $img, string $frame, int $x, int $y, int $size, array $rgb): void
    {
        $c = $this->col($img, $rgb);
        if ($frame === 'square') {
            $r = (int) round($size * 0.22);
            imagefilledrectangle($img, $x + $r, $y, $x + $size - $r, $y + $size, $c);
            imagefilledrectangle($img, $x, $y + $r, $x + $size, $y + $size - $r, $c);
            foreach ([[$x + $r, $y + $r], [$x + $size - $r, $y + $r], [$x + $r, $y + $size - $r], [$x + $size - $r, $y + $size - $r]] as [$cx, $cy]) {
                imagefilledellipse($img, $cx, $cy, 2 * $r, 2 * $r, $c);
            }

            return;
        }
        imagefilledellipse($img, $x + intdiv($size, 2), $y + intdiv($size, 2), $size, $size, $c);
    }

    /**
     * Tinted icon mask (black on transparent), centred.
     *
     * @param  array{0:int,1:int,2:int}  $rgb
     */
    private function icon_(GdImage $img, string $key, int $x, int $y, int $size, float $scale, array $rgb): void
    {
        $path = StampIcons::maskPath($key);
        $mask = is_file($path) ? @imagecreatefrompng($path) : false;
        if (! $mask instanceof GdImage) {
            return;
        }
        imagesavealpha($mask, true);
        imagefilter($mask, IMG_FILTER_COLORIZE, $rgb[0], $rgb[1], $rgb[2]);
        $s = (int) round($size * $scale);
        imagecopyresampled($img, $mask, $x + intdiv($size - $s, 2), $y + intdiv($size - $s, 2), 0, 0, $s, $s, imagesx($mask), imagesy($mask));
    }

    /** @param array<string, mixed> $design */
    private function source(array $design, Salon $salon): ?GdImage
    {
        $candidates = [];
        if (is_string($design['logo'] ?? null)) {
            $candidates[] = [config('filesystems.default'), $design['logo']];
        }
        if ($salon->logo_media_id !== null) {
            $media = Media::query()->withoutGlobalScopes()->find($salon->logo_media_id);
            if ($media !== null) {
                $candidates[] = [$media->disk, $media->path];
            }
        }
        foreach ($candidates as [$disk, $path]) {
            try {
                $bytes = Storage::disk((string) $disk)->get((string) $path);
            } catch (\Throwable) {
                $bytes = null;
            }
            $img = is_string($bytes) ? @imagecreatefromstring($bytes) : false;
            if ($img instanceof GdImage) {
                imagepalettetotruecolor($img);
                imagealphablending($img, true);
                imagesavealpha($img, true);

                return $img;
            }
        }

        return null;
    }

    private function fit(GdImage $dst, GdImage $src, int $x, int $y, int $w, int $h, bool $center): void
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $scale = min($w / $sw, $h / $sh);
        $tw = max(1, (int) round($sw * $scale));
        $th = max(1, (int) round($sh * $scale));
        imagealphablending($dst, true);
        imagecopyresampled($dst, $src, $center ? $x + intdiv($w - $tw, 2) : $x, $y + intdiv($h - $th, 2), 0, 0, $tw, $th, $sw, $sh);
    }

    private function truecolor(int $w, int $h): GdImage
    {
        $img = imagecreatetruecolor(max(1, $w), max(1, $h));
        assert($img instanceof GdImage);
        imagealphablending($img, true);

        return $img;
    }

    private function transparent(int $w, int $h): GdImage
    {
        $img = $this->truecolor($w, $h);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefilledrectangle($img, 0, 0, $w, $h, (int) imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagealphablending($img, true);

        return $img;
    }

    private function downsample(GdImage $img, int $w, int $h): GdImage
    {
        $out = $this->truecolor($w, $h);
        imagecopyresampled($out, $img, 0, 0, 0, 0, $w, $h, imagesx($img), imagesy($img));

        return $out;
    }

    /** @param array{0:int,1:int,2:int} $rgb */
    private function col(GdImage $img, array $rgb): int
    {
        return (int) imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]);
    }

    /**
     * @param  array{0:int,1:int,2:int}  $a
     * @param  array{0:int,1:int,2:int}  $b
     * @return array{0:int,1:int,2:int}
     */
    private function mix(array $a, array $b, float $t): array
    {
        return [(int) round($a[0] * $t + $b[0] * (1 - $t)), (int) round($a[1] * $t + $b[1] * (1 - $t)), (int) round($a[2] * $t + $b[2] * (1 - $t))];
    }

    private function png(GdImage $img): string
    {
        imagesavealpha($img, true);
        ob_start();
        imagepng($img, null, 6);

        return (string) ob_get_clean();
    }
}
