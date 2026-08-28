<?php

namespace App\Filament\Widgets;

use App\Enums\TicketPriority;
use App\Models\Ticket;
use App\Settings\SlaSettings;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AverageResolutionTimeChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Rata-rata Waktu Penyelesaian (per Prioritas)';

    protected static ?int $sort = 4;

    protected static string $color = 'info';

    public ?string $filter = 'this_month';

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    protected function getFilters(): ?array
    {
        return [
            'this_month'    => 'Bulan Ini',
            'last_3_months' => '3 Bulan Terakhir',
            'last_6_months' => '6 Bulan Terakhir',
            'this_year'     => 'Tahun Ini',
            'all_time'      => 'Semua Waktu',
        ];
    }

    private function getDateRange(): ?array
    {
        $now = Carbon::now();

        return match ($this->filter) {
            'this_month'    => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'last_3_months' => [$now->copy()->subMonths(3)->startOfDay(), $now->copy()->endOfDay()],
            'last_6_months' => [$now->copy()->subMonths(6)->startOfDay(), $now->copy()->endOfDay()],
            'this_year'     => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'all_time'      => null,
            default         => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };
    }

    protected function getData(): array
    {
        $dateRange = $this->getDateRange();

        $query = Ticket::whereNotNull('resolved_at')
            ->select('priority', DB::raw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours'));

        if ($dateRange) {
            $query->whereBetween('resolved_at', $dateRange);
        }

        $priorities = $query->groupBy('priority')->get();

        $dataMap = $priorities->pluck('avg_hours', 'priority')->toArray();

        $labels       = [];
        $actualData   = [];
        $slaTargets   = [];

        $sla = app(SlaSettings::class);

        foreach (TicketPriority::cases() as $priority) {
            $labels[]     = $priority->label();
            $actualData[] = round($dataMap[$priority->value] ?? 0, 1);
            $slaTargets[] = $priority->slaHours($sla);
        }

        return [
            'datasets' => [
                [
                    'label'           => 'Aktual (jam)',
                    'data'            => $actualData,
                    'borderRadius'    => 4,
                    'backgroundColor' => ['#ef4444', '#f59e0b', '#3b82f6', '#6b7280'],
                ],
                [
                    'label'           => 'Target SLA (jam)',
                    'data'            => $slaTargets,
                    'type'            => 'line',
                    'borderColor'     => '#10b981',
                    'backgroundColor' => 'transparent',
                    'borderDash'      => [6, 4],
                    'borderWidth'     => 2,
                    'pointStyle'      => 'circle',
                    'pointRadius'     => 4,
                    'pointBackgroundColor' => '#10b981',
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
            'indexAxis' => 'y',
            'scales'    => [
                'x' => [
                    'beginAtZero' => true,
                    'title'       => [
                        'display' => true,
                        'text'    => 'Jam (Hours)',
                    ],
                ],
            ],
            'plugins' => [
                'tooltip' => [
                    'callbacks' => [],
                ],
            ],
        ];
    }
}
