<?php

namespace App\Filament\Widgets;

use App\Models\Ticket;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Enums\TicketCategory;

class ExecutiveInsightsWidget extends Widget
{
    protected static string $view = 'filament.widgets.executive-insights-widget';
    
    protected static ?int $sort = 1; // Put it at the very top
    
    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    protected function getViewData(): array
    {
        $startOfMonth = Carbon::now()->startOfMonth();
        
        $topCategory = Ticket::select('category', DB::raw('count(*) as total'))
            ->where('created_at', '>=', $startOfMonth)
            ->groupBy('category')
            ->orderBy('total', 'desc')
            ->first();

        $insight = null;
        $recommendation = null;
        $icon = 'heroicon-o-light-bulb';
        $color = 'info';

        if ($topCategory) {
            $catEnum = TicketCategory::tryFrom($topCategory->category);
            $catLabel = $catEnum ? $catEnum->label() : $topCategory->category;
            
            $topSubCategory = Ticket::select('sub_category', DB::raw('count(*) as total'))
                ->where('created_at', '>=', $startOfMonth)
                ->where('category', $topCategory->category)
                ->whereNotNull('sub_category')
                ->groupBy('sub_category')
                ->orderBy('total', 'desc')
                ->first();
                
            $subCatText = $topSubCategory ? " (terutama terkait: **{$topSubCategory->sub_category}**)" : "";

            if ($topCategory->category === 'hardware') {
                $insight = "Bulan ini keluhan **{$catLabel}** mendominasi dengan {$topCategory->total} tiket{$subCatText}.";
                $recommendation = "Pertimbangkan untuk mengevaluasi vendor maintenance hardware Anda, atau jadwalkan peremajaan aset secara bertahap untuk mengurangi *downtime* operasional.";
                $icon = 'heroicon-o-cpu-chip';
                $color = 'danger';
            } elseif ($topCategory->category === 'software') {
                $insight = "Permintaan terkait **{$catLabel}** mendominasi dengan {$topCategory->total} tiket{$subCatText}.";
                $recommendation = "Banyaknya isu perangkat lunak mengindikasikan perlunya *Self-Service Portal* atau training ulang staf terkait penggunaan aplikasi perusahaan.";
                $icon = 'heroicon-o-code-bracket-square';
                $color = 'warning';
            } elseif ($topCategory->category === 'network') {
                $insight = "Isu **{$catLabel}** mendominasi dengan {$topCategory->total} tiket{$subCatText}.";
                $recommendation = "Infrastruktur jaringan mungkin sedang tidak stabil. Evaluasi SLA dari ISP (Internet Service Provider) Anda atau upgrade kapasitas *bandwidth*.";
                $icon = 'heroicon-o-wifi';
                $color = 'danger';
            } elseif ($topCategory->category === 'account_access') {
                $insight = "Permintaan **{$catLabel}** mendominasi dengan {$topCategory->total} tiket{$subCatText}.";
                $recommendation = "Seringnya masalah lupa password atau permintaan akses mengindikasikan perlunya sistem *Single Sign-On (SSO)* atau otomatisasi *reset password*.";
                $icon = 'heroicon-o-key';
                $color = 'info';
            } else {
                $insight = "Kategori **{$catLabel}** mendominasi dengan {$topCategory->total} tiket{$subCatText}.";
                $recommendation = "Pertahankan kualitas layanan, pastikan panduan/dokumentasi (Knowledge Base) tersedia agar karyawan dapat menyelesaikan masalah dasar secara mandiri.";
                $icon = 'heroicon-o-chart-bar';
                $color = 'success';
            }
        } else {
            $insight = "Belum ada data tiket yang masuk bulan ini.";
            $recommendation = "Pantau terus dashboard ini untuk mendapatkan insight otomatis setelah data masuk.";
        }

        return [
            'insight' => $insight,
            'recommendation' => $recommendation,
            'icon' => $icon,
            'color' => $color,
        ];
    }
}
