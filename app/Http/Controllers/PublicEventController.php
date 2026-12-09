<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterEventRequest;
use App\Models\Event;
use App\Models\User;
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
     * Display public landing page with featured events, upcoming events, and impact stats. (GPL-91, 107, 110)
     */
    public function landing(): Response
    {
        $appendMetrics = function (Event $event) {
            $event->remaining_quota = isset($event->accepted_registrations_count)
                ? max(0, $event->quota - $event->accepted_registrations_count)
                : $this->registrationService->getRemainingQuota($event);
            $event->computed_status = $this->registrationService->getComputedStatus($event);

            return $event;
        };

        $acceptedCount = ['registrations as accepted_registrations_count' => fn ($q) => $q
            ->where('approval_status', 'accepted')
            ->where('status', '!=', 'cancelled')];

        $featuredEvents = Event::query()
            ->withCount($acceptedCount)
            ->where('is_featured', true)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->orderBy('start_at', 'asc')
            ->limit(2)
            ->get()
            ->map($appendMetrics);

        $upcomingEvents = Event::query()
            ->withCount($acceptedCount)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->orderBy('start_at', 'asc')
            ->get()
            ->map($appendMetrics)
            ->filter(fn (Event $event) => $event->computed_status !== 'completed' && $event->remaining_quota > 0)
            ->take(3)
            ->values();

        $impactStats = [
            'total_volunteers' => User::whereHas('role', fn ($q) => $q->where('slug', 'volunteer'))
                ->where('is_active', true)
                ->count(),
            'total_events' => Event::where('status', '!=', 'cancelled')->count(),
            // ponytail: static baseline until Phase 3 impact metrics table exists
            'total_trees' => 500,
        ];

        return Inertia::render('Public/Landing', [
            'featuredEvents' => $featuredEvents,
            'upcomingEvents' => $upcomingEvents,
            'impactStats' => $impactStats,
        ]);
    }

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
            $nowWib = now('Asia/Jakarta');
            match ($status) {
                'upcoming' => $query->where('start_at', '>', $nowWib),
                'ongoing' => $query->where('start_at', '<=', $nowWib)->where('end_at', '>=', $nowWib),
                'completed' => $query->where('end_at', '<', $nowWib),
            };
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
