<?php

namespace App\Filament\Widgets;

use App\Models\Article;
use App\Settings\ModuleSettings;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class UserKnowledgeBaseWidget extends Widget implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    protected static string $view = 'filament.widgets.user-knowledge-base-widget';
    
    protected static ?int $sort = 4;
    
    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Auth::user();
        if (!$user || $user->isItAdmin()) {
            return false;
        }

        // Only show if the blog/KB module is enabled
        return app(ModuleSettings::class)->enable_blog ?? true;
    }

    protected function getViewData(): array
    {
        $articles = Article::published()
            ->withCount('helpfulVotes')
            ->latest('published_at')
            ->limit(3)
            ->get();

        return [
            'articles' => $articles,
        ];
    }

    public function viewArticleAction(): Action
    {
        return Action::make('viewArticle')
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
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }
}
