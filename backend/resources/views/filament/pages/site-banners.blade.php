<x-filament-panels::page>
    @php
        $summary = $this->getStatusSummary();
    @endphp

    <div class="kmd-tg-wrap">
        <div class="kmd-tg-stats">
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Banner Slots</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">{{ $summary['total_slots'] }}</span>
                <span class="kmd-tg-chat-meta">Homepage, pages &amp; top bar</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Active Banners</span>
                <span class="kmd-tg-stat-val">
                    <span class="kmd-tg-dot {{ $summary['active_count'] > 0 ? 'is-on' : 'is-off' }}" style="display:inline-block;vertical-align:middle;margin-right:0.35rem;"></span>
                    {{ $summary['active_count'] }}
                </span>
                <span class="kmd-tg-chat-meta">Currently visible on site</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Uploaded Images</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">{{ $summary['images_count'] }}</span>
                <span class="kmd-tg-chat-meta">Slots with media assigned</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Popup Banner</span>
                <span class="kmd-tg-stat-val">
                    <span class="kmd-tg-dot {{ $summary['popup_enabled'] ? 'is-on' : 'is-off' }}" style="display:inline-block;vertical-align:middle;margin-right:0.35rem;"></span>
                    {{ $summary['popup_enabled'] ? 'Active' : 'Disabled' }}
                </span>
                <span class="kmd-tg-chat-meta">
                    <a href="{{ $summary['popup_url'] }}" style="text-decoration:underline;">Manage Popup →</a>
                </span>
            </div>
        </div>

        <form wire:submit="save" class="kmd-tg-form">
            {{ $this->form }}

            <div class="kmd-tg-actions">
                <div class="kmd-tg-actions-left">
                    <a
                        href="{{ $summary['hero_url'] }}"
                        class="kmd-tg-mini-btn"
                        style="height:2.4rem;text-decoration:none;"
                    >
                        Home Hero Image
                    </a>
                    <a
                        href="{{ $summary['popup_url'] }}"
                        class="kmd-tg-mini-btn"
                        style="height:2.4rem;text-decoration:none;"
                    >
                        Popup Banner
                    </a>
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
                        Save All Banners
                    </x-filament::button>
                </div>
            </div>
        </form>

        @if (count($summary['previews']) > 0)
            <section class="kmd-tg-panel">
                <div class="kmd-tg-panel-head">
                    <div>
                        <h3 class="kmd-tg-panel-title">Assigned Banner Previews</h3>
                        <p class="kmd-tg-panel-sub">All slots that currently have an image uploaded and served via <code>/api/v1/site</code>.</p>
                    </div>
                </div>
                <div style="margin-top:0.85rem;display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:0.85rem;">
                    @foreach ($summary['previews'] as $preview)
                        <div style="border:1px solid var(--kmd-admin-border);border-radius:0.75rem;overflow:hidden;background:rgba(255,255,255,0.02);">
                            <div style="aspect-ratio:16/6;overflow:hidden;background:#0a0a0a;">
                                <img
                                    src="{{ $preview['url'] }}"
                                    alt="{{ $preview['label'] }}"
                                    style="width:100%;height:100%;object-fit:cover;display:block;"
                                />
                            </div>
                            <div style="padding:0.65rem 0.75rem;display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                                <div style="min-width:0;">
                                    <div style="font-size:0.8rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $preview['label'] }}</div>
                                    <div style="font-size:0.7rem;opacity:0.65;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $preview['route'] }}</div>
                                </div>
                                <span style="font-size:0.68rem;font-weight:600;padding:0.15rem 0.45rem;border-radius:999px;border:1px solid var(--kmd-admin-border);opacity:{{ $preview['enabled'] ? '1' : '0.55' }};">
                                    {{ $preview['enabled'] ? 'Live' : 'Off' }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
