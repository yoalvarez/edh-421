<x-filament-widgets::widget>
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary-600 via-primary-500 to-indigo-600 p-8 text-white shadow-lg dark:from-primary-900 dark:via-primary-800 dark:to-indigo-900">
        <!-- Background Decorative Elements -->
        <div class="absolute -right-10 -top-24 opacity-20">
            <svg width="300" height="300" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
                <path fill="#ffffff" d="M42.7,-73.4C56.5,-67.2,69.5,-57.4,78.8,-44.6C88.1,-31.8,93.6,-15.9,94.3,0.4C95,16.7,90.8,33.3,81.7,46.7C72.6,60.1,58.6,70.2,43.2,76.5C27.8,82.8,10.9,85.2,-4.7,82.5C-20.3,79.8,-34.5,71.8,-46.8,61.4C-59.1,51,-69.5,38.3,-76.3,23.5C-83.1,8.7,-86.3,-8.2,-81.6,-22.8C-76.9,-37.4,-64.3,-49.6,-50.2,-55.8C-36.1,-62,-20.5,-62.1,-4.6,-54.3C11.3,-46.5,28.9,-79.6,42.7,-73.4Z" transform="translate(100 100)" />
            </svg>
        </div>
        
        <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="flex-1 space-y-4 text-center md:text-left">
                <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">
                    Halo, {{ auth()->user()->name }}! 👋
                </h2>
                <p class="text-primary-100 max-w-2xl text-lg">
                    Selamat datang di IT Helpdesk. Kami siap membantu Anda menyelesaikan berbagai kendala perangkat, jaringan, maupun layanan IT lainnya. Ada yang bisa kami bantu hari ini?
                </p>
                <div class="pt-2">
                    <x-filament::button 
                        color="primary" 
                        size="lg"
                        icon="heroicon-o-plus-circle"
                        tag="a"
                        href="{{ \App\Filament\Modules\Helpdesk\Resources\TicketResource::getUrl('select-service') }}"
                        class="shadow-xl ring-2 ring-white/20 transition-all hover:scale-105 hover:ring-white/40"
                    >
                        Buat Tiket Baru
                    </x-filament::button>
                </div>
            </div>
            
            <div class="hidden md:block shrink-0">
                <div class="h-32 w-32 rounded-full bg-white/10 backdrop-blur-md flex items-center justify-center ring-1 ring-white/20 shadow-inner">
                    <x-heroicon-o-rocket-launch class="h-16 w-16 text-white" />
                </div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
