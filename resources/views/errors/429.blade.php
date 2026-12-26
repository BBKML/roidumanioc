{{-- Limite de tentatives atteinte (formulaires publics, certificats…). --}}
<x-error-page code="429" kind="too_many">
  <a href="{{ url()->previous() }}" class="btn gold">{{ __('site.errors.back_previous') }}</a>
  <a href="{{ route('home') }}" class="btn ghost">{{ __('site.errors.back_home') }}</a>
</x-error-page>
