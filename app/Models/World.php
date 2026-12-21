<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class World extends Model
{
    protected $fillable = [
        'slug',
        'number',
        'title',
        'subtitle',
        'description',
        'theme_color',
        'icon',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function missions(): HasMany
    {
        return $this->hasMany(Mission::class)->orderBy('sort_order')->orderBy('id');
    }
}
