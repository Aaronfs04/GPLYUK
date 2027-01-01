<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEventRequest;
use App\Http\Requests\Admin\UpdateEventRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\Events\EventRegistrationService;
use App\Services\Exports\EventReportExportService;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventController extends Controller
{
    public function __construct(
        protected EventRegistrationService $registrationService,
        protected MediaStorage $mediaStorage
    ) {}

    /**
     * Display paginated list of events with remaining quota and filters. (GPL-105)
     */
    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $eventsQuery = Event::query()
            ->withCount(['registrations as active_registrations_count' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->withCount('registrations');

        if ($status && in_array($status, ['upcoming', 'ongoing', 'completed', 'cancelled'], true)) {
            $eventsQuery->where('status', $status);
        }

        if ($search) {
            $eventsQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $events = $eventsQuery->orderBy('start_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        $events->getCollection()->transform(function (Event $event) {
            $event->remaining_quota = $this->registrationService->getRemainingQuota($event);
            $event->computed_status = $this->registrationService->getComputedStatus($event);

            return $event;
        });

        return Inertia::render('Admin/Events/Index', [
            'events' => $events,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Store a newly created event with WebP banner upload. (GPL-105)
     */
    public function store(StoreEventRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $bannerUrl = $request->hasFile('banner_file')
            ? $this->mediaStorage->storePublicImageAsWebp($request->file('banner_file'), 'banners')
            : null;

        $event = Event::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']) . '-' . Str::lower(Str::random(5)),
            'description' => $validated['description'],
            'location' => $validated['location'],
            'location_type' => $validated['location_type'],
            'category' => $validated['category'],
            'start_at' => $validated['start_at'],
            'end_at' => $validated['end_at'],
            'quota' => $validated['quota'],
            'price' => $validated['price'] ?? 0,
            'banner_url' => $bannerUrl,
            'is_featured' => $request->boolean('is_featured'),
            'form_schema' => $validated['form_schema'] ?? [],
            'status' => 'upcoming',
            'created_by_id' => auth()->id(),
        ]);

        $event->update([
            'status' => $this->registrationService->getComputedStatus($event),
        ]);

        return redirect()->back()->with('success', 'Kegiatan berhasil dibuat.');
    }

    /**
     * Update the specified event. (GPL-105)
     */
    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('banner_file')) {
            $newBannerUrl = $this->mediaStorage->storePublicImageAsWebp($request->file('banner_file'), 'banners');
            $this->mediaStorage->deletePublicUrl($event->banner_url);
            $validated['banner_url'] = $newBannerUrl;
        }

        $validated['is_featured'] = $request->boolean('is_featured');
        unset($validated['banner_file']);

        $event->update($validated);

        if ($event->status !== 'cancelled') {
            $event->update([
                'status' => $this->registrationService->getComputedStatus($event->fresh()),
            ]);
        }

        return redirect()->back()->with('success', 'Kegiatan berhasil diperbarui.');
    }

    /**
     * Delete an event with registration protection. (GPL-105 / FR-13)
     */
    public function destroy(Event $event): RedirectResponse
    {
        $registrationsCount = $event->registrations()->count();

        if ($registrationsCount > 0) {
            $event->update(['status' => 'cancelled']);

            return redirect()->back()->with('success', "Kegiatan sudah memiliki {$registrationsCount} pendaftar, sehingga status diubah menjadi Dibatalkan (tidak dihapus fisik).");
        }

        $this->mediaStorage->deletePublicUrl($event->banner_url);
        $event->delete();

        return redirect()->back()->with('success', 'Kegiatan berhasil dihapus.');
    }

    /**
     * Display registrants for an event split into Guest and Volunteer sub-tabs. (GPL-106)
     */
    public function registrants(Event $event): Response
    {
        $event->remaining_quota = $this->registrationService->getRemainingQuota($event);
        $event->computed_status = $this->registrationService->getComputedStatus($event);

        $registrations = $event->registrations()
            ->with(['user.division', 'attendance'])
            ->orderBy('created_at', 'desc')
            ->get();

        $guestRegistrants = $registrations->whereNull('user_id')->map(fn (EventRegistration $reg) => [
            'id' => $reg->id,
            'guest_name' => $reg->guest_name,
            'guest_email' => $reg->guest_email,
            'guest_wa' => $reg->guest_wa,
            'answers' => $reg->answers ?? [],
            'approval_status' => $reg->approval_status,
            'display_status' => $this->resolveDisplayStatus($reg),
            'check_in_time' => $reg->attendance?->check_in_time?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'whatsapp_url' => $this->registrationService->generateWhatsAppUrl($reg),
        ])->values();

        $volunteerRegistrants = $registrations->whereNotNull('user_id')->map(fn (EventRegistration $reg) => [
            'id' => $reg->id,
            'user' => $reg->user,
            'answers' => $reg->answers ?? [],
            'approval_status' => $reg->approval_status,
            'display_status' => $this->resolveDisplayStatus($reg),
            'check_in_time' => $reg->attendance?->check_in_time?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ])->values();

        return Inertia::render('Admin/Events/Registrants', [
            'event' => $event,
            'guestRegistrants' => $guestRegistrants,
            'volunteerRegistrants' => $volunteerRegistrants,
        ]);
    }

    /**
     * Accept a pending guest registration with lockForUpdate quota protection. (GPL-106)
     */
    public function acceptRegistrant(Event $event, EventRegistration $registration): RedirectResponse
    {
        $this->registrationService->acceptGuest($event, $registration);

        return redirect()->back()->with('success', "Pendaftar {$registration->guest_name} berhasil disetujui.");
    }

    /**
     * Reject a guest registration. (GPL-106)
     */
    public function rejectRegistrant(Request $request, Event $event, EventRegistration $registration): RedirectResponse
    {
        if ($registration->event_id !== $event->id) {
            abort(404, 'Data pendaftaran tidak cocok dengan kegiatan.');
        }

        $this->registrationService->rejectGuest($registration, $request->input('admin_note'));

        return redirect()->back()->with('success', "Pendaftar {$registration->guest_name} ditolak.");
    }

    /**
     * Export event registrations and attendance report (10 official columns). (GPL-98)
     */
    public function export(Request $request, Event $event, EventReportExportService $exportService): StreamedResponse
    {
        $format = $request->query('format', 'xlsx');
        if (! in_array($format, ['xlsx', 'csv'], true)) {
            $format = 'csv';
        }

        return $exportService->export($event, $format);
    }

    private function resolveDisplayStatus(EventRegistration $reg): string
    {
        if ($reg->status === 'cancelled') {
            return 'cancelled';
        }

        return $reg->attendance && $reg->attendance->revoked_at === null ? 'attended' : 'registered';
    }
}
