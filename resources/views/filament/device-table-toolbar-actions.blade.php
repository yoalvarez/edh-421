<x-filament::button
    size="sm"
    color="gray"
    icon="heroicon-o-arrow-down-tray"
    wire:click="mountTableAction('export')"
>
    Ekspor
</x-filament::button>

<x-filament::button
    size="sm"
    color="gray"
    icon="heroicon-o-arrow-up-tray"
    wire:click="mountTableAction('import')"
>
    Impor
</x-filament::button>
