<?php

namespace App\Filament\Resources\RegistrationLeads;

use App\Enums\RegistrationLeadStatus;
use App\Filament\Resources\RegistrationLeads\Actions\RegistrationLeadActions;
use App\Filament\Resources\RegistrationLeads\Pages\ListRegistrationLeads;
use App\Filament\Resources\RegistrationLeads\Pages\ViewRegistrationLead;
use App\Models\RegistrationLead;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Prospects captés par les formulaires de campagne (`/inscription/{slug}`). Aucun lien avec
 * Enrollment/Payment : suivi manuel par l'équipe (cf. CLAUDE.md).
 */
class RegistrationLeadResource extends Resource
{
    protected static ?string $model = RegistrationLead::class;

    protected static ?string $slug = 'prospects';

    protected static ?string $modelLabel = 'prospect';

    protected static ?string $pluralModelLabel = 'prospects';

    protected static ?string $navigationLabel = 'Prospects';

    protected static string|UnitEnum|null $navigationGroup = 'Campagnes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = RegistrationLead::where('status', RegistrationLeadStatus::Nouveau)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Nouveaux prospects à recontacter';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make('Identité & contact')->columnSpan(['lg' => 2])->columns(2)->schema([
                    TextEntry::make('full_name')->label('Nom')->state(fn (RegistrationLead $record): string => $record->fullName()),
                    TextEntry::make('gender')->label('Genre')->placeholder('—'),
                    TextEntry::make('phone_1')->label('Téléphone')->placeholder('—')->copyable(),
                    TextEntry::make('phone_2')->label('Téléphone 2')->placeholder('—'),
                    TextEntry::make('whatsapp')->label('WhatsApp')->placeholder('—'),
                    TextEntry::make('email')->label('E-mail')->placeholder('Non renseigné')->copyable(),
                    TextEntry::make('city_country')->label('Ville / pays')->placeholder('—'),
                    TextEntry::make('age_range')->label('Tranche d\'âge')->placeholder('—'),
                ]),
                Section::make('Suivi')->columnSpan(['lg' => 1])->schema([
                    TextEntry::make('status')->label('Statut')->badge(),
                    TextEntry::make('registrationForm.title')->label('Campagne'),
                    TextEntry::make('created_at')->label('Inscrit le')->dateTime('d/m/Y à H:i'),
                    TextEntry::make('handledBy.name')->label('Traité par')->placeholder('—')
                        ->hint(fn (RegistrationLead $record): ?string => $record->handled_at?->format('d/m/Y')),
                    TextEntry::make('admin_note')->label('Note interne')->placeholder('Aucune note')->columnSpanFull(),
                ]),
                Section::make('Profil')->columnSpan(['lg' => 2])->columns(2)->schema([
                    TextEntry::make('profession')->label('Statut / fonction')->placeholder('—'),
                    TextEntry::make('company')->label('Entreprise')->placeholder('—'),
                    TextEntry::make('experience_level')->label('Expérience')->placeholder('—'),
                    TextEntry::make('how_heard')->label('Nous a connus par')->placeholder('—'),
                    TextEntry::make('motivations')->label('Motivations')->placeholder('—')->columnSpanFull(),
                    TextEntry::make('expectations')->label('Attentes')->placeholder('—')->columnSpanFull(),
                ]),
                Section::make('Paiement envisagé')->columnSpan(['lg' => 1])->schema([
                    TextEntry::make('payment_method')->label('Moyen')->placeholder('—'),
                    TextEntry::make('payment_frequency')->label('Formule')->placeholder('—'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('registrationForm'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('last_name')->label('Prospect')->weight('bold')
                    ->state(fn (RegistrationLead $record): string => $record->fullName())
                    ->description(fn (RegistrationLead $record): ?string => $record->profession)
                    ->searchable(['first_name', 'last_name', 'email', 'phone_1']),
                TextColumn::make('phone_1')->label('Contact')
                    ->description(fn (RegistrationLead $record): ?string => $record->email),
                TextColumn::make('registrationForm.title')->label('Campagne')->wrap()->toggleable(),
                TextColumn::make('created_at')->label('Inscrit le')->date('d/m/Y')->sortable(),
                TextColumn::make('status')->label('Statut')->badge(),
            ])
            ->filters([
                SelectFilter::make('registration_form_id')->label('Campagne')
                    ->relationship('registrationForm', 'title')->searchable()->preload(),
            ])
            ->recordActions([
                ViewAction::make()->label('Ouvrir'),
                RegistrationLeadActions::whatsapp()->iconButton(),
                ActionGroup::make([
                    RegistrationLeadActions::markContacted(),
                    RegistrationLeadActions::markEnrolled(),
                    RegistrationLeadActions::markAbandoned(),
                    RegistrationLeadActions::reopen(),
                    RegistrationLeadActions::note(),
                    RegistrationLeadActions::email(),
                    RegistrationLeadActions::delete(),
                ]),
            ])
            ->emptyStateHeading('Aucun prospect')
            ->emptyStateDescription('Les inscriptions aux formulaires de campagne apparaissent ici.')
            ->emptyStateIcon('heroicon-o-user-plus');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRegistrationLeads::route('/'),
            'view' => ViewRegistrationLead::route('/{record}'),
        ];
    }
}
