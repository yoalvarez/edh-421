<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Semua Artikel - {{ config('app.name', 'Klinik TI') }}</title>
    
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
</head>
<body class="antialiased bg-corporate-50 text-corporate-800 flex flex-col min-h-screen">

    <!-- Navbar -->
    <nav class="bg-white border-b border-corporate-200 shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <a href="{{ url('/') }}" class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded bg-primary-700 flex items-center justify-center text-white font-bold text-sm">
                        TI
                    </div>
                    <span class="font-bold text-xl text-corporate-900">Klinik TI</span>
                    <span class="hidden sm:inline-block ml-2 px-2 py-0.5 rounded text-xs font-medium bg-corporate-100 text-corporate-700 border border-corporate-200">
                        Knowledge Base
                    </span>
                </a>
                <div>
                    <a href="{{ url('/') }}" class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-corporate-700 bg-white border border-corporate-300 rounded hover:bg-corporate-50 focus:outline-none focus:ring-2 focus:ring-primary-700 focus:ring-offset-2">
                        Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Knowledge Base Section -->
    <div class="py-12 bg-corporate-50 flex-grow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between mb-8 border-b border-corporate-200 pb-4 gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-corporate-900">Semua Artikel Pengetahuan</h2>
                    <p class="text-corporate-600 mt-1 text-sm">Jelajahi seluruh dokumentasi dan panduan teknis yang tersedia.</p>
                </div>
                
                <div class="w-full lg:w-auto flex flex-col sm:flex-row gap-3 relative">
                    <!-- Dropdown Filter Kategori -->
                    <div class="relative w-full sm:w-48">
                        <select id="categoryFilter" class="w-full pl-10 pr-8 py-2.5 border border-corporate-300 rounded-lg appearance-none focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500 bg-white text-sm text-corporate-800 cursor-pointer shadow-sm transition-colors hover:border-corporate-400">
                            <option value="">Semua Kategori</option>
                            @if(isset($categories))
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ request('category') == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <svg class="w-5 h-5 text-corporate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                        <svg class="w-4 h-4 text-corporate-400 absolute right-3 top-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </div>

                    <!-- Search Input -->
                    <div class="relative w-full sm:w-64">
                        <input type="text" id="searchInput" placeholder="Cari panduan..." value="{{ request('search') }}" class="w-full pl-10 pr-4 py-2.5 border border-corporate-300 rounded-lg focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500 transition-colors bg-white text-sm text-corporate-800 placeholder-corporate-400 shadow-sm hover:border-corporate-400">
                        <svg class="w-5 h-5 text-corporate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <!-- Small loading indicator inside input -->
                        <div id="searchLoading" class="absolute right-3 top-2.5 hidden bg-white pl-2">
                            <svg class="animate-spin h-5 w-5 text-primary-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <div id="articles-container">

            @if(isset($articles) && $articles->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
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
                
                <div class="mt-8">
                    {{ $articles->links() }}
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

        // Live Smart Search & Filter Logic
        const searchInput = document.getElementById('searchInput');
        const categoryFilter = document.getElementById('categoryFilter');
        const articlesContainer = document.getElementById('articles-container');
        const searchLoading = document.getElementById('searchLoading');
        let searchTimeout;

        function fetchArticles() {
            searchLoading.classList.remove('hidden');
            const url = new URL(window.location.href);
            
            // Set or remove parameters
            if (searchInput.value.trim() !== '') {
                url.searchParams.set('search', searchInput.value.trim());
            } else {
                url.searchParams.delete('search');
            }
            
            if (categoryFilter.value) {
                url.searchParams.set('category', categoryFilter.value);
            } else {
                url.searchParams.delete('category');
            }

            // Reset to page 1 on new search/filter
            url.searchParams.delete('page');

            fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContainer = doc.getElementById('articles-container');
                if (newContainer) {
                    articlesContainer.innerHTML = newContainer.innerHTML;
                    bindPaginationLinks();
                }
                searchLoading.classList.add('hidden');
                // Update URL silently
                window.history.pushState({}, '', url.toString());
            })
            .catch(err => {
                console.error('Filter request failed', err);
                searchLoading.classList.add('hidden');
            });
        }

        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(fetchArticles, 500); // 500ms debounce
        });

        categoryFilter.addEventListener('change', function() {
            clearTimeout(searchTimeout);
            fetchArticles(); // fetch immediately on change
        });

        function bindPaginationLinks() {
            const links = articlesContainer.querySelectorAll('nav[role="navigation"] a');
            links.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    searchLoading.classList.remove('hidden');
                    const url = this.href;
                    
                    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(response => response.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        articlesContainer.innerHTML = doc.getElementById('articles-container').innerHTML;
                        bindPaginationLinks();
                        searchLoading.classList.add('hidden');
                        window.history.pushState({}, '', url);
                        // Scroll to top of list
                        document.getElementById('articles-container').scrollIntoView({ behavior: 'smooth' });
                    });
                });
            });
        }
        
        // Initial binding
        bindPaginationLinks();
    </script>

</body>
</html>
