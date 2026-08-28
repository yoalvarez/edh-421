<?php

namespace App\Filament\Widgets;

use App\Enums\TicketCategory;
use App\Models\Ticket;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ExecutiveInsightsWidget extends Widget
{
    protected static string $view = 'filament.widgets.executive-insights-widget';

    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 'full';

    public string $period = 'this_month';

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    /**
     * Period options exposed to the blade view.
     */
    public function periodOptions(): array
    {
        return [
            'this_month'    => 'Bulan Ini',
            'last_month'    => 'Bulan Lalu',
            'last_3_months' => '3 Bulan Terakhir',
            'last_6_months' => '6 Bulan Terakhir',
            'this_year'     => 'Tahun Ini',
        ];
    }

    private function getDateRange(string $period): array
    {
        $now = Carbon::now();

        return match ($period) {
            'this_month'    => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'last_month'    => [$now->copy()->subMonth()->startOfMonth(), $now->copy()->subMonth()->endOfMonth()],
            'last_3_months' => [$now->copy()->subMonths(3)->startOfDay(), $now->copy()->endOfDay()],
            'last_6_months' => [$now->copy()->subMonths(6)->startOfDay(), $now->copy()->endOfDay()],
            'this_year'     => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            default         => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };
    }

    private function getPrevDateRange(string $period): array
    {
        $now = Carbon::now();

        return match ($period) {
            'this_month'    => [$now->copy()->subMonth()->startOfMonth(), $now->copy()->subMonth()->endOfMonth()],
            'last_month'    => [$now->copy()->subMonths(2)->startOfMonth(), $now->copy()->subMonths(2)->endOfMonth()],
            'last_3_months' => [$now->copy()->subMonths(6)->startOfDay(), $now->copy()->subMonths(3)->subDay()->endOfDay()],
            'last_6_months' => [$now->copy()->subMonths(12)->startOfDay(), $now->copy()->subMonths(6)->subDay()->endOfDay()],
            'this_year'     => [$now->copy()->subYear()->startOfYear(), $now->copy()->subYear()->endOfYear()],
            default         => [$now->copy()->subMonth()->startOfMonth(), $now->copy()->subMonth()->endOfMonth()],
        };
    }

    private function buildInsightForCategory(object $cat, int $prevTotal): array
    {
        $catEnum     = TicketCategory::tryFrom($cat->category);
        $catLabel    = $catEnum ? $catEnum->label() : $cat->category;
        $catColor    = $catEnum ? $catEnum->color() : 'gray';

        // Delta vs periode sebelumnya
        $delta = null;
        $deltaText = '';
        if ($prevTotal > 0) {
            $delta     = round((($cat->total - $prevTotal) / $prevTotal) * 100, 1);
            $arrow     = $delta > 0 ? '↑' : '↓';
            $deltaText = " ({$arrow} " . abs($delta) . "% vs periode lalu)";
        } elseif ($cat->total > 0) {
            $deltaText = ' (baru muncul periode ini)';
        }

        // Sub-kategori teratas
        $topSub    = Ticket::select('sub_category', DB::raw('count(*) as total'))
            ->where('category', $cat->category)
            ->whereNotNull('sub_category')
            ->groupBy('sub_category')
            ->orderBy('total', 'desc')
            ->first();
        $subText   = $topSub ? " — terutama: **{$topSub->sub_category}**" : '';

        // Rekomendasi per kategori
        [$icon, $recommendation] = match ($cat->category) {
            'hardware'       => [
                'heroicon-o-cpu-chip',
                'Evaluasi vendor maintenance hardware atau jadwalkan peremajaan aset secara bertahap untuk mengurangi *downtime* operasional.',
            ],
            'software'       => [
                'heroicon-o-code-bracket-square',
                'Pertimbangkan pembuatan *Self-Service Portal* atau sesi training berkala terkait penggunaan aplikasi perusahaan.',
            ],
            'network'        => [
                'heroicon-o-wifi',
                'Evaluasi SLA dari ISP atau pertimbangkan upgrade kapasitas *bandwidth* dan redundancy jaringan.',
            ],
            'account_access' => [
                'heroicon-o-key',
                'Implementasikan sistem *Single Sign-On (SSO)* atau otomatisasi *reset password* untuk mengurangi tiket berulang.',
            ],
            default          => [
                'heroicon-o-chart-bar',
                'Pastikan panduan/dokumentasi (*Knowledge Base*) selalu diperbarui agar staf dapat menyelesaikan masalah dasar secara mandiri.',
            ],
        };

        return [
            'category'       => $cat->category,
            'label'          => $catLabel,
            'color'          => $catColor,
            'icon'           => $icon,
            'total'          => $cat->total,
            'delta'          => $delta,
            'deltaText'      => $deltaText,
            'subText'        => $subText,
            'insight'        => "Kategori **{$catLabel}** memiliki **{$cat->total} tiket**{$subText}{$deltaText}.",
            'recommendation' => $recommendation,
        ];
    }

    protected function getViewData(): array
    {
        [$start, $end]         = $this->getDateRange($this->period);
        [$prevStart, $prevEnd] = $this->getPrevDateRange($this->period);

        // Top 3 kategori dalam periode ini
        $topCategories = Ticket::select('category', DB::raw('count(*) as total'))
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('category')
            ->orderBy('total', 'desc')
            ->limit(3)
            ->get();

        if ($topCategories->isEmpty()) {
            return [
                'insights'       => [],
                'periodLabel'    => $this->periodOptions()[$this->period] ?? 'Periode ini',
                'periodOptions'  => $this->periodOptions(),
                'currentPeriod'  => $this->period,
                'noData'         => true,
            ];
        }

        // Ambil total per kategori periode sebelumnya dalam satu query
        $prevTotals = Ticket::select('category', DB::raw('count(*) as total'))
            ->whereBetween('created_at', [$prevStart, $prevEnd])
            ->whereIn('category', $topCategories->pluck('category'))
            ->groupBy('category')
            ->get()
            ->pluck('total', 'category');

        $insights = $topCategories->map(function ($cat) use ($prevTotals) {
            $prevTotal = (int) ($prevTotals[$cat->category] ?? 0);
            return $this->buildInsightForCategory($cat, $prevTotal);
        })->toArray();

        return [
            'insights'      => $insights,
            'periodLabel'   => $this->periodOptions()[$this->period] ?? 'Periode ini',
            'periodOptions' => $this->periodOptions(),
            'currentPeriod' => $this->period,
            'noData'        => false,
        ];
    }
}
