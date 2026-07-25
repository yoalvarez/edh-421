<?php

namespace App\Filament\Widgets;

use App\Models\Ticket;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class TicketTrendChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;
    
    protected int | string | array $columnSpan = 'full';
    
    protected static string $color = 'primary';

    public function getHeading(): string
    {
        return 'Tren Tiket Masuk';
    }

    public function getDescription(): ?string
    {
        return match ($this->filter) {
            '7_days' => 'Statistik Harian (7 Hari Terakhir)',
            '30_days' => 'Statistik Harian (30 Hari Terakhir)',
            '6_months' => 'Statistik Bulanan (6 Bulan Terakhir)',
            '12_months' => 'Statistik Bulanan (12 Bulan Terakhir)',
            default => null,
        };
    }

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    public ?string $filter = '30_days';

    protected function getFilters(): ?array
    {
        return [
            '7_days' => '7 Hari Terakhir',
            '30_days' => '30 Hari Terakhir',
            '6_months' => '6 Bulan Terakhir',
            '12_months' => '12 Bulan Terakhir',
        ];
    }

    protected function getData(): array
    {
        $activeFilter = $this->filter;
        $data = [];
        $labels = [];

        if (in_array($activeFilter, ['7_days', '30_days'])) {
            $days = $activeFilter === '7_days' ? 7 : 30;
            for ($i = $days - 1; $i >= 0; $i--) {
                $date = Carbon::now()->subDays($i);
                $labels[] = $date->format('d M');
                $data[] = Ticket::whereDate('created_at', $date->toDateString())->count();
            }
        } else {
            $months = $activeFilter === '6_months' ? 6 : 12;
            for ($i = $months - 1; $i >= 0; $i--) {
                $date = Carbon::now()->startOfMonth()->subMonths($i);
                $labels[] = $date->format('M Y');
                $data[] = Ticket::whereYear('created_at', $date->year)
                    ->whereMonth('created_at', $date->month)
                    ->count();
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Tiket',
                    'data' => $data,
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
