<?php

namespace App\Http\Requests\Auth;

use App\Support\PhoneNumber;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = $this->resolveCredentials();

        if (! $credentials || ! Auth::validate($credentials)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        // Compte protégé par la connexion en deux étapes : seule la page de connexion de
        // « Mon espace » demande le code — jamais de connexion sans lui par ce formulaire.
        $user = Auth::getLastAttempted();
        if ($user->hasTwoFactorLogin()) {
            throw ValidationException::withMessages([
                'login' => 'Ce compte est protégé par un code de connexion : connectez-vous depuis la page de connexion du site.',
            ]);
        }

        Auth::login($user, $this->boolean('remember'));
    }

    /**
     * Détermine, à partir du champ unique « login », s'il faut authentifier
     * par e-mail ou par téléphone (normalisé comme à l'inscription).
     *
     * @return array<string, string>|null
     */
    protected function resolveCredentials(): ?array
    {
        $login = trim((string) $this->string('login'));

        if ($login === '') {
            return null;
        }

        if (str_contains($login, '@')) {
            return ['email' => $login, 'password' => (string) $this->string('password')];
        }

        $phone = PhoneNumber::normalize($login);

        if (! $phone) {
            return null;
        }

        return ['phone' => $phone, 'password' => (string) $this->string('password')];
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('login')).'|'.$this->ip());
    }
}
