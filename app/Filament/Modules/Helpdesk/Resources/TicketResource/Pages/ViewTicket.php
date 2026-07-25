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
            // ── Ambil Alih ─────────────────────────────────────────────────────────
            // Tampil ketika tiket belum diambil oleh agent yang sedang login.
            // Setelah klik, halaman reload dan tombol operasional muncul.
            Actions\Action::make('takeOver')
                ->label('Ambil Alih')
                ->icon('heroicon-o-hand-raised')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Ambil Alih Tiket')
                ->modalDescription('Anda akan mengambil alih penanganan tiket ini. Tiket akan langsung berstatus "Dalam Pengerjaan" dan Anda menjadi penanggung jawab.')
                ->action(function (Ticket $record) {
                    $updates = ['assigned_to' => auth()->id()];
                    if ($record->status === TicketStatus::Open->value) {
                        $updates['status'] = TicketStatus::InProgress->value;
                    }
                    $record->update($updates);
                    $this->refreshFormData(['assigned_to', 'status']);
                })
                ->visible(fn (Ticket $record) =>
                    auth()->user()->isItAdmin()
                    && ! in_array($record->status, [TicketStatus::Closed->value, TicketStatus::Resolved->value], true)
                    && $record->assigned_to !== auth()->id()
                ),

            // ── Tugaskan ke IT lain (unassigned only) ──────────────────────────────
            Actions\Action::make('assign')
                ->label('Tugaskan')
                ->icon('heroicon-o-user-plus')
                ->color('gray')
                ->form([
                    \Filament\Forms\Components\Select::make('assigned_to')
                        ->label('Tugaskan Ke')
                        ->options(fn () => \App\Models\User::itAdmins()->pluck('name', 'id'))
                        ->required(),
                ])
                ->action(function (Ticket $record, array $data) {
                    $record->update([
                        'assigned_to' => $data['assigned_to'],
                        'status'      => TicketStatus::InProgress->value,
                    ]);
                })
                ->visible(fn (Ticket $record) =>
                    $record->status === TicketStatus::Open->value
                    && $record->assigned_to === null
                    && auth()->user()->isItAdmin()
                ),

            // ── Panel operasional — tampil hanya setelah agent ambil alih ──────────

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
                ->visible(fn (Ticket $record) =>
                    auth()->user()->isItAdmin()
                    && $record->assigned_to === auth()->id()
                    && in_array($record->status, TicketStatus::openValues(), true)
                ),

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
                ->visible(fn (Ticket $record) =>
                    auth()->user()->isItAdmin()
                    && $record->assigned_to === auth()->id()
                    && in_array($record->status, TicketStatus::openValues(), true)
                ),

            Actions\Action::make('hold_for_sparepart')
                ->label('Pending Spare Part')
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
                        'ticket_id'        => $record->id,
                        'user_id'          => auth()->id(),
                        'message'          => 'Tiket ditahan (Menunggu Sparepart/Vendor): ' . $data['vendor_notes'],
                        'is_internal_note' => true,
                    ]);
                })
                ->visible(fn (Ticket $record) =>
                    auth()->user()->isItAdmin()
                    && $record->assigned_to === auth()->id()
                    && $record->status === TicketStatus::InProgress->value
                ),

            Actions\Action::make('wait_for_user')
                ->label('Pending Konfirmasi')
                ->icon('heroicon-o-pause-circle')
                ->color('info')
                ->form([
                    \Filament\Forms\Components\Textarea::make('reason')
                        ->label('Pertanyaan / Konfirmasi untuk User')
                        ->required()
                        ->placeholder('Misal: Tolong kirimkan screenshot pesan errornya...')
                        ->rows(3),
                ])
                ->requiresConfirmation()
                ->modalHeading('Menunggu Konfirmasi User')
                ->modalDescription('Status tiket akan diubah menjadi "Menunggu Konfirmasi User". Pesan Anda akan dikirim ke user.')
                ->modalSubmitActionLabel('Kirim Konfirmasi')
                ->action(function (Ticket $record, array $data) {
                    $record->update(['status' => TicketStatus::WaitingForUser->value]);
                    \App\Models\TicketResponse::create([
                        'ticket_id'        => $record->id,
                        'user_id'          => auth()->id(),
                        'message'          => 'Menunggu Konfirmasi User: ' . $data['reason'],
                        'is_internal_note' => false,
                    ]);
                })
                ->visible(fn (Ticket $record) =>
                    auth()->user()->isItAdmin()
                    && $record->assigned_to === auth()->id()
                    && $record->status === TicketStatus::InProgress->value
                ),

            Actions\Action::make('reply_confirmation')
                ->label('Jawab Konfirmasi')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->color('primary')
                ->form([
                    \Filament\Forms\Components\Textarea::make('message')
                        ->label('Jawaban')
                        ->required()
                        ->placeholder('Tuliskan jawaban Anda...')
                        ->rows(3),
                    \Filament\Forms\Components\FileUpload::make('attachments')
                        ->label('Lampiran Pendukung')
                        ->multiple()
                        ->maxSize(5120)
                        ->maxFiles(5)
                        ->disk('public')
                        ->directory('ticket-attachments')
                        ->visibility('public'),
                ])
                ->action(function (Ticket $record, array $data) {
                    $record->update(['status' => TicketStatus::InProgress->value]);
                    
                    \App\Models\TicketResponse::create([
                        'ticket_id'        => $record->id,
                        'user_id'          => auth()->id(),
                        'message'          => $data['message'],
                        'is_internal_note' => false,
                    ]);

                    $attachments = $data['attachments'] ?? [];
                    foreach ($attachments as $filePath) {
                        if ($filePath && \Illuminate\Support\Facades\Storage::disk('public')->exists($filePath)) {
                            $record->attachments()->create([
                                'file_name' => basename($filePath),
                                'file_type' => \Illuminate\Support\Facades\Storage::disk('public')->mimeType($filePath),
                                'file_size' => \Illuminate\Support\Facades\Storage::disk('public')->size($filePath),
                                'file_path' => $filePath,
                                'file_data' => null,
                            ]);
                        }
                    }
                })
                ->visible(fn (Ticket $record) => 
                    $record->status === TicketStatus::WaitingForUser->value
                    && $record->user_id === auth()->id()
                ),

            // ── Status recovery actions ─────────────────────────────────────────────

            Actions\Action::make('resume_handling')
                ->label('Lanjutkan Penanganan')
                ->icon('heroicon-o-play-circle')
                ->color('warning')
                ->requiresConfirmation()
                ->action(function (Ticket $record) {
                    $record->update(['status' => TicketStatus::InProgress->value]);
                })
                ->visible(fn (Ticket $record) =>
                    $record->isPausedStatus()
                    && auth()->user()->isItAdmin()
                    && $record->assigned_to === auth()->id()
                ),

            Actions\Action::make('reopen')
                ->label('Buka Kembali')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->form([
                    \Filament\Forms\Components\Textarea::make('reason')
                        ->label('Alasan Buka Kembali')
                        ->required()
                        ->rows(3)
                        ->placeholder('Berikan alasan mengapa tiket ini perlu dibuka kembali...'),
                ])
                ->requiresConfirmation()
                ->action(function (Ticket $record, array $data) {
                    $record->reopen($data['reason']);
                })
                ->visible(fn (Ticket $record) =>
                    in_array($record->status, [TicketStatus::Closed->value, TicketStatus::Resolved->value])
                    && (auth()->user()->isItAdmin() || $record->user_id === auth()->id())
                ),


            // ── Edit (SuperAdmin only) ──────────────────────────────────────────────
            Actions\EditAction::make()
                ->label('Ubah Data')
                ->visible(fn (Ticket $record) => auth()->user()->isSuperAdmin() && $record->status !== TicketStatus::Closed->value),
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
