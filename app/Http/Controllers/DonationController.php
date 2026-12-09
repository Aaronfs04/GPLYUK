<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDonationRequest;
use App\Models\Donation;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DonationController extends Controller
{
    public function store(StoreDonationRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (! empty($validated['event_id'])) {
            $event = Event::findOrFail($validated['event_id']);
            if ($event->status === 'cancelled' || (float) $event->price <= 0) {
                throw ValidationException::withMessages([
                    'event_id' => 'Kegiatan ini tidak menerima pembayaran tiket.',
                ]);
            }
            if ((float) $validated['amount'] < (float) $event->price) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran kurang dari harga tiket kegiatan.',
                ]);
            }
        }

        $disk = config('filesystems.private_disk', 'local');
        $file = $request->file('proof_file');
        $filename = Str::uuid().'.'.$file->extension();
        $path = Storage::disk($disk)->putFileAs('proofs', $file, $filename, 'private');

        $donation = Donation::create([
            'trx_code' => $this->generateTrxCode(),
            'user_id' => $request->user()?->id,
            'event_id' => $validated['event_id'] ?? null,
            'type' => empty($validated['event_id']) ? 'donation' : 'event_ticket',
            'donor_name' => $validated['sender_name'],
            'donor_email' => $validated['email'],
            'donor_wa' => $validated['whatsapp'],
            'is_anonymous' => $request->boolean('is_anonymous'),
            'amount' => $validated['amount'],
            'message' => $validated['message'] ?? null,
            'proof_url' => $path,
            'status' => 'pending',
        ]);

        return redirect()->back()->with(
            'success',
            "Bukti pembayaran berhasil diunggah. Kode transaksi Anda: {$donation->trx_code}"
        );
    }

    public function proofUrl(Request $request, Donation $donation): JsonResponse
    {
        abort_unless($request->user()?->hasRole('admin'), 403, 'Anda tidak memiliki hak akses.');

        $disk = config('filesystems.private_disk', 'local');
        $url = $disk === 's3'
            ? Storage::disk('s3')->temporaryUrl($donation->proof_url, now()->addMinutes(15))
            : URL::temporarySignedRoute(
                'admin.transactions.proof-stream',
                now()->addMinutes(15),
                ['donation' => $donation->id]
            );

        return response()->json(['url' => $url]);
    }

    public function proofStream(Request $request, Donation $donation): StreamedResponse
    {
        abort_unless($request->user()?->hasRole('admin'), 403, 'Anda tidak memiliki hak akses.');

        $disk = config('filesystems.private_disk', 'local');
        abort_unless(Storage::disk($disk)->exists($donation->proof_url), 404);

        return Storage::disk($disk)->response($donation->proof_url);
    }

    private function generateTrxCode(): string
    {
        $date = now()->format('Ymd');

        do {
            $code = 'TRX-'.$date.'-'.strtoupper(Str::random(4));
        } while (Donation::where('trx_code', $code)->exists());

        return $code;
    }
}
