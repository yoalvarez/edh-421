<?php

namespace App\Filament\Widgets;

use App\Models\Ticket;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SlaComplianceChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Kepatuhan SLA (Met vs Breached)';
    
    protected static ?int $sort = 5;

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    protected function getData(): array
    {
        $labels = [];
        $metData = [];
        $breachedData = [];

        // Last 6 months
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->startOfMonth()->subMonths($i);
            $labels[] = $date->format('M Y');
            
            $ticketsInMonth = Ticket::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->whereIn('status', [\App\Enums\TicketStatus::Resolved->value, \App\Enums\TicketStatus::Closed->value])
                ->with('sla')
                ->get();

            $met = 0;
            $breached = 0;

            foreach ($ticketsInMonth as $ticket) {
                if ($ticket->sla && $ticket->sla->sla_breach_sent_at) {
                    $breached++;
                } else if ($ticket->sla && $ticket->resolved_at && $ticket->resolved_at <= $ticket->sla->sla_due_at) {
                    $met++;
                } else if ($ticket->sla && $ticket->resolved_at && $ticket->resolved_at > $ticket->sla->sla_due_at) {
                    $breached++;
                } else {
                    // Default assume met if no breach recorded and it's closed
                    $met++;
                }
            }

            $metData[] = $met;
            $breachedData[] = $breached;
        }

        return [
            'datasets' => [
                [
                    'label' => 'SLA Terpenuhi',
                    'data' => $metData,
                    'backgroundColor' => '#10b981', // Emerald 500
                    'stack' => 'Stack 0',
                ],
                [
                    'label' => 'SLA Terlambat',
                    'data' => $breachedData,
                    'backgroundColor' => '#ef4444', // Red 500
                    'stack' => 'Stack 0',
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
                    'stacked' => true,
                ],
            ],
        ];
    }
}
