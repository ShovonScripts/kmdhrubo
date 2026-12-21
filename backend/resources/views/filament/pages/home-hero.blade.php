<x-filament-panels::page>
    @php
        $summary = $this->getStatusSummary();
    @endphp

    <div class="kmd-tg-wrap">
        <div class="kmd-tg-stats">
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Active Preset</span>
                <span class="kmd-tg-stat-val">{{ $summary['preset_label'] }}</span>
                <span class="kmd-tg-chat-meta">
                    <span class="kmd-tg-dot {{ $summary['is_enabled'] ? 'is-on' : 'is-off' }}" style="display:inline-block;vertical-align:middle;margin-right:0.25rem;"></span>
                    {{ $summary['is_enabled'] ? 'Visible on homepage' : 'Hidden' }}
                </span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Headline</span>
                <span class="kmd-tg-stat-val" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    {{ $summary['headline'] }}
                </span>
                <span class="kmd-tg-chat-meta">Primary display title</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Hero Image</span>
                <span class="kmd-tg-stat-val">{{ $summary['image_source'] }}</span>
                <span class="kmd-tg-chat-meta">Mode: {{ $summary['image_mode'] }}</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Primary CTA</span>
                <span class="kmd-tg-stat-val kmd-tg-mono" style="font-size:0.82rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    {{ $summary['primary_cta'] }}
                </span>
                <span class="kmd-tg-chat-meta">Main hero button</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Secondary CTA</span>
                <span class="kmd-tg-stat-val kmd-tg-mono" style="font-size:0.82rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    {{ $summary['secondary_cta'] }}
                </span>
                <span class="kmd-tg-chat-meta">Secondary hero button</span>
            </div>
        </div>

        <form wire:submit="save" class="kmd-tg-form">
            {{ $this->form }}

            <div class="kmd-tg-actions">
                <div class="kmd-tg-actions-left">
                    <a
                        href="{{ $summary['home_page_edit_url'] }}"
                        class="kmd-tg-mini-btn"
                        style="height:2.4rem;text-decoration:none;"
                    >
                        All Home Sections
                    </a>
                    <a
                        href="{{ $summary['frontend_url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="kmd-tg-mini-btn"
                        style="height:2.4rem;gap:0.35rem;text-decoration:none;"
                    >
                        <span>View Live Homepage</span>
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
                        Save Home Hero
                    </x-filament::button>
                </div>
            </div>
        </form>

        @if ($summary['image_url'])
            <section class="kmd-tg-panel">
                <div class="kmd-tg-panel-head">
                    <div>
                        <h3 class="kmd-tg-panel-title">Current Hero Image Preview</h3>
                        <p class="kmd-tg-panel-sub">Source: {{ $summary['image_source'] }} · Mode: {{ $summary['image_mode'] }}</p>
                    </div>
                </div>
                <div style="margin-top:0.75rem;display:flex;justify-content:center;">
                    <img
                        src="{{ $summary['image_url'] }}"
                        alt="Hero image preview"
                        style="max-height:280px;border-radius:0.75rem;border:1px solid var(--kmd-admin-border);object-fit:contain;"
                    />
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
