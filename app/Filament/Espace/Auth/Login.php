<?php

namespace App\Filament\Espace\Auth;

use App\Filament\Espace\Auth\Concerns\UsesVisitorLocale;
use App\Models\User;
use App\Support\PhoneNumber;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Connexion à « Mon espace » — la porte d'entrée unique du site (apprenants, producteurs,
 * acheteurs, administrateurs).
 *
 * Même règle que l'ancien `LoginRequest` : beaucoup de membres n'ont pas d'e-mail mais
 * tous ont un téléphone, donc un seul champ « E-mail ou téléphone ». Présence d'un `@` →
 * e-mail, sinon numéro normalisé (`PhoneNumber::normalize()`, comme à l'inscription).
 *
 * Le rate limit (5 tentatives), le Timebox anti-énumération et la régénération de session
 * sont ceux de la page Filament d'origine. Seul ajout : un compte suspendu voit un message
 * explicite plutôt que « identifiants incorrects » (même texte que `EnsureUserIsActive`).
 */
class Login extends BaseLogin
{
    use UsesVisitorLocale;

    protected bool $accountIsSuspended = false;

    public function getTitle(): string|Htmlable
    {
        return __('guest.login.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('guest.login.heading');
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('login')
            ->label(__('guest.login.identifier'))
            ->placeholder(__('guest.login.identifier_placeholder'))
            ->required()
            ->maxLength(180)
            ->autocomplete('username')
            ->autofocus();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $login = trim((string) ($data['login'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if (str_contains($login, '@')) {
            return ['email' => Str::lower($login), 'password' => $password];
        }

        $phone = PhoneNumber::normalize($login);

        // Jamais `['phone' => null]` : le fournisseur Eloquent en ferait un `whereNull`,
        // qui retrouverait n'importe quel compte sans téléphone. Une saisie qui n'est ni un
        // e-mail ni un numéro ne doit correspondre à AUCUN compte (et passer quand même par
        // le Timebox, pour ne rien révéler).
        if ($phone === null) {
            return ['phone' => fn (Builder $query) => $query->whereRaw('1 = 0'), 'password' => $password];
        }

        return ['phone' => $phone, 'password' => $password];
    }

    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        $allowed = parent::isUserAllowedToAccessPanel($user);

        $this->accountIsSuspended = ! $allowed && $user instanceof User && ! $user->isActive();

        return $allowed;
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.login' => $this->accountIsSuspended
                ? __('guest.login.suspended')
                : __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }
}
