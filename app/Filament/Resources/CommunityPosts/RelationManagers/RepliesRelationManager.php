<?php

namespace App\Filament\Resources\CommunityPosts\RelationManagers;

use App\Models\CommunityReply;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RepliesRelationManager extends RelationManager
{
    protected static string $relationship = 'replies';

    protected static ?string $title = 'Réponses';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at')
            ->columns([
                TextColumn::make('body')->label('Réponse')->wrap()
                    ->description(fn (CommunityReply $record): string => $record->author_name.' · '.$record->created_at->format('d/m/Y à H:i')),
            ])
            ->recordActions([
                DeleteAction::make()->label('Supprimer')
                    // Le compteur dénormalisé affiché sur le site doit suivre.
                    ->after(fn () => $this->getOwnerRecord()->update(['replies_count' => $this->getOwnerRecord()->replies()->count()])),
            ])
            ->emptyStateHeading('Aucune réponse');
    }
}
