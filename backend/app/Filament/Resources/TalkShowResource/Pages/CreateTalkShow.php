<?php

declare(strict_types=1);

namespace App\Filament\Resources\TalkShowResource\Pages;

use App\Filament\Resources\TalkShowResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTalkShow extends CreateRecord
{
    protected static string $resource = TalkShowResource::class;
}
