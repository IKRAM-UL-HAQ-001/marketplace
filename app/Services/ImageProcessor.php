<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns an uploaded photo into two WebP files (display + thumbnail).
 *
 * Re-encoding strips EXIF metadata — including the GPS position phones embed
 * in photos, which would otherwise leak a seller's home address.
 */
class ImageProcessor
{
    public const MAX_PIXELS = 24_000_000;

    private const FULL_EDGE = 1600;

    private const THUMB_EDGE = 640;

    /**
     * @param  string|null  $basename  fixed file name inside $folder ("tv-1" => demo/tv-1.webp); default is a dated folder + uuid
     * @return array{path: string, thumb_path: string, width: int, height: int}
     */
    public function store(UploadedFile $file, string $folder = 'listings', ?string $basename = null): array
    {
        $info = @getimagesize($file->getRealPath());
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Unsupported image type.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new RuntimeException('Image dimensions are too large.');
        }

        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getRealPath()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file->getRealPath()),
        };
        if (! $source) {
            throw new RuntimeException('The image could not be read.');
        }

        if ($info[2] === IMAGETYPE_JPEG) {
            $source = $this->applyExifOrientation($source, $file->getRealPath());
        }

        $full = $this->fit($source, self::FULL_EDGE);
        $thumb = $this->fit($source, self::THUMB_EDGE);

        $disk = Storage::disk(config('marketplace.upload_disk'));
        // A fixed $basename gives deterministic file names (used by the demo seeder).
        $base = $basename !== null ? $folder.'/'.$basename : $folder.'/'.now()->format('Y/m').'/'.Str::uuid();
        $path = $base.'.webp';
        $thumbPath = $base.'_t.webp';

        $disk->put($path, $this->encode($full), 'public');
        $disk->put($thumbPath, $this->encode($thumb, 78), 'public');

        $result = ['path' => $path, 'thumb_path' => $thumbPath, 'width' => imagesx($full), 'height' => imagesy($full)];

        foreach ([$source, $full, $thumb] as $image) {
            imagedestroy($image);
        }

        return $result;
    }

    public function delete(?string ...$paths): void
    {
        $disk = Storage::disk(config('marketplace.upload_disk'));
        foreach (array_filter($paths) as $path) {
            $disk->delete($path);
        }
    }

    private function fit(\GdImage $source, int $edge): \GdImage
    {
        $w = imagesx($source);
        $h = imagesy($source);
        $scale = min(1, $edge / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $canvas = imagecreatetruecolor($nw, $nh);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return $canvas;
    }

    private function encode(\GdImage $image, int $quality = 82): string
    {
        ob_start();
        imagewebp($image, null, $quality);

        return (string) ob_get_clean();
    }

    private function applyExifOrientation(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = $exif['Orientation'] ?? 1;
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
