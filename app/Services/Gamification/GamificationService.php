<?php

namespace App\Services\Gamification;

use App\Models\Attendance;
use App\Models\Badge;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Notifications\BadgeAwardedNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GamificationService
{
    public const GROWTH_RANGES = ['1_month', '6_months', '1_year', 'all_time'];

    public const LEADERBOARD_RANGES = ['month', 'semester', 'all_time'];

    /**
     * Award a badge to a user atomically (idempotent per user_id + badge_id).
     * Sends database (sync) + mail (queued) notification only when newly awarded.
     */
    public function awardBadge(User $user, Badge $badge, ?int $awardedById = null, ?string $note = null): bool
    {
        $awarded = DB::transaction(function () use ($user, $badge, $awardedById, $note) {
            User::where('id', $user->id)->lockForUpdate()->first();

            $exists = DB::table('user_badges')
                ->where('user_id', $user->id)
                ->where('badge_id', $badge->id)
                ->exists();

            if ($exists) {
                return false;
            }

            DB::table('user_badges')->insert([
                'user_id' => $user->id,
                'badge_id' => $badge->id,
                'awarded_by_id' => $awardedById,
                'note' => $note,
                'awarded_at' => now(),
            ]);

            return true;
        });

        if ($awarded) {
            $user->notify(new BadgeAwardedNotification($badge, $note));
        }

        return $awarded;
    }

    /**
     * Evaluate active auto-badges against a volunteer's non-revoked attendance count.
     * Earned badges are never revoked when an attendance record is later unchecked.
     *
     * @return array<int, Badge>
     */
    public function evaluateAutoBadges(User $user): array
    {
        $activeCount = $this->countActiveAttendances($user->id);

        if ($activeCount <= 0) {
            return [];
        }

        $eligibleBadges = Badge::query()
            ->where('is_active', true)
            ->where('min_attendance', '>', 0)
            ->where('min_attendance', '<=', $activeCount)
            ->orderBy('min_attendance')
            ->orderBy('id')
            ->get();

        $newlyAwarded = [];

        foreach ($eligibleBadges as $badge) {
            $note = "Diraih otomatis setelah menyelesaikan {$activeCount} kehadiran kegiatan.";
            if ($this->awardBadge($user, $badge, null, $note)) {
                $newlyAwarded[] = $badge;
            }
        }

        return $newlyAwarded;
    }

    /**
     * Return unlocked and locked badges plus point summary for the Volunteer Dashboard.
     */
    public function getVolunteerBadgesData(User $user): array
    {
        $activeAttendanceCount = $this->countActiveAttendances($user->id);
        $earnedByBadgeId = $user->badges()->get()->keyBy('id');
        $activeBadges = Badge::query()
            ->where('is_active', true)
            ->orderBy('min_attendance')
            ->orderBy('id')
            ->get();

        $items = [];
        $seenIds = [];

        foreach ($activeBadges as $badge) {
            $earned = $earnedByBadgeId->get($badge->id);
            $seenIds[$badge->id] = true;
            $items[] = $this->formatBadgeItem($badge, $earned);
        }

        // Keep previously earned badges visible even if Admin later deactivates them.
        foreach ($earnedByBadgeId as $badgeId => $earnedBadge) {
            if (! isset($seenIds[$badgeId])) {
                $items[] = $this->formatBadgeItem($earnedBadge, $earnedBadge);
            }
        }

        $totalPoints = (int) $earnedByBadgeId->sum('reward_points');

        return [
            'badges' => $items,
            'stats' => [
                'total_points' => $totalPoints,
                'unlocked_count' => $earnedByBadgeId->count(),
                'total_badges' => count($items),
                'active_attendance_count' => $activeAttendanceCount,
            ],
        ];
    }

    /**
     * Build Admin gamification analytics dashboard (SQLite & MySQL compatible).
     */
    public function getAnalyticsDashboard(string $growthRange = '6_months', string $leaderboardRange = 'all_time'): array
    {
        $growthRange = in_array($growthRange, self::GROWTH_RANGES, true) ? $growthRange : '6_months';
        $leaderboardRange = in_array($leaderboardRange, self::LEADERBOARD_RANGES, true) ? $leaderboardRange : 'all_time';

        $growthChart = $this->buildGrowthChart($growthRange);
        $attendanceChart = $this->buildAttendanceChart();
        $leaderboard = $this->buildLeaderboard($leaderboardRange);

        $averageRate = count($attendanceChart) > 0
            ? (int) round(collect($attendanceChart)->avg('rate'))
            : 0;

        return [
            'summary' => [
                'total_volunteers' => User::query()
                    ->whereHas('role', fn ($q) => $q->where('slug', 'volunteer'))
                    ->where('is_active', true)
                    ->count(),
                'total_badges' => Badge::count(),
                'total_badges_awarded' => DB::table('user_badges')->count(),
                'average_attendance_rate' => $averageRate,
            ],
            'growthChart' => $growthChart,
            'attendanceChart' => $attendanceChart,
            'leaderboard' => $leaderboard,
            'filters' => [
                'growth_range' => $growthRange,
                'leaderboard_range' => $leaderboardRange,
            ],
        ];
    }

    private function countActiveAttendances(int $userId): int
    {
        return Attendance::query()
            ->whereNull('revoked_at')
            ->whereHas('registration', fn ($q) => $q
                ->where('user_id', $userId)
                ->where('status', '!=', 'cancelled'))
            ->count();
    }

    private function formatBadgeItem(Badge $badge, ?Badge $earned): array
    {
        $awardedAt = $earned?->pivot?->awarded_at;

        return [
            'id' => $badge->id,
            'name' => $badge->name,
            'description' => $badge->description,
            'image_url' => $badge->image_url,
            'min_attendance' => (int) $badge->min_attendance,
            'reward_points' => (int) $badge->reward_points,
            'is_active' => (bool) $badge->is_active,
            'is_unlocked' => $earned !== null,
            'awarded_at' => $awardedAt ? Carbon::parse($awardedAt)->toISOString() : null,
            'note' => $earned?->pivot?->note,
        ];
    }

    // ponytail: group timestamps in PHP (Asia/Jakarta) for portable MySQL + SQLite tests; swap to SQL DATE_FORMAT if volunteer count exceeds 50k
    private function buildGrowthChart(string $range): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = now()->timezone($tz);

        $volunteers = User::query()
            ->whereHas('role', fn ($q) => $q->where('slug', 'volunteer'))
            ->orderBy('created_at')
            ->get(['id', 'created_at']);

        if ($range === '1_month') {
            $start = $now->copy()->subDays(29)->startOfDay();
            $buckets = [];
            for ($i = 0; $i < 30; $i++) {
                $day = $start->copy()->addDays($i);
                $buckets[$day->format('Y-m-d')] = [
                    'key' => $day->format('Y-m-d'),
                    'label' => $day->format('d M'),
                    'new_count' => 0,
                    'total_count' => 0,
                ];
            }

            $cumulative = 0;
            foreach ($volunteers as $vol) {
                $createdAt = $vol->created_at?->timezone($tz);
                if (! $createdAt) {
                    continue;
                }
                if ($createdAt->lt($start)) {
                    $cumulative++;
                } else {
                    $key = $createdAt->format('Y-m-d');
                    if (isset($buckets[$key])) {
                        $buckets[$key]['new_count']++;
                    }
                }
            }

            foreach ($buckets as &$bucket) {
                $cumulative += $bucket['new_count'];
                $bucket['total_count'] = $cumulative;
            }
            unset($bucket);

            return array_values($buckets);
        }

        $earliest = $volunteers->first()?->created_at?->timezone($tz)?->startOfMonth();
        $start = match ($range) {
            '6_months' => $now->copy()->subMonths(5)->startOfMonth(),
            '1_year' => $now->copy()->subMonths(11)->startOfMonth(),
            default => ($earliest && $earliest->lt($now->copy()->startOfMonth()))
                ? $earliest
                : $now->copy()->startOfMonth(),
        };

        $end = $now->copy()->startOfMonth();
        $buckets = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $key = $cursor->format('Y-m');
            $buckets[$key] = [
                'key' => $key,
                'label' => $cursor->format('M Y'),
                'new_count' => 0,
                'total_count' => 0,
            ];
            $cursor->addMonth();
        }

        $cumulative = 0;
        foreach ($volunteers as $vol) {
            $createdAt = $vol->created_at?->timezone($tz);
            if (! $createdAt) {
                continue;
            }
            if ($createdAt->lt($start)) {
                $cumulative++;
            } else {
                $key = $createdAt->format('Y-m');
                if (isset($buckets[$key])) {
                    $buckets[$key]['new_count']++;
                }
            }
        }

        foreach ($buckets as &$bucket) {
            $cumulative += $bucket['new_count'];
            $bucket['total_count'] = $cumulative;
        }
        unset($bucket);

        return array_values($buckets);
    }

    private function buildAttendanceChart(): array
    {
        $events = Event::query()
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('start_at')
            ->limit(10)
            ->get(['id', 'title', 'start_at'])
            ->reverse()
            ->values();

        if ($events->isEmpty()) {
            return [];
        }

        $eventIds = $events->pluck('id');

        $registrations = EventRegistration::query()
            ->whereIn('event_id', $eventIds)
            ->where('status', '!=', 'cancelled')
            ->where('approval_status', 'accepted')
            ->with('attendance:id,registration_id,revoked_at')
            ->get(['id', 'event_id']);

        $byEvent = $registrations->groupBy('event_id');

        return $events->map(function (Event $event) use ($byEvent) {
            $eventRegs = $byEvent->get($event->id, collect());
            $registered = $eventRegs->count();
            $attended = $eventRegs->filter(
                fn (EventRegistration $reg) => $reg->attendance !== null && $reg->attendance->revoked_at === null
            )->count();

            return [
                'event_id' => $event->id,
                'title' => $event->title,
                'start_at' => $event->start_at?->toISOString(),
                'registered' => $registered,
                'attended' => $attended,
                'rate' => $registered > 0 ? (int) round(($attended / $registered) * 100) : 0,
            ];
        })->all();
    }

    private function buildLeaderboard(string $range): array
    {
        $cutoff = match ($range) {
            'month' => now()->startOfMonth(),
            'semester' => now()->subMonths(6)->startOfMonth(),
            default => null,
        };

        $volunteers = User::query()
            ->whereHas('role', fn ($q) => $q->where('slug', 'volunteer'))
            ->where('is_active', true)
            ->with('division:id,name')
            ->get(['id', 'name', 'division_id']);

        if ($volunteers->isEmpty()) {
            return [];
        }

        $userIds = $volunteers->pluck('id');

        $attendanceCounts = DB::table('attendances')
            ->join('event_registrations', 'attendances.registration_id', '=', 'event_registrations.id')
            ->whereNull('attendances.revoked_at')
            ->where('event_registrations.status', '!=', 'cancelled')
            ->whereIn('event_registrations.user_id', $userIds)
            ->when($cutoff, fn ($q) => $q->where('attendances.check_in_time', '>=', $cutoff))
            ->selectRaw('event_registrations.user_id, COUNT(*) as total')
            ->groupBy('event_registrations.user_id')
            ->pluck('total', 'user_id');

        $badgeStats = DB::table('user_badges')
            ->join('badges', 'user_badges.badge_id', '=', 'badges.id')
            ->whereIn('user_badges.user_id', $userIds)
            ->when($cutoff, fn ($q) => $q->where('user_badges.awarded_at', '>=', $cutoff))
            ->selectRaw('user_badges.user_id, COUNT(*) as badge_count, SUM(badges.reward_points) as total_points')
            ->groupBy('user_badges.user_id')
            ->get()
            ->keyBy('user_id');

        $ranked = $volunteers->map(function (User $vol) use ($attendanceCounts, $badgeStats) {
            $bStat = $badgeStats->get($vol->id);

            return [
                'user_id' => $vol->id,
                'name' => $vol->name,
                'division_name' => $vol->division?->name ?? 'Tanpa Divisi',
                'attendance_count' => (int) ($attendanceCounts->get($vol->id) ?? 0),
                'badge_count' => (int) ($bStat->badge_count ?? 0),
                'total_points' => (int) ($bStat->total_points ?? 0),
            ];
        })
            ->sort(function (array $a, array $b) {
                return ($b['total_points'] <=> $a['total_points'])
                    ?: ($b['attendance_count'] <=> $a['attendance_count'])
                    ?: strcmp($a['name'], $b['name']);
            })
            ->take(10)
            ->values();

        return $ranked->map(function (array $row, int $index) {
            return ['rank' => $index + 1] + $row;
        })->all();
    }
}
