<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LifeEvent extends Model
{
    use HasFactory, SoftDeletes;

    /** @var array<string, string> */
    public const EVENT_TYPES = [
        'milestone' => 'Milestone',
        'career' => 'Career',
        'education' => 'Education',
        'travel' => 'Travel & Fieldwork',
        'media' => 'Media & Broadcast',
        'publication' => 'Publication / Book',
        'research' => 'Research',
        'award' => 'Award & Honor',
        'personal' => 'Personal',
    ];

    /** @var list<string> */
    protected $fillable = [
        'title',
        'slug',
        'event_type',
        'event_date',
        'end_date',
        'location',
        'summary',
        'description',
        'cover_media_id',
        'gallery_media_ids',
        'youtube_url',
        'youtube_id',
        'external_url',
        'status',
        'published_at',
        'is_featured',
        'show_on_timeline',
        'sort_order',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $event): void {
            if ($event->status === ContentStatus::Published && $event->published_at === null) {
                $event->published_at = now();
            }

            $event->youtube_id = self::extractYoutubeId($event->youtube_url);
        });
    }

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'end_date' => 'date',
            'gallery_media_ids' => 'array',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'show_on_timeline' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public static function extractYoutubeId(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $trimmed) === 1) {
            return $trimmed;
        }

        $patterns = [
            '/youtube\.com\/watch\?.*v=([a-zA-Z0-9_-]{11})/',
            '/youtu\.be\/([a-zA-Z0-9_-]{11})/',
            '/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/',
            '/youtube\.com\/shorts\/([a-zA-Z0-9_-]{11})/',
            '/youtube-nocookie\.com\/embed\/([a-zA-Z0-9_-]{11})/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $trimmed, $matches) === 1) {
                return $matches[1];
            }
        }

        return null;
    }
}
