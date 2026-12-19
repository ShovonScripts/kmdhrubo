<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaResource\Pages;

use App\Actions\Media\StoreMedia;
use App\Filament\Resources\MediaResource;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ListMedia extends ListRecords
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')
                ->label('Upload Media')
                ->icon('heroicon-o-arrow-up-tray')
                ->schema([
                    FileUpload::make('file')
                        ->label('File')
                        ->required()
                        ->disk('local')
                        ->directory('tmp-uploads')
                        ->preserveFilenames(),
                    TextInput::make('folder')->label('Folder')->default('/')->maxLength(120),
                    TextInput::make('alt_text')->label('Alt Text')->maxLength(255),
                ])
                ->action(function (array $data, StoreMedia $storeMedia): void {
                    $tempPath = Storage::disk('local')->path((string) $data['file']);
                    $uploaded = new UploadedFile(
                        $tempPath,
                        basename($tempPath),
                        null,
                        null,
                        true,
                    );

                    $storeMedia->handle(
                        $uploaded,
                        Auth::user(),
                        (string) ($data['folder'] ?? '/'),
                        $data['alt_text'] ?? null,
                    );

                    Storage::disk('local')->delete((string) $data['file']);

                    Notification::make()->title('Media uploaded')->success()->send();
                }),
        ];
    }
}
