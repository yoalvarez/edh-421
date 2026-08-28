<x-filament-widgets::widget>
    <x-filament::section>

        {{-- Header: Judul + Period Selector --}}
        <div class="flex flex-col gap-y-4 sm:flex-row sm:items-center sm:justify-between mb-5">
            <div class="flex items-center gap-x-3">
                <div class="rounded-full bg-primary-100 p-2.5 text-primary-600 dark:bg-primary-500/20 dark:text-primary-400">
                    <x-filament::icon icon="heroicon-o-light-bulb" class="h-6 w-6" />
                </div>
                <div>
                    <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">
                        Executive Insights &amp; Recommendations
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Analisis otomatis top 3 kategori tiket · <strong>{{ $periodLabel }}</strong>
                    </p>
                </div>
            </div>

            {{-- Period Dropdown --}}
            <div class="flex items-center gap-x-2">
                <span class="text-xs text-gray-500 dark:text-gray-400">Periode:</span>
                <div class="flex flex-wrap gap-1">
                    @foreach ($periodOptions as $key => $label)
                        <button
                            wire:click="$set('period', '{{ $key }}')"
                            class="rounded-full px-3 py-1 text-xs font-medium transition-colors
                                {{ $currentPeriod === $key
                                    ? 'bg-primary-600 text-white dark:bg-primary-500'
                                    : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- State: no data --}}
        @if ($noData)
            <div class="flex flex-col items-center justify-center py-8 text-center text-gray-400 dark:text-gray-500">
                <x-filament::icon icon="heroicon-o-inbox" class="mb-3 h-10 w-10 opacity-40" />
                <p class="text-sm font-medium">Belum ada data tiket untuk periode ini.</p>
                <p class="text-xs mt-1">Pantau terus dashboard ini setelah data masuk.</p>
            </div>

        @else
            {{-- Grid Multi-Insight --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-{{ count($insights) > 2 ? '3' : count($insights) }}">
                @foreach ($insights as $index => $item)
                    @php
                        $colorMap = [
                            'danger'  => ['bg' => 'bg-danger-50 dark:bg-danger-500/10',   'border' => 'border-danger-200 dark:border-danger-500/30',  'icon' => 'bg-danger-100 text-danger-600 dark:bg-danger-500/20 dark:text-danger-400',  'badge' => 'bg-danger-100 text-danger-700 dark:bg-danger-500/20 dark:text-danger-300'],
                            'warning' => ['bg' => 'bg-warning-50 dark:bg-warning-500/10', 'border' => 'border-warning-200 dark:border-warning-500/30', 'icon' => 'bg-warning-100 text-warning-600 dark:bg-warning-500/20 dark:text-warning-400', 'badge' => 'bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-300'],
                            'info'    => ['bg' => 'bg-info-50 dark:bg-info-500/10',       'border' => 'border-info-200 dark:border-info-500/30',       'icon' => 'bg-info-100 text-info-600 dark:bg-info-500/20 dark:text-info-400',          'badge' => 'bg-info-100 text-info-700 dark:bg-info-500/20 dark:text-info-300'],
                            'success' => ['bg' => 'bg-success-50 dark:bg-success-500/10', 'border' => 'border-success-200 dark:border-success-500/30', 'icon' => 'bg-success-100 text-success-600 dark:bg-success-500/20 dark:text-success-400', 'badge' => 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-300'],
                            'primary' => ['bg' => 'bg-primary-50 dark:bg-primary-500/10', 'border' => 'border-primary-200 dark:border-primary-500/30', 'icon' => 'bg-primary-100 text-primary-600 dark:bg-primary-500/20 dark:text-primary-400', 'badge' => 'bg-primary-100 text-primary-700 dark:bg-primary-500/20 dark:text-primary-300'],
                            'gray'    => ['bg' => 'bg-gray-50 dark:bg-gray-500/10',       'border' => 'border-gray-200 dark:border-gray-500/30',       'icon' => 'bg-gray-100 text-gray-600 dark:bg-gray-500/20 dark:text-gray-400',          'badge' => 'bg-gray-100 text-gray-700 dark:bg-gray-500/20 dark:text-gray-300'],
                        ];
                        $colors = $colorMap[$item['color']] ?? $colorMap['gray'];
                        $rankLabels = ['#1 Tertinggi', '#2 Kedua', '#3 Ketiga'];
                    @endphp

                    <div class="rounded-xl border p-4 {{ $colors['bg'] }} {{ $colors['border'] }} flex flex-col gap-y-3">

                        {{-- Rank badge + icon --}}
                        <div class="flex items-center justify-between">
                            <div class="rounded-full p-2 {{ $colors['icon'] }}">
                                <x-filament::icon :icon="$item['icon']" class="h-5 w-5" />
                            </div>
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $colors['badge'] }}">
                                {{ $rankLabels[$index] ?? "#".($index+1) }}
                            </span>
                        </div>

                        {{-- Category label + ticket count --}}
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                {{ $item['label'] }}
                            </p>
                            <div class="flex items-baseline gap-x-2 mt-0.5">
                                <span class="text-2xl font-bold text-gray-900 dark:text-white">
                                    {{ number_format($item['total']) }}
                                </span>
                                <span class="text-sm text-gray-500 dark:text-gray-400">tiket</span>

                                {{-- Delta badge --}}
                                @if ($item['delta'] !== null)
                                    <span class="text-xs font-medium {{ $item['delta'] > 0 ? 'text-danger-600 dark:text-danger-400' : 'text-success-600 dark:text-success-400' }}">
                                        {{ $item['delta'] > 0 ? '↑' : '↓' }} {{ abs($item['delta']) }}%
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Divider --}}
                        <hr class="border-gray-200 dark:border-gray-700">

                        {{-- Recommendation --}}
                        <div>
                            <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                💡 Tindakan Manajerial
                            </p>
                            <p class="text-xs leading-5 text-gray-500 dark:text-gray-400">
                                {!! Str::markdown($item['recommendation']) !!}
                            </p>
                        </div>

                    </div>
                @endforeach
            </div>
        @endif

    </x-filament::section>
</x-filament-widgets::widget>
