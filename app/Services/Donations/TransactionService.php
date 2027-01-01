<?php

namespace App\Services\Donations;

use App\Models\AppSetting;
use App\Models\Donation;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Notifications\TransactionDecisionNotification;
use App\Services\Events\EventRegistrationService;
use App\Support\MediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    public function __construct(
        protected EventRegistrationService $registrationService,
        protected MediaStorage $mediaStorage
    ) {}

    /**
     * Verify or reject a pending transaction atomically (row-level locks prevent double-verify & overbooking).
     */
    public function verify(Donation $donation, string $newStatus, ?string $adminNote, int $adminId): Donation
    {
        $updated = DB::transaction(function () use ($donation, $newStatus, $adminNote, $adminId) {
            $lockedDonation = Donation::where('id', $donation->id)->lockForUpdate()->firstOrFail();

            if ($lockedDonation->status !== 'pending') {
                abort(422, 'Keputusan verifikasi hanya dapat diproses pada transaksi berstatus pending.');
            }

            if ($newStatus === 'verified' && $lockedDonation->type === 'event_ticket' && $lockedDonation->event_id) {
                $this->acceptPaidEventTicket($lockedDonation);
            }

            $lockedDonation->status = $newStatus;
            $lockedDonation->admin_note = $adminNote;
            $lockedDonation->verified_by_id = $adminId;
            $lockedDonation->verified_at = now();
            $lockedDonation->save();

            return $lockedDonation;
        });

        if ($updated->donor_email) {
            Notification::route('mail', $updated->donor_email)
                ->notify(new TransactionDecisionNotification($updated->fresh(['event'])));
        }

        return $updated;
    }

    /**
     * Update bank account and QRIS payment settings stored in app_settings.
     */
    public function updatePaymentSettings(array $validated, ?UploadedFile $qrisFile): void
    {
        AppSetting::setValue('bank_name', trim($validated['bank_name']));
        AppSetting::setValue('bank_account', trim($validated['bank_account']));
        AppSetting::setValue('bank_holder', trim($validated['bank_holder']));

        if ($qrisFile) {
            $this->mediaStorage->deletePublicUrl(AppSetting::getValue('qris_url'));
            $qrisUrl = $this->mediaStorage->storePublicFile($qrisFile, 'settings');
            AppSetting::setValue('qris_url', $qrisUrl);
        }
    }

    private function acceptPaidEventTicket(Donation $lockedDonation): void
    {
        $event = Event::where('id', $lockedDonation->event_id)->lockForUpdate()->firstOrFail();

        $computedStatus = $this->registrationService->getComputedStatus($event);
        if (in_array($computedStatus, ['cancelled', 'completed'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Gagal memverifikasi tiket: Kegiatan sudah dibatalkan atau selesai.',
            ]);
        }

        $registration = $this->findMatchingRegistration($lockedDonation, $event);

        if ($registration) {
            if ($registration->approval_status !== 'accepted') {
                $this->assertQuotaAvailable($event);
                $registration->update([
                    'status' => 'registered',
                    'approval_status' => 'accepted',
                ]);
            }
            $lockedDonation->registration_id = $registration->id;

            return;
        }

        $this->assertQuotaAvailable($event);

        $newReg = EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => $lockedDonation->user_id,
            'guest_name' => $lockedDonation->user_id ? null : $lockedDonation->donor_name,
            'guest_email' => $lockedDonation->user_id ? null : $lockedDonation->donor_email,
            'guest_wa' => $lockedDonation->user_id ? null : $lockedDonation->donor_wa,
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);

        $lockedDonation->registration_id = $newReg->id;
    }

    private function findMatchingRegistration(Donation $lockedDonation, Event $event): ?EventRegistration
    {
        if ($lockedDonation->registration_id) {
            $byId = EventRegistration::where('id', $lockedDonation->registration_id)
                ->where('event_id', $event->id)
                ->first();
            if ($byId) {
                return $byId;
            }
        }

        return EventRegistration::where('event_id', $event->id)
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($lockedDonation) {
                if ($lockedDonation->user_id) {
                    $q->where('user_id', $lockedDonation->user_id);
                } elseif ($lockedDonation->donor_email) {
                    $q->whereNull('user_id')->where('guest_email', $lockedDonation->donor_email);
                }
            })
            ->first();
    }

    private function assertQuotaAvailable(Event $event): void
    {
        if ($this->registrationService->getRemainingQuota($event) <= 0) {
            throw ValidationException::withMessages([
                'status' => 'Gagal memverifikasi tiket: Kuota kegiatan sudah penuh.',
            ]);
        }
    }
}
