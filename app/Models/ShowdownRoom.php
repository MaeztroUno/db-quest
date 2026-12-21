<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShowdownRoom extends Model
{
    protected $fillable = [
        'instructor_id',
        'section_id',
        'mission_id',
        'current_round_id',
        'room_code',
        'title',
        'status',
        'default_time_limit',
        'started_at',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'default_time_limit' => 'integer',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class);
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(ShowdownRoomMission::class)->orderBy('sort_order');
    }

    public function currentRound(): BelongsTo
    {
        return $this->belongsTo(ShowdownRoomMission::class, 'current_round_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ShowdownSubmission::class);
    }
}
