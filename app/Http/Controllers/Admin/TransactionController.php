<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyTransactionRequest;
use App\Models\AppSetting;
use App\Models\Donation;
use App\Services\Donations\TransactionService;
use App\Services\Exports\TransactionExportService;
use App\Support\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function __construct(
        protected TransactionService $transactionService,
        protected MediaStorage $mediaStorage
    ) {}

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

        return Inertia::render('Admin/Transactions/Index', [
            'transactions' => $query->paginate(12)->withQueryString(),
            'summary' => [
                'total_verified' => (float) Donation::where('status', 'verified')->sum('amount'),
                'total_pending' => (float) Donation::where('status', 'pending')->sum('amount'),
                'count_pending' => Donation::where('status', 'pending')->count(),
            ],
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

        $url = $this->mediaStorage->temporaryPrivateUrl(
            $donation->proof_url,
            'admin.transactions.proof-stream',
            ['donation' => $donation->id]
        );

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

        return $this->mediaStorage->streamPrivateFile(
            $donation->proof_url,
            null,
            'Bukti transfer tidak ditemukan.'
        );
    }

    /**
     * Verify or reject a pending transaction atomically via TransactionService. (GPL-130)
     */
    public function verify(VerifyTransactionRequest $request, Donation $donation): RedirectResponse
    {
        $newStatus = $request->validated('status');
        $updated = $this->transactionService->verify(
            $donation,
            $newStatus,
            $request->validated('admin_note'),
            (int) auth()->id()
        );

        $label = $newStatus === 'verified' ? 'diverifikasi' : 'ditolak';

        return redirect()->back()->with('success', "Transaksi {$updated->trx_code} berhasil {$label}.");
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

        $this->transactionService->updatePaymentSettings($validated, $request->file('qris_file'));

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
