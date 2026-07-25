<x-filament-widgets::widget>
    <div class="flex items-center justify-between rounded-2xl bg-success-50 dark:bg-success-900/20 p-4 shadow-sm border border-success-200 dark:border-success-800">
        <div class="flex items-center gap-3">
            <div class="relative flex h-3 w-3">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-success-400 opacity-75"></span>
              <span class="relative inline-flex rounded-full h-3 w-3 bg-success-500"></span>
            </div>
            <p class="text-sm font-medium text-success-800 dark:text-success-400">
                Semua sistem IT beroperasi normal.
            </p>
        </div>
        <div class="hidden sm:block">
            <span class="text-xs text-success-600 dark:text-success-500">
                Diperbarui: {{ now()->format('H:i') }} WIB
            </span>
        </div>
    </div>
</x-filament-widgets::widget>
