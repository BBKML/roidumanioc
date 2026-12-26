<x-public-layout :title="__('site.errors.forbidden_title')">

<main id="main">
<span id="top"></span>

<x-page-hero
  variant="compact"
  class="page-hero--error"
  :eyebrow="__('site.errors.eyebrow', ['code' => 403])"
  :title="__('site.errors.forbidden_title')"
  :lead="__('site.errors.forbidden_lead')"
  :crumbs="[[__('site.errors.eyebrow', ['code' => 403])]]"
>
  <x-slot:actions>
    @auth
      <a href="{{ route('dashboard') }}" class="btn gold">{{ __('site.errors.back_space') }}</a>
    @else
      <a href="{{ route('home') }}" class="btn gold">{{ __('site.errors.back_home') }}</a>
    @endauth
    <a href="{{ route('contact') }}" class="btn ghost">{{ __('site.errors.report') }}</a>
  </x-slot:actions>
</x-page-hero>

</main>

</x-public-layout>
