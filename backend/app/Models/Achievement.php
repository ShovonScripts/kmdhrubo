<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AchievementType;
use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Achievement extends Model
{
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'title',
        'slug',
        'type',
        'issuer',
        'achieved_on',
        'description',
        'url',
        'category_id',
        'status',
        'published_at',
        'is_featured',
        'show_on_timeline',
        'sort_order',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $achievement): void {
            if ($achievement->status === ContentStatus::Published && $achievement->published_at === null) {
                $achievement->published_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'type' => AchievementType::class,
            'achieved_on' => 'date',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'show_on_timeline' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
