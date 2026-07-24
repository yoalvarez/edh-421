<?php

namespace App\Filament\Modules\Helpdesk\Resources\TicketResource\Widgets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;

class TicketChatWidget extends Widget
{
    protected static string $view = 'filament.resources.ticket-resource.widgets.ticket-chat-widget';

    protected int|string|array $columnSpan = 'full';

    public ?Model $record = null;

    public string $message = '';

    public bool $isInternalNote = false;

    public function sendMessage(): void
    {
        $this->validate([
            'message' => 'required|min:3',
        ], [
            'message.required' => 'Pesan tidak boleh kosong',
            'message.min' => 'Pesan minimal 3 karakter',
        ]);

        /** @var Ticket $ticket */
        $ticket = $this->record;

        $isAdmin = auth()->user()->isItAdmin();

        $ticket->responses()->create([
            'user_id' => auth()->id(),
            'message' => nl2br(e($this->message)),
            'is_internal_note' => $isAdmin && $this->isInternalNote,
        ]);

        // Set first_responded_at jika admin merespons untuk pertama kali (bukan catatan internal)
        if ($isAdmin && ! $this->isInternalNote && ! $ticket->sla?->first_responded_at) {
            $ticket->sla()->updateOrCreate(
                ['ticket_id' => $ticket->id],
                ['first_responded_at' => now()]
            );
        }

        // Update status jika admin merespon dan tiket masih open
        if ($isAdmin && $ticket->status === TicketStatus::Open->value && ! $this->isInternalNote) {
            $ticket->update(['status' => TicketStatus::InProgress->value]);
        }

        // Jika pelapor membalas saat status waiting_for_user, lanjutkan penanganan
        $isReporter = (int) auth()->id() === (int) $ticket->user_id;
        if ($isReporter && $ticket->status === TicketStatus::WaitingForUser->value) {
            $ticket->update(['status' => TicketStatus::InProgress->value]);
        }

        $this->message = '';
        $this->isInternalNote = false;

        Notification::make()
            ->title('Pesan terkirim')
            ->success()
            ->send();
    }

    protected function getViewData(): array
    {
        /** @var Ticket $ticket */
        $ticket = $this->record;

        $isAdmin = auth()->user()->isItAdmin();

        $responses = $ticket->responses()
            ->with('user')
            ->when(! $isAdmin, function ($query) {
                $query->where('is_internal_note', false);
            })
            ->orderBy('created_at', 'asc')
            ->get();

        return [
            'responses' => $responses,
            'ticket' => $ticket,
            'isAdmin' => $isAdmin,
        ];
    }
}
