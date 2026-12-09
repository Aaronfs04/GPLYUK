<?php

namespace App\Http\Controllers\Volunteer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Volunteer\StoreVolunteerApplicationRequest;
use App\Models\Division;
use App\Models\VolunteerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class VolunteerApplicationController extends Controller
{
    /**
     * Tampilkan formulir pendaftaran relawan atau status pendaftaran aktif (State A/B/C).
     */
    public function index(Request $request): Response
    {
        $divisions = Division::select('id', 'name', 'slug')
            ->orderBy('id')
            ->get();

        $latest = VolunteerApplication::with('divisionChoice:id,name')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->first();

        $latestApplication = $latest ? [
            'id' => $latest->id,
            'status' => $latest->status,
            'division_choice_id' => $latest->division_choice_id,
            'division_name' => $latest->divisionChoice?->name,
            'cv_original_name' => $latest->cv_original_name,
            'admin_note' => $latest->admin_note,
            'created_at' => $latest->created_at?->toISOString(),
        ] : null;

        return Inertia::render('Volunteer/ApplicationForm', [
            'divisions' => $divisions,
            'latestApplication' => $latestApplication,
        ]);
    }

    /**
     * Simpan pengajuan aplikasi relawan beserta berkas CV ke storage privat.
     */
    public function store(StoreVolunteerApplicationRequest $request): RedirectResponse
    {
        if (VolunteerApplication::where('user_id', $request->user()->id)->where('status', 'pending')->exists()) {
            return redirect()->back()->with('error', 'Anda masih memiliki pendaftaran relawan yang sedang diproses.');
        }

        $file = $request->file('cv_file');
        $filename = (string) Str::uuid() . '.' . $file->extension();

        $privateDisk = config('filesystems.private_disk', 'local');
        $storedPath = $file->storeAs('cvs/applications', $filename, $privateDisk);

        VolunteerApplication::create([
            'user_id' => $request->user()->id,
            'division_choice_id' => $request->validated('division_choice_id'),
            'cv_path' => $storedPath,
            'cv_original_name' => $file->getClientOriginalName(),
            'extra_fields' => $request->validated('extra_fields', []),
            'status' => 'pending',
            'admin_note' => null,
        ]);

        return redirect()->route('volunteer.apply')->with('success', 'Formulir pendaftaran relawan dan CV Anda berhasil dikirim! Mohon menunggu proses seleksi admin.');
    }
}
