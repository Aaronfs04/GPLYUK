<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecruitmentDecisionRequest;
use App\Models\Division;
use App\Models\Role;
use App\Models\VolunteerApplication;
use App\Notifications\VolunteerApplicationDecisionNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecruitmentController extends Controller
{
    /**
     * Tampilkan daftar pelamar relawan dengan filter status & divisi.
     */
    public function index(Request $request): Response
    {
        $query = VolunteerApplication::with([
            'user:id,name,email,phone_number',
            'divisionChoice:id,name,slug',
        ]);

        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('division_id')) {
            $query->where('division_choice_id', $request->division_id);
        }

        if ($request->filled('search')) {
            $search = '%'.$request->search.'%';
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('email', 'like', $search)
                    ->orWhere('phone_number', 'like', $search);
            });
        }

        $applications = $query->latest('id')->paginate(10)->withQueryString();

        $divisions = Division::select('id', 'name', 'slug')->orderBy('id')->get();

        return Inertia::render('Admin/Recruitment/Index', [
            'applications' => $applications,
            'divisions' => $divisions,
            'filters' => $request->only(['status', 'division_id', 'search']),
        ]);
    }

    /**
     * Dapatkan Pre-Signed Temporary URL (15 Menit) untuk melihat berkas CV pelamar (Anti-IDOR).
     */
    public function cvUrl(Request $request, VolunteerApplication $application): JsonResponse
    {
        // Anti-IDOR check: Hanya admin atau pemilik aplikasi yang dapat mengakses
        if (! $request->user()->hasRole('admin') && $request->user()->id !== $application->user_id) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat berkas ini.');
        }

        $disk = config('filesystems.private_disk', 'local');

        $url = $disk === 's3'
            ? Storage::disk('s3')->temporaryUrl($application->cv_path, now()->addMinutes(15))
            : URL::temporarySignedRoute('admin.recruitment.cv-stream', now()->addMinutes(15), ['application' => $application->id]);

        return response()->json([
            'url' => $url,
        ]);
    }

    /**
     * Stream file CV secara privat untuk local fallback temporary signed route.
     */
    public function streamCv(Request $request, VolunteerApplication $application): StreamedResponse
    {
        if (! $request->user() || (! $request->user()->hasRole('admin') && $request->user()->id !== $application->user_id)) {
            abort(403, 'Akses ditolak.');
        }

        $disk = config('filesystems.private_disk', 'local');

        if (! Storage::disk($disk)->exists($application->cv_path)) {
            abort(404, 'Berkas CV tidak ditemukan di penyimpanan server.');
        }

        return Storage::disk($disk)->response($application->cv_path, $application->cv_original_name);
    }

    /**
     * Putuskan penerimaan atau penolakan calon relawan (Final / Immutable).
     */
    public function decision(RecruitmentDecisionRequest $request, VolunteerApplication $application): RedirectResponse
    {
        // Hanya aplikasi berstatus pending yang dapat diputuskan
        if ($application->status !== 'pending') {
            abort(422, 'Keputusan seleksi hanya dapat diproses pada aplikasi berstatus pending.');
        }

        $applicant = $application->user;

        if ($request->validated('decision') === 'approve') {
            DB::transaction(function () use ($application, $applicant, $request) {
                $application->update([
                    'status' => 'approved',
                    'admin_note' => $request->validated('admin_note'),
                ]);

                $volunteerRole = Role::where('slug', 'volunteer')->firstOrFail();

                $applicant->update([
                    'role_id' => $volunteerRole->id,
                    'division_id' => $application->division_choice_id,
                ]);
            });

            $applicant->notify(new VolunteerApplicationDecisionNotification($application->fresh(['divisionChoice'])));

            return redirect()->back()->with('success', "Pelamar {$applicant->name} berhasil diterima dan dipromosikan sebagai Relawan Resmi!");
        }

        // Keputusan Reject
        $application->update([
            'status' => 'rejected',
            'admin_note' => $request->validated('admin_note'),
        ]);

        $applicant->notify(new VolunteerApplicationDecisionNotification($application->fresh(['divisionChoice'])));

        return redirect()->back()->with('success', "Pendaftaran pelamar {$applicant->name} telah ditolak.");
    }
}
