<x-filament-panels::page>
    {{-- Filter Form --}}
    <div class="mb-8 bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 rounded-2xl p-2">
        {{ $this->form }}
    </div>

    {{-- Header & Export Buttons --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8 bg-white/50 dark:bg-gray-900/50 backdrop-blur-md p-5 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-primary-100 dark:bg-primary-900/50 text-primary-600 dark:text-primary-400 rounded-xl shadow-inner">
                <x-filament::icon icon="heroicon-o-calendar-days" class="w-6 h-6" />
            </div>
            <div>
                <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Periode Laporan</h3>
                <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $this->getPeriodLabel() }}</p>
            </div>
        </div>
        <div class="flex gap-3">
            <x-filament::button
                tag="a"
                href="{{ route('reports.tickets.excel', ['start_date' => $this->startDate, 'end_date' => $this->endDate]) }}"
                color="success"
                icon="heroicon-o-table-cells"
                class="rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all"
            >
                Export Excel
            </x-filament::button>
            <x-filament::button
                tag="a"
                href="{{ route('reports.tickets.pdf', ['start_date' => $this->startDate, 'end_date' => $this->endDate]) }}"
                target="_blank"
                color="danger"
                icon="heroicon-o-document-text"
                class="rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all"
            >
                Export PDF
            </x-filament::button>
        </div>
    </div>

    @php
        $stats = $this->getStatistics();
        $categoryStats = $this->getCategoryStatistics();
        $priorityStats = $this->getPriorityStatistics();
        $topReporters = $this->getTopReporters();
        $topHandlers = $this->getTopHandlers();
        $agentWorkload = $this->getAgentWorkload();
        $ratingStats = $this->getRatingStatistics();
        $tickets = $this->getTickets();
    @endphp

    {{-- Main KPI Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        {{-- Total --}}
        <div class="relative overflow-hidden bg-gradient-to-br from-primary-500 to-primary-600 rounded-2xl shadow-md p-6 text-white transition-all duration-300 hover:shadow-lg hover:-translate-y-1 group">
            <div class="absolute -right-6 -top-6 text-white/10 transition-transform duration-300 group-hover:scale-110 group-hover:rotate-12">
                <x-filament::icon icon="heroicon-s-ticket" class="w-32 h-32" />
            </div>
            <div class="relative flex flex-col justify-between h-full">
                <div class="flex items-center gap-2 mb-2 text-white/90">
                    <x-filament::icon icon="heroicon-o-ticket" class="w-5 h-5" />
                    <span class="text-sm font-bold uppercase tracking-wider">Total Tiket</span>
                </div>
                <div class="text-4xl font-black">{{ $stats['total'] }}</div>
            </div>
        </div>

        {{-- Open --}}
        <div class="relative overflow-hidden bg-gradient-to-br from-danger-500 to-danger-600 rounded-2xl shadow-md p-6 text-white transition-all duration-300 hover:shadow-lg hover:-translate-y-1 group">
            <div class="absolute -right-6 -top-6 text-white/10 transition-transform duration-300 group-hover:scale-110 group-hover:rotate-12">
                <x-filament::icon icon="heroicon-s-envelope-open" class="w-32 h-32" />
            </div>
            <div class="relative flex flex-col justify-between h-full">
                <div class="flex items-center gap-2 mb-2 text-white/90">
                    <x-filament::icon icon="heroicon-o-envelope-open" class="w-5 h-5" />
                    <span class="text-sm font-bold uppercase tracking-wider">Dibuka</span>
                </div>
                <div class="text-4xl font-black">{{ $stats['open'] }}</div>
            </div>
        </div>

        {{-- In Progress --}}
        <div class="relative overflow-hidden bg-gradient-to-br from-warning-500 to-warning-600 rounded-2xl shadow-md p-6 text-white transition-all duration-300 hover:shadow-lg hover:-translate-y-1 group">
            <div class="absolute -right-6 -top-6 text-white/10 transition-transform duration-300 group-hover:scale-110 group-hover:rotate-12">
                <x-filament::icon icon="heroicon-s-arrow-path" class="w-32 h-32" />
            </div>
            <div class="relative flex flex-col justify-between h-full">
                <div class="flex items-center gap-2 mb-2 text-white/90">
                    <x-filament::icon icon="heroicon-o-arrow-path" class="w-5 h-5" />
                    <span class="text-sm font-bold uppercase tracking-wider">Diproses</span>
                </div>
                <div class="text-4xl font-black">{{ $stats['in_progress'] }}</div>
            </div>
        </div>

        {{-- Resolved --}}
        <div class="relative overflow-hidden bg-gradient-to-br from-success-500 to-success-600 rounded-2xl shadow-md p-6 text-white transition-all duration-300 hover:shadow-lg hover:-translate-y-1 group">
            <div class="absolute -right-6 -top-6 text-white/10 transition-transform duration-300 group-hover:scale-110 group-hover:rotate-12">
                <x-filament::icon icon="heroicon-s-check-badge" class="w-32 h-32" />
            </div>
            <div class="relative flex flex-col justify-between h-full">
                <div class="flex items-center gap-2 mb-2 text-white/90">
                    <x-filament::icon icon="heroicon-o-check-badge" class="w-5 h-5" />
                    <span class="text-sm font-bold uppercase tracking-wider">Selesai</span>
                </div>
                <div class="text-4xl font-black">{{ $stats['resolved'] + $stats['closed'] }}</div>
            </div>
        </div>
    </div>

    {{-- Secondary KPI Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        {{-- Avg Resolution Time --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl p-5 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="p-3 bg-info-50 dark:bg-info-900/30 text-info-600 dark:text-info-400 rounded-xl">
                <x-filament::icon icon="heroicon-o-clock" class="w-6 h-6" />
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Avg Waktu Selesai</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $stats['avg_resolution_time'] }} <span class="text-sm font-normal text-gray-500">hari</span></p>
            </div>
        </div>

        {{-- Avg First Response --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl p-5 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="p-3 bg-warning-50 dark:bg-warning-900/30 text-warning-600 dark:text-warning-400 rounded-xl">
                <x-filament::icon icon="heroicon-o-bolt" class="w-6 h-6" />
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">First Response</p>
                @if($stats['avg_first_response_time'] !== null)
                    @php
                        $minutes = $stats['avg_first_response_time'];
                        $firstResponseLabel = $minutes < 60 ? $minutes . ' min' : round($minutes / 60, 1) . ' jam';
                    @endphp
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $firstResponseLabel }}</p>
                @else
                    <p class="text-xl font-bold text-gray-400">-</p>
                @endif
            </div>
        </div>

        {{-- Resolution Rate --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl p-5 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="p-3 bg-success-50 dark:bg-success-900/30 text-success-600 dark:text-success-400 rounded-xl">
                <x-filament::icon icon="heroicon-o-chart-pie" class="w-6 h-6" />
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Tingkat Selesai</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $stats['resolution_rate'] }}%</p>
            </div>
        </div>

        {{-- Avg Rating --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl p-5 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="p-3 bg-amber-50 dark:bg-amber-900/30 text-amber-500 rounded-xl">
                <x-filament::icon icon="heroicon-o-star" class="w-6 h-6" />
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kepuasan ({{ $ratingStats['total_rated'] }})</p>
                @if($ratingStats['avg_score'])
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $ratingStats['avg_score'] }} <span class="text-sm font-normal text-amber-500">/ 5.0</span></p>
                @else
                    <p class="text-xl font-bold text-gray-400">-</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Grid for Charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        {{-- Categories --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 p-6 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-3 mb-6">
                <div class="p-2 bg-primary-50 dark:bg-primary-900/20 text-primary-600 rounded-lg">
                    <x-filament::icon icon="heroicon-o-tag" class="w-5 h-5" />
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Berdasarkan Kategori</h3>
            </div>
            <div class="space-y-4">
                @forelse($categoryStats as $category => $count)
                    @php
                        $percentage = $stats['total'] > 0 ? ($count / $stats['total']) * 100 : 0;
                    @endphp
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $this->getCategoryLabel($category) }}</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $count }}</span>
                        </div>
                        <div class="w-full bg-gray-100 dark:bg-gray-800 rounded-full h-2.5 overflow-hidden">
                            <div class="bg-primary-500 h-2.5 rounded-full transition-all duration-1000 ease-out" style="width: {{ $percentage }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-4">Tidak ada data</p>
                @endforelse
            </div>
        </div>

        {{-- Priorities --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 p-6 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-3 mb-6">
                <div class="p-2 bg-danger-50 dark:bg-danger-900/20 text-danger-600 rounded-lg">
                    <x-filament::icon icon="heroicon-o-flag" class="w-5 h-5" />
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Berdasarkan Prioritas</h3>
            </div>
            <div class="space-y-4">
                @forelse($priorityStats as $priority => $count)
                    @php
                        $percentage = $stats['total'] > 0 ? ($count / $stats['total']) * 100 : 0;
                        $priorityColor = match($priority) {
                            'critical' => 'bg-red-500',
                            'high' => 'bg-orange-500',
                            'medium' => 'bg-blue-500',
                            'low' => 'bg-gray-400',
                            default => 'bg-gray-400',
                        };
                    @endphp
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $this->getPriorityLabel($priority) }}</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $count }}</span>
                        </div>
                        <div class="w-full bg-gray-100 dark:bg-gray-800 rounded-full h-2.5 overflow-hidden">
                            <div class="{{ $priorityColor }} h-2.5 rounded-full transition-all duration-1000 ease-out" style="width: {{ $percentage }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-4">Tidak ada data</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Rating Section (if exists) --}}
    @if($ratingStats['total_rated'] > 0)
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        {{-- Rating Distribution --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 p-6 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-3 mb-6">
                <div class="p-2 bg-amber-50 dark:bg-amber-900/20 text-amber-500 rounded-lg">
                    <x-filament::icon icon="heroicon-o-star" class="w-5 h-5" />
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Distribusi Rating</h3>
            </div>
            <div class="space-y-4">
                @foreach($ratingStats['distribution'] as $score => $count)
                    @php
                        $percentage = $ratingStats['total_rated'] > 0 ? ($count / $ratingStats['total_rated']) * 100 : 0;
                        $barColor = match($score) {
                            5 => 'bg-emerald-500',
                            4 => 'bg-lime-500',
                            3 => 'bg-amber-400',
                            2 => 'bg-orange-500',
                            1 => 'bg-red-500',
                            default => 'bg-gray-400',
                        };
                    @endphp
                    <div class="flex items-center gap-4">
                        <div class="flex items-center gap-1 w-20 shrink-0 justify-end">
                            <span class="font-bold text-gray-700 dark:text-gray-300 mr-1">{{ $score }}</span>
                            <x-filament::icon icon="heroicon-s-star" class="w-4 h-4 text-amber-400" />
                        </div>
                        <div class="flex-1 bg-gray-100 dark:bg-gray-800 rounded-full h-3 overflow-hidden">
                            <div class="{{ $barColor }} h-3 rounded-full transition-all duration-1000 ease-out" style="width: {{ max($percentage, 0) }}%"></div>
                        </div>
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300 w-16 text-right tabular-nums">
                            {{ $count }} <span class="text-gray-400 font-normal">({{ round($percentage) }}%)</span>
                        </span>
                    </div>
                @endforeach
            </div>
            <div class="mt-6 pt-4 border-t dark:border-gray-800 flex justify-between items-center text-sm text-gray-500">
                <span>Total Penilaian Masuk</span>
                <span class="font-bold text-gray-900 dark:text-white">{{ $ratingStats['total_rated'] }} tiket</span>
            </div>
        </div>

        {{-- Top Rated Handlers --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 p-6 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-3 mb-6">
                <div class="p-2 bg-success-50 dark:bg-success-900/20 text-success-600 rounded-lg">
                    <x-filament::icon icon="heroicon-o-trophy" class="w-5 h-5" />
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Rating Per Petugas</h3>
            </div>
            <div class="space-y-4">
                @forelse($ratingStats['handler_ratings'] as $index => $handler)
                    <div class="flex justify-between items-center p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                        <div class="flex items-center gap-3">
                            <div class="flex items-center justify-center w-8 h-8 rounded-full {{ $index === 0 ? 'bg-amber-100 text-amber-600 dark:bg-amber-900/30' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }} font-bold text-sm">
                                {{ $index + 1 }}
                            </div>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $handler['name'] }}</span>
                        </div>
                        <div class="flex flex-col items-end">
                            <div class="flex items-center gap-1">
                                <span class="font-bold text-gray-900 dark:text-white">{{ $handler['avg_score'] }}</span>
                                <x-filament::icon icon="heroicon-s-star" class="w-4 h-4 text-amber-400" />
                            </div>
                            <span class="text-xs text-gray-500">{{ $handler['total'] }} penilaian</span>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-4">Belum ada data rating</p>
                @endforelse
            </div>
        </div>
    </div>
    @endif

    {{-- Agent Workload --}}
    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 p-6 mb-8 hover:shadow-md transition-shadow">
        <div class="flex items-center gap-3 mb-6">
            <div class="p-2 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 rounded-lg">
                <x-filament::icon icon="heroicon-o-users" class="w-5 h-5" />
            </div>
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Beban Kerja Admin (Tiket Aktif)</h3>
        </div>
        
        @if($agentWorkload->isEmpty())
            <p class="text-gray-500 text-center py-4">Tidak ada admin terdaftar.</p>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4">
                @foreach($agentWorkload as $agent)
                    @php
                        $count = $agent->active_tickets;
                        $badgeStyle = match(true) {
                            $count === 0    => 'bg-green-50 text-green-700 border-green-200 dark:bg-green-900/20 dark:text-green-400 dark:border-green-800',
                            $count <= 3     => 'bg-yellow-50 text-yellow-700 border-yellow-200 dark:bg-yellow-900/20 dark:text-yellow-400 dark:border-yellow-800',
                            $count <= 6     => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-900/20 dark:text-orange-400 dark:border-orange-800',
                            default         => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-900/20 dark:text-red-400 dark:border-red-800',
                        };
                    @endphp
                    <div class="flex flex-col items-center justify-center p-4 rounded-xl border {{ $badgeStyle }} transition-transform hover:-translate-y-1 hover:shadow-sm">
                        <div class="text-sm font-semibold mb-2 truncate w-full text-center" title="{{ $agent->name }}">
                            {{ $agent->name }}
                        </div>
                        <div class="text-2xl font-black">
                            {{ $count }}
                        </div>
                        <div class="text-xs uppercase tracking-wider opacity-80 mt-1">Aktif</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Top Reporters & Handlers List --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        {{-- Top Reporters --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 p-6 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-3 mb-6">
                <div class="p-2 bg-blue-50 dark:bg-blue-900/20 text-blue-600 rounded-lg">
                    <x-filament::icon icon="heroicon-o-user-group" class="w-5 h-5" />
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Top 5 Pelapor</h3>
            </div>
            <div class="space-y-3">
                @forelse($topReporters as $index => $reporter)
                    <div class="flex justify-between items-center p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                        <div class="flex items-center gap-3">
                            <div class="w-6 h-6 rounded bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 flex items-center justify-center text-xs font-bold">{{ $index + 1 }}</div>
                            <span class="font-medium text-gray-900 dark:text-white">{{ $reporter['name'] }}</span>
                        </div>
                        <span class="px-3 py-1 rounded-lg text-sm font-semibold bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                            {{ $reporter['total'] }} tiket
                        </span>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-4">Tidak ada data</p>
                @endforelse
            </div>
        </div>

        {{-- Top Handlers --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 p-6 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-3 mb-6">
                <div class="p-2 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 rounded-lg">
                    <x-filament::icon icon="heroicon-o-wrench-screwdriver" class="w-5 h-5" />
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Top 5 Penangan</h3>
            </div>
            <div class="space-y-3">
                @forelse($topHandlers as $index => $handler)
                    <div class="flex justify-between items-center p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                        <div class="flex items-center gap-3">
                            <div class="w-6 h-6 rounded bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 flex items-center justify-center text-xs font-bold">{{ $index + 1 }}</div>
                            <span class="font-medium text-gray-900 dark:text-white">{{ $handler['name'] }}</span>
                        </div>
                        <span class="px-3 py-1 rounded-lg text-sm font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                            {{ $handler['total'] }} tiket
                        </span>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-4">Tidak ada data</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Tickets Table --}}
    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden hover:shadow-md transition-shadow">
        <div class="p-6 border-b border-gray-200 dark:border-gray-800 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-primary-50 dark:bg-primary-900/20 text-primary-600 rounded-lg">
                    <x-filament::icon icon="heroicon-o-list-bullet" class="w-5 h-5" />
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Rincian Daftar Tiket</h3>
            </div>
            <span class="text-sm font-semibold text-gray-500 bg-gray-100 dark:bg-gray-800 px-3 py-1 rounded-full">
                {{ $tickets->count() }} tiket
            </span>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase bg-gray-50/50 dark:bg-gray-800/50 text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-6 py-4 font-semibold tracking-wider">No. Tiket</th>
                        <th class="px-6 py-4 font-semibold tracking-wider">Tanggal</th>
                        <th class="px-6 py-4 font-semibold tracking-wider">Pelapor</th>
                        <th class="px-6 py-4 font-semibold tracking-wider">Kategori & Prioritas</th>
                        <th class="px-6 py-4 font-semibold tracking-wider">Subjek</th>
                        <th class="px-6 py-4 font-semibold tracking-wider">Status & Penangan</th>
                        <th class="px-6 py-4 font-semibold tracking-wider">SLA</th>
                        <th class="px-6 py-4 font-semibold tracking-wider text-center">Rating</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($tickets as $ticket)
                        @php
                            $statusColor = match($ticket->status) {
                                'open' => 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-900/30 dark:text-red-400',
                                'in_progress' => 'bg-yellow-50 text-yellow-700 ring-yellow-600/20 dark:bg-yellow-900/30 dark:text-yellow-400',
                                'waiting_for_user' => 'bg-blue-50 text-blue-700 ring-blue-600/20 dark:bg-blue-900/30 dark:text-blue-400',
                                'resolved' => 'bg-green-50 text-green-700 ring-green-600/20 dark:bg-green-900/30 dark:text-green-400',
                                'closed' => 'bg-gray-50 text-gray-700 ring-gray-600/20 dark:bg-gray-800 dark:text-gray-400',
                                default => 'bg-gray-50 text-gray-700 ring-gray-600/20',
                            };
                            $priorityColor = match($ticket->priority) {
                                'critical' => 'text-red-600 dark:text-red-400',
                                'high' => 'text-orange-600 dark:text-orange-400',
                                'medium' => 'text-blue-600 dark:text-blue-400',
                                'low' => 'text-gray-500 dark:text-gray-400',
                                default => 'text-gray-500',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors group">
                            <td class="px-6 py-4 font-bold text-gray-900 dark:text-white whitespace-nowrap">{{ $ticket->ticket_number }}</td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $ticket->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-6 py-4 font-medium text-gray-900 dark:text-white whitespace-nowrap">{{ $ticket->user->name ?? '-' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-col gap-1">
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $this->getCategoryLabel($ticket->category) }}</span>
                                    <span class="text-xs font-semibold uppercase tracking-wider {{ $priorityColor }}">{{ $this->getPriorityLabel($ticket->priority) }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 min-w-[200px]">
                                <p class="text-gray-900 dark:text-white font-medium line-clamp-2" title="{{ $ticket->subject }}">{{ $ticket->subject }}</p>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1.5">
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold ring-1 ring-inset {{ $statusColor }}">
                                        {{ $this->getStatusLabel($ticket->status) }}
                                    </span>
                                    @if($ticket->assignedTo)
                                        <div class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400 mt-1">
                                            <x-filament::icon icon="heroicon-s-user" class="w-3 h-3" />
                                            {{ $ticket->assignedTo->name }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if(!$ticket->sla_due_at)
                                    <span class="text-gray-400">-</span>
                                @else
                                    <div class="flex flex-col gap-1">
                                        <span class="text-gray-900 dark:text-white font-medium">{{ $ticket->sla_due_at->format('d/m/Y H:i') }}</span>
                                        @php
                                            $isOverdue = false;
                                            if ($ticket->isOpen()) {
                                                $isOverdue = $ticket->sla_due_at->isPast();
                                            } else {
                                                $completionDate = $ticket->resolved_at ?? $ticket->closed_at ?? now();
                                                $isOverdue = $completionDate->gt($ticket->sla_due_at);
                                            }
                                        @endphp
                                        
                                        @if($isOverdue)
                                            <span class="inline-flex items-center gap-1 text-xs font-bold text-red-600 dark:text-red-400">
                                                <x-filament::icon icon="heroicon-s-x-circle" class="w-3.5 h-3.5" /> Terlambat
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-xs font-bold text-green-600 dark:text-green-400">
                                                <x-filament::icon icon="heroicon-s-check-circle" class="w-3.5 h-3.5" /> Tepat Waktu
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @if($ticket->rating)
                                    <div class="flex justify-center" title="{{ $ticket->rating->score }} Bintang">
                                        @for($i=1; $i<=5; $i++)
                                            <x-filament::icon icon="heroicon-s-star" class="w-4 h-4 {{ $i <= $ticket->rating->score ? 'text-amber-400' : 'text-gray-200 dark:text-gray-700' }}" />
                                        @endfor
                                    </div>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center text-gray-500 dark:text-gray-400">
                                    <x-filament::icon icon="heroicon-o-document-magnifying-glass" class="w-12 h-12 mb-3 opacity-50" />
                                    <p class="text-base font-medium">Tidak ada tiket pada periode ini</p>
                                    <p class="text-sm mt-1">Coba sesuaikan filter tanggal atau periode</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
