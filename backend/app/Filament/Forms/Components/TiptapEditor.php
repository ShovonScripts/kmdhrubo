<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Field;

class TiptapEditor extends Field
{
    protected string $view = 'filament.forms.components.tiptap-editor';

    protected string $preset = 'full';

    /** @var array<string, mixed> */
    protected array $context = ['type' => 'post', 'id' => null];

    public function preset(string $preset): static
    {
        $this->preset = $preset;

        return $this;
    }

    /** @param array<string, mixed> $context */
    public function context(array $context): static
    {
        $this->context = $context;

        return $this;
    }

    public function getPreset(): string
    {
        return $this->preset;
    }

    /** @return array<string, mixed> */
    public function getContext(): array
    {
        return $this->context;
    }
}
