<x-filament-panels::page>
    <div class="max-w-md space-y-6">
        @if ($pendingSecret)
            <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                <p class="text-sm font-medium">Set up Two-Factor Authentication</p>
                <p class="mt-2 text-xs text-gray-600 dark:text-gray-400">
                    Add this secret key to your authenticator app (Google Authenticator, 1Password, Authy):
                </p>
                <code class="mt-2 block break-all rounded bg-gray-100 p-2 font-mono text-xs dark:bg-gray-800">
                    {{ $pendingSecret }}
                </code>
            </div>
        @else
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Enter the 6-digit code from your authenticator app to continue.
            </p>
        @endif

        <form wire:submit="verify" class="space-y-4">
            {{ $this->form }}

            <x-filament::button type="submit">
                Verify Code
            </x-filament::button>
        </form>
    </div>
</x-filament-panels::page>
