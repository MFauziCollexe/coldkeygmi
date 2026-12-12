<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TicketImageService
{
    private const MAX_IMAGE_DIMENSION = 1920;

    private const THUMBNAIL_DIMENSION = 480;

    private const MAX_IMAGE_PIXELS = 40000000;

    /**
     * @return array{path: string, mime_type: string, size: int}
     */
    public function store(UploadedFile $file, int $ticketId, string $errorKey = 'attachments'): array
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            throw new RuntimeException('GD with WebP support is required to store ticket images.');
        }

        $sourcePath = $file->getRealPath();
        $imageInfo = $sourcePath ? getimagesize($sourcePath) : false;
        $supportedMimes = ['image/jpeg', 'image/png', 'image/bmp', 'image/x-ms-bmp', 'image/gif', 'image/webp', 'image/avif'];

        if (! $imageInfo || ! in_array($imageInfo['mime'] ?? '', $supportedMimes, true)) {
            throw ValidationException::withMessages([
                $errorKey => 'Upload a valid JPEG, PNG, BMP, GIF, WebP, or AVIF image.',
            ]);
        }

        $width = (int) ($imageInfo[0] ?? 0);
        $height = (int) ($imageInfo[1] ?? 0);

        if ($width < 1 || $height < 1 || $width * $height > self::MAX_IMAGE_PIXELS) {
            throw ValidationException::withMessages([
                $errorKey => 'The image dimensions are invalid or too large to process.',
            ]);
        }

        $contents = file_get_contents($sourcePath);
        $source = $contents === false ? false : imagecreatefromstring($contents);

        if (! $source instanceof \GdImage) {
            throw ValidationException::withMessages([
                $errorKey => 'The uploaded image could not be decoded.',
            ]);
        }

        try {
            $isGif = ($imageInfo['mime'] ?? '') === 'image/gif';
            $optimized = $isGif
                ? $contents
                : $this->encodeWebp($source, self::MAX_IMAGE_DIMENSION, 82);
            $thumbnail = $this->encodeWebp($source, self::THUMBNAIL_DIMENSION, 76);
        } finally {
            imagedestroy($source);
        }

        $fileIdentifier = Str::uuid();
        $fileName = $fileIdentifier.($isGif ? '.gif' : '.webp');
        $path = "tickets/{$ticketId}/{$fileName}";
        $thumbnailPath = "tickets/{$ticketId}/thumbnails/{$fileIdentifier}.webp";
        $disk = Storage::disk('public');

        if (! $disk->put($path, $optimized)) {
            throw new RuntimeException('Unable to store the optimized ticket image.');
        }

        if (! $disk->put($thumbnailPath, $thumbnail)) {
            $disk->delete($path);
            throw new RuntimeException('Unable to store the ticket image thumbnail.');
        }

        return [
            'path' => $path,
            'mime_type' => $isGif ? 'image/gif' : 'image/webp',
            'size' => strlen($optimized),
        ];
    }

    public function deleteStoredFiles(string $path): void
    {
        $path = trim($path);
        if ($path === '') {
            return;
        }

        Storage::disk('public')->delete([
            $path,
            $this->getOptimizedPath($path),
            $this->getThumbnailPath($path),
        ]);
    }

    public function ensureDisplayVariants(string $path): void
    {
        $disk = Storage::disk('public');
        $optimizedPath = $this->getOptimizedPath($path);
        $thumbnailPath = $this->getThumbnailPath($path);

        if (! $disk->exists($path)) {
            return;
        }

        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            Log::warning('Ticket image optimization skipped because GD WebP support is unavailable.', [
                'path' => $path,
            ]);

            return;
        }

        $contents = $disk->get($path);
        $imageInfo = getimagesizefromstring($contents);
        $needsOptimization = ($imageInfo['mime'] ?? '') !== 'image/gif'
            && (
                strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'webp'
                || (int) ($imageInfo[0] ?? 0) > self::MAX_IMAGE_DIMENSION
                || (int) ($imageInfo[1] ?? 0) > self::MAX_IMAGE_DIMENSION
            );
        $needsThumbnail = ! $disk->exists($thumbnailPath);

        if (! $needsThumbnail && (! $needsOptimization || $disk->exists($optimizedPath))) {
            return;
        }

        $source = @imagecreatefromstring($contents);
        if (! $source instanceof \GdImage) {
            Log::warning('Ticket image optimization skipped because the stored image could not be decoded.', [
                'path' => $path,
            ]);

            return;
        }

        try {
            $optimized = $needsOptimization
                ? $this->encodeWebp($source, self::MAX_IMAGE_DIMENSION, 82)
                : null;
            $thumbnail = $needsThumbnail
                ? $this->encodeWebp($source, self::THUMBNAIL_DIMENSION, 76)
                : null;
        } finally {
            imagedestroy($source);
        }

        if ($optimized !== null && ! $disk->put($optimizedPath, $optimized)) {
            throw new RuntimeException('Unable to store the optimized ticket image.');
        }

        if ($thumbnail !== null && ! $disk->put($thumbnailPath, $thumbnail)) {
            throw new RuntimeException('Unable to store the ticket image thumbnail.');
        }
    }

    private function getOptimizedPath(string $path): string
    {
        $directory = dirname($path);
        $fileName = pathinfo($path, PATHINFO_FILENAME).'.webp';
        $optimizedDirectory = $directory === '.' ? 'optimized' : $directory.'/optimized';

        return $optimizedDirectory.'/'.$fileName;
    }

    private function getThumbnailPath(string $path): string
    {
        $directory = dirname($path);
        $fileName = pathinfo($path, PATHINFO_FILENAME).'.webp';
        $thumbnailDirectory = $directory === '.' ? 'thumbnails' : $directory.'/thumbnails';

        return $thumbnailDirectory.'/'.$fileName;
    }

    private function encodeWebp(\GdImage $source, int $maxDimension, int $quality): string
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = min(1, $maxDimension / $sourceWidth, $maxDimension / $sourceHeight);
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));
        $image = $source;
        $createdImage = false;

        if ($width !== $sourceWidth || $height !== $sourceHeight) {
            $image = imagecreatetruecolor($width, $height);
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

            if (! imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight)) {
                imagedestroy($image);
                throw new RuntimeException('Unable to resize the ticket image.');
            }

            $createdImage = true;
        }

        ob_start();
        $encoded = imagewebp($image, null, $quality);
        $contents = ob_get_clean();

        if ($createdImage) {
            imagedestroy($image);
        }

        if (! $encoded || ! is_string($contents)) {
            throw new RuntimeException('Unable to encode the ticket image as WebP.');
        }

        return $contents;
    }
}
