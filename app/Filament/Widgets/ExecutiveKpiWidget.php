<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ExecutiveKpiWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected static string $view = 'filament.widgets.executive-kpi-widget';

    public ?string $filter = 'this_month';

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    protected function getFilters(): ?array
    {
        return [
            'today'         => 'Hari Ini',
            'this_week'     => 'Minggu Ini',
            'this_month'    => 'Bulan Ini',
            'last_3_months' => '3 Bulan Terakhir',
            'last_6_months' => '6 Bulan Terakhir',
            'this_year'     => 'Tahun Ini',
        ];
    }

    /**
     * Resolve start/end date and previous-period start/end based on the active filter.
     */
    private function getDateRanges(): array
    {
        $now = Carbon::now();

        return match ($this->filter) {
            'today' => [
                'start'      => $now->copy()->startOfDay(),
                'end'        => $now->copy()->endOfDay(),
                'prevStart'  => $now->copy()->subDay()->startOfDay(),
                'prevEnd'    => $now->copy()->subDay()->endOfDay(),
            ],
            'this_week' => [
                'start'      => $now->copy()->startOfWeek(),
                'end'        => $now->copy()->endOfWeek(),
                'prevStart'  => $now->copy()->subWeek()->startOfWeek(),
                'prevEnd'    => $now->copy()->subWeek()->endOfWeek(),
            ],
            'this_month' => [
                'start'      => $now->copy()->startOfMonth(),
                'end'        => $now->copy()->endOfMonth(),
                'prevStart'  => $now->copy()->subMonth()->startOfMonth(),
                'prevEnd'    => $now->copy()->subMonth()->endOfMonth(),
            ],
            'last_3_months' => [
                'start'      => $now->copy()->subMonths(3)->startOfDay(),
                'end'        => $now->copy()->endOfDay(),
                'prevStart'  => $now->copy()->subMonths(6)->startOfDay(),
                'prevEnd'    => $now->copy()->subMonths(3)->subDay()->endOfDay(),
            ],
            'last_6_months' => [
                'start'      => $now->copy()->subMonths(6)->startOfDay(),
                'end'        => $now->copy()->endOfDay(),
                'prevStart'  => $now->copy()->subMonths(12)->startOfDay(),
                'prevEnd'    => $now->copy()->subMonths(6)->subDay()->endOfDay(),
            ],
            'this_year' => [
                'start'      => $now->copy()->startOfYear(),
                'end'        => $now->copy()->endOfYear(),
                'prevStart'  => $now->copy()->subYear()->startOfYear(),
                'prevEnd'    => $now->copy()->subYear()->endOfYear(),
            ],
            default => [
                'start'      => $now->copy()->startOfMonth(),
                'end'        => $now->copy()->endOfMonth(),
                'prevStart'  => $now->copy()->subMonth()->startOfMonth(),
                'prevEnd'    => $now->copy()->subMonth()->endOfMonth(),
            ],
        };
    }

    /**
     * Build a delta description string: "↑ X% vs periode lalu" or "↓ X%".
     */
    private function buildDelta(float|int $current, float|int $previous): string
    {
        if ($previous <= 0) {
            return 'Tidak ada data periode lalu';
        }

        $delta = round((($current - $previous) / $previous) * 100, 1);

        if ($delta > 0) {
            return "↑ {$delta}% vs periode lalu";
        }

        if ($delta < 0) {
            return "↓ " . abs($delta) . "% vs periode lalu";
        }

        return 'Sama seperti periode lalu';
    }

    /**
     * Build a real weekly trend chart (last 6 data points) for a given count query callback.
     * Returns an array of 6 integers.
     */
    private function buildWeeklyTrend(\Closure $queryBuilder): array
    {
        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $weekStart = Carbon::now()->subWeeks($i)->startOfWeek();
            $weekEnd   = Carbon::now()->subWeeks($i)->endOfWeek();
            $trend[]   = $queryBuilder($weekStart, $weekEnd);
        }
        return $trend;
    }

    protected function getStats(): array
    {
        $ranges = $this->getDateRanges();
        ['start' => $start, 'end' => $end, 'prevStart' => $prevStart, 'prevEnd' => $prevEnd] = $ranges;

        // ----------------------------------------------------------------
        // 1. Tiket Terselesaikan (Resolved + Closed)
        // ----------------------------------------------------------------
        $resolvedCount = Ticket::whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])
            ->whereBetween('resolved_at', [$start, $end])
            ->count();

        $resolvedCountPrev = Ticket::whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])
            ->whereBetween('resolved_at', [$prevStart, $prevEnd])
            ->count();

        $resolvedTrend = $this->buildWeeklyTrend(fn($ws, $we) =>
            Ticket::whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])
                ->whereBetween('resolved_at', [$ws, $we])
                ->count()
        );

        // ----------------------------------------------------------------
        // 2. Current Backlog (Open + In Progress) — snapshot, no date filter
        // ----------------------------------------------------------------
        $backlogCount = Ticket::whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])->count();

        $backlogTrend = $this->buildWeeklyTrend(fn($ws, $we) =>
            Ticket::whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])
                ->where('created_at', '<=', $we)
                ->count()
        );

        // ----------------------------------------------------------------
        // 3. SLA Compliance Rate (dalam periode)
        // ----------------------------------------------------------------
        $totalTicketsWithSla = Ticket::has('sla')
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $breachedTickets = Ticket::whereHas('sla', function ($query) use ($start, $end) {
            $query->whereColumn('tickets.resolved_at', '>', 'ticket_sla.sla_due_at')
                  ->orWhere(function ($q) {
                      $q->whereNull('tickets.resolved_at')->where('ticket_sla.sla_due_at', '<', now());
                  });
        })
        ->whereBetween('tickets.created_at', [$start, $end])
        ->count();

        $compliantTickets  = max(0, $totalTicketsWithSla - $breachedTickets);
        $slaComplianceRate = $totalTicketsWithSla > 0
            ? round(($compliantTickets / $totalTicketsWithSla) * 100, 1)
            : 100;

        // SLA trend — compliance rate per minggu (6 minggu terakhir)
        $slaTrend = $this->buildWeeklyTrend(function ($ws, $we) {
            $total    = Ticket::has('sla')->whereBetween('created_at', [$ws, $we])->count();
            $breached = Ticket::whereHas('sla', function ($q) {
                $q->whereColumn('tickets.resolved_at', '>', 'ticket_sla.sla_due_at')
                  ->orWhere(fn($q2) => $q2->whereNull('tickets.resolved_at')->where('ticket_sla.sla_due_at', '<', now()));
            })->whereBetween('tickets.created_at', [$ws, $we])->count();
            return $total > 0 ? round((($total - $breached) / $total) * 100, 1) : 100;
        });

        // Prev period SLA for delta
        $prevTotalSla   = Ticket::has('sla')->whereBetween('created_at', [$prevStart, $prevEnd])->count();
        $prevBreached   = Ticket::whereHas('sla', function ($q) {
            $q->whereColumn('tickets.resolved_at', '>', 'ticket_sla.sla_due_at');
        })->whereBetween('tickets.created_at', [$prevStart, $prevEnd])->count();
        $prevSlaRate    = $prevTotalSla > 0 ? round((($prevTotalSla - $prevBreached) / $prevTotalSla) * 100, 1) : 100;

        // ----------------------------------------------------------------
        // 4. Rata-rata CSAT (dalam periode)
        // ----------------------------------------------------------------
        $averageCsat = DB::table('ticket_ratings')
            ->whereBetween('created_at', [$start, $end])
            ->avg('score') ?? 0;

        $prevAverageCsat = DB::table('ticket_ratings')
            ->whereBetween('created_at', [$prevStart, $prevEnd])
            ->avg('score') ?? 0;

        $csatTrend = $this->buildWeeklyTrend(fn($ws, $we) =>
            round(DB::table('ticket_ratings')->whereBetween('created_at', [$ws, $we])->avg('score') ?? 0, 1)
        );

        // ----------------------------------------------------------------
        // Build Stat cards
        // ----------------------------------------------------------------
        return [
            Stat::make('Current Backlog', number_format($backlogCount))
                ->description('Tiket belum selesai — ' . $this->buildDelta($backlogCount, array_sum($backlogTrend) > 0 ? $backlogTrend[4] : $backlogCount))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($backlogCount > 50 ? 'danger' : 'info')
                ->chart($backlogTrend),

            Stat::make('Tiket Terselesaikan', number_format($resolvedCount))
                ->description($this->buildDelta($resolvedCount, $resolvedCountPrev))
                ->descriptionIcon($resolvedCount >= $resolvedCountPrev ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($resolvedCount >= $resolvedCountPrev ? 'success' : 'warning')
                ->chart($resolvedTrend),

            Stat::make('SLA Compliance Rate', $slaComplianceRate . '%')
                ->description($this->buildDelta($slaComplianceRate, $prevSlaRate))
                ->descriptionIcon($slaComplianceRate >= 90 ? 'heroicon-m-check-badge' : 'heroicon-m-clock')
                ->color($slaComplianceRate >= 90 ? 'success' : 'danger')
                ->chart($slaTrend),

            Stat::make('Rata-rata CSAT', number_format($averageCsat, 1) . ' / 5.0')
                ->description($this->buildDelta($averageCsat, $prevAverageCsat))
                ->descriptionIcon($averageCsat >= 4 ? 'heroicon-m-star' : 'heroicon-m-face-frown')
                ->color($averageCsat >= 4 ? 'success' : 'warning')
                ->chart($csatTrend),
        ];
    }
}
