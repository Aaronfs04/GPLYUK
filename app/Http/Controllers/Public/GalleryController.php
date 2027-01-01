<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    /**
     * Public past-event photo gallery grouped by year DESC and event title. (GPL-126)
     */
    public function index(): Response
    {
        $paginatedEvents = Event::query()
            ->where('status', '!=', 'cancelled')
            ->whereHas('photos')
            ->with(['photos' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->orderByDesc('start_at')
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        $galleries = $paginatedEvents->getCollection()
            ->groupBy(fn (Event $event) => (int) $event->start_at->timezone('Asia/Jakarta')->year)
            ->sortKeysDesc()
            ->map(fn ($yearEvents, int $year) => [
                'year' => $year,
                'events' => $yearEvents->map(fn (Event $event) => [
                    'id' => $event->id,
                    'title' => $event->title,
                    'slug' => $event->slug,
                    'start_at' => $event->start_at?->timezone('Asia/Jakarta')->toIso8601String(),
                    'photos' => $event->photos->map(fn ($photo) => [
                        'id' => $photo->id,
                        'image_url' => $photo->image_url,
                        'caption' => $photo->caption,
                        'sort_order' => $photo->sort_order,
                    ])->values(),
                ])->values(),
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
}
