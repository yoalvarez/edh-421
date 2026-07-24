<?php

namespace App\Filament\Modules\Helpdesk\Resources\TicketResource\Pages;

use App\Filament\Modules\Helpdesk\Resources\TicketResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditTicket extends EditRecord
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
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



    protected function getSavedNotificationTitle(): ?string
    {
        return 'Tiket berhasil diperbarui';
    }

    protected function afterSave(): void
    {
        $attachments = $this->data['attachments'] ?? [];

        foreach ($attachments as $filePath) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                $fileContent = Storage::disk('public')->get($filePath);
                $base64Data = base64_encode($fileContent);

                $this->record->attachments()->create([
                    'file_name' => basename($filePath),
                    'file_type' => Storage::disk('public')->mimeType($filePath),
                    'file_size' => Storage::disk('public')->size($filePath),
                    'file_data' => $base64Data,
                ]);

                Storage::disk('public')->delete($filePath);
            }
        }
    }
}

