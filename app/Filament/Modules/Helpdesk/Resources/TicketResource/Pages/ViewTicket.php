<?php

namespace App\Filament\Modules\Helpdesk\Resources\TicketResource\Pages;

use App\Enums\TicketStatus;
use App\Filament\Modules\Helpdesk\Resources\TicketResource;
use App\Models\Ticket;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewTicket extends ViewRecord
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('assign')
                ->label('Tugaskan')
                ->icon('heroicon-o-user-plus')
                ->color('warning')
                ->form([
                    \Filament\Forms\Components\Select::make('assigned_to')
                        ->label('Tugaskan Ke')
                        ->options(fn () => \App\Models\User::itAdmins()->pluck('name', 'id'))
                        ->required(),
                ])
                ->action(function (Ticket $record, array $data) {
                    $record->update([
                        'assigned_to' => $data['assigned_to'],
                        'status' => TicketStatus::InProgress->value,
                    ]);
                })
                ->visible(fn (Ticket $record) => $record->status === TicketStatus::Open->value && $record->assigned_to === null && auth()->user()->isItAdmin()),

            Actions\Action::make('resolve')
                ->label('Selesaikan')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->form([
                    \Filament\Forms\Components\Select::make('assigned_to')
                        ->label('Dikerjakan Oleh')
                        ->options(fn () => \App\Models\User::itAdmins()->pluck('name', 'id'))
                        ->default(fn (Ticket $record) => $record->assigned_to ?? auth()->id())
                        ->required(),
                    \Filament\Forms\Components\Textarea::make('resolution_notes')
                        ->label('Catatan Penyelesaian')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (Ticket $record, array $data) {
                    $record->update(['assigned_to' => $data['assigned_to']]);
                    $record->markAsResolved($data['resolution_notes']);
                })
                ->visible(fn (Ticket $record) => in_array($record->status, TicketStatus::openValues(), true) && auth()->user()->isItAdmin()),

            Actions\Action::make('provide_loaner_device')
                ->label('Perangkat Pengganti')
                ->icon('heroicon-o-computer-desktop')
                ->color('success')
                ->form([
                    \Filament\Forms\Components\Select::make('assigned_to')
                        ->label('Dikerjakan Oleh')
                        ->options(fn () => \App\Models\User::itAdmins()->pluck('name', 'id'))
                        ->default(fn (Ticket $record) => $record->assigned_to ?? auth()->id())
                        ->required(),
                    \Filament\Forms\Components\Textarea::make('resolution_notes')
                        ->label('Catatan Peminjaman')
                        ->default('Telah diberikan perangkat pengganti sementara agar user dapat bekerja kembali. Perbaikan perangkat utama dilanjutkan di luar ranah tiket Helpdesk.')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (Ticket $record, array $data) {
                    $record->update(['assigned_to' => $data['assigned_to']]);
                    $record->markAsResolved($data['resolution_notes']);
                })
                ->visible(fn (Ticket $record) => in_array($record->status, TicketStatus::openValues(), true) && auth()->user()->isItAdmin()),

            Actions\Action::make('wait_for_user')
                ->label('Tunggu Konfirmasi User')
                ->icon('heroicon-o-pause-circle')
                ->color('info')
                ->requiresConfirmation()
                ->action(function (Ticket $record) {
                    $record->update(['status' => TicketStatus::WaitingForUser->value]);
                })
                ->visible(fn (Ticket $record) => $record->status === TicketStatus::InProgress->value && auth()->user()->isItAdmin()),

            Actions\Action::make('hold_for_sparepart')
                ->label('Tahan (Sparepart)')
                ->icon('heroicon-o-clock')
                ->color('info')
                ->form([
                    \Filament\Forms\Components\Textarea::make('vendor_notes')
                        ->label('Keterangan / Estimasi')
                        ->placeholder('Misal: Menunggu RAM datang dari Jakarta, estimasi 3 hari')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (Ticket $record, array $data) {
                    $record->update(['status' => TicketStatus::PendingVendor->value]);
                    \App\Models\TicketResponse::create([
                        'ticket_id' => $record->id,
                        'user_id' => auth()->id(),
                        'response' => 'Tiket ditahan (Menunggu Sparepart/Vendor): ' . $data['vendor_notes'],
                        'is_internal_note' => true,
                    ]);
                })
                ->visible(fn (Ticket $record) => $record->status === TicketStatus::InProgress->value && auth()->user()->isItAdmin()),

            Actions\Action::make('resume_handling')
                ->label('Lanjutkan Penanganan')
                ->icon('heroicon-o-play-circle')
                ->color('warning')
                ->requiresConfirmation()
                ->action(function (Ticket $record) {
                    $record->update(['status' => TicketStatus::InProgress->value]);
                })
                ->visible(fn (Ticket $record) => $record->isPausedStatus() && auth()->user()->isItAdmin()),

            Actions\Action::make('reopen')
                ->label('Buka Kembali')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->action(function (Ticket $record) {
                    $record->reopen();
                })
                ->visible(fn (Ticket $record) => $record->status === TicketStatus::Closed->value && (auth()->user()->isItAdmin() || $record->user_id === auth()->id())),

            Actions\Action::make('close')
                ->label('Tutup Tiket')
                ->icon('heroicon-o-archive-box')
                ->color('gray')
                ->requiresConfirmation()
                ->action(function (Ticket $record) {
                    $record->close();
                })
                ->visible(fn (Ticket $record) => $record->status === TicketStatus::Resolved->value && (auth()->user()->isItAdmin() || $record->user_id === auth()->id())),

            Actions\Action::make('takeOver')
                ->label('Ambil Alih')
                ->icon('heroicon-o-hand-raised')
                ->color('warning')
                ->requiresConfirmation()
                ->action(function (Ticket $record) {
                    $updates = ['assigned_to' => auth()->id()];
                    if ($record->status === TicketStatus::Open->value) {
                        $updates['status'] = TicketStatus::InProgress->value;
                    }
                    $record->update($updates);
                })
                ->visible(fn (Ticket $record) => auth()->user()->isItAdmin() && $record->status !== TicketStatus::Closed->value && $record->assigned_to !== auth()->id()),

            Actions\EditAction::make()
                ->visible(fn () => auth()->user()->isSuperAdmin()),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            TicketResource\Widgets\TicketRatingWidget::class,
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            TicketResource\Widgets\TicketChatWidget::class,
        ];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }
}
