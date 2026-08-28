<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Klinik TI') }} - Portal Layanan IT Internal</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        corporate: {
                            50: '#f8fafc',
                            100: '#f1f5f9',
                            200: '#e2e8f0',
                            300: '#cbd5e1',
                            400: '#94a3b8',
                            500: '#64748b',
                            600: '#475569',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a',
                        },
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .header-bg {
            background-color: #0f172a;
            background-image: radial-gradient(circle at 100% 0%, #1e293b 0%, #0f172a 50%, #0f172a 100%);
        }
    </style>
</head>
<body class="antialiased bg-corporate-50 text-corporate-800 flex flex-col min-h-screen">

    <!-- Navbar -->
    <nav class="bg-white border-b border-corporate-200 shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center gap-3 cursor-pointer" onclick="window.scrollTo(0,0)">
                    <div class="w-8 h-8 rounded bg-primary-700 flex items-center justify-center text-white font-bold text-sm">
                        TI
                    </div>
                    <span class="font-bold text-xl text-corporate-900">Klinik TI</span>
                    <span class="hidden sm:inline-block ml-2 px-2 py-0.5 rounded text-xs font-medium bg-corporate-100 text-corporate-700 border border-corporate-200">
                        Portal Internal
                    </span>
                </div>
                <div>
                    @if (Route::has('filament.admin.auth.login') || Route::has('login'))
                        @auth
                            <a href="{{ url('/admin') }}" class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-white transition-colors bg-primary-700 rounded hover:bg-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-700 focus:ring-offset-2">
                                Menuju Panel Utama
                            </a>
                        @else
                            <a href="{{ url('/admin') }}" class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-white transition-colors bg-corporate-800 rounded hover:bg-corporate-700 focus:outline-none focus:ring-2 focus:ring-corporate-800 focus:ring-offset-2">
                                Login Pegawai
                            </a>
                        @endauth
                    @endif
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="header-bg py-16 lg:py-24 border-b border-corporate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div>
                    <h1 class="text-3xl md:text-4xl lg:text-5xl font-bold text-white mb-6 leading-tight">
                        Pusat Layanan Dukungan TI
                    </h1>
                    <p class="text-lg text-corporate-100 mb-8 max-w-xl leading-relaxed opacity-90">
                        Portal terpadu untuk pelaporan kendala perangkat kerja, permintaan dukungan teknis, serta akses ke basis pengetahuan (Knowledge Base) internal guna penyelesaian masalah secara mandiri.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="{{ url('/admin') }}" class="inline-flex items-center justify-center px-6 py-3 text-base font-medium text-white bg-primary-600 rounded hover:bg-primary-700 transition-colors shadow-sm text-center border border-primary-500">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                            Buat Tiket Laporan Baru
                        </a>
                        <a href="#articles" class="inline-flex items-center justify-center px-6 py-3 text-base font-medium text-corporate-900 bg-white border border-corporate-200 rounded hover:bg-corporate-50 transition-colors text-center">
                            <svg class="w-5 h-5 mr-2 text-corporate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                            Cari Panduan & Solusi
                        </a>
                    </div>
                </div>
                
                <!-- Quick Info Panel -->
                <div class="hidden lg:block">
                    <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-lg p-8">
                        <h3 class="text-xl font-semibold text-white mb-6 border-b border-white/20 pb-4">Alur Pelaporan Kendala</h3>
                        <ul class="space-y-6 text-corporate-100">
                            <li class="flex items-start">
                                <span class="flex-shrink-0 flex items-center justify-center w-8 h-8 rounded-full bg-primary-600/30 text-primary-100 font-bold border border-primary-500/50 mr-4">1</span>
                                <div>
                                    <strong class="block text-white">Cari Solusi Mandiri</strong>
                                    <span class="text-sm opacity-80">Periksa panduan pada artikel Knowledge Base di bawah ini terlebih dahulu.</span>
                                </div>
                            </li>
                            <li class="flex items-start">
                                <span class="flex-shrink-0 flex items-center justify-center w-8 h-8 rounded-full bg-primary-600/30 text-primary-100 font-bold border border-primary-500/50 mr-4">2</span>
                                <div>
                                    <strong class="block text-white">Buat Tiket Baru</strong>
                                    <span class="text-sm opacity-80">Jika solusi tidak ditemukan, login dan buat tiket pengaduan dengan detail kendala.</span>
                                </div>
                            </li>
                            <li class="flex items-start">
                                <span class="flex-shrink-0 flex items-center justify-center w-8 h-8 rounded-full bg-primary-600/30 text-primary-100 font-bold border border-primary-500/50 mr-4">3</span>
                                <div>
                                    <strong class="block text-white">Penanganan Tim TI</strong>
                                    <span class="text-sm opacity-80">Tim kami akan memeriksa dan melakukan perbaikan secara berkala.</span>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Knowledge Base Section -->
    <div id="articles" class="py-16 bg-corporate-50 flex-grow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-10 border-b border-corporate-200 pb-4">
                <div>
                    <h2 class="text-2xl font-bold text-corporate-900">Basis Pengetahuan (Knowledge Base)</h2>
                    <p class="text-corporate-600 mt-1 text-sm">Dokumentasi teknis, prosedur penyelesaian masalah, dan panduan penggunaan perangkat keras maupun lunak.</p>
                </div>
            </div>

            @if(isset($articles) && $articles->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-10">
                    @foreach($articles as $article)
                        <a href="javascript:void(0)" onclick="openArticleModal('{{ route('article.show', $article->slug) }}')" class="group block h-full">
                            <div class="bg-white rounded-lg border border-corporate-200 shadow-sm hover:shadow-md transition-shadow h-full flex flex-col">
                                <!-- Content -->
                                <div class="p-6 flex-1 flex flex-col">
                                    <div class="mb-3">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-primary-50 text-primary-700 border border-primary-100">
                                            {{ $article->category->name ?? 'Dokumentasi Umum' }}
                                        </span>
                                    </div>
                                    <h3 class="text-lg font-bold text-corporate-900 mb-2 group-hover:text-primary-700 transition-colors line-clamp-2 leading-snug">
                                        {{ $article->title }}
                                    </h3>
                                    
                                    <div class="mt-auto pt-6 flex items-center justify-between text-xs text-corporate-500">
                                        <div class="flex items-center gap-1.5">
                                            <svg class="w-4 h-4 text-corporate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                            {{ $article->published_at ? $article->published_at->format('d/m/Y') : '-' }}
                                        </div>
                                        <div class="flex items-center gap-1 text-corporate-500">
                                            <svg class="w-4 h-4 text-corporate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                            {{ $article->views }} kali dilihat
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
                <div class="text-center mt-12">
                    <a href="{{ url('/articles') }}" class="inline-flex items-center justify-center px-6 py-3 text-sm font-medium text-primary-700 bg-primary-50 border border-primary-200 rounded hover:bg-primary-100 transition-colors">
                        Lihat Semua Artikel
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                    </a>
                </div>
            @else
                <div class="text-center py-12 bg-white rounded-lg border border-corporate-200 border-dashed">
                    <svg class="mx-auto h-12 w-12 text-corporate-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <h3 class="text-sm font-medium text-corporate-900">Belum ada dokumen</h3>
                    <p class="mt-1 text-sm text-corporate-500">Dokumentasi teknis saat ini belum tersedia atau sedang dalam peninjauan.</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-corporate-200 py-8 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between items-center gap-4">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded bg-corporate-800 flex items-center justify-center text-white font-bold text-xs">
                    TI
                </div>
                <span class="font-semibold text-corporate-800">Meja Layanan TI</span>
            </div>
            <p class="text-corporate-500 text-sm">
                &copy; {{ date('Y') }} Seksi PKD 421
            </p>
        </div>
    </footer>

    <!-- Article Modal -->
    <div id="articleModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center bg-corporate-900/50 backdrop-blur-sm transition-opacity opacity-0">
        <div class="bg-white w-full max-w-5xl h-[90vh] md:h-[85vh] rounded-xl shadow-2xl flex flex-col overflow-hidden transform scale-95 transition-transform duration-300">
            <div class="flex items-center justify-between px-6 py-4 border-b border-corporate-200 bg-corporate-50">
                <h3 class="font-semibold text-corporate-900">Membaca Artikel</h3>
                <button onclick="closeArticleModal()" class="p-2 text-corporate-500 hover:text-corporate-900 hover:bg-corporate-200 rounded-lg transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="flex-1 w-full bg-corporate-100 relative">
                <!-- Loading spinner -->
                <div id="modalLoading" class="absolute inset-0 flex items-center justify-center">
                    <svg class="animate-spin h-8 w-8 text-primary-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
                <iframe id="articleIframe" class="w-full h-full border-0 hidden" onload="document.getElementById('modalLoading').classList.add('hidden'); this.classList.remove('hidden');"></iframe>
            </div>
        </div>
    </div>

    <script>
        const modal = document.getElementById('articleModal');
        const iframe = document.getElementById('articleIframe');
        const loading = document.getElementById('modalLoading');

        function openArticleModal(url) {
            iframe.classList.add('hidden');
            loading.classList.remove('hidden');
            iframe.src = url;
            
            modal.classList.remove('hidden');
            // Trigger reflow
            void modal.offsetWidth;
            
            modal.classList.remove('opacity-0');
            modal.firstElementChild.classList.remove('scale-95');
            document.body.style.overflow = 'hidden';
        }

        function closeArticleModal() {
            modal.classList.add('opacity-0');
            modal.firstElementChild.classList.add('scale-95');
            
            setTimeout(() => {
                modal.classList.add('hidden');
                iframe.src = '';
                document.body.style.overflow = '';
            }, 300);
        }

        // Close on background click
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeArticleModal();
            }
        });
        
        // Close on Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeArticleModal();
            }
        });
    </script>

</body>
</html>
