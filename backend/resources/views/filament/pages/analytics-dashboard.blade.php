<x-filament-panels::page>
    <div class="kmd-ana-grid">
        <div class="kmd-ana-card">
            <div class="kmd-ana-label">
                <span class="kmd-ana-dot" aria-hidden="true"></span>
                Realtime (5m)
            </div>
            <div class="kmd-ana-value">{{ $realtimeVisitors }}</div>
        </div>
        <div class="kmd-ana-card">
            <div class="kmd-ana-label">Visitors (30d)</div>
            <div class="kmd-ana-value">{{ $visitors }}</div>
        </div>
        <div class="kmd-ana-card">
            <div class="kmd-ana-label">Sessions (30d)</div>
            <div class="kmd-ana-value">{{ $sessions }}</div>
        </div>
        <div class="kmd-ana-card">
            <div class="kmd-ana-label">Pageviews (30d)</div>
            <div class="kmd-ana-value">{{ $pageviews }}</div>
        </div>
        <div class="kmd-ana-card">
            <div class="kmd-ana-label">Engaged Rate</div>
            <div class="kmd-ana-value">{{ $engagedRate }}%</div>
        </div>
    </div>

    <div class="kmd-ana-panel">
        <h2 class="kmd-ana-panel-title">Top Pages (30 Days)</h2>
        <div class="kmd-ana-list">
            @forelse ($topPages as $row)
                <div class="kmd-ana-row">
                    <span class="kmd-ana-path">{{ $row['path'] }}</span>
                    <span class="kmd-ana-count">{{ $row['views'] }} views</span>
                </div>
            @empty
                <p class="kmd-ana-empty">No pageviews recorded yet.</p>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>
