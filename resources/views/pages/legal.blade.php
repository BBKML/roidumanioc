<x-public-layout :title="$title">

<main id="main">
<span id="top"></span>

<x-page-hero variant="compact" :title="$title" :lead="$lead" :image="$image" :image-alt="$imageAlt" :crumbs="[[$title]]" />

<section class="section after-hero">
  <div class="wrap">
    @if ($html)
      {{-- Nettoyé aussi à l'affichage : l'ancien back-office enregistrait ce HTML tel quel. --}}
      <div class="legal-content">{!! Str::sanitizeHtml((string) $html) !!}</div>
    @else
      <p class="lead">{{ __('site.legal.pending') }}</p>
    @endif
  </div>
</section>

</main>

</x-public-layout>
