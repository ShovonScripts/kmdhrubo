<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use Illuminate\Support\Facades\Http;

class TelegramClient
{
    /**
     * @return array{ok: bool, status: int, message_id: string|null, retry_after: int|null, error: string|null}
     */
    public function sendMessage(string $chatId, string $text): array
    {
        $token = (string) config('services.telegram.bot_token', env('TELEGRAM_BOT_TOKEN', ''));
        if ($token === '' || $chatId === '') {
            return [
                'ok' => false,
                'status' => 0,
                'message_id' => null,
                'retry_after' => null,
                'error' => 'Telegram bot token or chat ID not configured.',
            ];
        }

        $response = Http::timeout(8)
            ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ]);

        $status = $response->status();
        if ($response->successful()) {
            return [
                'ok' => true,
                'status' => $status,
                'message_id' => (string) $response->json('result.message_id', ''),
                'retry_after' => null,
                'error' => null,
            ];
        }

        return [
            'ok' => false,
            'status' => $status,
            'message_id' => null,
            'retry_after' => $status === 429 ? (int) $response->json('parameters.retry_after', 30) : null,
            'error' => (string) $response->json('description', "HTTP {$status}"),
        ];
    }

    public static function maskChatId(string $chatId): string
    {
        $len = strlen($chatId);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return str_repeat('*', $len - 4).substr($chatId, -4);
    }
}
