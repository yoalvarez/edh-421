<x-filament-widgets::widget>
    <x-filament::card>
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold tracking-tight text-gray-900 dark:text-white">
                📚 Artikel Terbaru
            </h3>
        </div>
        
        @if($articles->isEmpty())
            <div class="text-center py-6 text-gray-500">
                <p>Belum ada artikel bantuan yang tersedia.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($articles as $article)
                    <div wire:click="mountAction('viewArticle', { id: {{ $article->id }} })" class="cursor-pointer block p-4 rounded-xl border border-gray-200 dark:border-gray-700 hover:border-primary-500 hover:shadow-md transition-all dark:bg-gray-800">
                        <div class="flex flex-col h-full">
                            <h4 class="font-semibold text-gray-900 dark:text-white line-clamp-2 mb-2">{{ $article->title }}</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400 line-clamp-2 mb-4">{{ Str::limit(strip_tags($article->content), 100) }}</p>
                            <div class="mt-auto flex items-center justify-between text-xs text-gray-400">
                                <span class="flex items-center gap-1">
                                    <x-heroicon-s-hand-thumb-up class="w-3 h-3 text-primary-500" />
                                    {{ $article->helpful_votes_count ?? 0 }} Terbantu
                                </span>
                                <span>{{ $article->published_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::card>
    
    <x-filament-actions::modals />
</x-filament-widgets::widget>
