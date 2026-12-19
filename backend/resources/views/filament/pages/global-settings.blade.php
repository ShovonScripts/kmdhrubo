<x-filament-panels::page>
    @php
        $summary = $this->getStatusSummary();
    @endphp

    <div class="kmd-tg-wrap">
        {{-- Live Site Settings Overview Strip --}}
        <div class="kmd-tg-stats">
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Site Identity</span>
                <span class="kmd-tg-stat-val">
                    {{ $summary['site_name'] }}
                </span>
                <span class="kmd-tg-chat-meta kmd-tg-mono">{{ $summary['timezone'] }}</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Public Contact</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">
                    {{ $summary['public_email'] !== '' ? $summary['public_email'] : 'Not set' }}
                </span>
                <span class="kmd-tg-chat-meta">{{ $summary['category_count'] }} inquiry categor{{ $summary['category_count'] === 1 ? 'y' : 'ies' }}</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Active Modules</span>
                <span class="kmd-tg-stat-val">{{ $summary['features_label'] }}</span>
                <span class="kmd-tg-chat-meta">
                    <span class="kmd-tg-dot {{ $summary['robots_index'] ? 'is-on' : 'is-off' }}" style="display:inline-block;vertical-align:middle;margin-right:0.25rem;"></span>
                    {{ $summary['robots_index'] ? 'Search indexing ON' : 'Noindex (Staging)' }}
                </span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Analytics &amp; Privacy</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">Retain {{ $summary['retention_days'] }}d</span>
                <span class="kmd-tg-chat-meta">DNT / GPC: {{ $summary['respect_dnt'] ? 'Respected' : 'Ignored' }}</span>
            </div>
        </div>

        {{-- Settings Form --}}
        <form wire:submit="save" class="kmd-tg-form">
            {{ $this->form }}

            <div class="kmd-tg-actions">
                <div class="kmd-tg-actions-left">
                    <x-filament::button
                        type="button"
                        color="gray"
                        wire:click="syncFrontend"
                        wire:loading.attr="disabled"
                        wire:target="syncFrontend"
                    >
                        Sync Frontend Cache
                    </x-filament::button>
                    <a
                        href="{{ $summary['frontend_url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="kmd-tg-mini-btn"
                        style="height:2.4rem;gap:0.35rem;text-decoration:none;"
                    >
                        <span>View Live Site</span>
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M7 17L17 7" />
                            <path d="M7 7h10v10" />
                        </svg>
                    </a>
                </div>
                <div class="kmd-tg-actions-right">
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

        {{-- Wiring & Maintenance Notes --}}
        <section class="kmd-tg-panel">
            <div class="kmd-tg-panel-head">
                <div>
                    <h3 class="kmd-tg-panel-title">Frontend Sync &amp; Quick Reference</h3>
                    <p class="kmd-tg-panel-sub">How these global settings map directly to your Next.js public site and background maintenance tasks.</p>
                </div>
                <a href="{{ $summary['telegram_url'] }}" class="kmd-tg-mini-btn" style="text-decoration:none;">
                    Telegram Settings
                </a>
            </div>

            <div class="kmd-tg-cli-grid">
                <div>
                    <span class="kmd-tg-cli-label">Automatic cache sync on Save</span>
                    <p class="kmd-tg-step-text">
                        Every save clears Laravel’s <code>settings:all</code> cache and pings Next.js <code>/api/revalidate</code> for <code>settings</code>, <code>home</code>, and <code>menus</code> so updated branding, SEO tags, and contact categories appear immediately.
                    </p>
                </div>
                <div>
                    <span class="kmd-tg-cli-label">Title Template &amp; Indexing</span>
                    <p class="kmd-tg-step-text">
                        Keep <code>%s</code> inside <strong>Title Template</strong> (e.g. <code>%s — KM Dhrubo</code>). Toggle <strong>Allow Search Engine Indexing</strong> off only on staging or private preview deployments.
                    </p>
                </div>
                <div>
                    <span class="kmd-tg-cli-label">Analytics cleanup command</span>
                    <code class="kmd-tg-code">php artisan analytics:purge</code>
                    <code class="kmd-tg-code">php artisan analytics:rollup</code>
                </div>
            </div>
        </section>
    </div>
</x-filament-panels::page>
