<x-filament-panels::page>
    <div class="kmd-tg-wrap">
        {{-- Overview Status Strip --}}
        <div class="kmd-tg-stats">
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Overall Health</span>
                <span class="kmd-tg-stat-val">
                    <span class="kmd-tg-dot {{ $summary['failed'] === 0 ? 'is-on' : 'is-off' }}"></span>
                    {{ $summary['overall'] }}
                </span>
                <span class="kmd-tg-chat-meta kmd-tg-mono">
                    {{ $summary['ok'] }} ok · {{ $summary['warning'] }} warn · {{ $summary['failed'] }} fail
                </span>
            </div>

            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Frontend Bridge</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">
                    <span class="kmd-tg-dot {{ $summary['frontend_ok'] ? 'is-on' : 'is-off' }}"></span>
                    {{ $summary['frontend_status'] }}
                </span>
                <span class="kmd-tg-chat-meta">Next.js /api/health probe</span>
            </div>

            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Queue &amp; Jobs</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">
                    {{ $summary['pending_jobs'] }} pending · {{ $summary['failed_jobs'] }} failed
                </span>
                <span class="kmd-tg-chat-meta">Checked {{ $checkedAt }}</span>
            </div>

            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Disk Capacity</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">{{ $summary['disk_free'] }}</span>
                <span class="kmd-tg-chat-meta kmd-tg-mono">of {{ $summary['disk_total'] }} total</span>
            </div>
        </div>

        {{-- Maintenance Action Bar --}}
        <div class="kmd-tg-actions">
            <div class="kmd-tg-actions-left">
                <x-filament::button
                    type="button"
                    wire:click="runChecks(true)"
                    wire:loading.attr="disabled"
                    wire:target="runChecks"
                >
                    Run Health Check
                </x-filament::button>
                <x-filament::button
                    type="button"
                    color="gray"
                    wire:click="syncFrontend"
                    wire:loading.attr="disabled"
                    wire:target="syncFrontend"
                >
                    Ping Frontend Sync
                </x-filament::button>
                <x-filament::button
                    type="button"
                    color="gray"
                    wire:click="clearCache"
                    wire:loading.attr="disabled"
                    wire:target="clearCache"
                >
                    Clear App Cache
                </x-filament::button>
                <x-filament::button
                    type="button"
                    color="gray"
                    wire:click="clearViews"
                    wire:loading.attr="disabled"
                    wire:target="clearViews"
                >
                    Clear Views
                </x-filament::button>
            </div>
            <div class="kmd-tg-actions-right">
                <a href="{{ $summary['settings_url'] }}" class="kmd-tg-mini-btn" style="text-decoration:none;">Global Settings</a>
                <a href="{{ $summary['telegram_url'] }}" class="kmd-tg-mini-btn" style="text-decoration:none;">Telegram Settings</a>
            </div>
        </div>

        {{-- Grouped Health Checks --}}
        @foreach ($groups as $groupTitle => $items)
            <section class="kmd-tg-panel">
                <div class="kmd-tg-panel-head">
                    <div>
                        <h3 class="kmd-tg-panel-title">{{ $groupTitle }}</h3>
                        <p class="kmd-tg-panel-sub">{{ count($items) }} live diagnostic check{{ count($items) === 1 ? '' : 's' }}.</p>
                    </div>
                </div>

                <div class="kmd-tg-chat-list">
                    @foreach ($items as $check)
                        <div class="kmd-tg-chat-row">
                            <div class="kmd-tg-chat-info">
                                <span class="kmd-tg-chat-title">{{ $check['name'] }}</span>
                                <span class="kmd-tg-chat-meta">{{ $check['detail'] }}</span>
                            </div>
                            <div style="display:flex;align-items:center;gap:0.65rem;flex-shrink:0;">
                                @if (! empty($check['meta']))
                                    <span class="kmd-tg-chat-meta kmd-tg-mono">{{ $check['meta'] }}</span>
                                @endif
                                <span class="kmd-tg-badge is-{{ $check['status'] }}">
                                    {{ strtoupper($check['status']) }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        {{-- Runtime & Environment Specs --}}
        <section class="kmd-tg-panel">
            <div class="kmd-tg-panel-head">
                <div>
                    <h3 class="kmd-tg-panel-title">Runtime &amp; Environment</h3>
                    <p class="kmd-tg-panel-sub">Active server limits, framework versions, and API origins.</p>
                </div>
                <span class="kmd-tg-badge">Specs</span>
            </div>

            <div class="kmd-tg-table-wrap">
                <table class="kmd-tg-table">
                    <tbody>
                        @foreach ($specs as $label => $value)
                            <tr>
                                <td style="width:210px;font-weight:600;opacity:0.75;">{{ $label }}</td>
                                <td class="kmd-tg-mono" style="word-break:break-word;">{{ $value }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Failed Jobs (if any) --}}
        @if (count($failedJobs) > 0)
            <section class="kmd-tg-panel">
                <div class="kmd-tg-panel-head">
                    <div>
                        <h3 class="kmd-tg-panel-title">Recent Failed Jobs</h3>
                        <p class="kmd-tg-panel-sub">Showing latest {{ count($failedJobs) }} failed job(s).</p>
                    </div>
                    <button type="button" wire:click="retryFailedJobs" class="kmd-tg-mini-btn is-primary">
                        Retry All Failed
                    </button>
                </div>

                <div class="kmd-tg-table-wrap">
                    <table class="kmd-tg-table">
                        <thead>
                            <tr>
                                <th>Queue</th>
                                <th>Error Headline</th>
                                <th>Failed At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($failedJobs as $job)
                                <tr>
                                    <td class="kmd-tg-mono">{{ $job['queue'] }}</td>
                                    <td class="kmd-tg-result"><span class="kmd-tg-err">{{ $job['exception'] }}</span></td>
                                    <td class="kmd-tg-mono kmd-tg-muted">{{ $job['failed_at'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        {{-- Log Snapshot & CLI Reference --}}
        <section class="kmd-tg-panel">
            <div class="kmd-tg-panel-head">
                <div>
                    <h3 class="kmd-tg-panel-title">Application Log Snapshot</h3>
                    <p class="kmd-tg-panel-sub">
                        @if ($logInfo['exists'])
                            <code>laravel.log</code> · {{ $logInfo['size'] }} · Last updated {{ $logInfo['updated'] }}
                        @else
                            No <code>laravel.log</code> file found yet.
                        @endif
                    </p>
                </div>
                <span class="kmd-tg-badge">Log</span>
            </div>

            @if (count($logInfo['recent_errors']) === 0)
                <p class="kmd-tg-empty" style="padding:0.25rem 0;">No recent ERROR or CRITICAL lines in the tail of laravel.log.</p>
            @else
                <div class="kmd-tg-chat-list">
                    @foreach ($logInfo['recent_errors'] as $line)
                        <code class="kmd-tg-code" style="font-size:0.71rem;white-space:pre-wrap;word-break:break-word;">{{ $line }}</code>
                    @endforeach
                </div>
            @endif

            <div class="kmd-tg-cli">
                <p class="kmd-tg-cli-title">Production Maintenance Commands</p>
                <div class="kmd-tg-cli-grid">
                    <div>
                        <span class="kmd-tg-cli-label">Queues &amp; Scheduler</span>
                        <code class="kmd-tg-code">php artisan queue:work --queue=default,media,notifications,revalidate</code>
                        <code class="kmd-tg-code">php artisan schedule:run</code>
                    </div>
                    <div>
                        <span class="kmd-tg-cli-label">Optimization &amp; Storage</span>
                        <code class="kmd-tg-code">php artisan optimize</code>
                        <code class="kmd-tg-code">php artisan storage:link</code>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-filament-panels::page>
