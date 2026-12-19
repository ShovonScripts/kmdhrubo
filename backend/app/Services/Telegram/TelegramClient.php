<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Services\SettingsService;
use Illuminate\Support\Facades\Http;
use Throwable;

class TelegramClient
{
    public function __construct(private readonly ?SettingsService $settings = null) {}

    public function resolveBotToken(?string $override = null): string
    {
        $trimmedOverride = trim((string) $override);
        if ($trimmedOverride !== '') {
            return $trimmedOverride;
        }

        $settings = $this->settings ?? app(SettingsService::class);
        $dbToken = trim((string) $settings->get('telegram', 'bot_token', ''));
        if ($dbToken !== '') {
            return $dbToken;
        }

        return trim((string) config('services.telegram.bot_token', ''));
    }

    public function resolveBotTokenSource(): string
    {
        $settings = $this->settings ?? app(SettingsService::class);
        if (trim((string) $settings->get('telegram', 'bot_token', '')) !== '') {
            return 'database';
        }

        if (trim((string) config('services.telegram.bot_token', '')) !== '') {
            return 'env';
        }

        return 'none';
    }

    /**
     * @param  array{
     *     token?: string|null,
     *     parse_mode?: string|null,
     *     disable_web_page_preview?: bool,
     *     disable_notification?: bool,
     *     message_thread_id?: int|null,
     * }  $options
     * @return array{ok: bool, status: int, message_id: string|null, retry_after: int|null, error: string|null}
     */
    public function sendMessage(string $chatId, string $text, array $options = []): array
    {
        $token = $this->resolveBotToken($options['token'] ?? null);
        $chatId = trim($chatId);

        if ($token === '' || $chatId === '') {
            return [
                'ok' => false,
                'status' => 0,
                'message_id' => null,
                'retry_after' => null,
                'error' => 'Telegram bot token or chat ID not configured.',
            ];
        }

        $parseMode = (string) ($options['parse_mode'] ?? 'HTML');
        $bodyText = $parseMode === 'plain' ? strip_tags($text) : $text;

        $payload = [
            'chat_id' => $chatId,
            'text' => $bodyText,
            'disable_web_page_preview' => (bool) ($options['disable_web_page_preview'] ?? true),
            'disable_notification' => (bool) ($options['disable_notification'] ?? false),
        ];

        if ($parseMode !== 'plain' && $parseMode !== '') {
            $payload['parse_mode'] = $parseMode;
        }

        $threadId = $options['message_thread_id'] ?? null;
        if (is_int($threadId) && $threadId > 0) {
            $payload['message_thread_id'] = $threadId;
        }

        try {
            $response = Http::timeout(8)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", $payload);
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'status' => 0,
                'message_id' => null,
                'retry_after' => null,
                'error' => $this->redactToken($e->getMessage(), $token),
            ];
        }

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

    /**
     * @return array{ok: bool, id: int|null, username: string|null, first_name: string|null, error: string|null}
     */
    public function getMe(?string $tokenOverride = null): array
    {
        $token = $this->resolveBotToken($tokenOverride);
        if ($token === '') {
            return [
                'ok' => false,
                'id' => null,
                'username' => null,
                'first_name' => null,
                'error' => 'No bot token configured yet.',
            ];
        }

        try {
            $response = Http::timeout(8)->get("https://api.telegram.org/bot{$token}/getMe");
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'id' => null,
                'username' => null,
                'first_name' => null,
                'error' => $this->redactToken($e->getMessage(), $token),
            ];
        }

        if ($response->successful() && $response->json('ok') === true) {
            return [
                'ok' => true,
                'id' => is_numeric($response->json('result.id')) ? (int) $response->json('result.id') : null,
                'username' => $response->json('result.username'),
                'first_name' => $response->json('result.first_name'),
                'error' => null,
            ];
        }

        return [
            'ok' => false,
            'id' => null,
            'username' => null,
            'first_name' => null,
            'error' => (string) $response->json('description', "HTTP {$response->status()}"),
        ];
    }

    /**
     * @return array{ok: bool, chats: list<array{id: string, title: string, type: string, username: string|null, thread_id: int|null}>, error: string|null}
     */
    public function getRecentChats(?string $tokenOverride = null): array
    {
        $token = $this->resolveBotToken($tokenOverride);
        if ($token === '') {
            return [
                'ok' => false,
                'chats' => [],
                'error' => 'No bot token configured yet.',
            ];
        }

        try {
            $response = Http::timeout(8)->get("https://api.telegram.org/bot{$token}/getUpdates", [
                'limit' => 25,
            ]);
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'chats' => [],
                'error' => $this->redactToken($e->getMessage(), $token),
            ];
        }

        if (! $response->successful() || $response->json('ok') !== true) {
            return [
                'ok' => false,
                'chats' => [],
                'error' => (string) $response->json('description', "HTTP {$response->status()}"),
            ];
        }

        $seen = [];
        $updates = $response->json('result', []);
        if (is_array($updates)) {
            foreach (array_reverse($updates) as $update) {
                $message = $update['message']
                    ?? $update['edited_message']
                    ?? $update['channel_post']
                    ?? $update['my_chat_member']
                    ?? null;
                $chat = is_array($message) ? ($message['chat'] ?? null) : null;
                if (! is_array($chat) || ! isset($chat['id'])) {
                    continue;
                }

                $chatId = (string) $chat['id'];
                $threadId = isset($message['message_thread_id']) && is_numeric($message['message_thread_id'])
                    ? (int) $message['message_thread_id']
                    : null;
                $key = $chatId.':'.($threadId ?? '');
                if (isset($seen[$key])) {
                    continue;
                }

                $name = trim((string) ($chat['title'] ?? trim(($chat['first_name'] ?? '').' '.($chat['last_name'] ?? ''))));
                $seen[$key] = [
                    'id' => $chatId,
                    'title' => $name !== '' ? $name : ($chat['username'] ?? $chatId),
                    'type' => (string) ($chat['type'] ?? 'chat'),
                    'username' => isset($chat['username']) ? (string) $chat['username'] : null,
                    'thread_id' => $threadId,
                ];
            }
        }

        return [
            'ok' => true,
            'chats' => array_values($seen),
            'error' => null,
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

    public static function maskToken(string $token): string
    {
        $token = trim($token);
        $len = strlen($token);
        if ($len === 0) {
            return '';
        }
        if ($len <= 10) {
            return str_repeat('*', $len);
        }

        return substr($token, 0, 6).'••••'.substr($token, -4);
    }

    private function redactToken(string $message, string $token): string
    {
        if ($token === '') {
            return $message;
        }

        return str_replace($token, '[REDACTED]', $message);
    }
}
