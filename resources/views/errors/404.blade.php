<x-public-layout :title="__('site.errors.not_found_title')">

<main id="main">
<span id="top"></span>

<x-page-hero
  variant="compact"
  class="page-hero--error"
  :eyebrow="__('site.errors.eyebrow', ['code' => 404])"
  :title="__('site.errors.not_found_title')"
  :lead="__('site.errors.not_found_lead')"
  :crumbs="[[__('site.errors.eyebrow', ['code' => 404])]]"
>
  <x-slot:actions>
    <a href="{{ route('home') }}" class="btn gold">{{ __('site.errors.back_home') }}</a>
    <a href="{{ route('contact') }}" class="btn ghost">{{ __('site.errors.report') }}</a>
  </x-slot:actions>
</x-page-hero>

</main>

</x-public-layout>
