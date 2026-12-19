<?php

declare(strict_types=1);

namespace App\Actions\Media;

use App\Enums\MediaKind;
use App\Enums\MediaProcessingStatus;
use App\Jobs\GenerateMediaVariants;
use App\Models\Media;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoreMedia
{
    public function handle(
        UploadedFile $file,
        ?User $uploader = null,
        string $folder = '/',
        ?string $altText = null,
    ): Media {
        $realPath = $file->getRealPath();
        if (! is_string($realPath) || ! is_file($realPath)) {
            throw new DomainException('Uploaded file is unreadable.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($realPath);

        /** @var array<string, string> $allowedMimes */
        $allowedMimes = config('kmdhrubo.media.allowed_mimes', []);
        if (! isset($allowedMimes[$mime])) {
            throw new DomainException("Unsupported file type: {$mime}");
        }

        $kindString = $allowedMimes[$mime];
        $kind = MediaKind::from($kindString);

        $maxSize = (int) config("kmdhrubo.media.limits.{$kindString}", 25 * 1024 * 1024);
        $sizeBytes = (int) $file->getSize();
        if ($sizeBytes <= 0 || $sizeBytes > $maxSize) {
            throw new DomainException('File size exceeds allowed limit.');
        }

        $width = null;
        $height = null;

        if ($kind === MediaKind::Image) {
            $dimensions = @getimagesize($realPath);
            if ($dimensions === false) {
                throw new DomainException('Invalid or corrupted image file.');
            }
            $width = (int) $dimensions[0];
            $height = (int) $dimensions[1];
            $maxDim = (int) config('kmdhrubo.media.max_image_dimension', 12000);
            if ($width <= 0 || $height <= 0 || $width > $maxDim || $height > $maxDim) {
                throw new DomainException('Image dimensions exceed allowed limits.');
            }
        }

        $checksum = (string) hash_file('sha256', $realPath);
        $existing = Media::query()->where('checksum_sha256', $checksum)->first();
        if ($existing) {
            return $existing;
        }

        $ulid = (string) Str::ulid();
        $originalName = $file->getClientOriginalName();
        $baseSlug = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'file';
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $filename = "{$baseSlug}.{$extension}";

        $disk = (string) config('filesystems.default') === 's3' ? 's3' : 'public';
        $directory = sprintf('media/%s/%s/%s', now()->format('Y'), now()->format('m'), $ulid);
        $path = Storage::disk($disk)->putFileAs($directory, $file, $filename);

        if (! is_string($path)) {
            throw new DomainException('Failed to store uploaded media.');
        }

        $media = Media::create([
            'ulid' => $ulid,
            'uploaded_by' => $uploader?->id,
            'disk' => $disk,
            'path' => $path,
            'filename' => $filename,
            'original_name' => Str::limit($originalName, 255, ''),
            'mime_type' => $mime,
            'extension' => $extension,
            'size_bytes' => $sizeBytes,
            'kind' => $kind,
            'width' => $width,
            'height' => $height,
            'checksum_sha256' => $checksum,
            'alt_text' => $altText,
            'folder' => $folder === '' ? '/' : $folder,
            'processing_status' => $kind === MediaKind::Image
                ? MediaProcessingStatus::Pending
                : MediaProcessingStatus::Ready,
        ]);

        if ($kind === MediaKind::Image) {
            GenerateMediaVariants::dispatch($media->id);
        }

        return $media;
    }
}
