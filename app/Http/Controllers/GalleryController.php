<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGalleryPhotosRequest;
use App\Models\Event;
use App\Models\EventPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function index(): Response
    {
        $paginatedEvents = Event::query()
            ->whereHas('photos')
            ->with(['photos' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->orderByDesc('start_at')
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        $galleries = $paginatedEvents->getCollection()
            ->groupBy(fn (Event $event) => (int) $event->start_at->format('Y'))
            ->sortKeysDesc()
            ->map(fn ($events, int $year) => [
                'year' => $year,
                'events' => $events
                    ->sortBy('title')
                    ->values()
                    ->map(fn (Event $event) => [
                        'id' => $event->id,
                        'title' => $event->title,
                        'slug' => $event->slug,
                        'photos' => $event->photos->values(),
                    ]),
            ])
            ->values();

        return Inertia::render('Public/Gallery', [
            'galleries' => $galleries,
            'pagination' => [
                'current_page' => $paginatedEvents->currentPage(),
                'last_page' => $paginatedEvents->lastPage(),
                'per_page' => $paginatedEvents->perPage(),
                'total' => $paginatedEvents->total(),
                'links' => $paginatedEvents->linkCollection(),
            ],
        ]);
    }

    public function adminIndex(Request $request): Response
    {
        abort_unless($request->user()?->hasRole('admin'), 403, 'Anda tidak memiliki hak akses.');

        $events = Event::query()
            ->with(['photos' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->orderByDesc('start_at')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Cms/Galleries', [
            'events' => $events,
        ]);
    }

    public function store(StoreGalleryPhotosRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $disk = config('filesystems.default_public_disk', 'public');
        $eventId = (int) $validated['event_id'];
        $nextOrder = ((int) EventPhoto::where('event_id', $eventId)->max('sort_order')) + 1;

        foreach ($request->file('images') as $index => $file) {
            $filename = Str::uuid().'.'.$file->extension();
            $path = $file->storeAs('galleries', $filename, $disk);

            EventPhoto::create([
                'event_id' => $eventId,
                'image_url' => Storage::disk($disk)->url($path),
                'caption' => $validated['captions'][$index] ?? null,
                'sort_order' => $validated['sort_orders'][$index] ?? ($nextOrder + $index),
            ]);
        }

        return redirect()->back()->with('success', 'Foto dokumentasi galeri berhasil diunggah.');
    }

    public function update(Request $request, EventPhoto $eventPhoto): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin'), 403, 'Anda tidak memiliki hak akses.');

        $validated = $request->validate([
            'caption' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ]);

        $eventPhoto->update($validated);

        return redirect()->back()->with('success', 'Data foto galeri berhasil diperbarui.');
    }

    public function destroy(Request $request, EventPhoto $eventPhoto): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin'), 403, 'Anda tidak memiliki hak akses.');

        $disk = config('filesystems.default_public_disk', 'public');
        if ($eventPhoto->image_url) {
            $oldPath = str_replace(Storage::disk($disk)->url(''), '', $eventPhoto->image_url);
            if ($oldPath && Storage::disk($disk)->exists($oldPath)) {
                Storage::disk($disk)->delete($oldPath);
            }
        }

        $eventPhoto->delete();

        return redirect()->back()->with('success', 'Foto dokumentasi berhasil dihapus.');
    }
}
