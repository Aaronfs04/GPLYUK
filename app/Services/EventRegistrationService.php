<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventRegistrationService
{
    /**
     * Calculate remaining quota for an event based on AGENTS.md Section 7.5.
     * Quota is deducted only by accepted registrations that are not cancelled.
     */
    public function getRemainingQuota(Event $event): int
    {
        $acceptedCount = $event->registrations()
            ->where('approval_status', 'accepted')
            ->where('status', '!=', 'cancelled')
            ->count();

        return max(0, $event->quota - $acceptedCount);
    }

    /**
     * Compute event status based on start_at and end_at in WIB timezone.
     */
    public function getComputedStatus(Event $event): string
    {
        if ($event->status === 'cancelled') {
            return 'cancelled';
        }

        $now = Carbon::now('Asia/Jakarta');
        $start = $event->start_at ? Carbon::parse($event->start_at)->timezone('Asia/Jakarta') : null;
        $end = $event->end_at ? Carbon::parse($event->end_at)->timezone('Asia/Jakarta') : null;

        if ($start && $now->lt($start)) {
            return 'upcoming';
        }

        if ($start && $end && $now->gte($start) && $now->lte($end)) {
            return 'ongoing';
        }

        if ($end && $now->gt($end)) {
            return 'completed';
        }

        return $event->status ?? 'upcoming';
    }

    /**
     * Register a public guest (Door 1).
     * Only permitted for public events.
     * Creates a record with approval_status = 'pending' (quota is NOT decremented until accepted).
     */
    public function registerGuest(Event $event, array $data): EventRegistration
    {
        if ($event->category !== 'public') {
            throw ValidationException::withMessages([
                'category' => 'Kegiatan ini berkategori internal dan hanya dapat diikuti oleh relawan terdaftar.',
            ]);
        }

        $computedStatus = $this->getComputedStatus($event);
        if ($computedStatus === 'cancelled') {
            throw ValidationException::withMessages([
                'event' => 'Kegiatan ini telah dibatalkan.',
            ]);
        }

        if ($computedStatus === 'completed') {
            throw ValidationException::withMessages([
                'event' => 'Pendaftaran ditutup karena kegiatan telah selesai.',
            ]);
        }

        $normalizedWa = $this->normalizePhoneNumber($data['guest_wa']);

        return DB::transaction(function () use ($event, $data, $normalizedWa) {
            Event::where('id', $event->id)->lockForUpdate()->firstOrFail();

            $existing = $event->registrations()
                ->where('status', '!=', 'cancelled')
                ->where(function ($query) use ($data, $normalizedWa) {
                    $query->where('guest_email', $data['guest_email'])
                        ->orWhere('guest_wa', $normalizedWa);
                })
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'guest_email' => 'Email atau nomor WhatsApp Anda sudah terdaftar pada kegiatan ini.',
                ]);
            }

            return EventRegistration::create([
                'event_id' => $event->id,
                'user_id' => null,
                'guest_name' => $data['guest_name'],
                'guest_email' => $data['guest_email'],
                'guest_wa' => $normalizedWa,
                'status' => 'registered',
                'approval_status' => 'pending',
                'commitment_agreed' => true,
                'answers' => $data['answers'] ?? [],
                'created_at' => Carbon::now('Asia/Jakarta'),
            ]);
        });
    }

    /**
     * Register an authenticated volunteer (Door 2).
     * Permitted for public and internal events.
     * Evaluates and decrements quota atomically inside DB::transaction with lockForUpdate().
     */
    public function registerVolunteer(Event $event, User $user, array $data): EventRegistration
    {
        $computedStatus = $this->getComputedStatus($event);
        if ($computedStatus === 'cancelled') {
            throw ValidationException::withMessages([
                'event' => 'Kegiatan ini telah dibatalkan.',
            ]);
        }

        if ($computedStatus === 'completed') {
            throw ValidationException::withMessages([
                'event' => 'Pendaftaran ditutup karena kegiatan telah selesai.',
            ]);
        }

        // Check for duplicate active registration for this user
        $existing = $event->registrations()
            ->where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->first();

        if ($existing) {
            throw ValidationException::withMessages([
                'event' => 'Anda sudah terdaftar pada kegiatan ini.',
            ]);
        }

        return DB::transaction(function () use ($event, $user, $data) {
            // Lock event row to prevent race conditions & overbooking
            $lockedEvent = Event::where('id', $event->id)->lockForUpdate()->firstOrFail();

            $remainingQuota = $this->getRemainingQuota($lockedEvent);
            if ($remainingQuota <= 0) {
                throw ValidationException::withMessages([
                    'quota' => 'Kuota pendaftaran untuk kegiatan ini sudah penuh.',
                ]);
            }

            return EventRegistration::create([
                'event_id' => $lockedEvent->id,
                'user_id' => $user->id,
                'guest_name' => null,
                'guest_email' => null,
                'guest_wa' => null,
                'status' => 'registered',
                'approval_status' => 'accepted', // Volunteers are auto-accepted
                'commitment_agreed' => true,
                'answers' => $data['answers'] ?? [],
                'created_at' => Carbon::now('Asia/Jakarta'),
            ]);
        });
    }

    /**
     * Accept a pending guest registration with lockForUpdate quota protection.
     */
    public function acceptGuest(Event $event, EventRegistration $registration): void
    {
        if ($registration->event_id !== $event->id) {
            abort(404, 'Data pendaftaran tidak cocok dengan kegiatan.');
        }

        if ($registration->status === 'cancelled') {
            throw ValidationException::withMessages([
                'registration' => 'Pendaftaran yang sudah dibatalkan tidak dapat disetujui.',
            ]);
        }

        if ($registration->approval_status === 'accepted') {
            return; // Already accepted
        }

        DB::transaction(function () use ($event, $registration) {
            $lockedEvent = Event::where('id', $event->id)->lockForUpdate()->firstOrFail();

            $remainingQuota = $this->getRemainingQuota($lockedEvent);
            if ($remainingQuota <= 0) {
                throw ValidationException::withMessages([
                    'quota' => 'Kuota kegiatan sudah penuh. Tidak dapat menyetujui pendaftar baru.',
                ]);
            }

            $registration->update([
                'approval_status' => 'accepted',
            ]);
        });
    }

    /**
     * Reject a pending (or accepted) guest registration.
     */
    public function rejectGuest(EventRegistration $registration, ?string $adminNote = null): void
    {
        $registration->update([
            'approval_status' => 'rejected',
            'notes' => $adminNote ? trim($adminNote) : $registration->notes,
        ]);
    }

    /**
     * Generate pre-filled WhatsApp link for contacting accepted guest.
     */
    public function generateWhatsAppUrl(EventRegistration $registration): ?string
    {
        $phone = $registration->guest_wa ?? $registration->user?->phone_number;
        if (! $phone) {
            return null;
        }

        $event = $registration->event;
        $name = $registration->guest_name ?? $registration->user?->name ?? 'Peserta';
        $eventTitle = $event?->title ?? 'Kegiatan GPL Yuk!';
        $startAt = $event?->start_at ? Carbon::parse($event->start_at)->timezone('Asia/Jakarta')->translatedFormat('l, d F Y H:i') . ' WIB' : 'hari H';

        $message = match ($registration->approval_status) {
            'accepted' => "Halo {$name}, pendaftaran Anda untuk kegiatan \"{$eventTitle}\" telah DISETUJUI oleh Admin GPL Yuk! Silakan hadir tepat waktu pada {$startAt}. Sampai jumpa di lokasi!",
            'rejected' => "Halo {$name}, mohon maaf pendaftaran Anda untuk kegiatan \"{$eventTitle}\" belum dapat kami setujui pada kesempatan ini. Terima kasih atas antusiasme Anda bersama GPL Yuk!",
            default => "Halo {$name}, kami telah menerima pendaftaran Anda untuk kegiatan \"{$eventTitle}\". Admin GPL Yuk! menghubungi Anda terkait konfirmasi pendaftaran.",
        };

        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($message);
    }

    /**
     * Normalize Indonesian phone number to international 628... format.
     */
    public function normalizePhoneNumber(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $clean = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($clean, '08')) {
            return '62' . substr($clean, 1);
        }

        if (str_starts_with($clean, '8')) {
            return '62' . $clean;
        }

        if (str_starts_with($clean, '628')) {
            return $clean;
        }

        return $clean;
    }
}
