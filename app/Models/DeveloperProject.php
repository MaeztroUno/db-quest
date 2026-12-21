<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeveloperProject extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'description',
        'tech_stack',
        'file_name',
        'file_path',
        'external_zip_url',
        'file_size',
        'download_count',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'download_count' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function formattedSize(): string
    {
        if ($this->file_size <= 0) {
            return 'External Archive';
        }

        if ($this->file_size >= 1048576) {
            return round($this->file_size / 1048576, 2) . ' MB';
        }

        return round($this->file_size / 1024, 1) . ' KB';
    }
}
