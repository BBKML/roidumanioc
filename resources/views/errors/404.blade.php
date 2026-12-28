<x-error-page code="404" kind="not_found">
  <a href="{{ route('home') }}" class="btn gold">{{ __('site.errors.back_home') }}</a>
  <a href="{{ route('contact') }}" class="btn ghost">{{ __('site.errors.report') }}</a>
</x-error-page>
