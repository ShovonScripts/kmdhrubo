<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\ResearchStatus;
use App\Enums\ResearchType;
use App\Services\Tiptap\TextExtractor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ResearchProject extends Model
{
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'title',
        'slug',
        'type',
        'research_status',
        'abstract_json',
        'abstract_html',
        'abstract_text',
        'authors',
        'venue',
        'publication_date',
        'doi',
        'citation_text',
        'citation_bibtex',
        'external_url',
        'keywords',
        'category_id',
        'thumbnail_media_id',
        'status',
        'published_at',
        'is_featured',
        'sort_order',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $project): void {
            if ($project->status === ContentStatus::Published && $project->published_at === null) {
                $project->published_at = now();
            }

            if (is_array($project->abstract_json) && $project->isDirty('abstract_json')) {
                $project->abstract_text = app(TextExtractor::class)->extract($project->abstract_json);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'type' => ResearchType::class,
            'research_status' => ResearchStatus::class,
            'abstract_json' => 'array',
            'authors' => 'array',
            'publication_date' => 'date',
            'keywords' => 'array',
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

    public function files(): HasMany
    {
        return $this->hasMany(ResearchFile::class)->orderBy('sort_order');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function thumbnail(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'thumbnail_media_id');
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
