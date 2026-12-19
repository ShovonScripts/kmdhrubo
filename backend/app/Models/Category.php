<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CategoryScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'scope',
        'parent_id',
        'name',
        'slug',
        'description',
        'icon_key',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'scope' => CategoryScope::class,
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function scopeForScope(Builder $query, CategoryScope $scope): Builder
    {
        return $query->where('scope', $scope->value);
    }
}
