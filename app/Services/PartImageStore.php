<?php

namespace App\Services;

use App\Models\Part;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Simpan gambar keypoint/ilustrasi: otomatis diperkecil (maks 1280px) & dikompres JPEG
 * supaya tampilan packing cepat dimuat (gambar lama di folder Picture ada yang > 1.5 MB).
 */
class PartImageStore
{
    private const MAX_DIMENSION = 1280;

    private const JPEG_QUALITY = 80;

    public function store(UploadedFile $file, string $baseName): string
    {
        $path = Part::IMAGE_DIRECTORY.'/'.Str::slug($baseName).'-'.Str::lower(Str::random(6)).'.jpg';
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($image === false) {
            return $file->storeAs(Part::IMAGE_DIRECTORY, basename($path, '.jpg').'.'.$file->extension(), 'public');
        }

        $image = $this->resize($image);

        ob_start();
        imagejpeg($image, null, self::JPEG_QUALITY);
        Storage::disk('public')->put($path, (string) ob_get_clean());
        imagedestroy($image);

        return $path;
    }

    /**
     * Kompres ulang gambar lama (hasil copy folder Picture) di tempat, nama file tetap.
     *
     * @return bool true jika file diperkecil
     */
    public function optimizeInPlace(string $path, int $minimumBytes = 300 * 1024): bool
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($path) || $disk->size($path) < $minimumBytes) {
            return false;
        }

        $image = @imagecreatefromstring($disk->get($path));

        if ($image === false) {
            return false;
        }

        $image = $this->resize($image);
        ob_start();
        imagejpeg($image, null, self::JPEG_QUALITY);
        $optimized = (string) ob_get_clean();
        imagedestroy($image);

        if (strlen($optimized) >= $disk->size($path)) {
            return false;
        }

        return $disk->put($path, $optimized);
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    private function resize(\GdImage $image): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::MAX_DIMENSION / max($width, $height));

        if ($scale >= 1) {
            return $image;
        }

        $resized = imagescale($image, (int) round($width * $scale), (int) round($height * $scale));

        if ($resized === false) {
            return $image;
        }

        imagedestroy($image);

        return $resized;
    }
}
