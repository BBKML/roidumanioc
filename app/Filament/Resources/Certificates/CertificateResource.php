<?php

namespace App\Filament\Resources\Certificates;

use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Models\Certificate;
use App\Models\Formation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Certificats délivrés (lecture seule) — délivrance automatique à 100 % de progression. */
class CertificateResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static ?string $slug = 'certificats';

    protected static ?string $modelLabel = 'certificat';

    protected static ?string $pluralModelLabel = 'certificats';

    protected static ?string $navigationLabel = 'Certificats délivrés';

    protected static string|UnitEnum|null $navigationGroup = 'Formations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('issued_at', 'desc')
            ->columns([
                TextColumn::make('recipient_name')->label('Apprenant')->searchable()->weight('bold'),
                TextColumn::make('formation_title')->label('Formation')->searchable()->wrap(),
                TextColumn::make('code')->label('N° de vérification')->copyable()->fontFamily('mono'),
                TextColumn::make('issued_at')->label('Délivré le')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('formation_id')->label('Formation')
                    ->options(fn (): array => Formation::orderBy('title')->pluck('title', 'id')->all()),
            ])
            ->recordActions([
                Action::make('open')->label('Voir')->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (Certificate $record): string => route('certificates.show', $record), shouldOpenInNewTab: true),
            ])
            ->emptyStateHeading('Aucun certificat délivré')
            ->emptyStateDescription('Activez le certificat dans les paramètres d\'une formation : il est délivré automatiquement quand un apprenant termine 100 % du programme.')
            ->emptyStateIcon('heroicon-o-trophy');
    }

    public static function getPages(): array
    {
        return ['index' => ListCertificates::route('/')];
    }
}
