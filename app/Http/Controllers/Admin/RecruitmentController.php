<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecruitmentDecisionRequest;
use App\Models\Division;
use App\Models\Role;
use App\Models\VolunteerApplication;
use App\Notifications\VolunteerApplicationDecisionNotification;
use App\Support\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecruitmentController extends Controller
{
    public function __construct(
        protected MediaStorage $mediaStorage
    ) {}

    /**
     * Display volunteer applications with status, division, and search filters. (GPL-71)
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
            $search = '%' . $request->search . '%';
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('email', 'like', $search)
                    ->orWhere('phone_number', 'like', $search);
            });
        }

        return Inertia::render('Admin/Recruitment/Index', [
            'applications' => $query->latest('id')->paginate(10)->withQueryString(),
            'divisions' => Division::select('id', 'name', 'slug')->orderBy('id')->get(),
            'filters' => $request->only(['status', 'division_id', 'search']),
        ]);
    }

    /**
     * Return 15-minute temporary pre-signed URL for private CV inspection (Anti-IDOR). (GPL-71)
     */
    public function cvUrl(Request $request, VolunteerApplication $application): JsonResponse
    {
        if (! $request->user()->hasRole('admin') && $request->user()->id !== $application->user_id) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat berkas ini.');
        }

        $url = $this->mediaStorage->temporaryPrivateUrl(
            $application->cv_path,
            'admin.recruitment.cv-stream',
            ['application' => $application->id]
        );

        return response()->json(['url' => $url]);
    }

    /**
     * Stream private CV file for local temporary signed route fallback. (GPL-71)
     */
    public function streamCv(Request $request, VolunteerApplication $application): StreamedResponse
    {
        if (! $request->user() || (! $request->user()->hasRole('admin') && $request->user()->id !== $application->user_id)) {
            abort(403, 'Akses ditolak.');
        }

        return $this->mediaStorage->streamPrivateFile(
            $application->cv_path,
            $application->cv_original_name,
            'Berkas CV tidak ditemukan di penyimpanan server.'
        );
    }

    /**
     * Decide approval or rejection for a pending application (immutable). (GPL-71)
     */
    public function decision(RecruitmentDecisionRequest $request, VolunteerApplication $application): RedirectResponse
    {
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

        $application->update([
            'status' => 'rejected',
            'admin_note' => $request->validated('admin_note'),
        ]);

        $applicant->notify(new VolunteerApplicationDecisionNotification($application->fresh(['divisionChoice'])));

        return redirect()->back()->with('success', "Pendaftaran pelamar {$applicant->name} telah ditolak.");
    }
}
