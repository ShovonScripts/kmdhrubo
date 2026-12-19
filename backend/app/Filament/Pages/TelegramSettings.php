<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\NotificationEvent;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Services\SettingsService;
use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramNotifier;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class TelegramSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bell';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings & Access';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Telegram Notifications';

    protected string $view = 'filament.pages.telegram-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    /** @var list<array{id: string, title: string, type: string, username: string|null, thread_id: int|null}> */
    public array $detectedChats = [];

    public ?string $verifiedBotSummary = null;

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->can('telegram.manage');
    }

    public function mount(SettingsService $settings): void
    {
        $state = [
            'enabled' => (bool) $settings->get('telegram', 'enabled', true),
            'bot_token' => '',
            'clear_bot_token' => false,
            'bot_label' => (string) $settings->get('telegram', 'bot_label', ''),
            'default_chat_id' => (string) $settings->get('telegram', 'default_chat_id', ''),
            'message_thread_id' => (string) $settings->get('telegram', 'message_thread_id', ''),
            'message_prefix' => (string) $settings->get('telegram', 'message_prefix', 'KM Dhrubo'),
            'send_mode' => (string) $settings->get('telegram', 'send_mode', 'HTML'),
            'disable_notification' => (bool) $settings->get('telegram', 'disable_notification', false),
            'disable_web_page_preview' => (bool) $settings->get('telegram', 'disable_web_page_preview', true),
            'quiet_hours_start' => (string) $settings->get('telegram', 'quiet_hours_start', ''),
            'quiet_hours_end' => (string) $settings->get('telegram', 'quiet_hours_end', ''),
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
        $eventDescriptions = [
            NotificationEvent::ContactReceived->value => 'Instant alert when a visitor submits the Contact form.',
            NotificationEvent::SubscriberConfirmed->value => 'Triggered when a newsletter reader confirms their email.',
            NotificationEvent::ArticlePublished->value => 'Alert when an article is published live.',
            NotificationEvent::ArticleScheduled->value => 'Alert when an article is scheduled for publishing.',
            NotificationEvent::SuspiciousLogin->value => 'Security alert for unusual or repeated failed admin logins.',
            NotificationEvent::WebsiteError->value => 'Critical backend or integration error alerts (and test alerts).',
            NotificationEvent::DailyReport->value => 'Daily analytics digest sent at 08:00 via scheduler.',
            NotificationEvent::WeeklyReport->value => '7-day analytics digest sent every Monday at 08:00.',
        ];

        $eventToggles = [];
        foreach (NotificationEvent::cases() as $event) {
            $eventToggles[] = Toggle::make("event_{$event->value}")
                ->label(ucwords(str_replace('_', ' ', $event->value)))
                ->helperText($eventDescriptions[$event->value] ?? null);
        }

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Bot Credentials')
                    ->description('Create a bot with @BotFather and paste its API token here. It is stored encrypted in the database.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('enabled')
                            ->label('Enable Telegram Notifications')
                            ->helperText('Master switch. When off, no Telegram alerts are queued or sent.')
                            ->columnSpanFull(),
                        TextInput::make('bot_token')
                            ->label('Bot Token')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->placeholder('123456789:AAH... (leave blank to keep current)')
                            ->helperText(fn (TelegramClient $client): string => match ($client->resolveBotTokenSource()) {
                                'database' => 'Saved encrypted in database ('.TelegramClient::maskToken($client->resolveBotToken()).'). Leave blank to keep it.',
                                'env' => 'Currently using .env TELEGRAM_BOT_TOKEN ('.TelegramClient::maskToken($client->resolveBotToken()).'). Enter a token to override.',
                                default => 'Not configured yet. Paste your token from @BotFather.',
                            })
                            ->maxLength(160),
                        TextInput::make('bot_label')
                            ->label('Environment Label (Optional)')
                            ->placeholder('e.g. Production, Local Dev')
                            ->helperText('Shown alongside the message prefix so you can tell environments apart.')
                            ->maxLength(40),
                        Toggle::make('clear_bot_token')
                            ->label('Remove saved database bot token')
                            ->helperText('Deletes the encrypted database token and falls back to .env (if configured).')
                            ->visible(fn (TelegramClient $client): bool => $client->resolveBotTokenSource() === 'database')
                            ->columnSpanFull(),
                    ]),

                Section::make('Destination & Delivery Options')
                    ->description('Choose where notifications are delivered and how messages behave on Telegram.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('default_chat_id')
                            ->label('Default Chat ID')
                            ->placeholder('123456789, -1001234567890, or @channel')
                            ->helperText('Encrypted at rest. Use Detect Chat ID below after sending a message to your bot.')
                            ->maxLength(80),
                        TextInput::make('message_thread_id')
                            ->label('Topic / Thread ID (Optional)')
                            ->numeric()
                            ->minValue(1)
                            ->placeholder('e.g. 42')
                            ->helperText('Only for supergroups with Forum Topics enabled.'),
                        TextInput::make('message_prefix')
                            ->label('Message Header Prefix')
                            ->placeholder('e.g. KM Dhrubo')
                            ->helperText('Prepended in brackets to every outgoing alert.')
                            ->maxLength(40),
                        Select::make('send_mode')
                            ->label('Message Formatting')
                            ->options([
                                'HTML' => 'HTML (Recommended — bold headings & clean layout)',
                                'plain' => 'Plain Text (strips HTML tags)',
                            ])
                            ->default('HTML')
                            ->required()
                            ->helperText('Built-in alerts use HTML tags like <b>Title</b>.'),
                        Toggle::make('disable_notification')
                            ->label('Send Silently')
                            ->helperText('Deliver all notifications without sound or vibration.'),
                        Toggle::make('disable_web_page_preview')
                            ->label('Disable Link Previews')
                            ->helperText('Keep messages compact without expandable URL cards.'),
                        TextInput::make('quiet_hours_start')
                            ->label('Quiet Hours Start (Optional)')
                            ->placeholder('23:00')
                            ->rule('regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/')
                            ->helperText('24-hour HH:MM in site timezone. Alerts arrive silently during quiet hours.'),
                        TextInput::make('quiet_hours_end')
                            ->label('Quiet Hours End (Optional)')
                            ->placeholder('07:00')
                            ->rule('regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/')
                            ->helperText('Supports overnight windows such as 23:00 to 07:00.'),
                    ]),

                Section::make('Event Subscriptions')
                    ->description('Toggle which events send notifications to Telegram.')
                    ->schema($eventToggles)
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public function save(SettingsService $settings): void
    {
        $state = $this->form->getState();

        $settings->set('telegram', 'enabled', (bool) ($state['enabled'] ?? true));
        $settings->set('telegram', 'bot_label', trim((string) ($state['bot_label'] ?? '')));

        if ((bool) ($state['clear_bot_token'] ?? false)) {
            $settings->set('telegram', 'bot_token', '', encrypt: false);
        } elseif (($newToken = trim((string) ($state['bot_token'] ?? ''))) !== '') {
            $settings->set('telegram', 'bot_token', $newToken, encrypt: true);
        }

        $chatId = trim((string) ($state['default_chat_id'] ?? ''));
        $settings->set('telegram', 'default_chat_id', $chatId, encrypt: $chatId !== '');

        $threadRaw = trim((string) ($state['message_thread_id'] ?? ''));
        $settings->set('telegram', 'message_thread_id', ctype_digit($threadRaw) && (int) $threadRaw > 0 ? $threadRaw : '');

        $settings->set('telegram', 'message_prefix', trim((string) ($state['message_prefix'] ?? '')));
        $settings->set('telegram', 'send_mode', in_array($state['send_mode'] ?? 'HTML', ['HTML', 'plain'], true) ? $state['send_mode'] : 'HTML');
        $settings->set('telegram', 'disable_notification', (bool) ($state['disable_notification'] ?? false));
        $settings->set('telegram', 'disable_web_page_preview', (bool) ($state['disable_web_page_preview'] ?? true));
        $settings->set('telegram', 'quiet_hours_start', trim((string) ($state['quiet_hours_start'] ?? '')));
        $settings->set('telegram', 'quiet_hours_end', trim((string) ($state['quiet_hours_end'] ?? '')));

        foreach (NotificationEvent::cases() as $event) {
            NotificationPreference::query()->updateOrCreate(
                ['event' => $event->value, 'channel' => 'telegram'],
                ['is_enabled' => (bool) ($state["event_{$event->value}"] ?? true)],
            );
        }

        $this->data['bot_token'] = '';
        $this->data['clear_bot_token'] = false;

        Notification::make()
            ->title('Telegram settings saved')
            ->success()
            ->send();
    }

    public function verifyBot(TelegramClient $client): void
    {
        $overrideToken = trim((string) ($this->data['bot_token'] ?? ''));
        $result = $client->getMe($overrideToken !== '' ? $overrideToken : null);

        if ($result['ok']) {
            $username = $result['username'] ? '@'.$result['username'] : 'no username';
            $name = $result['first_name'] ?: 'Telegram Bot';
            $this->verifiedBotSummary = "{$name} ({$username}, ID: {$result['id']})";

            Notification::make()
                ->title('Bot verified successfully')
                ->body($this->verifiedBotSummary)
                ->success()
                ->send();

            return;
        }

        $this->verifiedBotSummary = null;
        Notification::make()
            ->title('Bot verification failed')
            ->body($result['error'] ?? 'Could not connect to Telegram API.')
            ->danger()
            ->send();
    }

    public function detectChatId(TelegramClient $client): void
    {
        $overrideToken = trim((string) ($this->data['bot_token'] ?? ''));
        $result = $client->getRecentChats($overrideToken !== '' ? $overrideToken : null);

        if (! $result['ok']) {
            $this->detectedChats = [];
            Notification::make()
                ->title('Could not detect chats')
                ->body($result['error'] ?? 'Check your bot token and try again.')
                ->danger()
                ->send();

            return;
        }

        $this->detectedChats = $result['chats'];

        if ($this->detectedChats === []) {
            Notification::make()
                ->title('No recent messages found')
                ->body('Open your bot in Telegram, press Start or send "hi" in your target group, then click Detect Chat ID again.')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title(count($this->detectedChats).' chat(s) detected')
            ->body('Click "Use" next to the chat you want to assign.')
            ->success()
            ->send();
    }

    public function useDetectedChat(string $chatId, ?int $threadId = null): void
    {
        $this->data['default_chat_id'] = $chatId;
        if ($threadId !== null && $threadId > 0) {
            $this->data['message_thread_id'] = (string) $threadId;
        }

        Notification::make()
            ->title('Chat ID applied')
            ->body("Set to {$chatId}. Click Save Settings to persist.")
            ->success()
            ->send();
    }

    public function sendTest(TelegramClient $client, TelegramNotifier $notifier): void
    {
        $overrideToken = trim((string) ($this->data['bot_token'] ?? ''));
        $chatId = trim((string) ($this->data['default_chat_id'] ?? ''));
        if ($chatId === '') {
            $chatId = $notifier->resolveChatId();
        }

        if ($client->resolveBotToken($overrideToken !== '' ? $overrideToken : null) === '') {
            Notification::make()
                ->title('Bot token missing')
                ->body('Enter your @BotFather token in Bot Credentials first.')
                ->danger()
                ->send();

            return;
        }

        if ($chatId === '') {
            Notification::make()
                ->title('Chat ID missing')
                ->body('Enter a Default Chat ID or use Detect Chat ID first.')
                ->danger()
                ->send();

            return;
        }

        $prefix = trim((string) ($this->data['message_prefix'] ?? ''));
        $label = trim((string) ($this->data['bot_label'] ?? ''));
        $headerParts = array_values(array_filter([$prefix, $label], fn (string $v): bool => $v !== ''));
        $mode = in_array($this->data['send_mode'] ?? 'HTML', ['HTML', 'plain'], true) ? (string) $this->data['send_mode'] : 'HTML';

        $body = "<b>Test Notification</b>\nTelegram integration is connected and working.\nSent at: ".now()->format('Y-m-d H:i:s').' UTC';
        if ($headerParts !== []) {
            $header = implode(' · ', $headerParts);
            $body = $mode === 'plain'
                ? "[{$header}]\n".$body
                : '<b>['.e($header)."]</b>\n".$body;
        }

        $threadRaw = trim((string) ($this->data['message_thread_id'] ?? ''));
        $threadId = ctype_digit($threadRaw) && (int) $threadRaw > 0 ? (int) $threadRaw : null;

        $options = [
            'token' => $overrideToken !== '' ? $overrideToken : null,
            'parse_mode' => $mode,
            'disable_web_page_preview' => (bool) ($this->data['disable_web_page_preview'] ?? true),
            'disable_notification' => (bool) ($this->data['disable_notification'] ?? false),
            'message_thread_id' => $threadId,
        ];

        $log = NotificationLog::create([
            'event' => NotificationEvent::WebsiteError->value,
            'channel' => 'telegram',
            'recipient_ref' => TelegramClient::maskChatId($chatId),
            'payload' => ['text' => $body, 'context' => ['test' => true]],
            'status' => 'queued',
            'attempts' => 1,
        ]);

        $result = $client->sendMessage($chatId, $body, $options);

        if ($result['ok']) {
            $log->update([
                'status' => 'sent',
                'external_message_id' => $result['message_id'],
                'sent_at' => now(),
                'error_message' => null,
            ]);

            Notification::make()
                ->title('Test message sent!')
                ->body('Delivered to Telegram'.($result['message_id'] ? " (message ID: {$result['message_id']})" : '').'.')
                ->success()
                ->send();

            return;
        }

        $log->update([
            'status' => 'failed',
            'error_message' => $result['error'],
        ]);

        Notification::make()
            ->title('Test message failed')
            ->body($result['error'] ?? 'Unknown Telegram API error.')
            ->danger()
            ->send();
    }

    /** @return array<string, mixed> */
    public function getStatusSummary(): array
    {
        $settings = app(SettingsService::class);
        $client = app(TelegramClient::class);
        $notifier = app(TelegramNotifier::class);

        $tokenSource = $client->resolveBotTokenSource();
        $chatId = $notifier->resolveChatId();
        $quietStart = trim((string) $settings->get('telegram', 'quiet_hours_start', ''));
        $quietEnd = trim((string) $settings->get('telegram', 'quiet_hours_end', ''));

        $counts = NotificationLog::query()
            ->where('channel', 'telegram')
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        return [
            'enabled' => (bool) $settings->get('telegram', 'enabled', true),
            'token_source' => $tokenSource,
            'token_masked' => TelegramClient::maskToken($client->resolveBotToken()),
            'chat_id_masked' => $chatId !== '' ? TelegramClient::maskChatId($chatId) : '',
            'quiet_hours' => $quietStart !== '' && $quietEnd !== '' ? "{$quietStart}–{$quietEnd}" : 'Off',
            'sent' => (int) ($counts['sent'] ?? 0),
            'failed' => (int) ($counts['failed'] ?? 0),
            'skipped' => (int) ($counts['skipped'] ?? 0),
            'queued' => (int) ($counts['queued'] ?? 0),
        ];
    }

    /** @return Collection<int, NotificationLog> */
    public function getRecentLogs(): Collection
    {
        return NotificationLog::query()
            ->where('channel', 'telegram')
            ->latest('id')
            ->limit(10)
            ->get();
    }
}
