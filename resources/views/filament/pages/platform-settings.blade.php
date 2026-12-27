<x-filament-panels::page>
    <form wire:submit="save" class="sd-settings">
        {{ $this->form }}

        <x-filament::button type="submit">{{ __('settings.save') }}</x-filament::button>
    </form>
</x-filament-panels::page>
