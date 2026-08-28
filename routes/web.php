<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\TicketReportController;
use Illuminate\Support\Facades\Route;

// Landing page with Knowledge Base integration
Route::get('/', function () {
    $articles = \App\Models\Article::with(['category', 'author'])
        ->published()
        ->latest('published_at')
        ->take(6)
        ->get();

    return view('welcome', compact('articles'));
});

// Route Semua Artikel
Route::get('/articles', function (\Illuminate\Http\Request $request) {
    $search = $request->input('search');
    $categoryId = $request->input('category');
    
    $articles = \App\Models\Article::with(['category', 'author'])
        ->published()
        ->when($categoryId, function($query, $categoryId) {
            $query->where('category_id', $categoryId);
        })
        ->when($search, function($query, $search) {
            // Pisahkan kata kunci berdasarkan spasi untuk "smart search"
            $words = array_filter(explode(' ', trim($search)));
            
            $query->where(function($q) use ($words) {
                foreach ($words as $word) {
                    $q->orWhere('title', 'like', "%{$word}%")
                      ->orWhere('content', 'like', "%{$word}%")
                      ->orWhereHas('category', function($catQ) use ($word) {
                          $catQ->where('name', 'like', "%{$word}%");
                      });
                }
            });

            // Urutkan berdasarkan relevansi (Judul lebih utama dari Konten)
            if (!empty($words)) {
                $scoreSql = [];
                $bindings = [];
                foreach ($words as $word) {
                    $scoreSql[] = "(CASE WHEN title LIKE ? THEN 2 ELSE 0 END) + (CASE WHEN content LIKE ? THEN 1 ELSE 0 END)";
                    $bindings[] = "%{$word}%";
                    $bindings[] = "%{$word}%";
                }
                
                $query->orderByRaw("(" . implode(" + ", $scoreSql) . ") DESC", $bindings);
            }
        })
        ->latest('published_at')
        ->paginate(12)
        ->withQueryString();

    $categories = \App\Models\Category::where('is_active', true)->orderBy('name')->get();

    return view('articles', compact('articles', 'categories'));
});

// Route Publik Artikel
Route::get('/article/{slug}', [ArticleController::class, 'show'])->name('article.show');

// Route Attachment (serve dari database)
Route::middleware('auth')->group(function () {
    Route::get('/attachment/{attachment}', [AttachmentController::class, 'show'])->name('attachment.show');
    Route::get('/attachment/{attachment}/download', [AttachmentController::class, 'download'])->name('attachment.download');
});

// Route Report Export (admin only)
Route::middleware(['auth'])->prefix('reports')->group(function () {
    Route::get('/tickets/export-excel', [TicketReportController::class, 'exportExcel'])->name('reports.tickets.excel');
    Route::get('/tickets/export-pdf', [TicketReportController::class, 'exportPdf'])->name('reports.tickets.pdf');
});

// Fallback route untuk menangani 404 secara global
Route::fallback(function () {
    \Filament\Notifications\Notification::make()
        ->title('Halaman tidak tersedia')
        ->body('Halaman yang dituju tidak tersedia atau Anda tidak memiliki akses.')
        ->danger()
        ->send();

    return redirect('/admin');
});
