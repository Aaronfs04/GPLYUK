<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Cms\StoreOrgMemberRequest;
use App\Http\Requests\Admin\Cms\UpdateOrgMemberRequest;
use App\Models\OrgMember;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrgMemberController extends Controller
{
    public function __construct(
        protected MediaStorage $mediaStorage
    ) {}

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

        return Inertia::render('Admin/Cms/OrgMembers', [
            'members' => $query->orderBy('period', 'desc')->orderBy('sort_order', 'asc')->paginate(15)->withQueryString(),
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

        $photoUrl = $request->hasFile('photo_file')
            ? $this->mediaStorage->storePublicFile($request->file('photo_file'), 'org_photos')
            : null;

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
            $this->mediaStorage->deletePublicUrl($orgMember->photo_url);
            $validated['photo_url'] = $this->mediaStorage->storePublicFile($request->file('photo_file'), 'org_photos');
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
        $this->mediaStorage->deletePublicUrl($orgMember->photo_url);
        $orgMember->delete();

        return redirect()->back()->with('success', 'Anggota organisasi berhasil dihapus.');
    }
}
