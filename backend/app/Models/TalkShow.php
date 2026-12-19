<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\TalkShowMode;
use App\Services\Tiptap\TextExtractor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TalkShow extends Model
{
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'headline',
        'subheadline',
        'slug',
        'description_json',
        'description_html',
        'description_text',
        'thumbnail_media_id',
        'mode',
        'youtube_url',
        'youtube_id',
        'external_url',
        'external_source_name',
        'program_name',
        'guests',
        'hosts',
        'show_date',
        'category_id',
        'status',
        'published_at',
        'is_featured',
        'sort_order',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $show): void {
            if ($show->mode === TalkShowMode::Embed) {
                if ($show->youtube_url && ($show->isDirty('youtube_url') || ! $show->youtube_id)) {
                    $show->youtube_id = self::extractYoutubeId($show->youtube_url);
                }
            } else {
                $show->youtube_id = null;
            }

            if ($show->status === ContentStatus::Published && $show->published_at === null) {
                $show->published_at = now();
            }

            if (is_array($show->description_json) && $show->isDirty('description_json')) {
                $show->description_text = app(TextExtractor::class)->extract($show->description_json);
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

    protected function casts(): array
    {
        return [
            'description_json' => 'array',
            'mode' => TalkShowMode::class,
            'guests' => 'array',
            'hosts' => 'array',
            'show_date' => 'date',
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

    public function thumbnail(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'thumbnail_media_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function seoMeta(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
