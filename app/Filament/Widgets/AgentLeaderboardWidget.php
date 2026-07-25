<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;

class AgentLeaderboardWidget extends BaseWidget
{
    protected static ?int $sort = 7;
    protected int | string | array $columnSpan = 'full';
    protected static ?string $heading = 'Peringkat Kinerja Tim IT';

    public static function canView(): bool
    {
        return request()->routeIs('filament.admin.pages.executive-dashboard');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                User::itAdmins()
                    ->withCount(['assignedTickets as resolved_count' => function ($query) {
                        $query->whereIn('status', [
                            \App\Enums\TicketStatus::Resolved->value, 
                            \App\Enums\TicketStatus::Closed->value
                        ]);
                    }])
                    ->orderByDesc('resolved_count')
            )
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Agent')
                    ->searchable()
                    ->weight('bold'),
                
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->color('gray'),

                Tables\Columns\TextColumn::make('resolved_count')
                    ->label('Tiket Terselesaikan')
                    ->badge()
                    ->color('success')
                    ->sortable(),

                Tables\Columns\TextColumn::make('avg_rating')
                    ->label('Rata-rata Rating (CSAT)')
                    ->icon('heroicon-m-star')
                    ->color('warning')
                    ->getStateUsing(function (User $record) {
                        $avg = DB::table('ticket_ratings')
                            ->join('tickets', 'tickets.id', '=', 'ticket_ratings.ticket_id')
                            ->where('tickets.assigned_to', $record->id)
                            ->avg('ticket_ratings.score') ?? 0;
                            
                        return number_format($avg, 1) . ' / 5.0';
                    }),
            ])
            ->paginated(false);
    }
}
