<?php

namespace App\Filament\Modules\KnowledgeManagement\Resources\ArticleResource\Infolists;

use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\SpatieMediaLibraryImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;

class ArticleInfolist
{
    public static function configure(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('Informasi Artikel')->schema([
                    TextEntry::make('title')->label('Judul'),
                    TextEntry::make('author_name')->label('Penulis'),
                    TextEntry::make('category.name')->label('Kategori')->badge(),
                    TextEntry::make('views')->label('Dilihat'),
                    TextEntry::make('helpful_count')
                        ->label('Bermanfaat')
                        ->getStateUsing(fn (\App\Models\Article $record) => $record->helpfulVotes()->count() . ' pengguna'),
                    TextEntry::make('published_at')->label('Diterbitkan Pada')->dateTime(),
                ])->columns(2),

                Section::make('Konten')->schema([
                    TextEntry::make('content')
                        ->hiddenLabel()
                        ->html()
                        ->columnSpanFull(),
                ]),

                Section::make('Gambar Utama')
                    ->schema([
                        SpatieMediaLibraryImageEntry::make('featured_image')
                            ->hiddenLabel()
                            ->collection('featured')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->visible(fn (\App\Models\Article $record) => $record->hasMedia('featured')),
            ]);
    }
}
