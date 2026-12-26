{{-- Jeton CSRF expiré (formulaire resté ouvert trop longtemps) : on renvoie vers la page du
     formulaire, rechargée avec un jeton neuf. --}}
<x-error-page code="419" kind="expired">
  <a href="{{ url()->previous() }}" class="btn gold">{{ __('site.errors.back_previous') }}</a>
  <a href="{{ route('home') }}" class="btn ghost">{{ __('site.errors.back_home') }}</a>
</x-error-page>
