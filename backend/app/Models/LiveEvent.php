<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\LiveEventState;
use App\Services\Tiptap\TextExtractor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiveEvent extends Model
{
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'title',
        'slug',
        'summary',
        'description_json',
        'description_text',
        'starts_at',
        'ends_at',
        'timezone',
        'location',
        'platform',
        'event_state',
        'cover_media_id',
        'youtube_url',
        'youtube_id',
        'external_url',
        'cta_label',
        'status',
        'published_at',
        'is_featured',
        'sort_order',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $event): void {
            if ($event->youtube_url && ($event->isDirty('youtube_url') || ! $event->youtube_id)) {
                $event->youtube_id = self::extractYoutubeId($event->youtube_url);
            } elseif (! $event->youtube_url) {
                $event->youtube_id = null;
            }

            if ($event->status === ContentStatus::Published && $event->published_at === null) {
                $event->published_at = now();
            }

            if (is_array($event->description_json) && $event->isDirty('description_json')) {
                $event->description_text = app(TextExtractor::class)->extract($event->description_json);
            }
        });
    }

    public static function extractYoutubeId(string $url): ?string
    {
        $trimmed = trim($url);
        if (preg_match('/^[A-Za-z0-9_-]{6,20}$/', $trimmed)) {
            return $trimmed;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{6,20})~', $trimmed, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * Resolve effective live state based on explicit override or event timestamps.
     */
    public function effectiveState(): string
    {
        $explicit = $this->event_state instanceof LiveEventState
            ? $this->event_state->value
            : (string) $this->event_state;

        if ($explicit === LiveEventState::Live->value || $explicit === LiveEventState::Ended->value) {
            return $explicit;
        }

        $now = now();
        if ($this->ends_at && $now->greaterThan($this->ends_at)) {
            return LiveEventState::Ended->value;
        }
        if ($this->starts_at && $now->greaterThanOrEqualTo($this->starts_at) && (! $this->ends_at || $now->lessThanOrEqualTo($this->ends_at))) {
            return LiveEventState::Live->value;
        }

        return LiveEventState::Upcoming->value;
    }

    protected function casts(): array
    {
        return [
            'description_json' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'event_state' => LiveEventState::class,
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
