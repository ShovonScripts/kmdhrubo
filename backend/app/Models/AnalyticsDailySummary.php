<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsDailySummary extends Model
{
    protected $primaryKey = 'date';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'date',
        'visitors',
        'sessions',
        'pageviews',
        'new_visitors',
        'returning_visitors',
        'engaged_sessions',
        'total_duration_seconds',
        'bounce_sessions',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'visitors' => 'integer',
            'sessions' => 'integer',
            'pageviews' => 'integer',
            'new_visitors' => 'integer',
            'returning_visitors' => 'integer',
            'engaged_sessions' => 'integer',
            'total_duration_seconds' => 'integer',
            'bounce_sessions' => 'integer',
            'updated_at' => 'datetime',
        ];
    }
}
