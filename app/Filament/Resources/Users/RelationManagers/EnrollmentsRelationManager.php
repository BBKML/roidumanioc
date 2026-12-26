<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Models\Enrollment;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Formations suivies par le membre (lecture seule) avec sa progression. */
class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    protected static ?string $title = 'Formations';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('formation'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('formation.title')->label('Formation')->weight('bold'),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('progress')
                    ->label('Progression')
                    ->state(fn (Enrollment $record): string => $record->formation
                        ? $record->formation->progressFor($this->getOwnerRecord())['pct'].' %'
                        : '—'),
                TextColumn::make('enrolled_at')->label('Inscrit le')->date('d/m/Y')->placeholder('—'),
            ])
            ->emptyStateHeading('Aucune formation');
    }
}
