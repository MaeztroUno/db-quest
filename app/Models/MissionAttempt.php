<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MissionAttempt extends Model
{
    protected $fillable = [
        'user_id',
        'mission_id',
        'submitted_sql',
        'is_passed',
        'execution_ms',
        'rows_returned',
        'error_message',
        'xp_awarded',
    ];

    protected function casts(): array
    {
        return [
            'is_passed' => 'boolean',
            'execution_ms' => 'integer',
            'rows_returned' => 'integer',
            'xp_awarded' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class);
    }
}
