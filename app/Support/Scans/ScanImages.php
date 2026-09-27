<?php

// app/Support/Scans/ScanImages.php

namespace App\Support\Scans;

use App\Models\Scan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Scan photos on the private "local" disk (never served publicly): stored shrunk and upright,
 * loaded for the AI, deleted once read (and after 7 days at most, by teos:prune-scans).
 */
final class ScanImages
{
    private const DISK = 'local';

    /**
     * Stores one photo, shrunk to config('teos.scans.photo_max_side') and turned upright when the
     * phone saved it sideways. Returns the storage path.
     */
    public static function store(UploadedFile $photo, int $schoolId): string
    {
        return self::storeIn($photo, 'scans/'.$schoolId);
    }

    /**
     * The same, in another private folder (KNEC extraction photos, SBA evidence).
     */
    public static function storeIn(UploadedFile $photo, string $folder): string
    {
        $path = $folder.'/'.Str::uuid().'.jpg';
        $jpeg = self::normalise((string) $photo->getRealPath());

        if ($jpeg !== null) {
            Storage::disk(self::DISK)->put($path, $jpeg);

            return $path;
        }

        // GD couldn't read it (unusual format): keep the original bytes and extension.
        $path = substr($path, 0, -3).strtolower($photo->getClientOriginalExtension() ?: 'jpg');
        Storage::disk(self::DISK)->put($path, (string) file_get_contents((string) $photo->getRealPath()));

        return $path;
    }

    /**
     * @return list<array{media_type: string, data: string}> base64 photos for the AI
     */
    public static function load(Scan $scan): array
    {
        return self::loadPaths($scan->images ?? []);
    }

    /**
     * @param  list<string>  $paths
     * @return list<array{media_type: string, data: string}>
     */
    public static function loadPaths(array $paths): array
    {
        $images = [];

        foreach ($paths as $path) {
            $bytes = Storage::disk(self::DISK)->get($path);

            if ($bytes === null) {
                continue;
            }

            $images[] = ['media_type' => self::mediaType($path), 'data' => base64_encode($bytes)];
        }

        return $images;
    }

    public static function delete(Scan $scan): void
    {
        if ($scan->images) {
            Storage::disk(self::DISK)->delete($scan->images);
        }

        $scan->forceFill(['images' => null, 'images_deleted_at' => now()])->save();
    }

    /**
     * @param  list<string>  $paths
     */
    public static function deletePaths(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(self::DISK)->delete($paths);
        }
    }

    private static function mediaType(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'pdf' => 'application/pdf',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }

    /**
     * A JPEG no larger than the configured side, turned upright; null when GD can't read the file.
     */
    private static function normalise(string $file): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $bytes = (string) file_get_contents($file);
        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            return null;
        }

        $image = self::upright($image, $file);
        $maxSide = (int) config('teos.scans.photo_max_side');
        [$width, $height] = [imagesx($image), imagesy($image)];

        if (max($width, $height) > $maxSide) {
            $scale = $maxSide / max($width, $height);
            $resized = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
            if ($resized !== false) {
                imagedestroy($image);
                $image = $resized;
            }
        }

        ob_start();
        imagejpeg($image, null, 82);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    /**
     * Phones often save photos sideways with an EXIF "orientation" note; the AI reads upright text best.
     */
    private static function upright(\GdImage $image, string $file): \GdImage
    {
        $orientation = function_exists('exif_read_data') ? (int) (@exif_read_data($file)['Orientation'] ?? 1) : 1;
        $angle = match ($orientation) {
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
