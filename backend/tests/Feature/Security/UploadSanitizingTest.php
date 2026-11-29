<?php

use App\Core\Contracts\StorageService;
use App\Core\Tenancy\Tenancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Phase 15 audit (DATA-04): photos of people are stored without EXIF (GPS, device, time).
*/
it('strips EXIF from PII photos before they are stored', function () {
    Storage::fake('media');
    ['salon' => $salon] = $this->makeSalon();
    // A real JPEG with an EXIF APP1 segment carrying a fake GPS marker.
    $img = imagecreatetruecolor(320, 320);
    ob_start();
    imagejpeg($img);
    $jpeg = (string) ob_get_clean();
    $exif = "Exif\0\0".'GPSLatitude=25.2854;GPSLongitude=51.5310';
    $withExif = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
    $path = tempnam(sys_get_temp_dir(), 'exif');
    file_put_contents($path, $withExif);
    $file = new UploadedFile($path, 'face.jpg', 'image/jpeg', null, true);
    expect((string) file_get_contents($path))->toContain('GPSLatitude');

    $media = Tenancy::runAs($salon, fn () => app(StorageService::class)->store($file, 'hair-history', null, containsPii: true));
    $stored = Storage::disk('media')->get($media->path);

    expect($stored)->not->toContain('GPSLatitude')->not->toContain('Exif')
        ->and(imagecreatefromstring((string) $stored))->not->toBeFalse();
});
