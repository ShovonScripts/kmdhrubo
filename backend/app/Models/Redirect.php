<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'from_path',
        'from_path_hash',
        'to_url',
        'status_code',
        'is_auto',
        'is_active',
        'hits',
        'last_hit_at',
        'note',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $redirect): void {
            $normalized = '/'.ltrim(trim($redirect->from_path), '/');
            $redirect->from_path = $normalized;
            $redirect->from_path_hash = hash('sha256', strtolower($normalized));
        });
    }

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'is_auto' => 'boolean',
            'is_active' => 'boolean',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }
}
