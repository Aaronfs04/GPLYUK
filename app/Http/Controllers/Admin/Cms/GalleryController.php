<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Cms\StoreGalleryPhotosRequest;
use App\Models\Event;
use App\Models\EventPhoto;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function __construct(
        protected MediaStorage $mediaStorage
    ) {}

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

        return Inertia::render('Admin/Cms/Galleries', [
            'photos' => $query->paginate(18)->withQueryString(),
            'events' => Event::query()->select('id', 'title', 'start_at')->orderByDesc('start_at')->get(),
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

        $maxOrder = (int) (EventPhoto::where('event_id', $eventId)->max('sort_order') ?? 0);
        $uploadedCount = 0;

        foreach ($request->file('images', []) as $index => $file) {
            $imageUrl = $this->mediaStorage->storePublicImageAsWebp($file, 'galleries');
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
        $this->mediaStorage->deletePublicUrl($photo->image_url);
        $photo->delete();

        return redirect()->back()->with('success', 'Foto dokumentasi berhasil dihapus.');
    }
}
