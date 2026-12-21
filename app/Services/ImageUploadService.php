<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageUploadService
{
    /**
     * Store an uploaded image on a Laravel filesystem disk, resizing and converting
     * raster images (JPEG, PNG, GIF, WebP) to WebP automatically.
     *
     * Preserves SVG and ICO files as-is. Falls back cleanly to original storage if GD fails.
     *
     * @param UploadedFile $file
     * @param string       $directory Directory relative to disk root (e.g. 'banners', 'flags', 'trips')
     * @param string       $disk      Filesystem disk ('public' by default)
     * @param int          $maxWidth  Maximum pixel width (aspect ratio preserved)
     * @param int          $quality   WebP quality (1-100)
     * @return string Stored relative path on disk
     */
    public function storeAsWebp(
        UploadedFile $file,
        string $directory = 'uploads',
        string $disk = 'public',
        int $maxWidth = 1600,
        int $quality = 82
    ): string {
        $directory = trim($directory, '/');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');

        // Keep vector/icon formats untouched
        if (in_array($extension, ['svg', 'ico'], true) || !function_exists('imagewebp')) {
            return $file->store($directory, $disk);
        }

        $webpBinary = $this->convertFileToWebpBinary($file->getRealPath(), $maxWidth, $quality);
        if ($webpBinary === null) {
            return $file->store($directory, $disk);
        }

        $filename = Str::uuid()->toString() . '.webp';
        $path = $directory !== '' ? "{$directory}/{$filename}" : $filename;

        Storage::disk($disk)->put($path, $webpBinary);

        return $path;
    }

    /**
     * Store an uploaded image directly inside a public/ subdirectory (e.g. 'images/settings'),
     * converting raster images to WebP. Returns relative path under public/.
     */
    public function storeInPublicAsWebp(
        UploadedFile $file,
        string $relativeDir = 'images/settings',
        ?string $baseName = null,
        int $maxWidth = 800,
        int $quality = 85
    ): string {
        $relativeDir = trim($relativeDir, '/\\');
        $targetDir = public_path($relativeDir);
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
        $prefix = $baseName ?: (time() . '_' . Str::random(8));

        if (in_array($extension, ['svg', 'ico'], true) || !function_exists('imagewebp')) {
            $fileName = "{$prefix}.{$extension}";
            $file->move($targetDir, $fileName);
            return "{$relativeDir}/{$fileName}";
        }

        $webpBinary = $this->convertFileToWebpBinary($file->getRealPath(), $maxWidth, $quality);
        if ($webpBinary === null) {
            $fileName = "{$prefix}.{$extension}";
            $file->move($targetDir, $fileName);
            return "{$relativeDir}/{$fileName}";
        }

        $fileName = "{$prefix}.webp";
        file_put_contents($targetDir . DIRECTORY_SEPARATOR . $fileName, $webpBinary);

        return "{$relativeDir}/{$fileName}";
    }

    /**
     * Convert a local image file on disk to a .webp file next to it.
     * Returns the new WebP absolute path on success, or null if skipped/failed.
     */
    public function convertExistingFileToWebp(string $absolutePath, int $maxWidth = 1600, int $quality = 82, bool $deleteOriginal = false): ?string
    {
        if (!file_exists($absolutePath) || !function_exists('imagewebp')) {
            return null;
        }

        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
            return null;
        }

        $webpBinary = $this->convertFileToWebpBinary($absolutePath, $maxWidth, $quality);
        if ($webpBinary === null) {
            return null;
        }

        $dir = pathinfo($absolutePath, PATHINFO_DIRNAME);
        $name = pathinfo($absolutePath, PATHINFO_FILENAME);
        $newPath = $dir . DIRECTORY_SEPARATOR . $name . '.webp';

        if (file_put_contents($newPath, $webpBinary) === false) {
            return null;
        }

        if ($deleteOriginal && $newPath !== $absolutePath) {
            @unlink($absolutePath);
        }

        return $newPath;
    }

    /**
     * Decode raster image via GD, auto-orient JPEG, preserve alpha transparency,
     * resize down if wider than $maxWidth, and encode to WebP binary string.
     */
    public function convertFileToWebpBinary(string $sourcePath, int $maxWidth = 1600, int $quality = 82): ?string
    {
        try {
            $info = @getimagesize($sourcePath);
            if (!$info || empty($info['mime'])) {
                return null;
            }

            $mime = strtolower($info['mime']);
            $image = match ($mime) {
                'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($sourcePath),
                'image/png'               => @imagecreatefrompng($sourcePath),
                'image/gif'               => @imagecreatefromgif($sourcePath),
                'image/webp'              => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
                default                   => false,
            };

            if (!$image) {
                return null;
            }

            // Respect EXIF orientation for JPEG camera photos
            if (in_array($mime, ['image/jpeg', 'image/jpg'], true) && function_exists('exif_read_data')) {
                $exif = @exif_read_data($sourcePath);
                $orientation = $exif['Orientation'] ?? 1;
                $image = match ($orientation) {
                    3 => imagerotate($image, 180, 0),
                    6 => imagerotate($image, -90, 0),
                    8 => imagerotate($image, 90, 0),
                    default => $image,
                };
            }

            // Ensure true-color palette for WebP encoding
            if (!imageistruecolor($image)) {
                imagepalettetotruecolor($image);
            }

            $width = imagesx($image);
            $height = imagesy($image);

            if ($maxWidth > 0 && $width > $maxWidth) {
                $newWidth = $maxWidth;
                $newHeight = max(1, (int) round($height * ($maxWidth / $width)));

                $resized = imagecreatetruecolor($newWidth, $newHeight);
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);

                imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagedestroy($image);
                $image = $resized;
            } else {
                imagealphablending($image, false);
                imagesavealpha($image, true);
            }

            $quality = max(1, min(100, $quality));

            ob_start();
            $ok = imagewebp($image, null, $quality);
            $binary = ob_get_clean();
            imagedestroy($image);

            return ($ok && $binary !== false && strlen($binary) > 0) ? $binary : null;
        } catch (\Throwable $e) {
            Log::warning('ImageUploadService: WebP conversion failed, falling back to original file: ' . $e->getMessage());
            return null;
        }
    }
}
