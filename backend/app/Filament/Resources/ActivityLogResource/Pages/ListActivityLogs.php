<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogResource\Pages;

use App\Filament\Resources\ActivityLogResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;

    public function getSubheading(): ?string
    {
        $total = Activity::query()->count();
        $today = Activity::query()->whereDate('created_at', today())->count();

        return "Audit trail of admin actions, content changes, and logins — {$total} total ({$today} today).";
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label('Refresh')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(fn () => null),
            Action::make('prune')
                ->label('Prune 90d+ Logs')
                ->icon('heroicon-o-trash')
                ->color('gray')
                ->visible(fn (): bool => (bool) Auth::user()?->isSuperAdmin())
                ->requiresConfirmation()
                ->modalHeading('Prune old activity logs?')
                ->modalDescription('This permanently removes audit log entries older than 90 days. Recent records stay untouched.')
                ->action(function (): void {
                    $deleted = Activity::query()
                        ->where('created_at', '<', now()->subDays(90))
                        ->delete();

                    Notification::make()
                        ->title("Pruned {$deleted} old log entr".($deleted === 1 ? 'y' : 'ies'))
                        ->success()
                        ->send();
                }),
        ];
    }
}
