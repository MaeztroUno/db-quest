<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\Mission;
use App\Models\User;

class AchievementService
{
    /**
     * Check and unlock any newly earned achievements for the user.
     *
     * @return list<Achievement>
     */
    public function evaluateForUser(User $user, Mission $mission): array
    {
        $unlocked = [];
        $alreadyIds = $user->achievements()->pluck('achievements.id')->all();

        $candidates = [
            'first-query' => $user->attempts()->where('is_passed', true)->exists(),
            'boss-slayer' => $mission->difficulty === 'boss',
            'dba-initiate' => $mission->mode === 'dba',
        ];

        foreach ($candidates as $slug => $condition) {
            if (! $condition) {
                continue;
            }

            $achievement = Achievement::where('slug', $slug)->first();
            if (! $achievement || in_array($achievement->id, $alreadyIds, true)) {
                continue;
            }

            $user->achievements()->attach($achievement->id, ['unlocked_at' => now()]);
            $user->awardXp($achievement->xp_bonus);
            $unlocked[] = $achievement;
        }

        return $unlocked;
    }
}
