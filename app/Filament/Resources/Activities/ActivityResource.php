<?php

namespace App\Filament\Resources\Activities;

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Models\Payment;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

/**
 * Journal d'audit (spatie/activitylog) en lecture seule : confirmations/refus de paiement,
 * changements de rôle, suspensions, accès aux formations donnés à la main, litiges…
 */
class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $slug = 'journal';

    protected static ?string $modelLabel = 'entrée du journal';

    protected static ?string $pluralModelLabel = 'journal d\'activité';

    protected static ?string $navigationLabel = 'Journal d\'activité';

    protected static string|UnitEnum|null $navigationGroup = 'Gestion';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 3;

    public const LOG_LABELS = [
        'payment' => 'Paiements',
        'order' => 'Commandes',
        'user' => 'Comptes',
        'enrollment' => 'Accès aux formations',
        'producer_profile' => 'Vérification producteurs',
        'connection_request' => 'Demandes de mise en relation',
        'collaboration' => 'Collaborations',
        'crop_order' => 'Commandes producteur',
        'review' => 'Avis',
    ];

    private const EVENT_LABELS = [
        'created' => 'Création',
        'updated' => 'Modification',
        'deleted' => 'Suppression',
        'password_reset_by_admin' => 'Réinit. mot de passe (admin)',
    ];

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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['causer', 'subject']))
            ->defaultSort('created_at', 'desc')
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(50)
            ->columns([
                TextColumn::make('created_at')->label('Quand')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('causer.name')->label('Par')->placeholder('Système')->searchable(),
                TextColumn::make('description')->label('Action')->badge()->color('gray')->wrap()
                    ->formatStateUsing(fn (string $state): string => self::EVENT_LABELS[$state] ?? $state),
                TextColumn::make('log_name')->label('Domaine')->toggleable()
                    ->formatStateUsing(fn (?string $state): string => self::LOG_LABELS[$state] ?? (string) $state),
                TextColumn::make('subject_label')->label('Sur')->wrap()
                    ->state(fn (Activity $record): string => self::subjectLabel($record)),
                TextColumn::make('details')->label('Détails')->wrap()->size('sm')->color('gray')
                    ->state(fn (Activity $record): string => self::details($record)),
            ])
            ->filters([
                SelectFilter::make('log_name')->label('Domaine')->options(self::LOG_LABELS),
            ])
            ->emptyStateHeading('Aucune action enregistrée')
            ->emptyStateIcon('heroicon-o-clipboard-document-list');
    }

    private static function subjectLabel(Activity $activity): string
    {
        $subject = $activity->subject;

        return match (true) {
            $subject instanceof Payment => 'Paiement '.$subject->reference,
            $subject instanceof User => $subject->name,
            $subject instanceof Model && filled($subject->getAttribute('reference')) => (string) $subject->getAttribute('reference'),
            default => class_basename((string) $activity->subject_type).' #'.$activity->subject_id,
        };
    }

    private static function details(Activity $activity): string
    {
        $properties = $activity->properties?->toArray() ?? [];
        $changed = $properties['attributes'] ?? [];

        if ($changed) {
            return collect($changed)
                ->map(fn ($value, $key) => $key.' → '.self::formatValue($value))
                ->implode(' · ');
        }

        // Entrées écrites à la main (activity('...')) : motif, résolution, etc.
        return collect($properties)
            ->filter(fn ($value) => is_scalar($value))
            ->map(fn ($value, $key) => $key.' : '.$value)
            ->implode(' · ') ?: '—';
    }

    private static function formatValue(mixed $value): string
    {
        return match (true) {
            $value === null => '∅',
            is_bool($value) => $value ? 'oui' : 'non',
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE),
        };
    }

    public static function getPages(): array
    {
        return ['index' => ListActivities::route('/')];
    }
}
