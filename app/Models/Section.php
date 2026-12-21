<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    protected $fillable = [
        'instructor_id',
        'name',
        'code',
        'description',
    ];

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(SectionGroup::class)->orderBy('name');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(SectionMembership::class);
    }

    public function showdownRooms(): HasMany
    {
        return $this->hasMany(ShowdownRoom::class)->latest();
    }
}
