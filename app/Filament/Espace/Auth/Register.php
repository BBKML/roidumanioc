<?php

namespace App\Filament\Espace\Auth;

use App\Filament\Espace\Auth\Concerns\UsesVisitorLocale;
use App\Filament\Espace\Auth\Responses\RegistrationResponse;
use App\Filament\Espace\Pages\BuyerProfileSettings;
use App\Filament\Espace\Pages\ProducerProfileSettings;
use App\Mail\NewMemberMail;
use App\Models\User;
use App\Support\PhoneNumber;
use Closure;
use Filament\Auth\Http\Responses\Contracts\RegistrationResponse as RegistrationResponseContract;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Inscription à « Mon espace » — mêmes règles que l'ancien `RegisteredUserController` :
 *
 * - e-mail OU téléphone (au moins l'un des deux), téléphone normalisé AVANT le contrôle
 *   d'unicité (la règle `unique` comparerait sinon la valeur brute saisie, « 07 00… », à la
 *   valeur stockée, « 0700… ») ;
 * - `role`/`status` ne viennent jamais du formulaire : valeurs par défaut de la base
 *   (apprenant / actif), `User::create()` ne les accepte de toute façon pas ;
 * - l'administrateur est prévenu par e-mail (`NewMemberMail`), sans jamais bloquer
 *   l'inscription si le SMTP tombe ;
 * - « Je suis aussi producteur / acheteur » : simple intention, qui amène sur le
 *   formulaire d'activation correspondant juste après (aucun profil créé ici — la mention
 *   légale doit être acceptée sur ce formulaire, §44).
 */
class Register extends BaseRegister
{
    use UsesVisitorLocale;

    /** @var list<string> */
    protected array $accountTypes = [];

    public function getTitle(): string|Htmlable
    {
        return __('guest.register.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('guest.register.heading');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent(),
                Text::make(__('guest.register.identifier_hint')),
                Grid::make(['default' => 1, 'sm' => 2])->schema([
                    $this->getPhoneFormComponent(),
                    $this->getEmailFormComponent(),
                ]),
                TextInput::make('city')
                    ->label(__('guest.register.city'))
                    ->placeholder(__('guest.register.city_placeholder'))
                    ->maxLength(120),
                CheckboxList::make('account_type')
                    ->label(__('guest.register.account_type_label'))
                    ->options([
                        'producteur' => __('guest.register.account_type_producer'),
                        'acheteur' => __('guest.register.account_type_buyer'),
                    ])
                    ->helperText(__('guest.register.account_type_hint'))
                    ->dehydrated(false),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    protected function getNameFormComponent(): Component
    {
        return TextInput::make('name')
            ->label(__('guest.register.full_name'))
            ->placeholder(__('guest.register.name_placeholder'))
            ->required()
            ->maxLength(120)
            ->autocomplete('name')
            ->autofocus();
    }

    protected function getPhoneFormComponent(): Component
    {
        return TextInput::make('phone')
            ->label(__('guest.register.phone'))
            ->tel()
            ->placeholder('07 00 00 00 00')
            ->maxLength(20)
            ->requiredWithout('email')
            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                $phone = PhoneNumber::normalize(is_string($value) ? $value : null);

                if ($phone !== null && User::query()->where('phone', $phone)->exists()) {
                    $fail(__('guest.register.phone_taken'));
                }
            })
            ->dehydrateStateUsing(fn (?string $state): ?string => PhoneNumber::normalize($state))
            ->validationAttribute(mb_strtolower(__('guest.register.phone')));
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label(__('guest.register.email').' '.__('guest.register.optional'))
            ->email()
            ->notRegex('/[<>]/')
            ->maxLength(180)
            ->requiredWithout('phone')
            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                if (filled($value) && User::query()->where('email', Str::lower(trim((string) $value)))->exists()) {
                    $fail(__('guest.register.email_taken'));
                }
            })
            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Str::lower(trim($state)) : null)
            ->validationAttribute(mb_strtolower(__('guest.register.email')));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeRegister(#[SensitiveParameter] array $data): array
    {
        $this->accountTypes = array_values(array_intersect(
            (array) ($this->data['account_type'] ?? []),
            ['producteur', 'acheteur'],
        ));

        return [
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'city' => filled($data['city'] ?? null) ? $data['city'] : null,
            'password' => $data['password'],
            'password_changed_at' => now(),
            'joined_at' => now(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        // role / status : valeurs par défaut de la base (apprenant / actif) — jamais depuis
        // le formulaire (et absents de `User::$fillable`).
        $user = User::create($data);

        try {
            $adminEmail = User::query()->activeAdmins()->value('email') ?: config('mail.from.address');
            Mail::to($adminEmail)->send(new NewMemberMail($user));
        } catch (\Throwable $e) {
            report($e);
        }

        return $user;
    }

    public function register(): ?RegistrationResponseContract
    {
        $response = parent::register();

        if ($response === null) {
            return null;
        }

        // S'il a coché les deux, l'espace producteur passe en premier — l'accroche
        // « Devenir acheteur » du tableau de bord prend le relais ensuite.
        $fallback = match (true) {
            in_array('producteur', $this->accountTypes, true) => ProducerProfileSettings::getUrl(),
            in_array('acheteur', $this->accountTypes, true) => BuyerProfileSettings::getUrl(),
            default => null,
        };

        return new RegistrationResponse($fallback);
    }
}
