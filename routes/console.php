<?php

use App\Models\Part;
use App\Services\PartImageStore;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('parts:optimize-images', function (PartImageStore $images) {
    $files = collect(Storage::disk('public')->allFiles(Part::IMAGE_DIRECTORY))
        ->filter(fn (string $path): bool => (bool) preg_match('/\.(jpe?g|png)$/i', $path));

    $before = $files->sum(fn (string $path): int => Storage::disk('public')->size($path));
    $optimized = $files->filter(fn (string $path): bool => $images->optimizeInPlace($path))->count();
    $after = $files->sum(fn (string $path): int => Storage::disk('public')->size($path));

    $this->info(sprintf('%d gambar dikompres. %.1f MB → %.1f MB', $optimized, $before / 1048576, $after / 1048576));
})->purpose('Perkecil & kompres gambar part yang besar (maks 1280px, JPEG 80%)');
