<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Enums\NotificationEvent;
use App\Jobs\SendTelegramMessage;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Services\SettingsService;
use Carbon\Carbon;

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
        $enabled = (bool) $this->settings->get('telegram', 'enabled', true);
        if (! $enabled) {
            return null;
        }

        $pref = NotificationPreference::query()
            ->where('event', $event->value)
            ->where('channel', 'telegram')
            ->first();

        if ($pref && ! $pref->is_enabled) {
            return null;
        }

        $chatId = $this->resolveChatId();
        $formattedMessage = $this->formatMessage($message);
        $options = $this->deliveryOptions();

        $log = NotificationLog::create([
            'event' => $event->value,
            'channel' => 'telegram',
            'recipient_ref' => $chatId !== '' ? TelegramClient::maskChatId($chatId) : 'unconfigured',
            'payload' => ['text' => $formattedMessage, 'context' => $context],
            'status' => 'queued',
            'attempts' => 0,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
        ]);

        if ($chatId !== '') {
            if (app()->environment('local')) {
                SendTelegramMessage::dispatchAfterResponse($log->id, $chatId, $formattedMessage, $options);
            } else {
                SendTelegramMessage::dispatch($log->id, $chatId, $formattedMessage, $options);
            }
        } else {
            $log->update([
                'status' => 'skipped',
                'error_message' => 'No Telegram chat ID configured.',
            ]);
        }

        return $log;
    }

    public function resolveChatId(): string
    {
        $dbChatId = trim((string) $this->settings->get('telegram', 'default_chat_id', ''));
        if ($dbChatId !== '') {
            return $dbChatId;
        }

        return trim((string) config('services.telegram.default_chat_id', ''));
    }

    public function formatMessage(string $message): string
    {
        $prefix = trim((string) $this->settings->get('telegram', 'message_prefix', ''));
        $label = trim((string) $this->settings->get('telegram', 'bot_label', ''));
        $mode = (string) $this->settings->get('telegram', 'send_mode', 'HTML');

        $headerParts = array_values(array_filter([$prefix, $label], fn (string $v): bool => $v !== ''));
        $text = $message;

        if ($headerParts !== []) {
            $header = implode(' · ', $headerParts);
            $text = $mode === 'plain'
                ? "[{$header}]\n".$message
                : '<b>['.e($header)."]</b>\n".$message;
        }

        return $text;
    }

    /**
     * @return array{parse_mode: string, disable_web_page_preview: bool, disable_notification: bool, message_thread_id: int|null}
     */
    public function deliveryOptions(): array
    {
        $threadRaw = trim((string) $this->settings->get('telegram', 'message_thread_id', ''));
        $threadId = ctype_digit($threadRaw) && (int) $threadRaw > 0 ? (int) $threadRaw : null;

        $silent = (bool) $this->settings->get('telegram', 'disable_notification', false)
            || $this->isWithinQuietHours();

        return [
            'parse_mode' => (string) $this->settings->get('telegram', 'send_mode', 'HTML'),
            'disable_web_page_preview' => (bool) $this->settings->get('telegram', 'disable_web_page_preview', true),
            'disable_notification' => $silent,
            'message_thread_id' => $threadId,
        ];
    }

    private function isWithinQuietHours(): bool
    {
        $start = trim((string) $this->settings->get('telegram', 'quiet_hours_start', ''));
        $end = trim((string) $this->settings->get('telegram', 'quiet_hours_end', ''));

        if (! preg_match('/^\d{2}:\d{2}$/', $start) || ! preg_match('/^\d{2}:\d{2}$/', $end) || $start === $end) {
            return false;
        }

        $timezone = (string) $this->settings->get('general', 'timezone', config('app.timezone', 'Asia/Dhaka'));
        try {
            $now = Carbon::now($timezone)->format('H:i');
        } catch (\Throwable) {
            $now = Carbon::now('UTC')->format('H:i');
        }

        if ($start < $end) {
            return $now >= $start && $now < $end;
        }

        // Overnight range (e.g. 23:00 -> 07:00)
        return $now >= $start || $now < $end;
    }
}
