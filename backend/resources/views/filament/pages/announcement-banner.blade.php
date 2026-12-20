<x-filament-panels::page>
    @php
        $summary = $this->getStatusSummary();
    @endphp

    <div class="kmd-tg-wrap">
        <div class="kmd-tg-stats">
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Banner Status</span>
                <span class="kmd-tg-stat-val">
                    <span class="kmd-tg-dot {{ $summary['enabled'] ? 'is-on' : 'is-off' }}" style="display:inline-block;vertical-align:middle;margin-right:0.35rem;"></span>
                    {{ $summary['enabled'] ? 'Active' : 'Disabled' }}
                </span>
                <span class="kmd-tg-chat-meta">Shown once per browser session</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Banner Image</span>
                <span class="kmd-tg-stat-val">{{ $summary['has_image'] ? 'Selected' : 'Not set' }}</span>
                <span class="kmd-tg-chat-meta">Required to display popup</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Hyperlink</span>
                <span class="kmd-tg-stat-val kmd-tg-mono" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    {{ $summary['link_url'] !== '' ? $summary['link_url'] : 'None' }}
                </span>
                <span class="kmd-tg-chat-meta">{{ $summary['open_in_new_tab'] ? 'Opens in new tab' : 'Opens in same tab' }}</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Campaign Version</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">#{{ $summary['version'] }}</span>
                <span class="kmd-tg-chat-meta">Auto-bumps on image/link change</span>
            </div>
        </div>

        <form wire:submit="save" class="kmd-tg-form">
            {{ $this->form }}

            <div class="kmd-tg-actions">
                <div class="kmd-tg-actions-left">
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
                        Save Popup Banner
                    </x-filament::button>
                </div>
            </div>
        </form>

        @if ($summary['image_url'])
            <section class="kmd-tg-panel">
                <div class="kmd-tg-panel-head">
                    <div>
                        <h3 class="kmd-tg-panel-title">Current Banner Preview</h3>
                        <p class="kmd-tg-panel-sub">Active popup image served via <code>/api/v1/site</code>.</p>
                    </div>
                </div>
                <div style="margin-top:0.75rem;display:flex;justify-content:center;">
                    <img
                        src="{{ $summary['image_url'] }}"
                        alt="Popup banner preview"
                        style="max-height:320px;border-radius:0.75rem;border:1px solid var(--kmd-admin-border);object-fit:contain;"
                    />
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
