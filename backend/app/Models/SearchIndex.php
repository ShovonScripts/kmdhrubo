<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SearchIndex extends Model
{
    protected $table = 'search_index';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'searchable_type',
        'searchable_id',
        'content_type',
        'title',
        'body',
        'url_path',
        'external_url',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function searchable(): MorphTo
    {
        return $this->morphTo();
    }
}
