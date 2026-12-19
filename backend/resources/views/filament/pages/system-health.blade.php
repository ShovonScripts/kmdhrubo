<x-filament-panels::page>
    <div class="kmd-health-panel">
        @foreach ($checks as $check)
            <div class="kmd-health-row">
                <div>
                    <p class="kmd-health-name">{{ $check['name'] }}</p>
                    <p class="kmd-health-detail">{{ $check['detail'] }}</p>
                </div>
                <span class="kmd-health-badge {{ $check['status'] === 'ok' ? 'is-ok' : 'is-warn' }}">
                    {{ $check['status'] }}
                </span>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
