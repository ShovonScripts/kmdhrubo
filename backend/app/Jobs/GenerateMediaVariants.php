<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\MediaKind;
use App\Enums\MediaProcessingStatus;
use App\Models\Media;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\ImageManager;
use Throwable;

class GenerateMediaVariants implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public int $timeout = 120;

    public function __construct(public readonly int $mediaId)
    {
        $this->onQueue('media');
    }

    public function handle(): void
    {
        $media = Media::query()->find($this->mediaId);
        if (! $media || $media->kind !== MediaKind::Image) {
            return;
        }

        $disk = Storage::disk($media->disk);
        if (! $disk->exists($media->path)) {
            $media->update(['processing_status' => MediaProcessingStatus::Failed]);

            return;
        }

        $manager = extension_loaded('imagick')
            ? new ImageManager(new ImagickDriver)
            : new ImageManager(new GdDriver);

        $rawBytes = $disk->get($media->path);
        if (! is_string($rawBytes)) {
            $media->update(['processing_status' => MediaProcessingStatus::Failed]);

            return;
        }

        $image = $manager->read($rawBytes);
        $origWidth = $image->width();
        $origHeight = $image->height();

        $dir = pathinfo($media->path, PATHINFO_DIRNAME);
        $baseName = pathinfo($media->filename, PATHINFO_FILENAME);

        /** @var list<int> $targetWidths */
        $targetWidths = config('kmdhrubo.media.variant_widths', [320, 640, 960, 1280, 1920]);
        $webpQuality = (int) config('kmdhrubo.media.quality.webp', 78);
        $jpgQuality = (int) config('kmdhrubo.media.quality.jpg', 82);

        $variants = [
            'webp' => [],
            'jpg' => [],
        ];

        foreach ($targetWidths as $width) {
            if ($width > $origWidth) {
                continue;
            }

            $resized = (clone $image)->scaleDown(width: $width);

            $webpPath = "{$dir}/{$baseName}-{$width}.webp";
            $disk->put($webpPath, (string) $resized->toWebp($webpQuality));
            $variants['webp'][(string) $width] = $webpPath;

            $jpgPath = "{$dir}/{$baseName}-{$width}.jpg";
            $disk->put($jpgPath, (string) $resized->toJpeg($jpgQuality));
            $variants['jpg'][(string) $width] = $jpgPath;
        }

        // Generate 16px wide blur placeholder
        $blurBytes = (string) (clone $image)->scaleDown(width: 16)->toJpeg(50);
        $blurDataUrl = 'data:image/jpeg;base64,'.base64_encode($blurBytes);

        $media->update([
            'width' => $origWidth,
            'height' => $origHeight,
            'variants' => $variants,
            'blur_data_url' => $blurDataUrl,
            'processing_status' => MediaProcessingStatus::Ready,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        Media::query()->whereKey($this->mediaId)->update([
            'processing_status' => MediaProcessingStatus::Failed,
        ]);
    }
}
