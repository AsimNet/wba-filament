<x-filament-panels::page>
    <form wire:submit="send">
        {{ $this->form }}

        <div class="fi-form-actions mt-6">
            <x-filament::button type="submit" color="primary">
                {{ __('wba-filament::send_message.actions.send') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
