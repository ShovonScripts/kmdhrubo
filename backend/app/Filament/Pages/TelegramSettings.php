<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\NotificationEvent;
use App\Models\NotificationPreference;
use App\Services\SettingsService;
use App\Services\Telegram\TelegramNotifier;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class TelegramSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bell';

    protected static string|\UnitEnum|null $navigationGroup = 'Configuration';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Telegram Notifications';

    protected string $view = 'filament.pages.telegram-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->can('telegram.manage');
    }

    public function mount(SettingsService $settings): void
    {
        $state = [
            'default_chat_id' => $settings->get('telegram', 'default_chat_id', ''),
        ];

        foreach (NotificationEvent::cases() as $event) {
            $pref = NotificationPreference::query()
                ->where('event', $event->value)
                ->where('channel', 'telegram')
                ->first();
            $state["event_{$event->value}"] = $pref ? $pref->is_enabled : true;
        }

        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        $eventToggles = [];
        foreach (NotificationEvent::cases() as $event) {
            $eventToggles[] = Toggle::make("event_{$event->value}")
                ->label(ucwords(str_replace('_', ' ', $event->value)));
        }

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Destination')
                    ->schema([
                        TextInput::make('default_chat_id')
                            ->label('Default Chat ID')
                            ->helperText('Encrypted at rest in settings. Bot token is configured via TELEGRAM_BOT_TOKEN env.')
                            ->maxLength(60),
                    ]),
                Section::make('Event Subscriptions')
                    ->schema($eventToggles)
                    ->columns(2),
            ]);
    }

    public function save(SettingsService $settings): void
    {
        $state = $this->form->getState();
        $chatId = (string) ($state['default_chat_id'] ?? '');
        $settings->set('telegram', 'default_chat_id', $chatId, encrypt: $chatId !== '');

        foreach (NotificationEvent::cases() as $event) {
            NotificationPreference::query()->updateOrCreate(
                ['event' => $event->value, 'channel' => 'telegram'],
                ['is_enabled' => (bool) ($state["event_{$event->value}"] ?? true)],
            );
        }

        Notification::make()->title('Telegram settings saved')->success()->send();
    }

    public function sendTest(TelegramNotifier $notifier): void
    {
        $notifier->notify(
            NotificationEvent::WebsiteError,
            '<b>Test Notification</b>\nKM Dhrubo platform Telegram integration is active.',
        );

        Notification::make()->title('Test notification queued')->success()->send();
    }
}
