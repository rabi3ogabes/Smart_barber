<?php

namespace App\Core\Media;

use Illuminate\Http\UploadedFile;

/**
 * Strips metadata from uploaded photos of people (Phase 15 audit, DATA-04): decodes and re-encodes
 * with GD, which drops EXIF (GPS location, device, time), after turning the image upright from its
 * EXIF orientation. Used by DiskStorageService for every PII-flagged image.
 */
final class ImageSanitizer
{
    public static function sanitize(UploadedFile $file): UploadedFile
    {
        $mime = (string) $file->getMimeType();
        $path = $file->getRealPath();
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || $path === false) {
            return $file;
        }
        $image = @imagecreatefromstring((string) file_get_contents($path));
        if ($image === false) {
            return $file;
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $angle = match ((int) ((@exif_read_data($path) ?: [])['Orientation'] ?? 1)) {
                3 => 180, 6 => -90, 8 => 90, default => 0,
            };
            if ($angle !== 0 && ($rotated = imagerotate($image, $angle, 0)) !== false) {
                $image = $rotated;
            }
        }
        $tmp = tempnam(sys_get_temp_dir(), 'sbimg');
        if ($tmp === false) {
            return $file;
        }
        $mime === 'image/png' ? imagepng($image, $tmp, 6) : imagejpeg($image, $tmp, 90);
        $ext = $mime === 'image/png' ? 'png' : 'jpg';

        return new UploadedFile($tmp, 'photo.'.$ext, $mime === 'image/png' ? 'image/png' : 'image/jpeg', null, true);
    }
}
