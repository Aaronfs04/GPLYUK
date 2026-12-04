<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOrgMemberRequest;
use App\Http\Requests\Admin\UpdateOrgMemberRequest;
use App\Models\OrgMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class OrgMemberController extends Controller
{
    /**
     * Display paginated org members with period filter. (GPL-68)
     */
    public function index(Request $request): Response
    {
        $period = $request->query('period');

        $availablePeriods = OrgMember::select('period')
            ->distinct()
            ->orderBy('period', 'desc')
            ->pluck('period')
            ->toArray();

        $query = OrgMember::query();

        if ($period) {
            $query->where('period', $period);
        }

        $members = $query->orderBy('period', 'desc')
            ->orderBy('sort_order', 'asc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Cms/OrgMembers', [
            'members' => $members,
            'availablePeriods' => $availablePeriods,
            'filters' => [
                'period' => $period,
            ],
        ]);
    }

    /**
     * Store a newly created org member with photo upload. (GPL-68)
     */
    public function store(StoreOrgMemberRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $photoUrl = null;
        if ($request->hasFile('photo_file')) {
            $file = $request->file('photo_file');
            $disk = config('filesystems.default_public_disk', 'public');
            $filename = Str::uuid() . '.' . $file->extension();
            $path = $file->storeAs('org_photos', $filename, $disk);
            $photoUrl = Storage::disk($disk)->url($path);
        }

        OrgMember::create([
            'name' => $validated['name'],
            'position' => $validated['position'],
            'division' => $validated['division'],
            'period' => $validated['period'],
            'photo_url' => $photoUrl,
            'social_links' => $validated['social_links'] ?? [],
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->back()->with('success', 'Anggota organisasi berhasil ditambahkan.');
    }

    /**
     * Update an existing org member. (GPL-68)
     */
    public function update(UpdateOrgMemberRequest $request, OrgMember $orgMember): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('photo_file')) {
            $file = $request->file('photo_file');
            $disk = config('filesystems.default_public_disk', 'public');
            $filename = Str::uuid() . '.' . $file->extension();
            $path = $file->storeAs('org_photos', $filename, $disk);

            // Delete old photo
            if ($orgMember->photo_url) {
                $oldPath = str_replace(Storage::disk($disk)->url(''), '', $orgMember->photo_url);
                if ($oldPath && Storage::disk($disk)->exists($oldPath)) {
                    Storage::disk($disk)->delete($oldPath);
                }
            }

            $validated['photo_url'] = Storage::disk($disk)->url($path);
        }

        unset($validated['photo_file']);
        $orgMember->update($validated);

        return redirect()->back()->with('success', 'Anggota organisasi berhasil diperbarui.');
    }

    /**
     * Delete an org member and associated photo. (GPL-68)
     */
    public function destroy(OrgMember $orgMember): RedirectResponse
    {
        if ($orgMember->photo_url) {
            $disk = config('filesystems.default_public_disk', 'public');
            $path = str_replace(Storage::disk($disk)->url(''), '', $orgMember->photo_url);
            if ($path && Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        }

        $orgMember->delete();

        return redirect()->back()->with('success', 'Anggota organisasi berhasil dihapus.');
    }
}
