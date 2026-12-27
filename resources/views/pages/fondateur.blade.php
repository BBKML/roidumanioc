@php
    $img = fn ($path, $fallback = 'img/champ-manioc.jpg') => asset($path ?: $fallback);
    // « Distinctions » peut être masquée dans Contenu du site (interrupteur « Affiché »).
    $showDistinctions = \App\Models\SiteContent::isVisible('distinctions');
@endphp
<x-public-layout :title="$content['name'] ?? 'Le fondateur'" :description="$content['quote'] ?? null">

<main id="main">
<span id="top"></span>

<x-page-hero
  :eyebrow="$content['eyebrow'] ?? null"
  :title="$content['name'] ?? __('site.footer.founder')"
  :lead="$content['role'] ?? null"
  :image="$img(data_get($content, 'image.src'), 'img/fondateur-conference.jpg')"
  :image-alt="data_get($content, 'image.alt', '')"
  :crumbs="[[__('site.footer.founder')]]"
>
  @if (filled($content['quote'] ?? null))
    <blockquote class="page-hero-quote">« {{ $content['quote'] }} »</blockquote>
  @endif
  <x-slot:actions>
    <a href="{{ route('formations.index') }}" class="btn">{{ filled($content['button'] ?? null) ? $content['button'] : __('site.founder.formations_button') }}</a>
    @if ($showDistinctions && $awards->isNotEmpty())
      <a href="#distinctions" class="btn ghost">{{ $distinctions['eyebrow'] ?? 'Reconnaissance' }}</a>
    @endif
  </x-slot:actions>
</x-page-hero>

<x-custom-blocks page="fondateur" placement="top" />

@if ($showDistinctions)
<section class="section after-hero" id="distinctions">
  <div class="wrap">
    <div class="awards reveal">
      <div>
        <p class="eyebrow">{{ $distinctions['eyebrow'] ?? 'Reconnaissance' }}</p>
        <h2>{{ $distinctions['title'] ?? 'Un travail salué au plus haut niveau.' }}</h2>
        <div class="award-list">
          @forelse ($awards as $award)
            <div class="award">
              <span class="yr">{{ $award->year }}</span>
              <div><b>{{ $award->localized('title') }}</b><p>{{ $award->localized('description') }}</p></div>
            </div>
          @empty
            <div class="empty-state" style="text-align:left">
              <p>{{ __('site.founder.awards_empty') }}</p>
              <span>{{ __('site.founder.awards_empty_hint') }}</span>
            </div>
          @endforelse
        </div>
      </div>
      <div class="award-figure">
        <img loading="lazy" decoding="async" src="{{ $img(data_get($distinctions, 'image.src'), 'img/ceremonie-attestations.jpg') }}" alt="{{ data_get($distinctions, 'image.alt', '') }}">
      </div>
    </div>
  </div>
</section>
@endif

<x-custom-blocks page="fondateur" />

</main>

</x-public-layout>
