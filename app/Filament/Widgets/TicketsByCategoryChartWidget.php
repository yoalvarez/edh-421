<?php

namespace App\Filament\Widgets;

use App\Enums\TicketCategory;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TicketsByCategoryChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Distribusi Tiket Per Kategori';

    protected static ?int $sort = 3;

    protected static string $view = 'filament.widgets.tickets-by-category-chart-widget';

    public ?string $startMonth = null;
    public ?string $endMonth = null;
    public ?string $statusFilter = 'all';

    public function mount(): void
    {
        // Default: Jan to Dec of current year
        $this->startMonth = Carbon::now()->startOfYear()->format('Y-m');
        $this->endMonth = Carbon::now()->format('Y-m');
    }

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    protected function getData(): array
    {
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

        $query = Ticket::select('category', DB::raw('count(*) as total'))
            ->groupBy('category')
            ->orderBy('total', 'desc');

        // Apply date filter
        $query->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]);

        // Apply status filter
        if ($this->statusFilter === 'open') {
            $openStatuses = [TicketStatus::Open->value, TicketStatus::InProgress->value];
            $query->whereIn('status', $openStatuses);
        } elseif ($this->statusFilter === 'closed') {
            $closedStatuses = [TicketStatus::Resolved->value, TicketStatus::Closed->value];
            $query->whereIn('status', $closedStatuses);
        }

        $categories = $query->get();

        $totalTickets = $categories->sum('total');

        $labels = $categories->map(function ($item) use ($totalTickets) {
            $label = TicketCategory::tryFrom($item->category)?->label() ?? $item->category;
            $pct   = $totalTickets > 0 ? round(($item->total / $totalTickets) * 100, 1) : 0;
            return "{$label} ({$pct}%)";
        })->toArray();

        $data = $categories->pluck('total')->toArray();

        // Colors matching TicketCategory::color()
        $colorMap = [
            'hardware'       => '#ef4444', // red/danger
            'software'       => '#3b82f6', // blue/info
            'network'        => '#f59e0b', // amber/warning
            'account_access' => '#6366f1', // indigo/primary
            'general_support'=> '#6b7280', // gray
        ];

        $backgroundColors = $categories->map(fn($item) => $colorMap[$item->category] ?? '#8b5cf6')->toArray();

        return [
            'datasets' => [
                [
                    'label'           => 'Total Tiket',
                    'data'            => $data,
                    'backgroundColor' => $backgroundColors,
                    'hoverOffset'     => 8,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected static ?string $maxHeight = '275px';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
                'tooltip' => [
                    'callbacks' => [
                        'label' => \Filament\Support\RawJs::make(<<<JS
                            function(context) {
                                let label = context.label || '';
                                let value = context.raw || 0;
                                let total = context.chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
                                let percentage = total > 0 ? ((value / total) * 100).toFixed(1) + '%' : '0%';
                                
                                // Bersihkan label dari teks persentase legend e.g "Hardware (30%)" -> "Hardware"
                                let cleanLabel = label.split(' (')[0];
                                
                                return ' ' + cleanLabel + ': ' + value + ' tiket (' + percentage + ')';
                            }
                        JS),
                    ],
                ],
            ],
            'cutout' => '65%',
        ];
    }
}
