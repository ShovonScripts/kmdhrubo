<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\PublicationLinkStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Publication extends Model
{
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'headline',
        'slug',
        'media_organization_id',
        'thumbnail_media_id',
        'published_on',
        'description',
        'original_url',
        'original_url_hash',
        'category_id',
        'link_status',
        'link_checked_at',
        'status',
        'published_at',
        'is_featured',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $pub): void {
            if ($pub->original_url) {
                $pub->original_url_hash = hash('sha256', trim($pub->original_url));
            }

            if ($pub->status === ContentStatus::Published && $pub->published_at === null) {
                $pub->published_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'published_on' => 'date',
            'link_status' => PublicationLinkStatus::class,
            'link_checked_at' => 'datetime',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function mediaOrganization(): BelongsTo
    {
        return $this->belongsTo(MediaOrganization::class);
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

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
