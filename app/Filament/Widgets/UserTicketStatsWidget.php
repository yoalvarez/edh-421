<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class UserTicketStatsWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        $user = Auth::user();
        return $user && !$user->isItAdmin();
    }

    protected function getStats(): array
    {
        $userId = Auth::id();

        $activeTickets = Ticket::where('user_id', $userId)
            ->whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])
            ->count();

        $waitingTickets = Ticket::where('user_id', $userId)
            ->where('status', TicketStatus::WaitingForUser->value)
            ->count();

        $resolvedTickets = Ticket::where('user_id', $userId)
            ->whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])
            ->count();

        return [
            Stat::make('Tiket Aktif', $activeTickets)
                ->description('Sedang diproses tim IT')
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('primary'),

            Stat::make('Menunggu Konfirmasi', $waitingTickets)
                ->description('Butuh respon Anda')
                ->descriptionIcon('heroicon-m-exclamation-circle')
                ->color($waitingTickets > 0 ? 'warning' : 'gray'),

            Stat::make('Tiket Selesai', $resolvedTickets)
                ->description('Masalah teratasi')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
        ];
    }
}
