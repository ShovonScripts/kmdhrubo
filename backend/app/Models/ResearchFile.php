<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ResearchFileKind;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResearchFile extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'research_project_id',
        'media_id',
        'label',
        'file_kind',
        'is_public',
        'download_count',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'file_kind' => ResearchFileKind::class,
            'is_public' => 'boolean',
            'download_count' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(ResearchProject::class, 'research_project_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
