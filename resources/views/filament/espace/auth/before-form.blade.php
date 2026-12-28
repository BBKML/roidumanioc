{{--
    Au-dessus des formulaires de connexion / inscription / mot de passe oublié :
    - les erreurs renvoyées par une redirection (connexion Google échouée, compte suspendu
      déconnecté par EnsureUserIsActive…) — elles arrivent dans la session, pas dans le
      formulaire Livewire, et resteraient sinon invisibles ;
    - le bouton Google (seulement s'il est configuré, cf. GoogleOAuth::enabled()) ;
    - pour le mot de passe oublié, le rappel « compte téléphone seul » ;
    - le retour au site et la bascule FR/EN (cookie `locale`, cf. UsesVisitorLocale), comme
      sur les anciens écrans.
--}}
@php($sessionErrors = collect(session('errors')?->getBag('default')->all() ?? [])->unique())

<div class="flex flex-col gap-4">
    <div class="flex items-center justify-between gap-3 text-sm">
        <a href="{{ route('home') }}" class="font-medium text-gray-500 transition hover:text-primary-600 dark:text-gray-400 dark:hover:text-primary-400">{{ __('guest.back_to_site') }}</a>
        <div class="flex items-center gap-1" role="group" aria-label="{{ __('guest.lang_switch_label') }}">
            @foreach (['fr' => 'Français', 'en' => 'English'] as $code => $languageName)
                <a href="{{ route('locale.switch', $code) }}" hreflang="{{ $code }}" aria-label="{{ $languageName }}" title="{{ $languageName }}"
                   @if (app()->getLocale() === $code) aria-current="true" @endif
                   @class([
                       'flex size-8 items-center justify-center rounded-md transition',
                       'bg-primary-50 ring-1 ring-primary-600/30 dark:bg-primary-400/10' => app()->getLocale() === $code,
                       'opacity-60 hover:opacity-100' => app()->getLocale() !== $code,
                   ])><x-flag-icon :code="$code" /></a>
            @endforeach
        </div>
    </div>

    @foreach ($sessionErrors as $message)
        <div role="alert" class="rounded-lg bg-danger-50 px-4 py-3 text-sm font-medium text-danger-700 ring-1 ring-danger-600/20 dark:bg-danger-400/10 dark:text-danger-400 dark:ring-danger-400/30">
            {{ $message }}
        </div>
    @endforeach

    @if (($google ?? false) && \App\Services\GoogleOAuth::enabled())
        <a href="{{ route('google.redirect') }}"
           class="flex w-full items-center justify-center gap-3 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-gray-800 shadow-sm ring-1 ring-gray-950/10 transition hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:bg-white/5 dark:text-white dark:ring-white/20 dark:hover:bg-white/10">
            <svg viewBox="0 0 24 24" aria-hidden="true" class="size-5">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.76h3.57c2.08-1.92 3.27-4.74 3.27-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.76c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09a6.6 6.6 0 0 1 0-4.18V7.07H2.18a11 11 0 0 0 0 9.86l3.66-2.84z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84C6.71 7.31 9.14 5.38 12 5.38z"/>
            </svg>
            {{ __('guest.continue_with_google') }}
        </a>

        <div class="flex items-center gap-3 text-xs font-medium uppercase tracking-wider text-gray-400">
            <span class="h-px flex-1 bg-gray-200 dark:bg-white/10"></span>
            {{ __('guest.or_by_email') }}
            <span class="h-px flex-1 bg-gray-200 dark:bg-white/10"></span>
        </div>
    @endif

    @if ($phoneOnlyNotice ?? false)
        <div class="rounded-lg bg-warning-50 px-4 py-3 text-sm text-warning-800 ring-1 ring-warning-600/20 dark:bg-warning-400/10 dark:text-warning-300 dark:ring-warning-400/30">
            {{ __('guest.forgot_password.phone_only_notice') }}
            <a href="{{ route('contact') }}" class="font-semibold underline">{{ __('guest.forgot_password.phone_only_link') }}</a>.
        </div>
    @endif
</div>
