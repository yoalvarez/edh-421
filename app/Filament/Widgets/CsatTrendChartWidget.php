<?php

namespace App\Filament\Widgets;

use App\Models\TicketRating;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class CsatTrendChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Tren Kepuasan Pengguna (CSAT)';

    protected static ?int $sort = 6;

    protected static string $color = 'warning';

    public ?string $filter = '6_months';

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    protected function getFilters(): ?array
    {
        return [
            '3_months'  => '3 Bulan Terakhir',
            '6_months'  => '6 Bulan Terakhir',
            '12_months' => '12 Bulan Terakhir',
        ];
    }

    // Target CSAT yang ingin dicapai (bisa dipindahkan ke Settings jika dibutuhkan)
    protected float $csatTarget = 4.0;

    protected function getData(): array
    {
        $monthCount = match ($this->filter) {
            '3_months'  => 3,
            '12_months' => 12,
            default     => 6,
        };

        $labels     = [];
        $data       = [];
        $targetLine = [];

        for ($i = $monthCount - 1; $i >= 0; $i--) {
            $date = Carbon::now()->startOfMonth()->subMonths($i);
            $labels[] = $date->format('M Y');

            $avgScore = TicketRating::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->avg('score');

            // Gunakan null (bukan 0) jika tidak ada data — titik tidak diplot di chart
            $data[] = $avgScore !== null ? round((float) $avgScore, 1) : null;

            // Garis target tetap (flat line)
            $targetLine[] = $this->csatTarget;
        }

        return [
            'datasets' => [
                [
                    'label'           => 'Rata-rata CSAT (Bintang)',
                    'data'            => $data,
                    'fill'            => 'start',
                    'tension'         => 0.4,
                    'borderColor'     => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.1)',
                    'pointRadius'     => 5,
                    'spanGaps'        => false, // Jangan sambung titik yang null
                ],
                [
                    'label'           => "Target CSAT ({$this->csatTarget}★)",
                    'data'            => $targetLine,
                    'type'            => 'line',
                    'borderColor'     => '#10b981',
                    'backgroundColor' => 'transparent',
                    'borderDash'      => [6, 4],
                    'borderWidth'     => 2,
                    'pointRadius'     => 0, // Garis target tidak perlu titik
                    'fill'            => false,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'min'   => 0,
                    'max'   => 5,
                    'ticks' => [
                        'stepSize' => 0.5,
                    ],
                    'title' => [
                        'display' => true,
                        'text'    => 'Rating (1–5)',
                    ],
                ],
            ],
        ];
    }
}
