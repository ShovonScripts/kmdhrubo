<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Enums\NotificationEvent;
use App\Jobs\SendTelegramMessage;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Services\SettingsService;

class TelegramNotifier
{
    public function __construct(private readonly SettingsService $settings) {}

    /** @param array<string, mixed> $context */
    public function notify(
        NotificationEvent $event,
        string $message,
        array $context = [],
        ?string $subjectType = null,
        ?int $subjectId = null,
    ): ?NotificationLog {
        $pref = NotificationPreference::query()
            ->where('event', $event->value)
            ->where('channel', 'telegram')
            ->first();

        if ($pref && ! $pref->is_enabled) {
            return null;
        }

        $chatId = (string) ($this->settings->get('telegram', 'default_chat_id')
            ?? env('TELEGRAM_DEFAULT_CHAT_ID', ''));

        $log = NotificationLog::create([
            'event' => $event->value,
            'channel' => 'telegram',
            'recipient_ref' => $chatId !== '' ? TelegramClient::maskChatId($chatId) : 'unconfigured',
            'payload' => ['text' => $message, 'context' => $context],
            'status' => 'queued',
            'attempts' => 0,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
        ]);

        if ($chatId !== '') {
            SendTelegramMessage::dispatch($log->id, $chatId, $message);
        } else {
            $log->update([
                'status' => 'skipped',
                'error_message' => 'No Telegram chat ID configured.',
            ]);
        }

        return $log;
    }
}
