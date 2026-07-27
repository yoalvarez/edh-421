<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex items-start gap-x-4">
            @php
                $colorClasses = match($color) {
                    'danger' => 'bg-danger-100 text-danger-600 dark:bg-danger-500/20 dark:text-danger-400',
                    'warning' => 'bg-warning-100 text-warning-600 dark:bg-warning-500/20 dark:text-warning-400',
                    'success' => 'bg-success-100 text-success-600 dark:bg-success-500/20 dark:text-success-400',
                    'info' => 'bg-info-100 text-info-600 dark:bg-info-500/20 dark:text-info-400',
                    default => 'bg-gray-100 text-gray-600 dark:bg-gray-500/20 dark:text-gray-400',
                };
            @endphp
            
            <div class="rounded-full p-3 {{ $colorClasses }}">
                <x-filament::icon
                    :icon="$icon"
                    class="h-8 w-8"
                />
            </div>

            <div class="flex flex-col gap-y-2">
                <h2 class="text-xl font-bold tracking-tight text-gray-950 dark:text-white">
                    Executive AI Insights & Recommendations
                </h2>
                
                <div class="text-sm leading-6 text-gray-500 dark:text-gray-400">
                    <p class="mb-2"><strong>Analisis Root Cause:</strong> {!! Str::markdown($insight) !!}</p>
                    <p class="mb-0 text-primary-600 dark:text-primary-400"><strong>💡 Tindakan Manajerial:</strong> {!! Str::markdown($recommendation) !!}</p>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
