<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manager\ToggleAttendanceRequest;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    /**
     * Tampilkan Portal Presensi Lapangan dengan roster Relawan & Partisipan Publik.
     */
    public function index(Request $request): Response
    {
        $todayWib = now()->toDateString();

        // 1. Ambil daftar event aktif/selesai untuk switcher kegiatan
        $events = Event::select('id', 'title', 'slug', 'start_at', 'end_at', 'status')
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('start_at')
            ->get();

        // 2. Tentukan event yang terpilih (Query param > Hari ini > Selesai terakhir)
        if ($request->filled('event_id')) {
            $selectedEvent = Event::where('status', '!=', 'cancelled')
                ->where('id', $request->event_id)
                ->first();
        } else {
            $selectedEvent = Event::where('status', '!=', 'cancelled')
                ->whereDate('start_at', '<=', $todayWib)
                ->whereDate('end_at', '>=', $todayWib)
                ->first();

            if (! $selectedEvent) {
                $selectedEvent = Event::where('status', '!=', 'cancelled')
                    ->orderByDesc('end_at')
                    ->first();
            }
        }

        // 3. Evaluasi apakah event berada di Hari-H pelaksanaan WIB
        $isTodayActive = false;
        if ($selectedEvent) {
            $eventStartDate = $selectedEvent->start_at->toDateString();
            $eventEndDate = $selectedEvent->end_at->toDateString();
            $isTodayActive = ($todayWib >= $eventStartDate && $todayWib <= $eventEndDate);
        }

        if (! $selectedEvent) {
            return Inertia::render('Manager/AttendancePortal', [
                'events' => [],
                'selectedEvent' => null,
                'isTodayActive' => false,
                'summary' => ['total_registered' => 0, 'total_attended' => 0],
                'volunteerRoster' => [],
                'guestRoster' => [],
            ]);
        }

        // 4. Bangun roster relawan dan partisipan publik sesuai kewenangan divisi
        $manager = $request->user();
        $canManageAll = $manager->canManageAllDivisions();
        $managedDivisionIds = $canManageAll ? [] : $manager->managedDivisions()->pluck('id')->toArray();

        // Volunteer Roster
        $volunteerQuery = EventRegistration::with(['user.division:id,name', 'attendance'])
            ->where('event_id', $selectedEvent->id)
            ->whereNotNull('user_id')
            ->where('status', 'registered');

        if (! $canManageAll) {
            $volunteerQuery->whereHas('user', function ($q) use ($managedDivisionIds) {
                $q->whereIn('division_id', $managedDivisionIds);
            });
        }

        $volunteerRoster = $volunteerQuery->get()->map(function ($reg) {
            $hasActiveAttendance = $reg->attendance !== null && $reg->attendance->revoked_at === null;

            return [
                'registration_id' => $reg->id,
                'name' => $reg->user?->name ?? '-',
                'phone_number' => $reg->user?->phone_number ?? '-',
                'division_name' => $reg->user?->division?->name ?? 'Tanpa Divisi',
                'is_present' => $hasActiveAttendance,
                'check_in_time' => $hasActiveAttendance ? $reg->attendance->check_in_time?->toISOString() : null,
            ];
        })->values()->all();

        // Guest Roster
        $guestQuery = EventRegistration::with('attendance')
            ->where('event_id', $selectedEvent->id)
            ->whereNull('user_id')
            ->where('status', 'registered')
            ->where('approval_status', 'accepted');

        $guestRoster = $guestQuery->get()->map(function ($reg) {
            $hasActiveAttendance = $reg->attendance !== null && $reg->attendance->revoked_at === null;

            return [
                'registration_id' => $reg->id,
                'name' => $reg->guest_name ?? '-',
                'phone_number' => $reg->guest_wa ?? '-',
                'email' => $reg->guest_email ?? '-',
                'is_present' => $hasActiveAttendance,
                'check_in_time' => $hasActiveAttendance ? $reg->attendance->check_in_time?->toISOString() : null,
            ];
        })->values()->all();

        // 5. Scoped Summary
        $totalRegistered = count($volunteerRoster) + count($guestRoster);
        $totalAttended = collect($volunteerRoster)->where('is_present', true)->count()
            + collect($guestRoster)->where('is_present', true)->count();

        return Inertia::render('Manager/AttendancePortal', [
            'events' => $events,
            'selectedEvent' => $selectedEvent,
            'isTodayActive' => $isTodayActive,
            'summary' => [
                'total_registered' => $totalRegistered,
                'total_attended' => $totalAttended,
            ],
            'volunteerRoster' => $volunteerRoster,
            'guestRoster' => $guestRoster,
        ]);
    }

    /**
     * Toggle status presensi kehadiran peserta (Hari-H Guard + Anti-IDOR + Idempoten).
     */
    public function toggle(ToggleAttendanceRequest $request): JsonResponse
    {
        $registration = EventRegistration::with(['event', 'user.division'])->findOrFail($request->validated('registration_id'));
        $event = $registration->event;

        // Cek status event
        if ($event->status === 'cancelled') {
            abort(422, 'Presensi tidak dapat dilakukan karena kegiatan telah dibatalkan.');
        }

        // Cek eligibilitas pendaftaran
        if ($registration->status !== 'registered' || $registration->approval_status !== 'accepted') {
            abort(422, 'Pendaftaran ini tidak memenuhi syarat untuk presensi.');
        }

        // Guard Full-Day Hari-H WIB
        $todayWib = now()->toDateString();
        $eventStart = $event->start_at->toDateString();
        $eventEnd = $event->end_at->toDateString();

        if ($todayWib < $eventStart || $todayWib > $eventEnd) {
            abort(422, 'Presensi kehadiran hanya dapat dicatat pada hari pelaksanaan kegiatan (WIB).');
        }

        // Guard Anti-IDOR Divisi Manager
        $manager = $request->user();
        if ($registration->user_id !== null && ! $manager->canManageDivision($registration->user?->division_id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengabsen relawan dari divisi ini.');
        }

        // Mutasi Idempoten Tanpa Physical Delete
        if ($request->boolean('present')) {
            $attendance = Attendance::updateOrCreate(
                ['registration_id' => $registration->id],
                [
                    'recorded_by_id' => $manager->id,
                    'check_in_time' => now(),
                    'revoked_at' => null,
                    'revoked_by_id' => null,
                ]
            );

            $isPresent = true;
            $checkInTime = $attendance->check_in_time?->toISOString();
        } else {
            Attendance::where('registration_id', $registration->id)->update([
                'revoked_at' => now(),
                'revoked_by_id' => $manager->id,
            ]);

            $isPresent = false;
            $checkInTime = null;
        }

        // Hitung ulang Scoped Summary untuk Manager yang login
        $canManageAll = $manager->canManageAllDivisions();
        $managedDivisionIds = $canManageAll ? [] : $manager->managedDivisions()->pluck('id')->toArray();

        $volQuery = EventRegistration::where('event_id', $event->id)
            ->whereNotNull('user_id')
            ->where('status', 'registered');

        if (! $canManageAll) {
            $volQuery->whereHas('user', function ($q) use ($managedDivisionIds) {
                $q->whereIn('division_id', $managedDivisionIds);
            });
        }

        $totalVol = $volQuery->count();
        $attendedVol = (clone $volQuery)->whereHas('attendance', fn ($q) => $q->whereNull('revoked_at'))->count();

        $guestQuery = EventRegistration::where('event_id', $event->id)
            ->whereNull('user_id')
            ->where('status', 'registered')
            ->where('approval_status', 'accepted');

        $totalGuest = $guestQuery->count();
        $attendedGuest = (clone $guestQuery)->whereHas('attendance', fn ($q) => $q->whereNull('revoked_at'))->count();

        return response()->json([
            'success' => true,
            'registration_id' => $registration->id,
            'is_present' => $isPresent,
            'check_in_time' => $checkInTime,
            'summary' => [
                'total_registered' => $totalVol + $totalGuest,
                'total_attended' => $attendedVol + $attendedGuest,
            ],
        ]);
    }
}
