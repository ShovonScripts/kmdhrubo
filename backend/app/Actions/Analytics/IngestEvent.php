<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Enums\NotificationEvent;
use App\Models\AnalyticsEvent;
use App\Models\AnalyticsSession;
use App\Services\Analytics\BotDetector;
use App\Services\Analytics\ReferrerClassifier;
use App\Services\Analytics\UaParser;
use App\Services\Analytics\VisitorHasher;
use App\Services\SettingsService;
use App\Services\Telegram\TelegramNotifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class IngestEvent
{
    public function __construct(
        private readonly VisitorHasher $hasher,
        private readonly BotDetector $bots,
        private readonly ReferrerClassifier $referrers,
        private readonly UaParser $uaParser,
        private readonly SettingsService $settings,
        private readonly TelegramNotifier $notifier,
    ) {}

    /** @param array<string, mixed> $payload */
    public function handle(array $payload, string $ip, ?string $userAgent): bool
    {
        if (! (bool) $this->settings->get('analytics', 'enabled', true)) {
            return false;
        }

        $excludedIps = $this->settings->get('analytics', 'exclude_ips', []);
        if (is_array($excludedIps) && $ip !== '' && in_array($ip, $excludedIps, true)) {
            return false;
        }

        if ($this->bots->isBot($userAgent)) {
            return false;
        }

        $now = now('UTC');
        $visitorHash = $this->hasher->hash($ip, (string) $userAgent, $now);
        $path = Str::limit((string) ($payload['path'] ?? '/'), 512, '');
        $type = (string) ($payload['type'] ?? 'pageview');
        $sessionKey = substr(hash('sha256', $visitorHash.'|'.$now->format('Y-m-d')), 0, 32);

        $session = AnalyticsSession::query()->where('session_key', $sessionKey)->first();
        $isNewSession = false;
        if (! $session) {
            $isNewSession = true;
            $ref = $this->referrers->classify(
                isset($payload['referrer']) && is_string($payload['referrer']) ? $payload['referrer'] : null,
                parse_url((string) config('kmdhrubo.domains.frontend', ''), PHP_URL_HOST) ?: null,
            );
            $ua = $this->uaParser->parse((string) $userAgent);

            $session = AnalyticsSession::create([
                'session_key' => $sessionKey,
                'visitor_hash' => $visitorHash,
                'started_at' => $now,
                'last_seen_at' => $now,
                'landing_path' => $path,
                'exit_path' => $path,
                'referrer_host' => $ref['host'],
                'referrer_type' => $ref['type'],
                'utm_source' => isset($payload['utm_source']) ? Str::limit((string) $payload['utm_source'], 100, '') : null,
                'utm_medium' => isset($payload['utm_medium']) ? Str::limit((string) $payload['utm_medium'], 100, '') : null,
                'utm_campaign' => isset($payload['utm_campaign']) ? Str::limit((string) $payload['utm_campaign'], 150, '') : null,
                'device_type' => $ua['device_type'],
                'browser' => $ua['browser'],
                'os' => $ua['os'],
            ]);
        } else {
            $updates = [
                'last_seen_at' => $now,
                'exit_path' => $path,
                'duration_seconds' => max(0, (int) $session->started_at->diffInSeconds($now)),
            ];
            if ($type === 'pageview') {
                $updates['pageviews'] = $session->pageviews + 1;
            }
            if ($type === 'engagement' || ($payload['active_seconds'] ?? 0) >= 10) {
                $updates['engaged'] = true;
            }
            $session->update($updates);
        }

        AnalyticsEvent::create([
            'session_id' => $session->id,
            'occurred_at' => $now,
            'type' => Str::limit($type, 20, ''),
            'path' => $path,
            'content_type' => isset($payload['content_type']) ? Str::limit((string) $payload['content_type'], 20, '') : null,
            'content_id' => isset($payload['content_id']) ? (int) $payload['content_id'] : null,
            'title' => isset($payload['title']) ? Str::limit((string) $payload['title'], 200, '') : null,
            'scroll_depth' => isset($payload['scroll_depth']) ? min(100, max(0, (int) $payload['scroll_depth'])) : null,
            'active_seconds' => isset($payload['active_seconds']) ? max(0, (int) $payload['active_seconds']) : null,
            'props' => isset($payload['props']) && is_array($payload['props']) ? array_slice($payload['props'], 0, 5) : null,
        ]);

        if ($type === 'pageview') {
            $this->notifyPublicVisit($session, $visitorHash, $path, $payload, $isNewSession);
        }

        return true;
    }

    /** @param array<string, mixed> $payload */
    private function notifyPublicVisit(
        AnalyticsSession $session,
        string $visitorHash,
        string $path,
        array $payload,
        bool $isNewSession,
    ): void {
        try {
            // Prevent duplicate alerts when React StrictMode double-fires on the same path within 10s.
            $dedupKey = 'tg_visit:'.sha1($visitorHash.'|'.$path);
            if (! Cache::add($dedupKey, 1, now()->addSeconds(10))) {
                return;
            }

            $timezone = (string) $this->settings->get('general', 'timezone', config('app.timezone', 'Asia/Dhaka'));
            $timeFormatted = Carbon::now($timezone)->format('M j, Y · h:i A');
            $heading = $isNewSession ? 'New Public Visitor' : 'Public Page Visit';
            $title = isset($payload['title']) && is_string($payload['title']) ? trim($payload['title']) : '';
            $refLabel = $session->referrer_host
                ? "{$session->referrer_type} ({$session->referrer_host})"
                : ($session->referrer_type ?: 'direct');
            $deviceParts = array_values(array_filter([
                $session->device_type ? ucfirst((string) $session->device_type) : null,
                $session->browser ?: null,
                $session->os ?: null,
            ]));

            $lines = [
                "<b>{$heading}</b>",
                'Page: <code>'.e($path).'</code>',
            ];
            if ($title !== '') {
                $lines[] = 'Title: '.e(Str::limit($title, 120));
            }
            $lines[] = 'Source: '.e($refLabel);
            if ($deviceParts !== []) {
                $lines[] = 'Device: '.e(implode(' · ', $deviceParts));
            }
            if ($session->utm_source || $session->utm_campaign) {
                $utm = implode(' / ', array_filter([$session->utm_source, $session->utm_campaign]));
                $lines[] = 'Campaign: '.e($utm);
            }
            $lines[] = 'Time: '.e($timeFormatted);

            $this->notifier->notify(
                NotificationEvent::PublicVisit,
                implode("\n", $lines),
                [
                    'path' => $path,
                    'is_new_session' => $isNewSession,
                    'referrer' => $refLabel,
                ],
                'analytics_session',
                $session->id,
            );
        } catch (\Throwable) {
            // Never let Telegram notification issues break analytics ingestion.
        }
    }
}
