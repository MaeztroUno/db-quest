<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mission extends Model
{
    protected $fillable = [
        'world_id',
        'slug',
        'code',
        'title',
        'difficulty',
        'mode',
        'scenario',
        'objective',
        'hint',
        'starter_sql',
        'seed_sql',
        'evaluation_type',
        'expected_sql',
        'assertion_sql',
        'expected_assertion_value',
        'xp_reward',
        'boss_max_hp',
        'sort_order',
        'is_published',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'xp_reward' => 'integer',
            'boss_max_hp' => 'integer',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function world(): BelongsTo
    {
        return $this->belongsTo(World::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(MissionAttempt::class);
    }

    public function previousMissionInWorld(): ?self
    {
        return self::where('world_id', $this->world_id)
            ->where('is_published', true)
            ->where(function ($q) {
                $q->where('sort_order', '<', $this->sort_order)
                    ->orWhere(function ($q2) {
                        $q2->where('sort_order', $this->sort_order)
                            ->where('id', '<', $this->id);
                    });
            })
            ->orderByDesc('sort_order')
            ->orderByDesc('id')
            ->first();
    }

    public function isUnlockedFor(User $user): bool
    {
        if ($user->isInstructor()) {
            return true;
        }

        $prev = $this->previousMissionInWorld();
        if (! $prev) {
            return true;
        }

        return $user->attempts()
            ->where('mission_id', $prev->id)
            ->where('is_passed', true)
            ->exists();
    }
}
