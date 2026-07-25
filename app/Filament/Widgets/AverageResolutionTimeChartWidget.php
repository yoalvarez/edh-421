<?php

namespace App\Filament\Widgets;

use App\Models\Ticket;
use Filament\Widgets\ChartWidget;
use App\Enums\TicketPriority;

class AverageResolutionTimeChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Rata-rata Waktu Penyelesaian (per Prioritas)';
    
    protected static ?int $sort = 4;
    
    protected static string $color = 'info';

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    protected function getData(): array
    {
        $priorities = Ticket::whereNotNull('resolved_at')
            ->select('priority', \DB::raw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours'))
            ->groupBy('priority')
            ->get();

        // Ensure all priorities exist in the data (even if 0)
        $dataMap = $priorities->pluck('avg_hours', 'priority')->toArray();
        
        $labels = [];
        $data = [];

        foreach (TicketPriority::cases() as $priority) {
            $labels[] = $priority->label();
            $data[] = round($dataMap[$priority->value] ?? 0, 1);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Rata-rata Jam',
                    'data' => $data,
                    'borderRadius' => 4,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y', // Makes it horizontal
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
