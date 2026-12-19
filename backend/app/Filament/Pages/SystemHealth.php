<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Media;
use App\Services\Frontend\RevalidationClient;
use App\Services\SettingsService;
use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramNotifier;
use Composer\InstalledVersions;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SystemHealth extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-heart';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings & Access';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'System Health';

    protected string $view = 'filament.pages.system-health';

    /** @var array<string, list<array{name: string, status: string, detail: string, meta?: string}>> */
    public array $groups = [];

    /** @var array<string, mixed> */
    public array $summary = [];

    /** @var array<string, string> */
    public array $specs = [];

    /** @var list<array{id: string, queue: string, exception: string, failed_at: string}> */
    public array $failedJobs = [];

    /** @var array{exists: bool, size: string, updated: string, recent_errors: list<string>} */
    public array $logInfo = ['exists' => false, 'size' => '0 B', 'updated' => '—', 'recent_errors' => []];

    public string $checkedAt = '';

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->can('system.health');
    }

    public function mount(): void
    {
        $this->runChecks();
    }

    public function runChecks(bool $notify = false): void
    {
        $this->checkedAt = now(config('app.timezone', 'UTC'))->format('Y-m-d H:i:s');

        $infra = [];
        $storage = [];
        $integrations = [];

        // 1. Database connectivity + latency
        $dbStatus = 'ok';
        $dbDetail = 'Connected';
        $dbLatency = '—';
        try {
            $t0 = microtime(true);
            DB::select('SELECT 1');
            $dbLatency = number_format((microtime(true) - $t0) * 1000, 1).' ms';
            $driver = DB::getDriverName();
            $dbName = (string) (DB::connection()->getDatabaseName() ?: 'default');
            $dbDetail = strtoupper($driver)." · {$dbName}";
        } catch (Throwable $e) {
            $dbStatus = 'failed';
            $dbDetail = Str::limit($e->getMessage(), 140);
        }
        $infra[] = [
            'name' => 'Database',
            'status' => $dbStatus,
            'detail' => $dbDetail,
            'meta' => $dbLatency,
        ];

        // 2. Cache round-trip
        $cacheDriver = (string) config('cache.default', 'file');
        $cacheStatus = 'ok';
        $cacheDetail = "Driver: {$cacheDriver}";
        $cacheMeta = '—';
        try {
            $probeKey = 'health:probe:'.Str::random(8);
            $t0 = microtime(true);
            Cache::put($probeKey, 'ok', 10);
            $val = Cache::get($probeKey);
            Cache::forget($probeKey);
            $cacheMeta = number_format((microtime(true) - $t0) * 1000, 1).' ms';
            if ($val !== 'ok') {
                $cacheStatus = 'warning';
                $cacheDetail .= ' (read mismatch)';
            } else {
                $cacheDetail .= ' · read/write verified';
            }
        } catch (Throwable $e) {
            $cacheStatus = 'failed';
            $cacheDetail = Str::limit($e->getMessage(), 140);
        }
        $infra[] = [
            'name' => 'Cache Store',
            'status' => $cacheStatus,
            'detail' => $cacheDetail,
            'meta' => $cacheMeta,
        ];

        // 3. Queue backlog & failed jobs
        $queueDriver = (string) config('queue.default', 'sync');
        $pendingJobs = 0;
        $failedCount = 0;
        $queuesBreakdown = '';
        $this->failedJobs = [];
        try {
            if (DB::getSchemaBuilder()->hasTable('jobs')) {
                $pendingJobs = (int) DB::table('jobs')->count();
                $byQueue = DB::table('jobs')
                    ->selectRaw('queue, count(*) as total')
                    ->groupBy('queue')
                    ->pluck('total', 'queue')
                    ->all();
                if ($byQueue !== []) {
                    $queuesBreakdown = collect($byQueue)
                        ->map(fn (mixed $c, string $q): string => "{$q}: {$c}")
                        ->implode(', ');
                }
            }
            if (DB::getSchemaBuilder()->hasTable('failed_jobs')) {
                $failedCount = (int) DB::table('failed_jobs')->count();
                $rows = DB::table('failed_jobs')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get(['uuid', 'queue', 'exception', 'failed_at']);
                foreach ($rows as $row) {
                    $firstLine = trim(strtok((string) $row->exception, "\n") ?: 'Unknown error');
                    $this->failedJobs[] = [
                        'id' => (string) $row->uuid,
                        'queue' => (string) $row->queue,
                        'exception' => Str::limit($firstLine, 140),
                        'failed_at' => (string) $row->failed_at,
                    ];
                }
            }
        } catch (Throwable) {
            // Keep zeros if tables are inaccessible
        }

        $queueStatus = $failedCount > 0 ? 'warning' : 'ok';
        $queueDetail = "Driver: {$queueDriver} · {$pendingJobs} pending · {$failedCount} failed";
        if ($queuesBreakdown !== '') {
            $queueDetail .= " ({$queuesBreakdown})";
        }
        $infra[] = [
            'name' => 'Queue & Jobs',
            'status' => $queueStatus,
            'detail' => $queueDetail,
            'meta' => $failedCount > 0 ? 'Needs review' : 'Clear',
        ];

        // 4. Session & Security posture
        $appEnv = (string) config('app.env', 'production');
        $debug = (bool) config('app.debug', false);
        $hasKey = trim((string) config('app.key', '')) !== '';
        $secStatus = ! $hasKey ? 'failed' : (($appEnv === 'production' && $debug) ? 'warning' : 'ok');
        $secDetail = "ENV: {$appEnv} · Debug: ".($debug ? 'ON' : 'OFF').' · Session: '.config('session.driver');
        if ($appEnv === 'production' && $debug) {
            $secDetail .= ' — Disable APP_DEBUG in production!';
        }
        $infra[] = [
            'name' => 'Security & Sessions',
            'status' => $secStatus,
            'detail' => $secDetail,
            'meta' => $hasKey ? 'APP_KEY set' : 'APP_KEY missing',
        ];

        // 5. Storage writability
        $paths = [
            'storage/app' => storage_path('app'),
            'storage/logs' => storage_path('logs'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ];
        $unwritable = array_keys(array_filter($paths, fn (string $p): bool => ! is_writable($p)));
        $storage[] = [
            'name' => 'Writable Directories',
            'status' => $unwritable === [] ? 'ok' : 'failed',
            'detail' => $unwritable === []
                ? 'storage/app, storage/logs, and bootstrap/cache are writable.'
                : 'Not writable: '.implode(', ', $unwritable),
            'meta' => $unwritable === [] ? '3 / 3' : (3 - count($unwritable)).' / 3',
        ];

        // 6. Public storage symlink (handles Linux symlinks, directories, and Windows NTFS junctions)
        $publicStorage = public_path('storage');
        $linkOk = file_exists($publicStorage) && (@scandir($publicStorage) !== false);
        $storage[] = [
            'name' => 'Public Storage Link',
            'status' => $linkOk ? 'ok' : 'failed',
            'detail' => $linkOk
                ? 'public/storage is accessible for serving uploaded media.'
                : 'Missing public/storage symlink. Run: php artisan storage:link',
            'meta' => $linkOk ? 'Linked' : 'Missing',
        ];

        // 7. Media Library & Disk Space
        $mediaCount = 0;
        $mediaBytes = 0;
        try {
            $mediaCount = (int) Media::query()->count();
            $mediaBytes = (int) Media::query()->sum('size_bytes');
        } catch (Throwable) {
            // ignore
        }
        $freeBytes = @disk_free_space(storage_path('app'));
        $totalBytes = @disk_total_space(storage_path('app'));
        $freeLabel = is_numeric($freeBytes) ? $this->formatBytes((float) $freeBytes).' free' : 'Disk N/A';
        $diskStatus = (is_numeric($freeBytes) && $freeBytes < 500 * 1024 * 1024) ? 'warning' : 'ok';
        $storage[] = [
            'name' => 'Media Library & Disk',
            'status' => $diskStatus,
            'detail' => "{$mediaCount} media record(s) · ".$this->formatBytes((float) $mediaBytes).' indexed',
            'meta' => $freeLabel,
        ];

        // 8. Image Processing Extensions
        $hasGd = extension_loaded('gd');
        $hasImagick = extension_loaded('imagick');
        $formats = [];
        if ($hasGd && function_exists('gd_info')) {
            $gd = gd_info();
            if (! empty($gd['JPEG Support'])) {
                $formats[] = 'JPEG';
            }
            if (! empty($gd['PNG Support'])) {
                $formats[] = 'PNG';
            }
            if (! empty($gd['WebP Support'])) {
                $formats[] = 'WebP';
            }
            if (! empty($gd['AVIF Support'])) {
                $formats[] = 'AVIF';
            }
        }
        $imgStatus = ($hasGd || $hasImagick) ? 'ok' : 'warning';
        $storage[] = [
            'name' => 'Image Pipeline',
            'status' => $imgStatus,
            'detail' => trim(($hasGd ? 'GD' : '').($hasGd && $hasImagick ? ' + ' : '').($hasImagick ? 'Imagick' : '').($formats !== [] ? ' · '.implode(', ', $formats) : '')) ?: 'No image extension detected',
            'meta' => $imgStatus === 'ok' ? 'Ready' : 'Install GD',
        ];

        // 9. Frontend live health ping
        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/');
        $revalidateUrl = trim((string) config('services.revalidate.url', ''));
        $probeBase = $frontendUrl;
        if ($revalidateUrl !== '') {
            $parsed = parse_url($revalidateUrl);
            if (is_array($parsed) && isset($parsed['scheme'], $parsed['host'])) {
                $probeBase = $parsed['scheme'].'://'.$parsed['host'].(isset($parsed['port']) ? ':'.$parsed['port'] : '');
            }
        }

        $feStatus = 'warning';
        $feDetail = "Unreachable at {$probeBase}/api/health";
        $feLatency = '—';
        try {
            $t0 = microtime(true);
            $res = Http::timeout(3)->get("{$probeBase}/api/health");
            $feLatency = number_format((microtime(true) - $t0) * 1000, 1).' ms';
            if ($res->successful()) {
                $feStatus = 'ok';
                $feDetail = "HTTP {$res->status()} · {$probeBase}/api/health";
            } else {
                $feDetail = "HTTP {$res->status()} from {$probeBase}/api/health";
            }
        } catch (Throwable $e) {
            $feDetail = "{$probeBase} offline · ".Str::limit($e->getMessage(), 90);
        }
        $integrations[] = [
            'name' => 'Frontend (Next.js)',
            'status' => $feStatus,
            'detail' => $feDetail,
            'meta' => $feLatency,
        ];

        // 10. Revalidation webhook config
        $revSecretSet = trim((string) config('services.revalidate.secret', '')) !== '';
        $revOk = $revalidateUrl !== '' && $revSecretSet;
        $integrations[] = [
            'name' => 'Revalidation Webhook',
            'status' => $revOk ? 'ok' : 'warning',
            'detail' => $revOk
                ? "Target: {$revalidateUrl} · HMAC secret set"
                : 'REVALIDATE_URL or REVALIDATE_SECRET is missing in config/env.',
            'meta' => $revOk ? 'Configured' : 'Incomplete',
        ];

        // 11. Telegram Notifications
        $tgClient = app(TelegramClient::class);
        $tgNotifier = app(TelegramNotifier::class);
        $settings = app(SettingsService::class);
        $tgEnabled = (bool) $settings->get('telegram', 'enabled', true);
        $tgTokenSrc = $tgClient->resolveBotTokenSource();
        $tgChatSet = $tgNotifier->resolveChatId() !== '';
        $tgReady = $tgTokenSrc !== 'none' && $tgChatSet;
        $integrations[] = [
            'name' => 'Telegram Bot',
            'status' => $tgReady ? 'ok' : 'warning',
            'detail' => $tgReady
                ? 'Token: '.$tgTokenSrc.' · Chat ID configured · '.($tgEnabled ? 'Enabled' : 'Paused')
                : 'Not fully configured (Token: '.$tgTokenSrc.', Chat ID: '.($tgChatSet ? 'set' : 'missing').')',
            'meta' => $tgReady ? ($tgEnabled ? 'Active' : 'Paused') : 'Setup needed',
        ];

        // 12. Mail & Turnstile
        $mailer = (string) config('mail.default', 'log');
        $turnstileSet = trim((string) config('services.turnstile.secret_key', '')) !== '';
        $integrations[] = [
            'name' => 'Mail & Spam Protection',
            'status' => 'ok',
            'detail' => "Mailer: {$mailer} · Turnstile: ".($turnstileSet ? 'Active' : 'Optional (honeypot + time-trap active)'),
            'meta' => $mailer === 'log' ? 'Log mode' : 'Live',
        ];

        $this->groups = [
            'Core Infrastructure' => $infra,
            'Storage & Media Pipeline' => $storage,
            'Integrations & Security' => $integrations,
        ];

        $all = array_merge($infra, $storage, $integrations);
        $okCount = count(array_filter($all, fn (array $c): bool => $c['status'] === 'ok'));
        $warnCount = count(array_filter($all, fn (array $c): bool => $c['status'] === 'warning'));
        $failCount = count(array_filter($all, fn (array $c): bool => $c['status'] === 'failed'));

        $overall = $failCount > 0 ? 'Critical' : ($warnCount > 0 ? 'Attention' : 'Healthy');

        $this->summary = [
            'overall' => $overall,
            'ok' => $okCount,
            'warning' => $warnCount,
            'failed' => $failCount,
            'total' => count($all),
            'frontend_status' => $feStatus === 'ok' ? "Online · {$feLatency}" : 'Offline',
            'frontend_ok' => $feStatus === 'ok',
            'pending_jobs' => $pendingJobs,
            'failed_jobs' => $failedCount,
            'disk_free' => $freeLabel,
            'disk_total' => is_numeric($totalBytes) ? $this->formatBytes((float) $totalBytes) : '—',
            'telegram_url' => TelegramSettings::getUrl(),
            'settings_url' => GlobalSettings::getUrl(),
        ];

        // Runtime specs
        $filamentVersion = '4.x';
        try {
            if (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled('filament/filament')) {
                $filamentVersion = (string) (InstalledVersions::getPrettyVersion('filament/filament') ?: '4.x');
            }
        } catch (Throwable) {
            // keep default
        }

        $corsOrigins = (array) config('cors.allowed_origins', []);
        $this->specs = [
            'PHP Version' => PHP_VERSION,
            'Laravel Version' => app()->version(),
            'Filament Version' => $filamentVersion,
            'Memory Limit' => (string) ini_get('memory_limit'),
            'Max Upload Size' => (string) ini_get('upload_max_filesize').' / post '.ini_get('post_max_size'),
            'Max Execution Time' => (string) ini_get('max_execution_time').'s',
            'App URL' => (string) config('app.url'),
            'Frontend URL' => $frontendUrl,
            'CORS Origins' => $corsOrigins !== [] ? implode(', ', $corsOrigins) : 'None',
            'Timezone' => (string) $settings->get('general', 'timezone', config('app.timezone', 'UTC')),
        ];

        // Log file peek (read last ~16KB safely)
        $this->logInfo = $this->readLogSummary();

        if ($notify) {
            Notification::make()
                ->title('Health checks refreshed')
                ->body("{$okCount}/".count($all).' checks healthy.')
                ->success()
                ->send();
        }
    }

    public function clearCache(SettingsService $settings): void
    {
        $settings->forgetCache();
        Artisan::call('cache:clear');
        $this->runChecks();

        Notification::make()
            ->title('Application cache cleared')
            ->body('Settings cache and default cache store have been flushed.')
            ->success()
            ->send();
    }

    public function clearViews(): void
    {
        Artisan::call('view:clear');
        $this->runChecks();

        Notification::make()
            ->title('Compiled views cleared')
            ->success()
            ->send();
    }

    public function syncFrontend(RevalidationClient $revalidation): void
    {
        $revalidation->revalidate(['settings', 'home', 'menus', 'posts', 'pages']);
        $this->runChecks();

        Notification::make()
            ->title('Frontend sync requested')
            ->body('Revalidation webhook sent to Next.js.')
            ->success()
            ->send();
    }

    public function retryFailedJobs(): void
    {
        Artisan::call('queue:retry', ['id' => ['all']]);
        $this->runChecks();

        Notification::make()
            ->title('Failed jobs re-queued')
            ->body('All failed jobs were pushed back onto their queues.')
            ->success()
            ->send();
    }

    /** @return array{exists: bool, size: string, updated: string, recent_errors: list<string>} */
    private function readLogSummary(): array
    {
        $path = storage_path('logs/laravel.log');
        if (! is_file($path)) {
            return ['exists' => false, 'size' => '0 B', 'updated' => '—', 'recent_errors' => []];
        }

        $size = (int) (filesize($path) ?: 0);
        $mtime = filemtime($path);
        $updated = $mtime ? date('Y-m-d H:i:s', $mtime) : '—';

        $tailBytes = min($size, 32768);
        $content = '';
        $fp = @fopen($path, 'rb');
        if ($fp !== false) {
            if ($size > $tailBytes) {
                fseek($fp, -$tailBytes, SEEK_END);
            }
            $content = (string) fread($fp, $tailBytes);
            fclose($fp);
        }

        $errors = [];
        foreach (array_reverse(preg_split('/\r?\n/', $content) ?: []) as $line) {
            if (preg_match('/\]\s+\w+\.(ERROR|CRITICAL|ALERT|EMERGENCY):/', $line)) {
                $errors[] = Str::limit(trim($line), 220);
                if (count($errors) >= 5) {
                    break;
                }
            }
        }

        return [
            'exists' => true,
            'size' => $this->formatBytes((float) $size),
            'updated' => $updated,
            'recent_errors' => $errors,
        ];
    }

    private function formatBytes(float $bytes): string
    {
        if ($bytes < 1024) {
            return (int) $bytes.' B';
        }
        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }
        if ($bytes < 1024 * 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 1).' MB';
        }

        return number_format($bytes / (1024 * 1024 * 1024), 2).' GB';
    }
}
