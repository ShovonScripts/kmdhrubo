<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin Media
 */
class MediaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $variants = [];
        foreach ($this->variants ?? [] as $format => $widths) {
            if (! is_array($widths)) {
                continue;
            }
            foreach ($widths as $width => $path) {
                if (is_string($path)) {
                    $variants[] = [
                        'format' => $format,
                        'width' => (int) $width,
                        'url' => Storage::disk($this->disk)->url($path),
                    ];
                }
            }
        }

        return [
            'id' => $this->ulid,
            'url' => $this->url(),
            'alt' => $this->alt_text,
            'caption' => $this->caption,
            'credit' => $this->credit,
            'width' => $this->width,
            'height' => $this->height,
            'blur_data_url' => $this->blur_data_url,
            'variants' => $variants,
        ];
    }
}
