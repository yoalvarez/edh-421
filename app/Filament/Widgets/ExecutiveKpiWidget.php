<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class ExecutiveKpiWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    protected function getStats(): array
    {
        // 1. Total Tickets Resolved
        $resolvedCount = Ticket::whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])->count();
        
        // 2. SLA Compliance Rate
        $totalTicketsWithSla = Ticket::has('sla')->count();
        
        $breachedTickets = Ticket::whereHas('sla', function ($query) {
            $query->whereColumn('tickets.resolved_at', '>', 'ticket_sla.sla_due_at')
                  ->orWhere(function($q) {
                      $q->whereNull('tickets.resolved_at')->where('ticket_sla.sla_due_at', '<', now());
                  });
        })->count();
        
        $compliantTickets = max(0, $totalTicketsWithSla - $breachedTickets);
        $slaComplianceRate = $totalTicketsWithSla > 0 ? round(($compliantTickets / $totalTicketsWithSla) * 100, 1) : 100;

        // 3. Average CSAT
        $averageCsat = DB::table('ticket_ratings')->avg('score') ?? 0;
        
        // 4. Current Backlog
        $backlogCount = Ticket::whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])->count();

        return [
            Stat::make('Current Backlog', number_format($backlogCount))
                ->description('Total tiket yang belum diselesaikan (Hutang Pekerjaan)')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($backlogCount > 50 ? 'danger' : 'info')
                ->chart([$backlogCount, $backlogCount+5, $backlogCount-2, $backlogCount]),
            Stat::make('Tiket Terselesaikan', number_format($resolvedCount))
                ->description('Total tiket yang berhasil ditangani')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success')
                ->chart([7, 2, 10, 3, 15, 4, 17]), // Mock trend line for visuals

            Stat::make('SLA Compliance Rate', $slaComplianceRate . '%')
                ->description('Penyelesaian sesuai batas waktu target')
                ->descriptionIcon('heroicon-m-clock')
                ->color($slaComplianceRate >= 90 ? 'success' : 'danger')
                ->chart([100, 95, 98, 90, 92, $slaComplianceRate]),

            Stat::make('Rata-rata CSAT', number_format($averageCsat, 1) . ' / 5.0')
                ->description('Kepuasan pengguna (Customer Satisfaction)')
                ->descriptionIcon('heroicon-m-star')
                ->color($averageCsat >= 4 ? 'success' : 'warning')
                ->chart([3, 4, 4.5, 4, 4.8, $averageCsat]),
        ];
    }
}
