<?php

namespace Modules\OverflowAchievement\Services;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Modules\OverflowAchievement\Entities\UserStat;

class LevelService
{
    /**
     * Dynamic scaling so progression stays sane as more trophies/triggers are enabled.
     *
     * Philosophy: more active achievements usually means more XP inflow.
     * We gently scale the curve upward so leveling still feels earned.
     */
    protected function scaleFactor(): float
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        // Default: off. Fixed curves are more predictable for admins and fairer for agents.
        $enabled = (bool)config('overflowachievement.levels_dynamic.enabled', false);
        if (!$enabled) {
            return $cached = 1.0;
        }

        try {
            if (!Schema::hasTable('overflowachievement_achievements')) {
                return $cached = 1.0;
            }

            $active = (int)DB::table('overflowachievement_achievements')->where('is_active', true)->count();
            $baseline = (int)config('overflowachievement.levels_dynamic.baseline_achievements', 60);
            $step = (float)config('overflowachievement.levels_dynamic.step', 0.005); // +0.5% per extra trophy
            $min = (float)config('overflowachievement.levels_dynamic.min', 0.90);
            $max = (float)config('overflowachievement.levels_dynamic.max', 1.60);

            $delta = $active - $baseline;
            $factor = 1.0 + ($delta * $step);
            $factor = max($min, min($max, $factor));

            return $cached = $factor;
        } catch (\Throwable $e) {
            return $cached = 1.0;
        }
    }

    /**
     * Get configured level curve.
     *
     * Supports a config array:
     *  [1 => 0, 2 => 100, 3 => 250, ...]
     */
    protected function curve(): array
    {
        // Cache the curve within the request. This method may be called many times
        // per page load (navbar render, unseen polling, toast sequencing).
        static $cache = [];

        $raw = (array)config('overflowachievement.levels', []);
        $factor = $this->scaleFactor();
        $cacheKey = md5(json_encode($raw)."|".sprintf('%.6f', $factor));
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $curve = $raw;

        // Normalize (positive integer keys, integer values)
        $norm = [];
        foreach ($curve as $k => $v) {
            $lk = (int)$k;
            if ($lk < 1 || $lk > 10001) {
                continue;
            }
            $norm[$lk] = max(0, (int)$v);
        }

        if (empty($norm)) {
            // Safe fallback that matches shipped defaults.
            $norm = [1 => 0, 2 => 100, 3 => 250, 4 => 450, 5 => 700, 6 => 1000, 7 => 1350, 8 => 1750, 9 => 2200, 10 => 2700];
        }

        $norm[1] = 0;
        ksort($norm);

        // Repair gaps in custom curves without altering valid configured thresholds.
        // Interpolate missing levels and prevent thresholds from going backwards.
        $complete = [1 => 0];
        $previousLevel = 1;
        $previousXp = 0;
        foreach ($norm as $level => $xp) {
            if ($level === 1) {
                continue;
            }
            $xp = max($previousXp, $xp);
            $distance = $level - $previousLevel;
            for ($offset = 1; $offset < $distance; $offset++) {
                $complete[$previousLevel + $offset] = $previousXp
                    + (int)floor(($xp - $previousXp) * ($offset / $distance));
            }
            $complete[$level] = $xp;
            $previousLevel = $level;
            $previousXp = $xp;
        }
        $norm = $complete;

        if (abs($factor - 1.0) < 0.0001) {
            return $cache[$cacheKey] = $norm;
        }

        // Scale each threshold. Level 1 stays 0.
        $scaled = [];
        foreach ($norm as $lvl => $minXp) {
            if ((int)$lvl === 1) {
                $scaled[$lvl] = 0;
                continue;
            }
            $scaled[$lvl] = (int)round($minXp * $factor);
        }
        return $cache[$cacheKey] = $scaled;
    }

    protected function extrapolatedLevelMinXp(int $level, array $curve): int
    {
        $level = max(1, (int)$level);
        ksort($curve);

        $levels = array_keys($curve);
        $max_level = (int)end($levels);
        if ($level <= $max_level) {
            return (int)$curve[$level];
        }

        $last_min = (int)$curve[$max_level];
        $prev_min = (int)($curve[$max_level - 1] ?? max(0, $last_min - 3750));
        $last_gap = max(100, $last_min - $prev_min);
        $gap_before_last = max(100, $prev_min - (int)($curve[$max_level - 2] ?? 0));
        $gap_growth = max(100, $last_gap - $gap_before_last);

        // Arithmetic-series sum of the old incremental gaps (same curve).
        // Use float arithmetic only to avoid integer overflow for extreme inputs.
        $steps = (float)($level - $max_level);
        $minimum = $last_min + $steps * $last_gap + $gap_growth * $steps * ($steps + 1) / 2;
        return $minimum >= PHP_INT_MAX ? PHP_INT_MAX : (int)$minimum;
    }

    public function levelMinXp(int $level): int
    {
        $level = max(1, (int)$level);
        $curve = $this->curve();

        if (isset($curve[$level])) {
            return (int)$curve[$level];
        }

        return $this->extrapolatedLevelMinXp($level, $curve);
    }

    public function nextLevelMinXp(int $current_level): int
    {
        return $this->levelMinXp(max(1, $current_level) + 1);
    }


    public function syncStatLevel(UserStat $stat, bool $persist = false): UserStat
    {
        $expected_level = $this->levelForXp((int)$stat->xp_total);
        if ((int)$stat->level !== (int)$expected_level) {
            $stat->level = (int)$expected_level;

            if ($persist && $stat->exists) {
                UserStat::query()->where('user_id', (int)$stat->user_id)->update([
                    'level' => (int)$expected_level,
                    'updated_at' => now(),
                ]);
            }
        }

        return $stat;
    }

    public function levelForXp(int $xp_total): int
    {
        $xp_total = max(0, (int)$xp_total);
        $curve = $this->curve();

        $level = 1;
        foreach ($curve as $l => $min) {
            if ($xp_total >= (int)$min) {
                $level = (int)$l;
            } else {
                break;
            }
        }

        // If XP exceeds configured max, extrapolate.
        $levels = array_keys($curve);
        $maxConfigured = (int)end($levels);
        if ($level === $maxConfigured) {
            // The extrapolated curve is monotonic. Binary search avoids repeatedly
            // walking thousands of levels for high-XP users and repair jobs.
            $low = $maxConfigured;
            $high = max($maxConfigured, 10001);
            while ($low < $high) {
                $mid = $low + intdiv($high - $low + 1, 2);
                if ($xp_total >= $this->extrapolatedLevelMinXp($mid, $curve)) {
                    $low = $mid;
                } else {
                    $high = $mid - 1;
                }
            }
            $level = $low;
        }

        return max(1, (int)$level);
    }
}
