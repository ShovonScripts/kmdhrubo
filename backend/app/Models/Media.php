<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MediaKind;
use App\Enums\MediaProcessingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Media extends Model
{
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'ulid',
        'uploaded_by',
        'disk',
        'path',
        'filename',
        'original_name',
        'mime_type',
        'extension',
        'size_bytes',
        'kind',
        'width',
        'height',
        'checksum_sha256',
        'alt_text',
        'title',
        'caption',
        'credit',
        'folder',
        'blur_data_url',
        'variants',
        'exif',
        'is_monochrome_mark',
        'processing_status',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $media): void {
            if (! $media->ulid) {
                $media->ulid = (string) Str::ulid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'kind' => MediaKind::class,
            'variants' => 'array',
            'exif' => 'array',
            'is_monochrome_mark' => 'boolean',
            'processing_status' => MediaProcessingStatus::class,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    public function variantUrl(string $format, int $width): ?string
    {
        $path = $this->variants[$format][(string) $width] ?? null;

        return is_string($path) ? Storage::disk($this->disk)->url($path) : null;
    }
}
