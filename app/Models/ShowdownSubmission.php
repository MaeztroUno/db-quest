<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShowdownSubmission extends Model
{
    protected $fillable = [
        'showdown_room_id',
        'showdown_room_mission_id',
        'section_group_id',
        'submitted_by',
        'submitted_sql',
        'is_passed',
        'is_accepted',
        'execution_ms',
        'score',
        'points_awarded',
        'feedback',
    ];

    protected function casts(): array
    {
        return [
            'is_passed' => 'boolean',
            'is_accepted' => 'boolean',
            'points_awarded' => 'boolean',
            'execution_ms' => 'integer',
            'score' => 'integer',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(ShowdownRoom::class, 'showdown_room_id');
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(ShowdownRoomMission::class, 'showdown_room_mission_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(SectionGroup::class, 'section_group_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
