<?php

namespace App\Services\Attendance;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\Gamification\GamificationService;
use Illuminate\Database\Eloquent\Builder;

class AttendanceService
{
    public function __construct(
        private GamificationService $gamificationService
    ) {}
    /**
     * Build attendance portal view data scoped to the logged-in Manager/DPI authority.
     */
    public function getPortalData(User $manager, ?int $eventId = null): array
    {
        $todayWib = now()->toDateString();

        $events = Event::select('id', 'title', 'slug', 'start_at', 'end_at', 'status')
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('start_at')
            ->get();

        $selectedEvent = $this->resolveSelectedEvent($eventId, $todayWib);

        if (! $selectedEvent) {
            return [
                'events' => [],
                'selectedEvent' => null,
                'isTodayActive' => false,
                'summary' => ['total_registered' => 0, 'total_attended' => 0],
                'volunteerRoster' => [],
                'guestRoster' => [],
            ];
        }

        $isTodayActive = $todayWib >= $selectedEvent->start_at->toDateString()
            && $todayWib <= $selectedEvent->end_at->toDateString();

        $volunteerRoster = $this->scopedVolunteerQuery($selectedEvent, $manager)
            ->with(['user.division:id,name', 'attendance'])
            ->get()
            ->map(function (EventRegistration $reg) {
                $isPresent = $reg->attendance !== null && $reg->attendance->revoked_at === null; //soft?

                return [
                    'registration_id' => $reg->id,
                    'name' => $reg->user?->name ?? '-',
                    'phone_number' => $reg->user?->phone_number ?? '-',
                    'division_name' => $reg->user?->division?->name ?? 'Tanpa Divisi',
                    'is_present' => $isPresent,
                    'check_in_time' => $isPresent ? $reg->attendance->check_in_time?->toISOString() : null,
                ];
            })->values()->all();

        $guestRoster = $this->acceptedGuestQuery($selectedEvent)
            ->with('attendance')
            ->get()
            ->map(function (EventRegistration $reg) {
                $isPresent = $reg->attendance !== null && $reg->attendance->revoked_at === null;

                return [
                    'registration_id' => $reg->id,
                    'name' => $reg->guest_name ?? '-',
                    'phone_number' => $reg->guest_wa ?? '-',
                    'email' => $reg->guest_email ?? '-',
                    'is_present' => $isPresent,
                    'check_in_time' => $isPresent ? $reg->attendance->check_in_time?->toISOString() : null,
                ];
            })->values()->all();

        $totalAttended = collect($volunteerRoster)->where('is_present', true)->count()
            + collect($guestRoster)->where('is_present', true)->count();

        return [
            'events' => $events,
            'selectedEvent' => $selectedEvent,
            'isTodayActive' => $isTodayActive,
            'summary' => [
                'total_registered' => count($volunteerRoster) + count($guestRoster),
                'total_attended' => $totalAttended,
            ],
            'volunteerRoster' => $volunteerRoster,
            'guestRoster' => $guestRoster,
        ];
    }

    /**
     * Toggle attendance idempotently with Hari-H WIB guard, Anti-IDOR, and soft-revoke (zero delete).
     */
    public function toggle(User $manager, int $registrationId, bool $present): array
    {
        $registration = EventRegistration::with(['event', 'user.division'])->findOrFail($registrationId);
        $event = $registration->event;

        if ($event->status === 'cancelled') {
            abort(422, 'Presensi tidak dapat dilakukan karena kegiatan telah dibatalkan.');
        }

        if ($registration->status !== 'registered' || $registration->approval_status !== 'accepted') {
            abort(422, 'Pendaftaran ini tidak memenuhi syarat untuk presensi.');
        }

        $todayWib = now()->toDateString();
        if ($todayWib < $event->start_at->toDateString() || $todayWib > $event->end_at->toDateString()) {
            abort(422, 'Presensi kehadiran hanya dapat dicatat pada hari pelaksanaan kegiatan (WIB).');
        }

        if ($registration->user_id !== null && ! $manager->canManageDivision($registration->user?->division_id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengabsen relawan dari divisi ini.');
        }

        $awardedBadges = [];

        if ($present) {
            $attendance = Attendance::updateOrCreate(
                ['registration_id' => $registration->id],
                [
                    'recorded_by_id' => $manager->id,
                    'check_in_time' => now(),
                    'revoked_at' => null,
                    'revoked_by_id' => null,
                ]
            );
            $checkInTime = $attendance->check_in_time?->toISOString();

            if ($registration->user_id !== null && $registration->user) {
                $newBadges = $this->gamificationService->evaluateAutoBadges($registration->user);
                $awardedBadges = array_map(fn ($badge) => [
                    'id' => $badge->id,
                    'name' => $badge->name,
                    'reward_points' => (int) $badge->reward_points,
                ], $newBadges);
            }
        } else {
            Attendance::where('registration_id', $registration->id)->update([
                'revoked_at' => now(),
                'revoked_by_id' => $manager->id,
            ]);
            $checkInTime = null;
        }

        return [
            'success' => true,
            'registration_id' => $registration->id,
            'is_present' => $present,
            'check_in_time' => $checkInTime,
            'awarded_badges' => $awardedBadges,
            'summary' => $this->computeScopedSummary($event, $manager),
        ];
    }

    private function resolveSelectedEvent(?int $eventId, string $todayWib): ?Event
    {
        if ($eventId) {
            return Event::where('status', '!=', 'cancelled')->where('id', $eventId)->first();
        }

        return Event::where('status', '!=', 'cancelled')
            ->whereDate('start_at', '<=', $todayWib)
            ->whereDate('end_at', '>=', $todayWib)
            ->first()
            ?? Event::where('status', '!=', 'cancelled')->orderByDesc('end_at')->first();
    }

    private function scopedVolunteerQuery(Event $event, User $manager): Builder
    {
        $query = EventRegistration::query()
            ->where('event_id', $event->id)
            ->whereNotNull('user_id')
            ->where('status', 'registered');

        if (! $manager->canManageAllDivisions()) {
            $managedDivisionIds = $manager->managedDivisions()->pluck('id')->toArray();
            $query->whereHas('user', fn ($q) => $q->whereIn('division_id', $managedDivisionIds));
        }

        return $query;
    }

    private function acceptedGuestQuery(Event $event): Builder
    {
        return EventRegistration::query()
            ->where('event_id', $event->id)
            ->whereNull('user_id')
            ->where('status', 'registered')
            ->where('approval_status', 'accepted');
    }

    private function computeScopedSummary(Event $event, User $manager): array
    {
        $volQuery = $this->scopedVolunteerQuery($event, $manager);
        $guestQuery = $this->acceptedGuestQuery($event);

        $totalVol = (clone $volQuery)->count();
        $attendedVol = (clone $volQuery)->whereHas('attendance', fn ($q) => $q->whereNull('revoked_at'))->count();

        $totalGuest = (clone $guestQuery)->count();
        $attendedGuest = (clone $guestQuery)->whereHas('attendance', fn ($q) => $q->whereNull('revoked_at'))->count();

        return [
            'total_registered' => $totalVol + $totalGuest,
            'total_attended' => $attendedVol + $attendedGuest,
        ];
    }
}
