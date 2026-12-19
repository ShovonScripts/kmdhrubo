<?php

declare(strict_types=1);

namespace App\Filament\Resources\TalkShowResource\Pages;

use App\Filament\Resources\TalkShowResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTalkShow extends EditRecord
{
    protected static string $resource = TalkShowResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
