<x-filament-widgets::widget class="fi-wi-table">

    {{-- Custom header: judul + dropdown filter periode --}}
    <div class="flex flex-col gap-y-3 px-4 pt-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div class="flex items-center gap-x-2">
            <x-filament::icon icon="heroicon-o-trophy" class="h-5 w-5 text-warning-500" />
            <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">
                Peringkat Kinerja Tim IT
            </h3>
        </div>

        <select
            wire:model.live="period"
            class="block w-full max-w-xs rounded-md border-gray-300 py-1.5 pl-3 pr-10 text-sm focus:border-primary-500 focus:outline-none focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300"
        >
            @foreach ($this->periodOptions() as $value => $label)
                <option value="{{ $value }}">
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </div>

    {{-- Table --}}
    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\Widgets\View\WidgetsRenderHook::TABLE_WIDGET_START, scopes: static::class) }}
    {{ $this->table }}
    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\Widgets\View\WidgetsRenderHook::TABLE_WIDGET_END, scopes: static::class) }}

</x-filament-widgets::widget>
