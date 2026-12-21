<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SectionGroup extends Model
{
    protected $fillable = [
        'section_id',
        'name',
        'max_members',
    ];

    protected function casts(): array
    {
        return [
            'max_members' => 'integer',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(SectionMembership::class, 'section_group_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ShowdownSubmission::class, 'section_group_id');
    }
}
