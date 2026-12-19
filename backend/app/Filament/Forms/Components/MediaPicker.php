<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Http\Controllers\AdminApi\MediaController;
use App\Models\Media;
use Filament\Forms\Components\Field;

class MediaPicker extends Field
{
    protected string $view = 'filament.forms.components.media-picker';

    protected string $kind = 'image';

    protected string $folder = '/';

    protected ?string $accept = null;

    protected ?string $altTarget = null;

    protected ?string $captionTarget = null;

    protected ?string $creditTarget = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dehydrateStateUsing(function (mixed $state): ?int {
            if ($state === null || $state === '') {
                return null;
            }

            return is_numeric($state) ? (int) $state : null;
        });
    }

    public function kind(string $kind): static
    {
        $this->kind = $kind;

        return $this;
    }

    public function folder(string $folder): static
    {
        $this->folder = $folder;

        return $this;
    }

    public function accept(?string $accept): static
    {
        $this->accept = $accept;

        return $this;
    }

    public function altTarget(?string $field): static
    {
        $this->altTarget = $field;

        return $this;
    }

    public function captionTarget(?string $field): static
    {
        $this->captionTarget = $field;

        return $this;
    }

    public function creditTarget(?string $field): static
    {
        $this->creditTarget = $field;

        return $this;
    }

    public function getKind(): string
    {
        return $this->kind;
    }

    public function getFolder(): string
    {
        return $this->folder;
    }

    public function getAccept(): string
    {
        if ($this->accept !== null && $this->accept !== '') {
            return $this->accept;
        }

        return match ($this->kind) {
            'image' => 'image/jpeg,image/png,image/webp,image/avif,image/gif',
            'document' => 'application/pdf',
            'video' => 'video/mp4,video/webm',
            'audio' => 'audio/mpeg,audio/mp4',
            default => 'image/*,application/pdf,video/mp4,video/webm,audio/mpeg',
        };
    }

    public function getAltTarget(): ?string
    {
        return $this->altTarget;
    }

    public function getCaptionTarget(): ?string
    {
        return $this->captionTarget;
    }

    public function getCreditTarget(): ?string
    {
        return $this->creditTarget;
    }

    /**
     * Resolve the currently attached Media record on initial render so Edit pages show previews immediately.
     *
     * @return array<string, mixed>|null
     */
    public function getInitialMedia(): ?array
    {
        $state = $this->getState();
        if (! is_numeric($state)) {
            return null;
        }

        $media = Media::query()->find((int) $state);
        if (! $media) {
            return null;
        }

        return MediaController::formatAdminItem($media);
    }

    public function getSiblingStatePath(?string $field): ?string
    {
        if (! $field) {
            return null;
        }

        $path = $this->getStatePath();
        $lastDot = strrpos($path, '.');

        return $lastDot === false ? $field : substr($path, 0, $lastDot + 1).$field;
    }
}
