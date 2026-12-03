<x-filament-panels::page>
    {{ $this->reportInfolist }}

    <form wire:submit="save" class="fi-sc-form">
        {{ $this->form }}

        <x-filament::actions
            :actions="$this->getFormActions()"
        />
    </form>
</x-filament-panels::page>
