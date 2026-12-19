<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Post extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'author_id',
        'title',
        'subtitle',
        'slug',
        'excerpt',
        'featured_media_id',
        'featured_image_alt',
        'featured_image_caption',
        'featured_image_credit',
        'content_json',
        'content_html',
        'content_text',
        'word_count',
        'reading_time_minutes',
        'reading_time_is_manual',
        'status',
        'published_at',
        'is_featured',
        'show_toc',
        'allow_comments',
        'related_override',
    ];

    protected static function booted(): void
    {
        static::softDeleted(function (self $post): void {
            $suffix = "--deleted-{$post->id}";
            if (! str_ends_with($post->slug, $suffix)) {
                $post->forceFill(['slug' => substr($post->slug, 0, 191 - strlen($suffix)).$suffix])->saveQuietly();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'content_json' => 'array',
            'word_count' => 'integer',
            'reading_time_minutes' => 'integer',
            'reading_time_is_manual' => 'boolean',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'show_toc' => 'boolean',
            'allow_comments' => 'boolean',
            'related_override' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_media_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'post_categories')
            ->withPivot('is_primary');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'post_tag');
    }

    public function seoMeta(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    public function revisions(): MorphMany
    {
        return $this->morphMany(ContentRevision::class, 'revisionable')->latest('created_at');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('posts')
            ->logOnly(['title', 'slug', 'status', 'published_at', 'is_featured'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
