<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Models\User;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AgentLeaderboardWidget extends BaseWidget
{
    protected static ?int $sort = 7;

    protected int | string | array $columnSpan = 'full';

    // Heading dirender manual di custom blade view
    protected static ?string $heading = null;


    public string $period = 'this_month';

    // Custom view dihapus, kita akan render dropdown langsung di dalam header tabel

    public function periodOptions(): array
    {
        return [
            'this_month'    => 'Bulan Ini',
            'last_3_months' => '3 Bulan Terakhir',
            'last_6_months' => '6 Bulan Terakhir',
            'this_year'     => 'Tahun Ini',
            'all_time'      => 'Semua Waktu',
        ];
    }

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    /**
     * Header actions: dropdown filter period
     */
    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * Resolve date range for the selected period.
     * Returns [start, end] or null for all_time.
     */
    private function getDateRange(): ?array
    {
        $now = Carbon::now();

        return match ($this->period) {
            'this_month'    => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'last_3_months' => [$now->copy()->subMonths(3)->startOfDay(), $now->copy()->endOfDay()],
            'last_6_months' => [$now->copy()->subMonths(6)->startOfDay(), $now->copy()->endOfDay()],
            'this_year'     => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'all_time'      => null,
            default         => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };
    }

    public function table(Table $table): Table
    {
        $dateRange = $this->getDateRange();

        return $table
            ->heading('') // Kosongkan agar tidak dobel dengan custom header
            ->header(view('filament.widgets.agent-leaderboard-header'))
            ->query(
                User::itAdmins()
                    ->withCount([
                        // Tiket terselesaikan dalam periode
                        'assignedTickets as resolved_count' => function (Builder $query) use ($dateRange) {
                            $query->whereIn('status', [
                                TicketStatus::Resolved->value,
                                TicketStatus::Closed->value,
                            ]);
                            if ($dateRange) {
                                $query->whereBetween('resolved_at', $dateRange);
                            }
                        },
                        // Tiket masih in-progress (snapshot saat ini)
                        'assignedTickets as in_progress_count' => function (Builder $query) {
                            $query->whereIn('status', [
                                TicketStatus::Open->value,
                                TicketStatus::InProgress->value,
                            ]);
                        },
                        // SLA yang dilanggar dalam periode
                        'assignedTickets as sla_breach_count' => function (Builder $query) use ($dateRange) {
                            $query->whereHas('sla', function (Builder $slaQuery) {
                                $slaQuery->whereNotNull('sla_breach_sent_at');
                            });
                            if ($dateRange) {
                                $query->whereBetween('tickets.created_at', $dateRange);
                            }
                        },
                    ])
                    // Avg rating — dihitung di level SQL agar tidak N+1
                    ->addSelect([
                        'avg_rating' => DB::table('ticket_ratings')
                            ->selectRaw('COALESCE(AVG(ticket_ratings.score), 0)')
                            ->join('tickets', 'tickets.id', '=', 'ticket_ratings.ticket_id')
                            ->whereColumn('tickets.assigned_to', 'users.id')
                            ->when($dateRange, fn($q) => $q->whereBetween('ticket_ratings.created_at', $dateRange)),

                        // Rata-rata jam penyelesaian
                        'avg_resolution_hours' => DB::table('tickets as t2')
                            ->selectRaw('COALESCE(AVG(TIMESTAMPDIFF(HOUR, t2.created_at, t2.resolved_at)), 0)')
                            ->whereColumn('t2.assigned_to', 'users.id')
                            ->whereNotNull('t2.resolved_at')
                            ->when($dateRange, fn($q) => $q->whereBetween('t2.resolved_at', $dateRange)),
                    ])
                    ->orderByDesc('resolved_count')
            )
            ->headerActions([])
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Agent')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('resolved_count')
                    ->label('Selesai')
                    ->badge()
                    ->color('success')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('in_progress_count')
                    ->label('Sedang Dikerjakan')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('sla_breach_count')
                    ->label('SLA Terlanggar')
                    ->badge()
                    ->color(fn($state) => $state > 0 ? 'danger' : 'success')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('avg_resolution_hours')
                    ->label('Rata-rata Selesai')
                    ->formatStateUsing(fn($state) => number_format((float) $state, 1) . ' jam')
                    ->icon('heroicon-m-clock')
                    ->color('gray')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('avg_rating')
                    ->label('Rata-rata CSAT')
                    ->formatStateUsing(fn($state) => number_format((float) $state, 1) . ' / 5.0')
                    ->icon('heroicon-m-star')
                    ->color(fn($state) => (float) $state >= 4 ? 'warning' : 'gray')
                    ->sortable()
                    ->alignCenter(),
            ])
            ->paginated(false);
    }
}
