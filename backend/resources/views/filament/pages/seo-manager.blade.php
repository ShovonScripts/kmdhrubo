<x-filament-panels::page>
    @php
        $overview = $this->getOverview();
    @endphp

    <div class="kmd-tg-wrap">
        {{-- SEO Health Overview Strip --}}
        <div class="kmd-tg-stats">
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Search Indexing</span>
                <span class="kmd-tg-stat-val">
                    <span class="kmd-tg-dot {{ $overview['robots_index'] ? 'is-on' : 'is-off' }}" style="display:inline-block;vertical-align:middle;margin-right:0.35rem;"></span>
                    {{ $overview['robots_index'] ? 'Indexable' : 'Noindex' }}
                </span>
                <span class="kmd-tg-chat-meta">Global robots policy</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Sitemap URLs</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">{{ $overview['sitemap_total'] }}</span>
                <span class="kmd-tg-chat-meta">Live published endpoints</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Custom SEO Meta</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">{{ $overview['configured_count'] }} / {{ $overview['audit_total'] }}</span>
                <span class="kmd-tg-chat-meta">Pages &amp; recent posts complete</span>
            </div>
            <div class="kmd-tg-stat">
                <span class="kmd-tg-stat-label">Active Redirects</span>
                <span class="kmd-tg-stat-val kmd-tg-mono">{{ $overview['active_redirects'] }}</span>
                <span class="kmd-tg-chat-meta">301 / 302 / 410 rules</span>
            </div>
        </div>

        {{-- Global SEO & Social Form --}}
        <form wire:submit="save" class="kmd-tg-form">
            {{ $this->form }}

            <div class="kmd-tg-actions">
                <div class="kmd-tg-actions-left">
                    <x-filament::button
                        type="button"
                        color="gray"
                        wire:click="syncSitemap"
                        wire:loading.attr="disabled"
                        wire:target="syncSitemap"
                    >
                        Sync Sitemap &amp; SEO
                    </x-filament::button>
                    <a
                        href="{{ $overview['redirects_url'] }}"
                        class="kmd-tg-mini-btn"
                        style="height:2.4rem;text-decoration:none;"
                    >
                        Manage Redirects
                    </a>
                    <a
                        href="{{ $overview['frontend_url'] }}/sitemap.xml"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="kmd-tg-mini-btn"
                        style="height:2.4rem;gap:0.35rem;text-decoration:none;"
                    >
                        <span>sitemap.xml</span>
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M7 17L17 7" />
                            <path d="M7 7h10v10" />
                        </svg>
                    </a>
                    <a
                        href="{{ $overview['frontend_url'] }}/robots.txt"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="kmd-tg-mini-btn"
                        style="height:2.4rem;gap:0.35rem;text-decoration:none;"
                    >
                        <span>robots.txt</span>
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
                        Save SEO Settings
                    </x-filament::button>
                </div>
            </div>
        </form>

        {{-- Per-Content SEO Audit & Quick Editor --}}
        <section class="kmd-tg-panel">
            <div class="kmd-tg-panel-head">
                <div>
                    <h3 class="kmd-tg-panel-title">Content SEO Audit &amp; Quick Editor</h3>
                    <p class="kmd-tg-panel-sub">Review and edit custom meta titles, descriptions, canonical URLs, and indexing flags for pages and recent posts.</p>
                </div>
            </div>

            <div style="margin-top:1rem;overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:0.85rem;">
                    <thead>
                        <tr style="border-bottom:1px solid var(--kmd-admin-border);text-align:left;font-size:0.72rem;text-transform:uppercase;letter-spacing:0.08em;opacity:0.65;">
                            <th style="padding:0.65rem 0.75rem;">Content</th>
                            <th style="padding:0.65rem 0.75rem;">Meta Title</th>
                            <th style="padding:0.65rem 0.75rem;">Meta Description</th>
                            <th style="padding:0.65rem 0.75rem;">Index</th>
                            <th style="padding:0.65rem 0.75rem;text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($overview['audit_items'] as $item)
                            <tr style="border-bottom:1px solid var(--kmd-admin-border);">
                                <td style="padding:0.75rem;">
                                    <div style="font-weight:500;">{{ $item['title'] }}</div>
                                    <div class="kmd-tg-mono" style="font-size:0.72rem;opacity:0.65;">
                                        {{ $item['type_label'] }} · {{ $item['slug'] }}
                                    </div>
                                </td>
                                <td style="padding:0.75rem;max-width:220px;">
                                    @if (filled($item['meta_title']))
                                        <span>{{ \Illuminate\Support\Str::limit($item['meta_title'], 48) }}</span>
                                    @else
                                        <span style="opacity:0.5;font-style:italic;">Using default template</span>
                                    @endif
                                </td>
                                <td style="padding:0.75rem;max-width:260px;">
                                    @if (filled($item['meta_description']))
                                        <span>{{ \Illuminate\Support\Str::limit($item['meta_description'], 64) }}</span>
                                    @else
                                        <span style="opacity:0.5;font-style:italic;">Using fallback description</span>
                                    @endif
                                </td>
                                <td style="padding:0.75rem;">
                                    <span class="kmd-tg-dot {{ $item['robots_index'] ? 'is-on' : 'is-off' }}" style="display:inline-block;vertical-align:middle;margin-right:0.3rem;"></span>
                                    <span>{{ $item['robots_index'] ? 'Index' : 'Noindex' }}</span>
                                </td>
                                <td style="padding:0.75rem;text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;gap:0.4rem;">
                                        {{ ($this->editSeoAction)(['type' => $item['type'], 'id' => $item['id']]) }}
                                        <a
                                            href="{{ $item['edit_url'] }}"
                                            class="kmd-tg-mini-btn"
                                            style="text-decoration:none;"
                                        >
                                            Open
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
