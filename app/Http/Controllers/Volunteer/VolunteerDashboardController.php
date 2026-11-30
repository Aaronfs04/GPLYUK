<?php

namespace App\Http\Controllers\Volunteer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VolunteerDashboardController extends Controller
{
    /**
     * Tampilkan Dashboard Relawan dengan profil, riwayat keikutsertaan event & status presensi.
     */
    public function index(Request $request): Response
    {
        $profile = $request->user()->loadMissing('division:id,name,slug');

        $registrations = $profile->eventRegistrations()
            ->with([
                'event:id,title,slug,start_at,end_at,location,banner_url',
                'attendance',
            ])
            ->latest('id')
            ->get()
            ->map(function ($reg) {
                $attendance = $reg->attendance;
                $isAttended = $attendance !== null && $attendance->revoked_at === null;

                return [
                    'id' => $reg->id,
                    'event' => $reg->event ? [
                        'id' => $reg->event->id,
                        'title' => $reg->event->title,
                        'slug' => $reg->event->slug,
                        'start_at' => $reg->event->start_at?->toISOString(),
                        'end_at' => $reg->event->end_at?->toISOString(),
                        'location' => $reg->event->location,
                        'banner_url' => $reg->event->banner_url,
                    ] : null,
                    'approval_status' => $reg->approval_status,
                    'display_status' => match (true) {
                        $reg->status === 'cancelled' => 'cancelled',
                        $isAttended => 'attended',
                        default => 'registered',
                    },
                    'check_in_time' => $isAttended ? $attendance->check_in_time?->toISOString() : null,
                ];
            });

        return Inertia::render('Volunteer/Dashboard', [
            'profile' => $profile,
            'registrations' => $registrations,
            'badges' => [],
            'unreadNotifications' => [],
        ]);
    }
}
