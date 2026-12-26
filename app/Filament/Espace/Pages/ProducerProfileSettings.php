<?php

namespace App\Filament\Espace\Pages;

use App\Enums\ActivityType;
use App\Filament\Espace\Support\EspacePage;
use App\Models\ProducerProfile;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Activation / édition du profil producteur (`/mon-espace/producteur`) — une seule page
 * pour créer et modifier, comme l'ancien `Learner\ProducerProfile`, avec les mêmes règles :
 *
 * - `ProducerProfilePolicy::update` (propriétaire), rate limit 10 enregistrements/h ;
 * - mention légale (§44) obligatoire UNIQUEMENT à la première activation, horodatée dans
 *   `terms_accepted_at` (jamais reçu tel quel du formulaire : `forceFill` ici) ;
 * - `verified_at`/`verified_by` jamais modifiables ici (réservés à l'administration) ;
 * - logo et photo de couverture sur le disque `public` (`producer-profiles/`), l'ancien
 *   fichier est supprimé quand il est remplacé ou retiré.
 */
class ProducerProfileSettings extends EspacePage
{
    use AuthorizesRequests;

    public const MAX_SHOWCASE_FACTS = 6;

    protected static ?string $slug = 'producteur';

    protected static string|UnitEnum|null $navigationGroup = 'Mon royaume';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.espace.pages.form-page';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return auth()->user()?->isProducer() ? 'Profil producteur' : 'Devenir producteur';
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedSparkles;
    }

    public static function getNavigationBadge(): ?string
    {
        return auth()->user()?->isProducer() ? null : 'Activer';
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        // Un administrateur sans profil n'est pas un client : pas d'accroche « Devenir… ».
        return $user !== null && ($user->isProducer() || ! $user->isAdmin());
    }

    public function getTitle(): string|Htmlable
    {
        return $this->profile()->exists ? 'Profil producteur' : 'Devenir producteur';
    }

    public function getSubheading(): ?string
    {
        return $this->profile()->exists
            ? 'Vos informations, visibles par l\'équipe et les acheteurs.'
            : 'Activez votre profil producteur pour publier vos offres et recevoir des demandes d\'acheteurs.';
    }

    public function getSubmitLabel(): string
    {
        return $this->profile()->exists ? 'Enregistrer' : 'Devenir producteur';
    }

    public function mount(): void
    {
        $profile = $this->profile();

        $this->form->fill($profile->exists ? [
            'business_name' => $profile->business_name,
            'rccm_number' => $profile->rccm_number,
            'bio' => $profile->bio,
            'zone' => $profile->zone,
            'activity_type' => $profile->activity_type?->value,
            'capacity_note' => $profile->capacity_note,
            'years_active' => $profile->years_active,
            'logo_path' => $profile->logo_path,
            'cover_image_path' => $profile->cover_image_path,
            'showcase' => $profile->showcase ?? [],
        ] : []);
    }

    protected function profile(): ProducerProfile
    {
        $user = Auth::user();

        return $user->producerProfile ?? new ProducerProfile(['user_id' => $user->id]);
    }

    public function form(Schema $schema): Schema
    {
        $isNew = ! $this->profile()->exists;

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Votre exploitation')
                    ->columns(2)
                    ->schema([
                        TextInput::make('business_name')
                            ->label('Nom de l\'exploitation / de l\'activité')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('rccm_number')
                            ->label('Numéro RCCM (facultatif)')
                            ->placeholder('Ex. CI-KGO-2018-B-1429')
                            ->maxLength(50),
                        TextInput::make('zone')
                            ->label('Zone')
                            ->placeholder('Ex. Daloa, Haut-Sassandra')
                            ->required()
                            ->maxLength(120),
                        Select::make('activity_type')
                            ->label('Type d\'activité')
                            ->options(ActivityType::class)
                            ->required()
                            ->native(false),
                        Textarea::make('bio')
                            ->label('Présentation')
                            ->rows(4)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                        TextInput::make('capacity_note')
                            ->label('Capacité de production (facultatif)')
                            ->placeholder('Ex. 5 tonnes / mois')
                            ->maxLength(255),
                        TextInput::make('years_active')
                            ->label('Années d\'activité (facultatif)')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(80),
                    ]),
                Section::make('Images de la fiche publique')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('logo_path')
                            ->label('Logo (facultatif)')
                            ->image()
                            ->disk('public')
                            ->directory('producer-profiles')
                            ->maxSize(4096),
                        FileUpload::make('cover_image_path')
                            ->label('Photo de couverture (facultatif)')
                            ->helperText('Bannière de votre fiche publique.')
                            ->image()
                            ->disk('public')
                            ->directory('producer-profiles')
                            ->maxSize(4096),
                    ]),
                Section::make('Faits mis en avant')
                    ->description('Facultatif — jusqu\'à '.self::MAX_SHOWCASE_FACTS.' chiffres clés affichés sur votre fiche publique.')
                    ->schema([
                        Repeater::make('showcase')
                            ->hiddenLabel()
                            ->schema([
                                Grid::make(2)->schema([
                                    TextInput::make('value')->label('Valeur')->placeholder('Ex. 850 Ha')->required()->maxLength(40),
                                    TextInput::make('label')->label('Libellé')->placeholder('Ex. Superficie certifiée')->required()->maxLength(60),
                                ]),
                            ])
                            ->maxItems(self::MAX_SHOWCASE_FACTS)
                            ->defaultItems(0)
                            ->addActionLabel('Ajouter un fait')
                            ->reorderable(false),
                    ]),
                Checkbox::make('accepted_terms')
                    ->label(new HtmlString(
                        'J\'accepte les <a href="'.e(route('legal.notice')).'" target="_blank" rel="noopener" class="font-semibold text-primary-600 underline">conditions générales d\'utilisation</a>'
                        .' et la <a href="'.e(route('legal.privacy')).'" target="_blank" rel="noopener" class="font-semibold text-primary-600 underline">politique de confidentialité</a>.'
                    ))
                    ->accepted()
                    ->validationMessages(['accepted' => 'Merci d\'accepter les conditions générales d\'utilisation et la politique de confidentialité.'])
                    ->visible($isNew)
                    ->dehydrated(false),
            ]);
    }

    public function save(): void
    {
        $user = Auth::user();
        $profile = $this->profile();

        $this->authorize('update', $profile);

        // Même garde-fou que l'ancien écran : création ET édition passent par ici.
        $key = 'producer-profile-save:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages([
                'data.business_name' => 'Trop de modifications. Réessayez plus tard.',
            ]);
        }
        RateLimiter::hit($key, 3600);

        $wasNew = ! $profile->exists;
        $data = $this->form->getState();

        $oldFiles = array_filter([$profile->logo_path, $profile->cover_image_path]);

        $attributes = [
            'business_name' => $data['business_name'],
            'rccm_number' => $data['rccm_number'] ?: null,
            'bio' => $data['bio'] ?: null,
            'zone' => $data['zone'],
            'activity_type' => $data['activity_type'] instanceof ActivityType ? $data['activity_type']->value : $data['activity_type'],
            'capacity_note' => $data['capacity_note'] ?: null,
            'years_active' => filled($data['years_active'] ?? null) ? (int) $data['years_active'] : null,
            'logo_path' => $data['logo_path'] ?: null,
            'cover_image_path' => $data['cover_image_path'] ?: null,
            'showcase' => array_values($data['showcase'] ?? []),
        ];

        if ($wasNew) {
            $attributes['terms_accepted_at'] = now();
        }

        $profile->forceFill($attributes)->save();

        foreach (array_diff($oldFiles, array_filter([$profile->logo_path, $profile->cover_image_path])) as $replaced) {
            Storage::disk('public')->delete($replaced);
        }

        Notification::make()
            ->title($wasNew ? 'Profil producteur activé.' : 'Profil producteur mis à jour.')
            ->success()
            ->send();

        if ($wasNew) {
            // Nouveau menu (« Mes offres », « Mes demandes »…) : recharger la page.
            $this->redirect(static::getUrl());
        }
    }
}
