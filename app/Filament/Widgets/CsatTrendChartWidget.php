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

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    protected function getData(): array
    {
        $labels = [];
        $data = [];

        // Last 6 months
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->startOfMonth()->subMonths($i);
            $labels[] = $date->format('M Y');
            
            $avgScore = TicketRating::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->avg('score');

            $data[] = $avgScore ? round($avgScore, 1) : 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Rata-rata Rating (Bintang)',
                    'data' => $data,
                    'fill' => 'start',
                    'tension' => 0.4,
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
                    'min' => 0,
                    'max' => 5,
                    'ticks' => [
                        'stepSize' => 1,
                    ],
                ],
            ],
        ];
    }
}
