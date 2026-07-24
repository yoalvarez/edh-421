<?php

namespace App\Filament\Modules\Helpdesk\Resources\TicketResource\Tables\Concerns;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Filament\Tables;

class TicketColumns
{
    public static function make(): array
    {
        return [
            Tables\Columns\TextColumn::make('ticket_number')
                ->label('No. Tiket')
                ->searchable()
                ->sortable()
                ->weight('bold')
                ->color('primary')
                ->url(fn (\App\Models\Ticket $record): string => \App\Filament\Modules\Helpdesk\Resources\TicketResource::getUrl('view', ['record' => $record]))
                ->extraAttributes(['class' => 'hover:underline']),

            Tables\Columns\TextColumn::make('sla.sla_due_at')
                ->label('Batas Pengerjaan')
                ->dateTime('d M Y H:i')
                ->sortable()
                ->placeholder('-')
                ->icon(function ($record) {
                    if (! $record || ! $record->sla?->sla_due_at || ! $record->isOpen()) {
                        return null;
                    }
                    return $record->isSlaOverdue() ? 'heroicon-s-exclamation-triangle' : 'heroicon-s-check-circle';
                })
                ->color(function ($record) {
                    if (! $record || ! $record->sla?->sla_due_at || ! $record->isOpen()) {
                        return 'gray';
                    }
                    return $record->isSlaOverdue() ? 'danger' : 'success';
                }),

            Tables\Columns\TextColumn::make('subject')
                ->label('Subjek')
                ->searchable()
                ->limit(40)
                ->tooltip(fn ($record) => $record->subject),

            Tables\Columns\TextColumn::make('user.name')
                ->label('Pelapor')
                ->searchable()
                ->sortable(),

            Tables\Columns\TextColumn::make('category')
                ->label('Layanan')
                ->badge()
                ->formatStateUsing(fn ($state) => TicketCategory::tryLabel($state))
                ->color(fn (string $state): string => TicketCategory::tryColor($state))
                ->description(fn ($record): string => 'Prioritas: ' . TicketPriority::tryLabel($record->priority)),

            Tables\Columns\TextColumn::make('status')
                ->label('Status')
                ->badge()
                ->formatStateUsing(fn ($state) => TicketStatus::tryLabel($state))
                ->color(fn (string $state): string => TicketStatus::tryColor($state))
                ->description(fn ($record): string => $record->assignedTo ? $record->assignedTo->name : 'Belum ditugaskan'),

            Tables\Columns\TextColumn::make('device.hostname')
                ->label('Perangkat')
                ->default('-')
                ->toggleable(isToggledHiddenByDefault: true),

            Tables\Columns\TextColumn::make('created_at')
                ->label('Dibuat')
                ->dateTime('d M Y H:i')
                ->sortable()
                ->toggleable()
                ->description(fn ($record): string => $record->created_at->diffForHumans()),

            Tables\Columns\TextColumn::make('resolved_at')
                ->label('Diselesaikan')
                ->dateTime('d M Y H:i')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),

            Tables\Columns\TextColumn::make('rating.score')
                ->label('Rating')
                ->formatStateUsing(fn ($state) => $state ? str_repeat('⭐', $state) : '-')
                ->tooltip(fn ($record) => $record->rating?->feedback)
                ->sortable()
                ->toggleable(),
        ];
    }
}
