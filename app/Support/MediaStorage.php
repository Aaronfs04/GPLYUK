<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaStorage
{
    public function publicDisk(): string
    {
        return config('filesystems.default_public_disk', 'public');
    }

    public function privateDisk(): string
    {
        return config('filesystems.private_disk', 'local');
    }

    /**
     * Store a public asset using a UUID filename and return its public URL.
     */
    public function storePublicFile(UploadedFile $file, string $directory): string
    {
        $disk = $this->publicDisk();
        $filename = Str::uuid() . '.' . $file->extension();
        $path = $file->storeAs($directory, $filename, $disk);

        return Storage::disk($disk)->url($path);
    }

    /**
     * Convert uploaded image to WebP via native PHP GD when available, with safe cleanup and fallback.
     * // ponytail: graceful fallback to original extension if php-gd lacks imagewebp or bytes aren't decodable
     */
    public function storePublicImageAsWebp(UploadedFile $file, string $directory, int $quality = 82): string
    {
        $disk = $this->publicDisk();
        $ext = strtolower($file->extension());

        if (function_exists('imagewebp')) {
            if ($ext === 'webp') {
                $path = $file->storeAs($directory, Str::uuid() . '.webp', $disk);

                return Storage::disk($disk)->url($path);
            }

            $realPath = $file->getRealPath();
            $img = null;

            if ($realPath && in_array($ext, ['jpg', 'jpeg'], true) && function_exists('imagecreatefromjpeg')) {
                $img = @imagecreatefromjpeg($realPath);
            } elseif ($realPath && $ext === 'png' && function_exists('imagecreatefrompng')) {
                $img = @imagecreatefrompng($realPath);
                if ($img) {
                    if (function_exists('imagepalettetotruecolor')) {
                        imagepalettetotruecolor($img);
                    }
                    imagealphablending($img, true);
                    imagesavealpha($img, true);
                }
            }

            if ($img) {
                $tmpPath = tempnam(sys_get_temp_dir(), 'gpl_webp_');
                try {
                    if ($tmpPath !== false && imagewebp($img, $tmpPath, $quality)) {
                        $targetPath = trim($directory, '/') . '/' . Str::uuid() . '.webp';
                        Storage::disk($disk)->put($targetPath, file_get_contents($tmpPath));

                        return Storage::disk($disk)->url($targetPath);
                    }
                } finally {
                    imagedestroy($img);
                    if ($tmpPath !== false && file_exists($tmpPath)) {
                        @unlink($tmpPath);
                    }
                }
            }
        }

        return $this->storePublicFile($file, $directory);
    }

    /**
     * Delete a previously stored public asset by its URL, if it exists on the public disk.
     */
    public function deletePublicUrl(?string $url): void
    {
        if (! $url) {
            return;
        }

        $disk = $this->publicDisk();
        $relativePath = str_replace(Storage::disk($disk)->url(''), '', $url);
        if ($relativePath && Storage::disk($disk)->exists($relativePath)) {
            Storage::disk($disk)->delete($relativePath);
        }
    }

    /**
     * Store a sensitive file privately using a UUID filename (never original client name).
     */
    public function storePrivateFile(UploadedFile $file, string $directory): string
    {
        $extension = $file->extension() ?: $file->getClientOriginalExtension();
        $filename = Str::uuid() . '.' . strtolower($extension);

        return $file->storeAs($directory, $filename, $this->privateDisk());
    }

    /**
     * Generate a 15-minute temporary pre-signed URL (S3/R2 in prod, signed route stream locally).
     */
    public function temporaryPrivateUrl(
        string $path,
        string $signedRouteName,
        array $routeParams,
        int $minutes = 15
    ): string {
        $disk = $this->privateDisk();

        return $disk === 's3'
            ? Storage::disk('s3')->temporaryUrl($path, now()->addMinutes($minutes))
            : URL::temporarySignedRoute($signedRouteName, now()->addMinutes($minutes), $routeParams);
    }

    /**
     * Stream a private file securely from local/S3 storage.
     */
    public function streamPrivateFile(
        string $path,
        ?string $downloadName = null,
        string $notFoundMessage = 'Berkas tidak ditemukan.'
    ): StreamedResponse {
        $disk = $this->privateDisk();

        if (! Storage::disk($disk)->exists($path)) {
            abort(404, $notFoundMessage);
        }

        return Storage::disk($disk)->response($path, $downloadName);
    }
}
