<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyTransactionRequest;
use App\Models\AppSetting;
use App\Models\Donation;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Notifications\TransactionDecisionNotification;
use App\Services\EventRegistrationService;
use App\Services\TransactionExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    /**
     * Admin transaction verification list, KPI summary & payment settings. (GPL-130)
     */
    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $type = $request->query('type');
        $search = $request->query('search');

        $query = Donation::query()
            ->with(['event:id,title', 'user:id,name', 'verifiedBy:id,name'])
            ->orderByDesc('id');

        if ($status && in_array($status, ['pending', 'verified', 'rejected'], true)) {
            $query->where('status', $status);
        }

        if ($type && in_array($type, ['donation', 'event_ticket'], true)) {
            $query->where('type', $type);
        }

        if ($search) {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('trx_code', 'like', $like)
                    ->orWhere('donor_name', 'like', $like)
                    ->orWhere('donor_email', 'like', $like)
                    ->orWhere('donor_wa', 'like', $like);
            });
        }

        $transactions = $query->paginate(12)->withQueryString();

        $summary = [
            'total_verified' => (float) Donation::where('status', 'verified')->sum('amount'),
            'total_pending' => (float) Donation::where('status', 'pending')->sum('amount'),
            'count_pending' => Donation::where('status', 'pending')->count(),
        ];

        return Inertia::render('Admin/Transactions/Index', [
            'transactions' => $transactions,
            'summary' => $summary,
            'paymentConfig' => AppSetting::paymentConfig(),
            'filters' => [
                'status' => $status,
                'type' => $type,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Generate 15-minute temporary pre-signed URL for private transfer proof (Anti-IDOR). (GPL-130)
     */
    public function proofUrl(Request $request, Donation $donation): JsonResponse
    {
        $user = $request->user();
        $isOwner = $donation->user_id !== null && (int) $donation->user_id === (int) $user->id;
        if (! $user->hasRole('admin') && ! $isOwner) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat bukti transfer ini.');
        }

        $disk = config('filesystems.private_disk', 'local');
        $url = $disk === 's3'
            ? Storage::disk('s3')->temporaryUrl($donation->proof_url, now()->addMinutes(15))
            : URL::temporarySignedRoute('admin.transactions.proof-stream', now()->addMinutes(15), ['donation' => $donation->id]);

        return response()->json(['url' => $url]);
    }

    /**
     * Local fallback stream for signed private transfer proof. (GPL-130)
     */
    public function streamProof(Request $request, Donation $donation): StreamedResponse
    {
        $user = $request->user();
        $isOwner = $donation->user_id !== null && (int) $donation->user_id === (int) $user?->id;
        if (! $user || (! $user->hasRole('admin') && ! $isOwner)) {
            abort(403, 'Akses ditolak.');
        }

        $disk = config('filesystems.private_disk', 'local');
        if (! Storage::disk($disk)->exists($donation->proof_url)) {
            abort(404, 'Bukti transfer tidak ditemukan.');
        }

        return Storage::disk($disk)->response($donation->proof_url);
    }

    /**
     * Verify or reject a pending transaction atomically (with lockForUpdate for paid event tickets). (GPL-130)
     */
    public function verify(
        VerifyTransactionRequest $request,
        Donation $donation,
        EventRegistrationService $registrationService
    ): RedirectResponse {
        $newStatus = $request->validated('status');
        $adminNote = $request->validated('admin_note');

        $donation = DB::transaction(function () use ($donation, $newStatus, $adminNote, $registrationService) {
            // Row-level lock prevents concurrent double-verify/overwrite race conditions (BUG-001)
            $lockedDonation = Donation::where('id', $donation->id)->lockForUpdate()->firstOrFail();

            if ($lockedDonation->status !== 'pending') {
                abort(422, 'Keputusan verifikasi hanya dapat diproses pada transaksi berstatus pending.');
            }

            if ($newStatus === 'verified' && $lockedDonation->type === 'event_ticket' && $lockedDonation->event_id) {
                $event = Event::where('id', $lockedDonation->event_id)->lockForUpdate()->firstOrFail();

                // Block ticket acceptance on cancelled/completed events (BUG-003)
                $computedStatus = $registrationService->getComputedStatus($event);
                if (in_array($computedStatus, ['cancelled', 'completed'], true)) {
                    throw ValidationException::withMessages([
                        'status' => 'Gagal memverifikasi tiket: Kegiatan sudah dibatalkan atau selesai.',
                    ]);
                }

                $registration = null;
                if ($lockedDonation->registration_id) {
                    $registration = EventRegistration::where('id', $lockedDonation->registration_id)
                        ->where('event_id', $event->id)
                        ->first();
                }

                if (! $registration) {
                    $registration = EventRegistration::where('event_id', $event->id)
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

                if ($registration) {
                    if ($registration->approval_status !== 'accepted') {
                        if ($registrationService->getRemainingQuota($event) <= 0) {
                            throw ValidationException::withMessages([
                                'status' => 'Gagal memverifikasi tiket: Kuota kegiatan sudah penuh.',
                            ]);
                        }
                        $registration->update([
                            'status' => 'registered',
                            'approval_status' => 'accepted',
                        ]);
                    }
                    $lockedDonation->registration_id = $registration->id;
                } else {
                    if ($registrationService->getRemainingQuota($event) <= 0) {
                        throw ValidationException::withMessages([
                            'status' => 'Gagal memverifikasi tiket: Kuota kegiatan sudah penuh.',
                        ]);
                    }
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
            }

            $lockedDonation->status = $newStatus;
            $lockedDonation->admin_note = $adminNote;
            $lockedDonation->verified_by_id = auth()->id();
            $lockedDonation->verified_at = now();
            $lockedDonation->save();

            return $lockedDonation;
        });

        if ($donation->donor_email) {
            Notification::route('mail', $donation->donor_email)
                ->notify(new TransactionDecisionNotification($donation->fresh(['event'])));
        }

        $label = $newStatus === 'verified' ? 'diverifikasi' : 'ditolak';

        return redirect()->back()->with('success', "Transaksi {$donation->trx_code} berhasil {$label}.");
    }

    /**
     * Update bank account and QRIS payment settings stored in app_settings. (GPL-130)
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account' => ['required', 'string', 'max:100'],
            'bank_holder' => ['required', 'string', 'max:150'],
            'qris_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        AppSetting::setValue('bank_name', trim($validated['bank_name']));
        AppSetting::setValue('bank_account', trim($validated['bank_account']));
        AppSetting::setValue('bank_holder', trim($validated['bank_holder']));

        if ($request->hasFile('qris_file')) {
            $disk = config('filesystems.default_public_disk', 'public');
            $oldUrl = AppSetting::getValue('qris_url');
            if ($oldUrl) {
                $oldPath = str_replace(Storage::disk($disk)->url(''), '', $oldUrl);
                if ($oldPath && Storage::disk($disk)->exists($oldPath)) {
                    Storage::disk($disk)->delete($oldPath);
                }
            }

            $file = $request->file('qris_file');
            $path = $file->storeAs('settings', Str::uuid() . '.' . $file->extension(), $disk);
            AppSetting::setValue('qris_url', Storage::disk($disk)->url($path));
        }

        return redirect()->back()->with('success', 'Pengaturan rekening & QRIS berhasil diperbarui.');
    }

    /**
     * Stream financial report (.xlsx or .csv). Defaults to verified transactions. (GPL-130)
     */
    public function export(Request $request, TransactionExportService $exportService): StreamedResponse
    {
        $format = $request->query('format', 'xlsx');
        if (! in_array($format, ['xlsx', 'csv'], true)) {
            $format = 'csv';
        }

        $status = $request->query('status', 'verified');
        if ($status === 'all') {
            $status = null;
        } elseif (! in_array($status, ['pending', 'verified', 'rejected'], true)) {
            $status = 'verified';
        }

        return $exportService->export($status, $format);
    }
}
