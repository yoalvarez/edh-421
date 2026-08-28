<?php

namespace App\Filament\Widgets;

use App\Models\Ticket;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class TicketTrendChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static ?string $maxHeight = '275px';

    // Use custom view
    protected static string $view = 'filament.widgets.ticket-trend-chart-widget';

    public ?string $startMonth = null;
    public ?string $endMonth = null;

    public function mount(): void
    {
        // Default: Jan to Dec of current year
        $this->startMonth = Carbon::now()->startOfYear()->format('Y-m');
        $this->endMonth = Carbon::now()->format('Y-m');
    }

    public function getHeading(): string
    {
        return 'Tren Tiket Masuk';
    }

    public function getDescription(): ?string
    {
        if ($this->startMonth && $this->endMonth) {
            $start = Carbon::createFromFormat('Y-m', $this->startMonth)->translatedFormat('F Y');
            $end = Carbon::createFromFormat('Y-m', $this->endMonth)->translatedFormat('F Y');
            return "Statistik Bulanan ({$start} - {$end})";
        }
        return 'Statistik Bulanan';
    }

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    protected function getData(): array
    {
        $data = [];
        $labels = [];

        // Fallback to current year if invalid
        $startStr = $this->startMonth ?: Carbon::now()->startOfYear()->format('Y-m');
        $endStr = $this->endMonth ?: Carbon::now()->endOfYear()->format('Y-m');

        try {
            $start = Carbon::createFromFormat('Y-m', $startStr)->startOfMonth();
            $end = Carbon::createFromFormat('Y-m', $endStr)->endOfMonth();
        } catch (\Exception $e) {
            $start = Carbon::now()->startOfYear();
            $end = Carbon::now()->endOfYear();
        }

        if ($start->gt($end)) {
            // Swap if start is after end
            $temp = $start;
            $start = $end;
            $end = $temp;
        }

        $period = \Carbon\CarbonPeriod::create($start, '1 month', $end);
        
        $tickets = Ticket::whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->selectRaw('YEAR(created_at) as year, MONTH(created_at) as month, COUNT(*) as count')
            ->groupBy('year', 'month')
            ->get()
            ->mapWithKeys(function ($item) {
                return [sprintf('%04d-%02d', $item->year, $item->month) => $item->count];
            });

        foreach ($period as $date) {
            $monthString = $date->format('Y-m');
            $labels[] = $date->translatedFormat('M Y');
            $data[] = $tickets->get($monthString, 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Tiket',
                    'data'  => $data,
                    'fill'  => 'start',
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
}
