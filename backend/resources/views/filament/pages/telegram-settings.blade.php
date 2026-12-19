<x-filament-panels::page>
    @php
        $summary = $this->getStatusSummary();
        $logs = $this->getRecentLogs();
        $tokenLabel = match ($summary['token_source']) {
            'database' => 'Encrypted DB · '.$summary['token_masked'],
            'env' => '.env · '.$summary['token_masked'],
            default => 'Not configured',
        };
    @endphp

    <div class="kmd-tg-wrap">
        {{-- Live Connection Status Strip --}}
        <div class="kmd-tg-stats">
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Master Status</span>
                <span class="kmd-tg-stat-val">
                    <span class="kmd-tg-dot {{ $summary['enabled'] ? 'is-on' : 'is-off' }}"></span>
                    {{ $summary['enabled'] ? 'Enabled' : 'Paused' }}
                </span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Bot Token</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">{{ $tokenLabel }}</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Default Chat ID</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">
                    {{ $summary['chat_id_masked'] !== '' ? $summary['chat_id_masked'] : 'Not set' }}
                </span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Deliveries</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">
                    {{ $summary['sent'] }} sent · {{ $summary['failed'] }} fail · {{ $summary['skipped'] }} skip
                </span>
            </div>
        </div>

        {{-- Settings Form --}}
        <form wire:submit="save" class="kmd-tg-form">
            {{ $this->form }}

            @if ($this->verifiedBotSummary)
                <div class="kmd-tg-banner">
                    <span class="kmd-tg-badge is-ok">Verified</span>
                    <span>Connected bot: <strong>{{ $this->verifiedBotSummary }}</strong></span>
                </div>
            @endif

            @if (count($this->detectedChats) > 0)
                <div class="kmd-tg-panel">
                    <div class="kmd-tg-panel-head">
                        <div>
                            <h3 class="kmd-tg-panel-title">Detected Chats</h3>
                            <p class="kmd-tg-panel-sub">Click “Use” to populate Default Chat ID (and Topic ID if present), then Save Settings.</p>
                        </div>
                        <button type="button" wire:click="$set('detectedChats', [])" class="kmd-tg-mini-btn">
                            Dismiss
                        </button>
                    </div>
                    <div class="kmd-tg-chat-list">
                        @foreach ($this->detectedChats as $chat)
                            <div class="kmd-tg-chat-row">
                                <div class="kmd-tg-chat-info">
                                    <span class="kmd-tg-chat-title">
                                        {{ $chat['title'] }}
                                        @if ($chat['username'])
                                            <span class="kmd-tg-muted">{{ '@'.$chat['username'] }}</span>
                                        @endif
                                    </span>
                                    <span class="kmd-tg-chat-meta kmd-tg-mono">
                                        {{ $chat['type'] }} · ID: {{ $chat['id'] }}
                                        @if ($chat['thread_id'])
                                            · Topic: {{ $chat['thread_id'] }}
                                        @endif
                                    </span>
                                </div>
                                <button
                                    type="button"
                                    wire:click="useDetectedChat('{{ $chat['id'] }}', {{ $chat['thread_id'] ?? 'null' }})"
                                    class="kmd-tg-mini-btn is-primary"
                                >
                                    Use
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="kmd-tg-actions">
                <div class="kmd-tg-actions-left">
                    <x-filament::button
                        type="button"
                        color="gray"
                        wire:click="verifyBot"
                        wire:loading.attr="disabled"
                        wire:target="verifyBot"
                    >
                        Verify Bot
                    </x-filament::button>
                    <x-filament::button
                        type="button"
                        color="gray"
                        wire:click="detectChatId"
                        wire:loading.attr="disabled"
                        wire:target="detectChatId"
                    >
                        Detect Chat ID
                    </x-filament::button>
                </div>
                <div class="kmd-tg-actions-right">
                    <x-filament::button
                        type="button"
                        color="gray"
                        wire:click="sendTest"
                        wire:loading.attr="disabled"
                        wire:target="sendTest"
                    >
                        Send Test Message
                    </x-filament::button>
                    <x-filament::button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="save"
                    >
                        Save Settings
                    </x-filament::button>
                </div>
            </div>
        </form>

        {{-- Step-by-Step Setup Instructions --}}
        <section class="kmd-tg-panel">
            <div class="kmd-tg-panel-head">
                <div>
                    <h3 class="kmd-tg-panel-title">Setup Instructions</h3>
                    <p class="kmd-tg-panel-sub">Follow these steps to connect Telegram notifications in under two minutes.</p>
                </div>
                <span class="kmd-tg-badge">Guide</span>
            </div>

            <ol class="kmd-tg-steps">
                <li>
                    <span class="kmd-tg-step-num">1</span>
                    <div>
                        <p class="kmd-tg-step-title">Create a bot with @BotFather</p>
                        <p class="kmd-tg-step-text">
                            Open Telegram, search for <code>@BotFather</code>, send <code>/newbot</code>, pick a display name and a username ending in <code>bot</code>, then copy the HTTP API token (format: <code>123456789:AAH...</code>).
                        </p>
                    </div>
                </li>
                <li>
                    <span class="kmd-tg-step-num">2</span>
                    <div>
                        <p class="kmd-tg-step-title">Paste the token and verify</p>
                        <p class="kmd-tg-step-text">
                            Paste it into <strong>Bot Token</strong> above (stored encrypted in the database; never shown again in full). Click <strong>Verify Bot</strong> to confirm the bot responds with its username and ID.
                        </p>
                    </div>
                </li>
                <li>
                    <span class="kmd-tg-step-num">3</span>
                    <div>
                        <p class="kmd-tg-step-title">Start the bot or add it to a group / channel</p>
                        <p class="kmd-tg-step-text">
                            <strong>Personal chat:</strong> open your bot link in Telegram and press <strong>Start</strong> (or send <code>hi</code>).
                            <strong>Group:</strong> add the bot and post a message inside the group.
                            <strong>Channel:</strong> add the bot as an <strong>Administrator</strong> with <em>Post Messages</em> permission, then use <code>@channelusername</code> or its numeric <code>-100...</code> ID.
                        </p>
                    </div>
                </li>
                <li>
                    <span class="kmd-tg-step-num">4</span>
                    <div>
                        <p class="kmd-tg-step-title">Detect your Chat ID automatically</p>
                        <p class="kmd-tg-step-text">
                            Right after messaging the bot, click <strong>Detect Chat ID</strong> above. Pick your chat from the list with <strong>Use</strong>, then click <strong>Save Settings</strong>. Alternatively, get your personal ID from <code>@userinfobot</code>.
                        </p>
                    </div>
                </li>
                <li>
                    <span class="kmd-tg-step-num">5</span>
                    <div>
                        <p class="kmd-tg-step-title">Supergroup Topics / Thread ID (Optional)</p>
                        <p class="kmd-tg-step-text">
                            If your supergroup uses Topics, copy any message link inside that topic (e.g. <code>https://t.me/c/123456789/42</code>) — the trailing number (<code>42</code>) is the <strong>Topic / Thread ID</strong>.
                        </p>
                    </div>
                </li>
                <li>
                    <span class="kmd-tg-step-num">6</span>
                    <div>
                        <p class="kmd-tg-step-title">Send a test message</p>
                        <p class="kmd-tg-step-text">
                            Click <strong>Send Test Message</strong> — it delivers directly right now (no queue worker needed) and records the exact result in <strong>Recent Delivery Logs</strong> below.
                        </p>
                    </div>
                </li>
            </ol>

            <div class="kmd-tg-cli">
                <p class="kmd-tg-cli-title">Optional Production CLI &amp; .env Reference</p>
                <div class="kmd-tg-cli-grid">
                    <div>
                        <span class="kmd-tg-cli-label">.env fallback keys</span>
                        <code class="kmd-tg-code">TELEGRAM_BOT_TOKEN=123456:AAH...</code>
                        <code class="kmd-tg-code">TELEGRAM_DEFAULT_CHAT_ID=-1001234567890</code>
                    </div>
                    <div>
                        <span class="kmd-tg-cli-label">Background alerts &amp; digests</span>
                        <code class="kmd-tg-code">php artisan queue:work --queue=notifications</code>
                        <code class="kmd-tg-code">php artisan telegram:report</code>
                        <code class="kmd-tg-code">php artisan telegram:report --weekly</code>
                    </div>
                </div>
                <p class="kmd-tg-cli-note">
                    Note: Test messages send immediately. Real event alerts (contact form, subscribers, digests) use the <code>notifications</code> queue worker; daily (08:00) and weekly (Monday 08:00) digests require the Laravel scheduler (<code>schedule:run</code>).
                </p>
            </div>
        </section>

        {{-- Recent Delivery Logs --}}
        <section class="kmd-tg-panel">
            <div class="kmd-tg-panel-head">
                <div>
                    <h3 class="kmd-tg-panel-title">Recent Delivery Logs</h3>
                    <p class="kmd-tg-panel-sub">Latest 10 Telegram notification attempts (tokens are never logged).</p>
                </div>
                <button type="button" wire:click="$refresh" class="kmd-tg-mini-btn">
                    Refresh
                </button>
            </div>

            @if ($logs->isEmpty())
                <p class="kmd-tg-empty">No Telegram notifications recorded yet. Click “Send Test Message” above to create your first log entry.</p>
            @else
                <div class="kmd-tg-table-wrap">
                    <table class="kmd-tg-table">
                        <thead>
                            <tr>
                                <th>Event</th>
                                <th>Status</th>
                                <th>Recipient</th>
                                <th>Attempts</th>
                                <th>Result / Error</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr>
                                    <td>{{ ucwords(str_replace('_', ' ', $log->event)) }}</td>
                                    <td>
                                        <span class="kmd-tg-badge is-{{ $log->status }}">{{ ucfirst($log->status) }}</span>
                                    </td>
                                    <td class="kmd-tg-mono">{{ $log->recipient_ref }}</td>
                                    <td class="kmd-tg-mono">{{ $log->attempts }}</td>
                                    <td class="kmd-tg-result">
                                        @if ($log->error_message)
                                            <span class="kmd-tg-err">{{ $log->error_message }}</span>
                                        @elseif ($log->external_message_id)
                                            <span class="kmd-tg-mono">msg #{{ $log->external_message_id }}</span>
                                        @else
                                            <span class="kmd-tg-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="kmd-tg-mono kmd-tg-muted">{{ $log->created_at?->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
