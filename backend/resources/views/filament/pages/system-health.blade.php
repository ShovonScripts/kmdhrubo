<x-filament-panels::page>
    <div class="divide-y divide-gray-200 border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
        @foreach ($checks as $check)
            <div class="flex items-center justify-between px-5 py-4">
                <div>
                    <p class="text-sm font-medium">{{ $check['name'] }}</p>
                    <p class="text-xs text-gray-500">{{ $check['detail'] }}</p>
                </div>
                <span class="border px-2.5 py-0.5 text-xs font-medium uppercase">
                    {{ $check['status'] }}
                </span>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
