<?php

namespace App\Http\Controllers;

use App\Models\OrgMember;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicOrgStructureController extends Controller
{
    /**
     * Display public organization structure grouped by DPI and Divisions for selected period. (GPL-68)
     */
    public function index(Request $request): Response
    {
        $availablePeriods = OrgMember::select('period')
            ->distinct()
            ->orderBy('period', 'desc')
            ->pluck('period')
            ->toArray();

        // Default to latest available period or current year
        $currentPeriod = $request->query('period');
        if (! $currentPeriod || ! in_array($currentPeriod, $availablePeriods, true)) {
            $currentPeriod = ! empty($availablePeriods) ? $availablePeriods[0] : '2026/2027';
        }

        $allMembers = OrgMember::where('period', $currentPeriod)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $dpi = [];
        $divisions = [];

        foreach ($allMembers as $member) {
            $div = trim($member->division);
            $pos = strtolower($member->position);

            if (strcasecmp($div, 'DPI') === 0 || str_contains($pos, 'ketua') || str_contains($pos, 'sekretaris') || str_contains($pos, 'bendahara')) {
                $dpi[] = $member;
            } else {
                $divisions[$div][] = $member;
            }
        }

        return Inertia::render('Public/OrgStructure', [
            'availablePeriods' => $availablePeriods,
            'currentPeriod' => $currentPeriod,
            'members' => [
                'dpi' => $dpi,
                'divisions' => $divisions,
            ],
        ]);
    }
}
