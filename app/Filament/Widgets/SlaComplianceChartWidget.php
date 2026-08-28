<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SlaComplianceChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Kepatuhan SLA (Met vs Breached)';

    protected static ?int $sort = 5;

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

    protected function getData(): array
    {
        $monthCount = match ($this->filter) {
            '3_months'  => 3,
            '12_months' => 12,
            default     => 6,
        };

        $labels      = [];
        $metData     = [];
        $breachedData = [];
        $rateData    = [];

        for ($i = $monthCount - 1; $i >= 0; $i--) {
            $date = Carbon::now()->startOfMonth()->subMonths($i);
            $labels[] = $date->format('M Y');

            // Ambil tiket yang selesai (Resolved/Closed) dalam bulan ini
            // dan HANYA yang memiliki relasi SLA (tiket tanpa SLA dikecualikan)
            $ticketsInMonth = Ticket::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->whereIn('status', [
                    TicketStatus::Resolved->value,
                    TicketStatus::Closed->value,
                ])
                ->has('sla')        // ← Hanya tiket yang punya SLA
                ->with('sla')
                ->get();

            $met      = 0;
            $breached = 0;

            foreach ($ticketsInMonth as $ticket) {
                if ($ticket->sla->sla_breach_sent_at) {
                    // Sudah dikirim notif breach → pasti terlambat
                    $breached++;
                } elseif ($ticket->resolved_at && $ticket->resolved_at <= $ticket->sla->sla_due_at) {
                    // Selesai sebelum/tepat batas → terpenuhi
                    $met++;
                } elseif ($ticket->resolved_at && $ticket->resolved_at > $ticket->sla->sla_due_at) {
                    // Selesai tapi lewat batas → terlambat
                    $breached++;
                }
                // Tiket yang sudah closed tapi resolved_at null → skip (data anomali)
            }

            $total      = $met + $breached;
            $rateData[] = $total > 0 ? round(($met / $total) * 100, 1) : null;

            $metData[]      = $met;
            $breachedData[] = $breached;
        }

        return [
            'datasets' => [
                [
                    'label'           => 'SLA Terpenuhi',
                    'data'            => $metData,
                    'backgroundColor' => '#10b981',
                    'stack'           => 'Stack 0',
                    'yAxisID'         => 'y',
                ],
                [
                    'label'           => 'SLA Terlambat',
                    'data'            => $breachedData,
                    'backgroundColor' => '#ef4444',
                    'stack'           => 'Stack 0',
                    'yAxisID'         => 'y',
                ],
                [
                    'label'       => 'Compliance Rate (%)',
                    'data'        => $rateData,
                    'type'        => 'line',
                    'borderColor' => '#6366f1',
                    'backgroundColor' => 'transparent',
                    'borderWidth' => 2,
                    'borderDash'  => [4, 3],
                    'pointBackgroundColor' => '#6366f1',
                    'pointRadius' => 4,
                    'yAxisID'     => 'y2',
                    'spanGaps'    => true,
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
            'scales' => [
                'x' => [
                    'stacked' => true,
                ],
                'y' => [
                    'stacked'      => true,
                    'beginAtZero'  => true,
                    'title'        => [
                        'display' => true,
                        'text'    => 'Jumlah Tiket',
                    ],
                ],
                'y2' => [
                    'position'    => 'right',
                    'beginAtZero' => true,
                    'max'         => 100,
                    'title'       => [
                        'display' => true,
                        'text'    => 'Compliance (%)',
                    ],
                    'grid' => [
                        'drawOnChartArea' => false,
                    ],
                ],
            ],
        ];
    }
}
