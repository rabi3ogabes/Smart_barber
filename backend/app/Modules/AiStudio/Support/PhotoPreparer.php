<?php

namespace App\Modules\AiStudio\Support;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use Illuminate\Http\UploadedFile;

/**
 * Turns an uploaded face photo into the stored original: decoded and re-encoded with GD (which
 * drops EXIF — location, device, time), turned upright from the EXIF orientation first, and
 * scaled down to at most 1024 px. The raw upload is never stored.
 */
final class PhotoPreparer
{
    public const MAX_EDGE = 1024;

    public const MIN_EDGE = 320;

    /**
     * @return array{bytes: string, width: int, height: int}
     */
    public function prepare(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $raw = $path !== false ? @file_get_contents($path) : false;
        $image = $raw !== false ? @imagecreatefromstring($raw) : false;
        if ($image === false) {
            throw new AppException(ErrorCode::AiPhotoInvalid);
        }
        $image = $this->upright($image, $path ?: null, (string) $file->getMimeType());
        [$w, $h] = [imagesx($image), imagesy($image)];
        if (min($w, $h) < self::MIN_EDGE) {
            throw new AppException(ErrorCode::AiPhotoInvalid);
        }
        $scale = min(1, self::MAX_EDGE / max($w, $h));
        if ($scale < 1) {
            $scaled = imagescale($image, (int) round($w * $scale), (int) round($h * $scale), IMG_BICUBIC);
            if ($scaled !== false) {
                $image = $scaled;
            }
        }
        ob_start();
        imagejpeg($image, null, 88);
        $bytes = (string) ob_get_clean();

        return ['bytes' => $bytes, 'width' => imagesx($image), 'height' => imagesy($image)];
    }

    private function upright(\GdImage $image, ?string $path, string $mime): \GdImage
    {
        if ($path === null || $mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $image;
        }
        $rotated = imagerotate($image, $angle, 0);

        return $rotated === false ? $image : $rotated;
    }
}
