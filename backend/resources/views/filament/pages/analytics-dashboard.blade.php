<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs uppercase tracking-wider text-gray-500">Realtime (5m)</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums">{{ $realtimeVisitors }}</p>
        </div>
        <div class="border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs uppercase tracking-wider text-gray-500">Visitors (30d)</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums">{{ $visitors }}</p>
        </div>
        <div class="border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs uppercase tracking-wider text-gray-500">Sessions (30d)</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums">{{ $sessions }}</p>
        </div>
        <div class="border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs uppercase tracking-wider text-gray-500">Pageviews (30d)</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums">{{ $pageviews }}</p>
        </div>
        <div class="border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs uppercase tracking-wider text-gray-500">Engaged Rate</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums">{{ $engagedRate }}%</p>
        </div>
    </div>

    <div class="mt-6 border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
        <h2 class="text-sm font-medium uppercase tracking-wider text-gray-500">Top Pages (30d)</h2>
        <div class="mt-4 divide-y divide-gray-200 dark:divide-gray-800">
            @forelse ($topPages as $row)
                <div class="flex items-center justify-between py-2 text-sm">
                    <span class="font-mono">{{ $row['path'] }}</span>
                    <span class="tabular-nums font-medium">{{ $row['views'] }}</span>
                </div>
            @empty
                <p class="py-4 text-sm text-gray-500">No pageviews recorded yet.</p>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>
