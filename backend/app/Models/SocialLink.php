<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialLink extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'profile_id',
        'platform',
        'label',
        'url',
        'is_academic',
        'is_visible',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_academic' => 'boolean',
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
