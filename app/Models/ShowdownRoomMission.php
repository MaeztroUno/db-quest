<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShowdownRoomMission extends Model
{
    protected $fillable = [
        'showdown_room_id',
        'mission_id',
        'sort_order',
        'time_limit_seconds',
        'status',
        'started_at',
        'ends_at',
        'scored_at',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'time_limit_seconds' => 'integer',
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'scored_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(ShowdownRoom::class, 'showdown_room_id');
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ShowdownSubmission::class, 'showdown_room_mission_id');
    }

    public function isTimerExpired(): bool
    {
        return $this->ends_at !== null && now()->greaterThanOrEqualTo($this->ends_at);
    }

    public function remainingSeconds(): int
    {
        if (! $this->ends_at) {
            return $this->time_limit_seconds;
        }

        return max(0, (int) now()->diffInSeconds($this->ends_at, false));
    }
}
