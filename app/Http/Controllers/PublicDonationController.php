<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDonationRequest;
use App\Models\AppSetting;
use App\Models\Donation;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PublicDonationController extends Controller
{
    /**
     * Public donation & paid event ticket instructions page. (GPL-129)
     */
    public function index(Request $request): Response
    {
        $events = Event::query()
            ->select('id', 'title', 'slug', 'price', 'start_at', 'category')
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('start_at')
            ->get();

        // Only expose safe public fields for transparency feed (never email, WA, or proof_url)
        $recentDonations = Donation::query()
            ->with('event:id,title')
            ->where('status', 'verified')
            ->orderByDesc('verified_at')
            ->limit(10)
            ->get()
            ->map(fn (Donation $d) => [
                'id' => $d->id,
                'trx_code' => $d->trx_code,
                'type' => $d->type,
                'donor_name' => $d->is_anonymous ? 'Hamba Allah (Anonim)' : $d->donor_name,
                'event_title' => $d->event?->title,
                'amount' => (float) $d->amount,
                'message' => $d->message,
                'verified_at' => $d->verified_at?->timezone('Asia/Jakarta')->toIso8601String(),
            ]);

        return Inertia::render('Public/Donation', [
            'paymentConfig' => AppSetting::paymentConfig(),
            'events' => $events,
            'recentDonations' => $recentDonations,
            'preselected' => [
                'type' => in_array($request->query('type'), ['donation', 'event_ticket'], true) ? $request->query('type') : 'donation',
                'event_id' => $request->query('event_id') ? (int) $request->query('event_id') : null,
            ],
        ]);
    }

    /**
     * Store donation / paid ticket transfer proof privately with unique TRX code. (GPL-129)
     */
    public function store(StoreDonationRequest $request, EventRegistrationService $registrationService): RedirectResponse
    {
        $validated = $request->validated();
        $userId = auth()->id();

        // Validate event eligibility & minimum ticket price for event_ticket payments (BUG-003)
        if ($validated['type'] === 'event_ticket' && ! empty($validated['event_id'])) {
            $event = Event::findOrFail($validated['event_id']);
            $computedStatus = $registrationService->getComputedStatus($event);

            if (in_array($computedStatus, ['cancelled', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'event_id' => 'Pembayaran tiket tidak tersedia karena kegiatan sudah selesai atau dibatalkan.',
                ]);
            }

            if ($event->category === 'internal') {
                $user = $request->user();
                if (! $user || $user->hasRole(['pending', 'admin'])) {
                    abort(403, 'Tiket kegiatan internal hanya tersedia untuk relawan dan pengurus terdaftar.');
                }
            }

            if ((float) $event->price > 0 && (float) $validated['amount'] < (float) $event->price) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal transfer minimal sesuai harga tiket kegiatan (Rp ' . number_format((float) $event->price, 0, ',', '.') . ').',
                ]);
            }
        }

        // Anti-IDOR verification if caller explicitly links a registration_id (BUG-002)
        if (! empty($validated['registration_id'])) {
            $registration = EventRegistration::find($validated['registration_id']);
            if (! $registration || (int) $registration->event_id !== (int) ($validated['event_id'] ?? 0)) {
                throw ValidationException::withMessages([
                    'registration_id' => 'Data pendaftaran tidak cocok dengan kegiatan yang dipilih.',
                ]);
            }

            if ($userId !== null) {
                $owns = $registration->user_id !== null && (int) $registration->user_id === (int) $userId;
            } else {
                $owns = $registration->user_id === null
                    && $registration->guest_email !== null
                    && strtolower($registration->guest_email) === $validated['donor_email'];
            }

            if (! $owns) {
                abort(403, 'Anda tidak berhak menautkan pendaftaran milik pengguna lain.');
            }
        }

        $datePrefix = 'TRX-' . now('Asia/Jakarta')->format('Ymd') . '-';
        do {
            $trxCode = $datePrefix . strtoupper(Str::random(4));
        } while (Donation::where('trx_code', $trxCode)->exists());

        // Store transfer proof privately using UUID filename (never original client name)
        $file = $request->file('proof_file');
        $disk = config('filesystems.private_disk', 'local');
        $filename = Str::uuid() . '.' . $file->extension();
        $proofPath = $file->storeAs('proofs', $filename, $disk);

        Donation::create([
            'trx_code' => $trxCode,
            'user_id' => $userId,
            'event_id' => $validated['event_id'] ?? null,
            'registration_id' => $validated['registration_id'] ?? null,
            'type' => $validated['type'],
            'donor_name' => $validated['donor_name'],
            'donor_email' => $validated['donor_email'],
            'donor_wa' => $validated['donor_wa'],
            'is_anonymous' => $request->boolean('is_anonymous'),
            'amount' => $validated['amount'],
            'message' => $validated['message'] ?? null,
            'proof_url' => $proofPath,
            'status' => 'pending',
            'created_at' => now(),
        ]);

        return redirect()->back()->with(
            'success',
            "Bukti transfer berhasil dikirim dengan kode transaksi {$trxCode}. Mohon tunggu verifikasi Admin GPL."
        );
    }
}
