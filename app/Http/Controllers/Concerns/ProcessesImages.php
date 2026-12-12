<?php

namespace App\Http\Controllers\Concerns;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Re-encodes uploaded photos: downsizes them, creates a thumbnail and drops
 * metadata such as EXIF/GPS. Falls back to storing the original if GD fails.
 */
trait ProcessesImages
{
    private const IMAGE_MAX_SIDE = 1600;

    private const THUMBNAIL_MAX_SIDE = 480;

    /**
     * @return array{path: string, thumb_path: ?string}
     */
    protected function storeProcessedImage(UploadedFile $file, string $directory): array
    {
        $extension = match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $name = Str::random(40).'.'.$extension;
        $path = "{$directory}/{$name}";
        $thumbPath = "{$directory}/thumbs/{$name}";

        $image = $this->decodeImage($file);

        if ($image === null) {
            $file->storeAs($directory, $name, 'public');

            return ['path' => $path, 'thumb_path' => null];
        }

        $disk = Storage::disk('public');
        $disk->put($path, $this->encodeImage($this->fitWithin($image, self::IMAGE_MAX_SIDE), $extension));
        $disk->put($thumbPath, $this->encodeImage($this->fitWithin($image, self::THUMBNAIL_MAX_SIDE), $extension));

        return ['path' => $path, 'thumb_path' => $thumbPath];
    }

    protected function deleteStoredImage(?string $path, ?string $thumbPath = null): void
    {
        $paths = array_filter([$path, $thumbPath]);

        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }
    }

    private function decodeImage(UploadedFile $file): ?GdImage
    {
        $this->allowMoreMemoryForImages();

        try {
            $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        } catch (Throwable) {
            return null;
        }

        if (! $image instanceof GdImage) {
            return null;
        }

        if ($file->getMimeType() === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($file->getRealPath())['Orientation'] ?? 1;
            $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

            if ($angle !== 0 && ($rotated = imagerotate($image, $angle, 0)) instanceof GdImage) {
                $image = $rotated;
            }
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    private function fitWithin(GdImage $image, int $maxSide): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if (max($width, $height) <= $maxSide) {
            return $image;
        }

        $scaled = $width >= $height
            ? imagescale($image, $maxSide, -1, IMG_BICUBIC)
            : imagescale($image, (int) round($width * $maxSide / $height), $maxSide, IMG_BICUBIC);

        return $scaled instanceof GdImage ? $scaled : $image;
    }

    private function encodeImage(GdImage $image, string $extension): string
    {
        ob_start();

        match ($extension) {
            'png' => imagepng($image, null, 6),
            'webp' => imagewebp($image, null, 82),
            default => imagejpeg($image, null, 82),
        };

        return (string) ob_get_clean();
    }

    private function allowMoreMemoryForImages(): void
    {
        $limit = ini_get('memory_limit');

        if ($limit === '-1') {
            return;
        }

        $bytes = (int) $limit * match (strtolower(substr($limit, -1))) {
            'g' => 1024 ** 3,
            'm' => 1024 ** 2,
            'k' => 1024,
            default => 1,
        };

        if ($bytes < 256 * 1024 ** 2) {
            @ini_set('memory_limit', '256M');
        }
    }
}
