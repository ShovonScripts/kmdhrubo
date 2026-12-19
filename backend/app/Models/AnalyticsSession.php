<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnalyticsSession extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'session_key',
        'visitor_hash',
        'is_returning',
        'started_at',
        'last_seen_at',
        'duration_seconds',
        'pageviews',
        'engaged',
        'landing_path',
        'exit_path',
        'referrer_host',
        'referrer_type',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'country_code',
        'region',
        'city',
        'device_type',
        'browser',
        'browser_major',
        'os',
        'os_major',
    ];

    protected function casts(): array
    {
        return [
            'is_returning' => 'boolean',
            'started_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'duration_seconds' => 'integer',
            'pageviews' => 'integer',
            'engaged' => 'boolean',
            'browser_major' => 'integer',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(AnalyticsEvent::class, 'session_id');
    }
}
