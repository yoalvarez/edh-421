<?php

namespace App\Filament\Widgets;

use App\Models\Ticket;
use Filament\Widgets\ChartWidget;

class TicketsByCategoryChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Distribusi Tiket Berdasarkan Kategori';
    
    protected static ?int $sort = 3;

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    protected function getData(): array
    {
        $categories = Ticket::select('category', \DB::raw('count(*) as total'))
            ->groupBy('category')
            ->orderBy('total', 'desc')
            ->get();

        $labels = $categories->map(fn($item) => \App\Enums\TicketCategory::tryFrom($item->category)?->label() ?? $item->category)->toArray();
        $data = $categories->pluck('total')->toArray();

        // Custom colors for doughnut chart
        $backgroundColors = [
            '#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#f97316'
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Total Tiket',
                    'data' => $data,
                    'backgroundColor' => array_slice($backgroundColors, 0, count($data)),
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
