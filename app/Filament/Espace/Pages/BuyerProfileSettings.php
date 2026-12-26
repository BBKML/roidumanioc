<?php

namespace App\Filament\Espace\Pages;

use App\Enums\BuyerType;
use App\Filament\Espace\Support\EspacePage;
use App\Models\BuyerProfile;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Activation / édition du profil acheteur (`/mon-espace/acheteur`) — mêmes règles que
 * l'ancien `Learner\BuyerProfile` : policy propriétaire, rate limit 10/h, mention légale
 * (§44) uniquement à la première activation, horodatée (`terms_accepted_at`, forceFill).
 */
class BuyerProfileSettings extends EspacePage
{
    use AuthorizesRequests;

    protected static ?string $slug = 'acheteur';

    protected static string|UnitEnum|null $navigationGroup = 'Mon royaume';

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.espace.pages.form-page';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return auth()->user()?->isBuyer() ? 'Profil acheteur' : 'Devenir acheteur';
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedShoppingBag;
    }

    public static function getNavigationBadge(): ?string
    {
        return auth()->user()?->isBuyer() ? null : 'Activer';
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isBuyer() || ! $user->isAdmin());
    }

    public function getTitle(): string|Htmlable
    {
        return $this->profile()->exists ? 'Profil acheteur' : 'Devenir acheteur';
    }

    public function getSubheading(): ?string
    {
        return $this->profile()->exists
            ? 'Vos informations, visibles par l\'équipe et les producteurs que vous contactez.'
            : 'Activez votre espace acheteur pour publier vos besoins, contacter des producteurs et passer commande.';
    }

    public function getSubmitLabel(): string
    {
        return $this->profile()->exists ? 'Enregistrer' : 'Devenir acheteur';
    }

    public function mount(): void
    {
        $profile = $this->profile();

        $this->form->fill($profile->exists ? [
            'company_name' => $profile->company_name,
            'buyer_type' => $profile->buyer_type?->value,
            'zone' => $profile->zone,
            'bio' => $profile->bio,
        ] : []);
    }

    protected function profile(): BuyerProfile
    {
        $user = Auth::user();

        return $user->buyerProfile ?? new BuyerProfile(['user_id' => $user->id]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Votre profil d\'achat')
                    ->columns(2)
                    ->schema([
                        TextInput::make('company_name')
                            ->label('Entreprise / structure (facultatif)')
                            ->maxLength(150),
                        Select::make('buyer_type')
                            ->label('Profil d\'achat')
                            ->options(BuyerType::class)
                            ->required()
                            ->native(false),
                        TextInput::make('zone')
                            ->label('Zone')
                            ->placeholder('Ex. Abidjan, Yopougon')
                            ->required()
                            ->maxLength(120),
                        Textarea::make('bio')
                            ->label('Présentation (facultatif)')
                            ->rows(4)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),
                Checkbox::make('accepted_terms')
                    ->label(new HtmlString(
                        'J\'accepte les <a href="'.e(route('legal.notice')).'" target="_blank" rel="noopener" class="font-semibold text-primary-600 underline">conditions générales d\'utilisation</a>'
                        .' et la <a href="'.e(route('legal.privacy')).'" target="_blank" rel="noopener" class="font-semibold text-primary-600 underline">politique de confidentialité</a>.'
                    ))
                    ->accepted()
                    ->validationMessages(['accepted' => 'Merci d\'accepter les conditions générales d\'utilisation et la politique de confidentialité.'])
                    ->visible(! $this->profile()->exists)
                    ->dehydrated(false),
            ]);
    }

    public function save(): void
    {
        $user = Auth::user();
        $profile = $this->profile();

        $this->authorize('update', $profile);

        $key = 'buyer-profile-save:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages([
                'data.company_name' => 'Trop de modifications. Réessayez plus tard.',
            ]);
        }
        RateLimiter::hit($key, 3600);

        $wasNew = ! $profile->exists;
        $data = $this->form->getState();

        $attributes = [
            'company_name' => $data['company_name'] ?: null,
            'buyer_type' => $data['buyer_type'] instanceof BuyerType ? $data['buyer_type']->value : $data['buyer_type'],
            'zone' => $data['zone'],
            'bio' => $data['bio'] ?: null,
        ];

        if ($wasNew) {
            $attributes['terms_accepted_at'] = now();
        }

        $profile->forceFill($attributes)->save();

        Notification::make()
            ->title($wasNew ? 'Profil acheteur activé.' : 'Profil acheteur mis à jour.')
            ->success()
            ->send();

        if ($wasNew) {
            $this->redirect(static::getUrl());
        }
    }
}
