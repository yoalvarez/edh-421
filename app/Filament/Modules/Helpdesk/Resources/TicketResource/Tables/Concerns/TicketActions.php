<?php

namespace App\Filament\Modules\Helpdesk\Resources\TicketResource\Tables\Concerns;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketRating;
use App\Models\User;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Illuminate\Database\Eloquent\Collection;

class TicketActions
{
    public static function rowActions(): array
    {
        return [
            Tables\Actions\Action::make('assign')
                ->label('Tugaskan')
                ->icon('heroicon-o-user-plus')
                ->iconButton()
                ->tooltip('Tugaskan')
                ->color('warning')
                ->form([
                    Forms\Components\Select::make('assigned_to')
                        ->label('Tugaskan Ke')
                        ->options(fn () => self::adminOptions())
                        ->required(),
                ])
                ->action(function (Ticket $record, array $data) {
                    $record->update([
                        'assigned_to' => $data['assigned_to'],
                        'status' => TicketStatus::InProgress->value,
                    ]);
                })
                ->visible(fn (Ticket $record) => $record->status === TicketStatus::Open->value && $record->assigned_to === null && auth()->user()->isItAdmin()),

            Tables\Actions\Action::make('resolve')
                ->label('Selesaikan')
                ->icon('heroicon-o-check-circle')
                ->iconButton()
                ->tooltip('Selesaikan')
                ->color('success')
                ->form([
                    Forms\Components\Select::make('assigned_to')
                        ->label('Dikerjakan Oleh')
                        ->options(fn () => self::adminOptions())
                        ->default(fn (Ticket $record) => $record->assigned_to ?? auth()->id())
                        ->required(),
                    Forms\Components\Textarea::make('resolution_notes')
                        ->label('Catatan Penyelesaian')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (Ticket $record, array $data) {
                    $record->update(['assigned_to' => $data['assigned_to']]);
                    $record->markAsResolved($data['resolution_notes']);
                })
                ->visible(fn (Ticket $record) => in_array($record->status, TicketStatus::openValues(), true) && auth()->user()->isItAdmin()),

            Tables\Actions\Action::make('provide_loaner_device')
                ->label('Perangkat Pengganti')
                ->icon('heroicon-o-computer-desktop')
                ->iconButton()
                ->tooltip('Berikan Perangkat Pengganti')
                ->color('success')
                ->form([
                    Forms\Components\Select::make('assigned_to')
                        ->label('Dikerjakan Oleh')
                        ->options(fn () => self::adminOptions())
                        ->default(fn (Ticket $record) => $record->assigned_to ?? auth()->id())
                        ->required(),
                    Forms\Components\Textarea::make('resolution_notes')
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

            Tables\Actions\Action::make('wait_for_user')
                ->label('Tunggu Konfirmasi User')
                ->icon('heroicon-o-pause-circle')
                ->iconButton()
                ->tooltip('Tunggu Konfirmasi User')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Tunggu Konfirmasi User?')
                ->modalDescription('Status tiket akan diubah menjadi "Menunggu User". Pelapor akan mendapat notifikasi.')
                ->modalSubmitActionLabel('Ya, Tunggu User')
                ->action(function (Ticket $record) {
                    $record->update(['status' => TicketStatus::WaitingForUser->value]);
                })
                ->visible(fn (Ticket $record) => $record->status === TicketStatus::InProgress->value
                    && auth()->user()->isItAdmin()
                ),

            Tables\Actions\Action::make('hold_for_sparepart')
                ->label('Tahan (Sparepart)')
                ->icon('heroicon-o-clock')
                ->iconButton()
                ->tooltip('Tahan untuk Sparepart/Vendor')
                ->color('info')
                ->form([
                    Forms\Components\Textarea::make('vendor_notes')
                        ->label('Keterangan / Estimasi')
                        ->placeholder('Misal: Menunggu RAM datang dari Jakarta, estimasi 3 hari')
                        ->required()
                        ->rows(3),
                ])
                ->modalHeading('Tahan Tiket untuk Sparepart?')
                ->modalDescription('Status akan berubah menjadi "Menunggu Sparepart" dan SLA akan di-pause sementara.')
                ->modalSubmitActionLabel('Ya, Tahan Tiket')
                ->action(function (Ticket $record, array $data) {
                    // Update status
                    $record->update(['status' => TicketStatus::PendingVendor->value]);
                    
                    // Add an internal comment/audit
                    \App\Models\TicketResponse::create([
                        'ticket_id' => $record->id,
                        'user_id' => auth()->id(),
                        'response' => 'Tiket ditahan (Menunggu Sparepart/Vendor): ' . $data['vendor_notes'],
                        'is_internal_note' => true,
                    ]);
                })
                ->visible(fn (Ticket $record) => $record->status === TicketStatus::InProgress->value
                    && auth()->user()->isItAdmin()
                ),

            Tables\Actions\Action::make('resume_handling')
                ->label('Lanjutkan Penanganan')
                ->icon('heroicon-o-play-circle')
                ->iconButton()
                ->tooltip('Lanjutkan Penanganan')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Lanjutkan Penanganan?')
                ->modalDescription('Status tiket akan dikembalikan ke "Diproses".')
                ->modalSubmitActionLabel('Ya, Lanjutkan')
                ->action(function (Ticket $record) {
                    $record->update(['status' => TicketStatus::InProgress->value]);
                })
                ->visible(fn (Ticket $record) => $record->isPausedStatus()
                    && auth()->user()->isItAdmin()
                ),

            Tables\Actions\Action::make('reopen')
                ->label('Buka Kembali')
                ->icon('heroicon-o-arrow-path')
                ->iconButton()
                ->tooltip('Buka Kembali')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Buka Kembali Tiket?')
                ->modalDescription('Tiket akan dikembalikan ke antrian dan dapat ditangani kembali.')
                ->modalSubmitActionLabel('Ya, Buka Kembali')
                ->action(fn (Ticket $record) => $record->reopen())
                ->visible(fn (Ticket $record) => $record->status === TicketStatus::Closed->value
                    && (
                        auth()->user()->isItAdmin()
                        || $record->user_id === auth()->id()
                    )
                ),

            Tables\Actions\Action::make('rate')
                ->label('Beri Rating')
                ->icon('heroicon-o-star')
                ->iconButton()
                ->tooltip('Beri Rating')
                ->color('warning')
                ->form([
                    Forms\Components\Placeholder::make('rating_info')
                        ->label('')
                        ->content('Bagaimana penilaian Anda atas penyelesaian tiket ini?'),
                    Forms\Components\Select::make('score')
                        ->label('Rating')
                        ->options([
                            1 => '⭐ 1 - Sangat Buruk',
                            2 => '⭐⭐ 2 - Buruk',
                            3 => '⭐⭐⭐ 3 - Cukup',
                            4 => '⭐⭐⭐⭐ 4 - Baik',
                            5 => '⭐⭐⭐⭐⭐ 5 - Sangat Baik',
                        ])
                        ->required()
                        ->native(false),
                    Forms\Components\Textarea::make('feedback')
                        ->label('Komentar (opsional)')
                        ->rows(2)
                        ->maxLength(500)
                        ->placeholder('Ceritakan pengalaman Anda...'),
                ])
                ->action(function (Ticket $record, array $data) {
                    TicketRating::create([
                        'ticket_id' => $record->id,
                        'user_id' => auth()->id(),
                        'score' => $data['score'],
                        'feedback' => trim($data['feedback'] ?? '') ?: null,
                    ]);
                    $record->close();
                    Notification::make()
                        ->title('Terima kasih atas penilaian Anda!')
                        ->success()
                        ->send();
                })
                ->modalHeading('Beri Penilaian Tiket')
                ->modalSubmitActionLabel('Kirim Penilaian')
                ->visible(fn (Ticket $record) => $record->canBeRated() && (int) $record->user_id === (int) auth()->id()),


            Tables\Actions\EditAction::make()
                ->iconButton()
                ->tooltip('Ubah')
                ->visible(fn () => auth()->user()->isItAdmin()),
            Tables\Actions\DeleteAction::make()
                ->iconButton()
                ->tooltip('Hapus')
                ->visible(fn () => auth()->user()->isItAdmin()),
        ];
    }

    public static function bulkActions(): array
    {
        return [
            Tables\Actions\BulkActionGroup::make([
                Tables\Actions\BulkAction::make('bulk_assign')
                    ->label('Tugaskan ke Admin')
                    ->icon('heroicon-o-user-plus')
                    ->color('warning')
                    ->form([
                        Forms\Components\Select::make('assigned_to')
                            ->label('Tugaskan Ke')
                            ->options(fn () => self::adminOptions())
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $conflictTickets = $records->filter(function ($ticket) use ($data) {
                            /** @var \App\Models\Ticket $ticket */
                            return $ticket->assigned_to !== null && (int)$ticket->assigned_to !== (int)$data['assigned_to'];
                        });

                        if ($conflictTickets->isNotEmpty()) {
                            Notification::make()
                                ->title('Aksi Ditolak')
                                ->body('Beberapa tiket yang dipilih sudah ditugaskan ke petugas lain. Silakan ubah secara individual.')
                                ->danger()
                                ->send();
                            
                            return; // abort action
                        }

                        $records->each(function (Ticket $ticket) use ($data) {
                            $ticket->update([
                                'assigned_to' => $data['assigned_to'],
                                'status' => $ticket->status === TicketStatus::Open->value ? TicketStatus::InProgress->value : $ticket->status,
                            ]);
                        });

                        Notification::make()
                            ->title('Berhasil ditugaskan')
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion()
                    ->visible(fn () => auth()->user()->isItAdmin()),

                Tables\Actions\BulkAction::make('bulk_change_status')
                    ->label('Ubah Status')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->form([
                        Forms\Components\Select::make('status')
                            ->label('Status Baru')
                            ->options(
                                collect(TicketStatus::options())
                                    ->except(TicketStatus::Closed->value)
                                    ->all()
                            )
                            ->required()
                            ->live(),
                        
                        Forms\Components\Select::make('assigned_to')
                            ->label('Dikerjakan Oleh')
                            ->options(fn () => self::adminOptions())
                            ->default(auth()->id())
                            ->required(fn (Forms\Get $get) => $get('status') === TicketStatus::Resolved->value)
                            ->visible(fn (Forms\Get $get) => $get('status') === TicketStatus::Resolved->value),
                            
                        Forms\Components\Textarea::make('resolution_notes')
                            ->label('Catatan Penyelesaian')
                            ->required(fn (Forms\Get $get) => $get('status') === TicketStatus::Resolved->value)
                            ->rows(3)
                            ->visible(fn (Forms\Get $get) => $get('status') === TicketStatus::Resolved->value),
                    ])
                    ->action(function (Collection $records, array $data) {
                        if ($data['status'] === TicketStatus::Resolved->value) {
                            $conflictTickets = $records->filter(function ($ticket) use ($data) {
                                /** @var \App\Models\Ticket $ticket */
                                return $ticket->assigned_to !== null && (int)$ticket->assigned_to !== (int)$data['assigned_to'];
                            });

                            if ($conflictTickets->isNotEmpty()) {
                                Notification::make()
                                    ->title('Aksi Ditolak')
                                    ->body('Beberapa tiket yang dipilih sudah ditugaskan ke petugas lain. Silakan selesaikan secara individual.')
                                    ->danger()
                                    ->send();
                                
                                return; // abort action
                            }
                        }

                        $records->each(function (Ticket $ticket) use ($data) {
                            if ($data['status'] === TicketStatus::Resolved->value) {
                                $ticket->update(['assigned_to' => $data['assigned_to']]);
                                $ticket->markAsResolved($data['resolution_notes'] ?? null);
                            } else {
                                $ticket->update(['status' => $data['status']]);
                            }
                        });

                        Notification::make()
                            ->title('Status berhasil diubah')
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion()
                    ->visible(fn () => auth()->user()->isItAdmin()),

                Tables\Actions\DeleteBulkAction::make(),
            ]),
        ];
    }

    private static function adminOptions()
    {
        return User::role(\App\Models\User::ROLE_AGENT)
            ->withCount(['assignedTickets as active_tickets' => fn ($query) => $query->whereIn('status', TicketStatus::openValues()),
            ])
            ->get()
            ->mapWithKeys(fn ($user) => [$user->id => "{$user->name} ({$user->active_tickets} aktif)"]);
    }
}
