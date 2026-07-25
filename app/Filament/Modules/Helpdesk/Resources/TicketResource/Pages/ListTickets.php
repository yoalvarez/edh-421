<?php

namespace App\Filament\Modules\Helpdesk\Resources\TicketResource\Pages;

use App\Enums\TicketStatus;
use App\Filament\Modules\Helpdesk\Resources\TicketResource;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListTickets extends ListRecords
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('create')
                ->label('Rekam Tiket')
                ->icon('heroicon-o-plus')
                ->url(TicketResource::getUrl('select-service')),
        ];
    }

    public function getTabs(): array
    {
        $user = auth()->user();
        $isAdmin = $user->isItAdmin();

        // Helper untuk membuat query dengan filter user
        $getCount = function (string $status) use ($user, $isAdmin) {
            $query = \App\Models\Ticket::where('status', $status);
            if (! $isAdmin) {
                $query->where('user_id', $user->id);
            }

            return $query->count();
        };

        $tabs = ['all' => Tab::make('Semua')];

        foreach (TicketStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->label())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status->value))
                ->badge(fn () => $getCount($status->value))
                ->badgeColor($status->color());
        }

        return $tabs;
    }
}
