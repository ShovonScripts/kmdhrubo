<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end gap-3">
            <x-filament::button type="button" color="gray" wire:click="sendTest">
                Send Test Message
            </x-filament::button>
            <x-filament::button type="submit">
                Save Preferences
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
