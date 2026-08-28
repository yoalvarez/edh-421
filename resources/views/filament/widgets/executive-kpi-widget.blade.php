@php
    $columns       = $this->getColumns();
    $heading       = $this->getHeading();
    $description   = $this->getDescription();
    $filters       = $this->getFilters() ?? [];
    $currentFilter = $this->filter;
@endphp

<x-filament-widgets::widget class="fi-wi-stats-overview grid gap-y-4">

    {{-- Header: judul + custom styled dropdown filter --}}
    @if (filled($heading) || filled($description) || !empty($filters))
        <div class="flex flex-col gap-y-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                @if (filled($heading))
                    <h3 class="fi-wi-stats-overview-header-heading text-base font-semibold leading-6 text-gray-950 dark:text-white">
                        {{ $heading }}
                    </h3>
                @endif
                @if (filled($description))
                    <p class="fi-wi-stats-overview-header-description text-sm text-gray-500 dark:text-gray-400">
                        {{ $description }}
                    </p>
                @endif
            </div>

            @if (!empty($filters))
                <select
                    wire:model.live="filter"
                    class="block w-full max-w-xs rounded-md border-gray-300 py-1.5 pl-3 pr-10 text-sm focus:border-primary-500 focus:outline-none focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300"
                >
                    @foreach ($filters as $value => $label)
                        <option value="{{ $value }}">
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            @endif
        </div>
    @endif

    {{-- Stats Cards --}}
    <div
        @if ($pollingInterval = $this->getPollingInterval())
            wire:poll.{{ $pollingInterval }}
        @endif
        @class([
            'fi-wi-stats-overview-stats-ctn grid gap-6',
            'md:grid-cols-1'                => $columns === 1,
            'md:grid-cols-2'                => $columns === 2,
            'md:grid-cols-3'                => $columns === 3,
            'md:grid-cols-2 xl:grid-cols-4' => $columns === 4,
        ])
    >
        @foreach ($this->getCachedStats() as $stat)
            {{ $stat }}
        @endforeach
    </div>

</x-filament-widgets::widget>
