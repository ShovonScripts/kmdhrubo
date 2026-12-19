<?php

declare(strict_types=1);

namespace App\Filament\Resources\TalkShowResource\Pages;

use App\Filament\Resources\TalkShowResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTalkShows extends ListRecords
{
    protected static string $resource = TalkShowResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
