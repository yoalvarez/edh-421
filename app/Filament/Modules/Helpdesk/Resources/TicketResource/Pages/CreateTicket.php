<?php

namespace App\Filament\Modules\Helpdesk\Resources\TicketResource\Pages;

use App\Filament\Modules\Helpdesk\Resources\TicketResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateTicket extends CreateRecord
{
    protected static string $resource = TicketResource::class;

    /** Prefill form dengan kategori layanan yang dipilih dari halaman SelectTicketService */
    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        $category = request()->query('category');

        $this->form->fill(array_filter([
            'user_id' => auth()->id(),
            'category' => $category,
            'priority' => \App\Enums\TicketPriority::Medium->value,
            'status' => \App\Enums\TicketStatus::Open->value,
        ]));

        $this->callHook('afterFill');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label('Pilih Layanan Lain')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(TicketResource::getUrl('select-service')),
        ];
    }

    public function viewArticleAction(): Actions\Action
    {
        return Actions\Action::make('viewArticle')
            ->slideOver()
            ->modalHeading(fn (array $arguments) => \App\Models\Article::find($arguments['id'] ?? null)?->title)
            ->infolist(function (array $arguments) {
                $article = \App\Models\Article::find($arguments['id'] ?? null);
                return $article 
                    ? \App\Filament\Modules\KnowledgeManagement\Resources\ArticleResource\Infolists\ArticleInfolist::configure(
                        \Filament\Infolists\Infolist::make()->record($article)
                    ) 
                    : null;
            })
            ->modalFooterActionsAlignment(\Filament\Support\Enums\Alignment::Start)
            ->extraModalFooterActions(fn (Actions\Action $parentAction): array => [
                Actions\Action::make('voteHelpful')
                    ->label('Artikel ini bermanfaat')
                    ->icon('heroicon-s-hand-thumb-up')
                    ->outlined()
                    ->color(fn () => \App\Models\Article::find($parentAction->getArguments()['id'] ?? null)?->helpfulVotes()->where('user_id', auth()->id())->exists() ? 'primary' : 'gray')
                    ->livewireClickHandlerEnabled()
                    ->action(function () use ($parentAction): void {
                        $articleId = $parentAction->getArguments()['id'] ?? null;
                        $article = \App\Models\Article::find($articleId);
                        if ($article) {
                            $article->helpfulVotes()->toggle(auth()->id());
                        }
                    })
                    ->after(fn () => null)
            ])
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }


    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Tiket berhasil dibuat';
    }

    protected function afterCreate(): void
    {
        $attachments = $this->data['attachments'] ?? [];

        foreach ($attachments as $filePath) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                $this->record->attachments()->create([
                    'file_name' => basename($filePath),
                    'file_type' => Storage::disk('public')->mimeType($filePath),
                    'file_size' => Storage::disk('public')->size($filePath),
                    'file_path' => $filePath,
                    'file_data' => null, // Mulai sekarang tidak menyimpan base64
                ]);
            }
        }
    }
}
