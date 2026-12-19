<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\NotificationLog;
use App\Services\Telegram\TelegramClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendTelegramMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 30, 120, 300, 900];

    /**
     * @param  array{parse_mode?: string|null, disable_web_page_preview?: bool, disable_notification?: bool, message_thread_id?: int|null}  $options
     */
    public function __construct(
        public readonly int $logId,
        public readonly string $chatId,
        public readonly string $message,
        public readonly array $options = [],
    ) {
        $this->onQueue('notifications');
    }

    public function handle(TelegramClient $client): void
    {
        $log = NotificationLog::query()->find($this->logId);
        if (! $log) {
            return;
        }

        $log->increment('attempts');
        $result = $client->sendMessage($this->chatId, $this->message, $this->options);

        if ($result['ok']) {
            $log->update([
                'status' => 'sent',
                'external_message_id' => $result['message_id'],
                'sent_at' => now(),
                'error_message' => null,
            ]);

            return;
        }

        if ($result['status'] === 403) {
            $log->update([
                'status' => 'failed',
                'error_message' => $result['error'],
            ]);

            return;
        }

        $log->update([
            'status' => 'failed',
            'error_message' => $result['error'],
        ]);

        if ($result['status'] === 429 && $result['retry_after']) {
            $this->release($result['retry_after']);

            return;
        }

        if ($result['status'] >= 500 || $result['status'] === 0) {
            $this->release(30);
        }
    }
}
