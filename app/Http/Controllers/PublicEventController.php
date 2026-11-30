<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterEventRequest;
use App\Models\Event;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicEventController extends Controller
{
    public function __construct(
        protected EventRegistrationService $registrationService
    ) {}

    /**
     * Display paginated public event catalog with search, category, and status filters. (GPL-107)
     */
    public function index(Request $request): Response
    {
        $search = $request->query('search');
        $category = $request->query('category');
        $status = $request->query('status');

        $query = Event::query()
            ->where('status', '!=', 'cancelled');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($category && in_array($category, ['public', 'internal'])) {
            $query->where('category', $category);
        }

        if ($status && in_array($status, ['upcoming', 'ongoing', 'completed'])) {
            $query->where('status', $status);
        }

        $events = $query->orderBy('is_featured', 'desc')
            ->orderBy('start_at', 'asc')
            ->paginate(9)
            ->withQueryString();

        $events->getCollection()->transform(function (Event $event) {
            $event->remaining_quota = $this->registrationService->getRemainingQuota($event);
            $event->computed_status = $this->registrationService->getComputedStatus($event);
            return $event;
        });

        return Inertia::render('Public/EventsCatalog', [
            'events' => $events,
            'filters' => [
                'search' => $search,
                'category' => $category,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Display single event detail with remaining quota and registration state. (GPL-107)
     */
    public function show(Event $event): Response
    {
        $event->remaining_quota = $this->registrationService->getRemainingQuota($event);
        $event->computed_status = $this->registrationService->getComputedStatus($event);

        $isRegistered = false;
        if (auth()->check()) {
            $isRegistered = $event->registrations()
                ->where('user_id', auth()->id())
                ->where('status', '!=', 'cancelled')
                ->exists();
        }

        return Inertia::render('Public/EventDetail', [
            'event' => $event,
            'isRegistered' => $isRegistered,
        ]);
    }

    /**
     * Handle dual-door event registration (Guest & Volunteer). (GPL-108)
     */
    public function register(RegisterEventRequest $request, Event $event): RedirectResponse
    {
        if (auth()->check()) {
            $this->registrationService->registerVolunteer($event, $request->user(), $request->validated());
            return redirect()->back()->with('success', 'Selamat! Anda berhasil terdaftar sebagai relawan kegiatan ini.');
        }

        $this->registrationService->registerGuest($event, $request->validated());
        return redirect()->back()->with('success', 'Pendaftaran berhasil dikirim! Menunggu konfirmasi admin via WhatsApp.');
    }
}
