<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AwardBadgeRequest;
use App\Http\Requests\Admin\StoreBadgeRequest;
use App\Http\Requests\Admin\UpdateBadgeRequest;
use App\Models\Badge;
use App\Models\User;
use App\Services\Gamification\GamificationService;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GamificationController extends Controller
{
    public function __construct(
        private GamificationService $gamificationService,
        private MediaStorage $mediaStorage
    ) {}

    public function index(Request $request): Response
    {
        $growthRange = (string) $request->query('growth_range', '6_months');
        $leaderboardRange = (string) $request->query('leaderboard_range', 'all_time');

        $analytics = $this->gamificationService->getAnalyticsDashboard($growthRange, $leaderboardRange);

        $badges = Badge::query()
            ->withCount('users')
            ->orderByDesc('is_active')
            ->orderBy('min_attendance')
            ->orderBy('id')
            ->get()
            ->map(fn (Badge $badge) => [
                'id' => $badge->id,
                'name' => $badge->name,
                'description' => $badge->description,
                'image_url' => $badge->image_url,
                'min_attendance' => (int) $badge->min_attendance,
                'reward_points' => (int) $badge->reward_points,
                'is_active' => (bool) $badge->is_active,
                'awarded_count' => (int) $badge->users_count,
                'created_at' => $badge->created_at?->toISOString(),
            ]);

        $volunteers = User::query()
            ->whereHas('role', fn ($q) => $q->where('slug', 'volunteer'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return Inertia::render('Admin/Gamification/Index', array_merge($analytics, [
            'badges' => $badges,
            'volunteers' => $volunteers,
        ]));
    }

    public function store(StoreBadgeRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $imageUrl = $this->mediaStorage->storePublicImageAsWebp($request->file('image_file'), 'badges');

        Badge::create([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'image_url' => $imageUrl,
            'min_attendance' => (int) $validated['min_attendance'],
            'reward_points' => (int) $validated['reward_points'],
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            'created_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Badge baru berhasil ditambahkan.');
    }

    public function update(UpdateBadgeRequest $request, Badge $badge): RedirectResponse
    {
        $validated = $request->validated();
        $imageUrl = $badge->image_url;

        if ($request->hasFile('image_file')) {
            $this->mediaStorage->deletePublicUrl($badge->image_url);
            $imageUrl = $this->mediaStorage->storePublicImageAsWebp($request->file('image_file'), 'badges');
        }

        $badge->update([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'image_url' => $imageUrl,
            'min_attendance' => (int) $validated['min_attendance'],
            'reward_points' => (int) $validated['reward_points'],
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $badge->is_active,
        ]);

        return redirect()->back()->with('success', 'Badge berhasil diperbarui.');
    }

    public function destroy(Badge $badge): RedirectResponse
    {
        $this->mediaStorage->deletePublicUrl($badge->image_url);
        $badge->delete();

        return redirect()->back()->with('success', 'Badge berhasil dihapus.');
    }

    public function awardManual(AwardBadgeRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $volunteer = User::with('role')->findOrFail($validated['user_id']);

        if (! $volunteer->hasRole('volunteer') || ! $volunteer->is_active) {
            return redirect()->back()->with('error', 'Badge hanya dapat diberikan kepada relawan aktif.');
        }

        $badge = Badge::findOrFail($validated['badge_id']);
        $note = isset($validated['note']) && trim($validated['note']) !== ''
            ? trim($validated['note'])
            : 'Diberikan langsung oleh Admin.';

        $awarded = $this->gamificationService->awardBadge(
            $volunteer,
            $badge,
            $request->user()->id,
            $note
        );

        if (! $awarded) {
            return redirect()->back()->with('error', "Relawan {$volunteer->name} sudah memiliki badge \"{$badge->name}\".");
        }

        return redirect()->back()->with('success', "Badge \"{$badge->name}\" berhasil diberikan kepada {$volunteer->name}.");
    }
}
