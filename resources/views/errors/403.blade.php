<x-error-page code="403" kind="forbidden">
  @auth
    <a href="{{ route('dashboard') }}" class="btn gold">{{ __('site.errors.back_space') }}</a>
  @else
    <a href="{{ route('home') }}" class="btn gold">{{ __('site.errors.back_home') }}</a>
  @endauth
  <a href="{{ route('contact') }}" class="btn ghost">{{ __('site.errors.report') }}</a>
</x-error-page>
