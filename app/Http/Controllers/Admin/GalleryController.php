<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGalleryPhotosRequest;
use App\Models\Event;
use App\Models\EventPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    /**
     * Paginated CMS gallery photos with optional event filter. (GPL-126)
     */
    public function index(Request $request): Response
    {
        $eventId = $request->query('event_id');

        $query = EventPhoto::query()
            ->with('event:id,title,start_at')
            ->orderByDesc('id');

        if ($eventId && is_numeric($eventId)) {
            $query->where('event_id', (int) $eventId);
        }

        $photos = $query->paginate(18)->withQueryString();
        $events = Event::query()
            ->select('id', 'title', 'start_at')
            ->orderByDesc('start_at')
            ->get();

        return Inertia::render('Admin/Cms/Galleries', [
            'photos' => $photos,
            'events' => $events,
            'filters' => [
                'event_id' => $eventId,
            ],
        ]);
    }

    /**
     * Multi-upload up to 10 photos (WebP converted via GD when available). (GPL-126)
     */
    public function store(StoreGalleryPhotosRequest $request): RedirectResponse
    {
        $eventId = (int) $request->validated('event_id');
        $captions = $request->validated('captions') ?? [];
        $disk = config('filesystems.default_public_disk', 'public');

        $maxOrder = (int) (EventPhoto::where('event_id', $eventId)->max('sort_order') ?? 0);
        $uploadedCount = 0;

        foreach ($request->file('images', []) as $index => $file) {
            $imageUrl = $this->storePhotoAsWebp($file, $disk);
            $maxOrder++;

            EventPhoto::create([
                'event_id' => $eventId,
                'image_url' => $imageUrl,
                'caption' => isset($captions[$index]) && $captions[$index] !== '' ? trim((string) $captions[$index]) : null,
                'sort_order' => $maxOrder,
            ]);

            $uploadedCount++;
        }

        return redirect()->back()->with('success', "{$uploadedCount} foto dokumentasi berhasil diunggah.");
    }

    /**
     * Update caption and sort order for a single gallery photo. (GPL-126)
     */
    public function update(Request $request, EventPhoto $photo): RedirectResponse
    {
        $validated = $request->validate([
            'caption' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ]);

        $photo->update([
            'caption' => isset($validated['caption']) && $validated['caption'] !== '' ? trim($validated['caption']) : null,
            'sort_order' => $validated['sort_order'],
        ]);

        return redirect()->back()->with('success', 'Detail foto dokumentasi berhasil diperbarui.');
    }

    /**
     * Delete gallery photo record and remove file from public disk. (GPL-126)
     */
    public function destroy(EventPhoto $photo): RedirectResponse
    {
        $disk = config('filesystems.default_public_disk', 'public');
        if ($photo->image_url) {
            $oldPath = str_replace(Storage::disk($disk)->url(''), '', $photo->image_url);
            if ($oldPath && Storage::disk($disk)->exists($oldPath)) {
                Storage::disk($disk)->delete($oldPath);
            }
        }

        $photo->delete();

        return redirect()->back()->with('success', 'Foto dokumentasi berhasil dihapus.');
    }

    /**
     * Convert uploaded photo to WebP via native PHP GD when available, with safe cleanup and fallback.
     * // ponytail: graceful fallback to original extension if php-gd lacks imagewebp or bytes aren't decodable
     */
    private function storePhotoAsWebp(UploadedFile $file, string $disk): string
    {
        $ext = strtolower($file->extension());

        if (function_exists('imagewebp')) {
            if ($ext === 'webp') {
                $path = $file->storeAs('galleries', Str::uuid() . '.webp', $disk);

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
                $tmpPath = tempnam(sys_get_temp_dir(), 'gpl_gal_');
                try {
                    if ($tmpPath !== false && imagewebp($img, $tmpPath, 82)) {
                        $targetPath = 'galleries/' . Str::uuid() . '.webp';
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

        $filename = Str::uuid() . '.' . $file->extension();
        $path = $file->storeAs('galleries', $filename, $disk);

        return Storage::disk($disk)->url($path);
    }
}
