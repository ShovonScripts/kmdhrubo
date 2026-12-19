<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsEvent extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'session_id',
        'occurred_at',
        'type',
        'path',
        'content_type',
        'content_id',
        'title',
        'scroll_depth',
        'active_seconds',
        'props',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'content_id' => 'integer',
            'scroll_depth' => 'integer',
            'active_seconds' => 'integer',
            'props' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AnalyticsSession::class, 'session_id');
    }
}
