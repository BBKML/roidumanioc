@php
    $img = fn ($path, $fallback = 'img/champ-manioc.jpg') => asset($path ?: $fallback);
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $freeCount = $formations->filter(fn ($f) => $f->isFree())->count();
    $text = fn (string $field, string $fallbackKey) => filled($page[$field] ?? null) ? $page[$field] : __($fallbackKey);
@endphp
<x-public-layout :title="$text('title', 'site.pages.formations_title')" :description="$page['lead'] ?? null">

<main id="main">
<span id="top"></span>

<x-page-hero
    :eyebrow="$text('eyebrow', 'site.pages.formations_eyebrow')"
    :title="$text('title', 'site.pages.formations_title')"
    :lead="$page['lead'] ?? null"
    :image="$img(data_get($page, 'image.src'), 'img/formation-champ.jpg')"
    :image-alt="data_get($page, 'image.alt', '')"
    :crumbs="[[__('site.footer.formations')]]">
  <x-slot:actions>
    <a href="#catalogue" class="btn">{{ $text('button1', 'site.pages.formations_catalogue_button') }}</a>
    <a href="{{ route('events.index') }}" class="btn ghost">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
      {{ $text('button2', 'site.pages.formations_events_button') }}
    </a>
  </x-slot:actions>
  @if ($formations->count())
    <x-slot:stats>
      <div><b class="count-up">{{ $formations->count() }}</b><span>{{ trans_choice('site.pages.formations_count', $formations->count()) }}</span></div>
      @if ($freeCount)
        <div><b class="count-up">{{ $freeCount }}</b><span>{{ trans_choice('site.pages.formations_free_count', $freeCount) }}</span></div>
      @endif
    </x-slot:stats>
  @endif
</x-page-hero>

<x-custom-blocks page="formations" placement="top" />

{{-- Distinctions réelles obtenues par le formateur (modèle Award, même source que
     /fondateur) — masqué tant qu'aucune n'est publiée, jamais un bandeau vide. --}}
@if ($awards->isNotEmpty())
<section class="awards-strip reveal" aria-label="Distinctions">
  <div class="wrap">
    <div class="marquee">
      <div class="marquee-track">
        <div class="marquee-set">
          @foreach ($awards as $award)
            <div class="awards-strip-item">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="5"/><path d="M8.5 12.5 7 22l5-3 5 3-1.5-9.5"/></svg>
              <span>@if($award->year)<b>{{ $award->year }}</b> — @endif{{ $award->localized('title') }}</span>
            </div>
          @endforeach
        </div>
        <div class="marquee-set" aria-hidden="true">
          @foreach ($awards as $award)
            <div class="awards-strip-item">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="5"/><path d="M8.5 12.5 7 22l5-3 5 3-1.5-9.5"/></svg>
              <span>@if($award->year)<b>{{ $award->year }}</b> — @endif{{ $award->localized('title') }}</span>
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
</section>
@endif

<section class="section after-hero" id="catalogue">
  <div class="wrap">
    <div class="courses reveal stagger">
      @forelse ($formations as $formation)
        <a href="{{ route('formations.show', $formation) }}" class="course" style="text-decoration:none;color:inherit">
          <div class="ph">
            <img loading="lazy" decoding="async" src="{{ $formation->imageUrl() ?? $img(null) }}" alt="{{ $formation->title }}">
            <span class="tag{{ $formation->isFree() ? ' free' : '' }}">{{ $formation->isFree() ? __('site.formation.free_tag') : __('site.formation.premium_tag') }}</span>
          </div>
          <div class="cb">
            <h3>{{ $formation->title }}</h3>
            <div class="meta">
              <span>{{ $formation->lessons_count }} {{ $formation->lessons_count > 1 ? __('site.formation.lessons_plural') : __('site.formation.lessons_singular') }}</span>
              @if ($formation->duration_label)<span>{{ $formation->duration_label }}</span>@endif
            </div>
            <span class="price{{ $formation->isFree() ? ' free' : '' }}">{{ $formation->isFree() ? __('site.formation.free_tag') : $fcfa($formation->price) }}</span>
          </div>
        </a>
      @empty
        <div class="empty-state">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4v16l7-2 7 2V4l-7 2-7-2z"/></svg>
          <p>Aucune formation publiée pour le moment.</p>
          <span>De nouveaux parcours arrivent bientôt — revenez faire un tour.</span>
        </div>
      @endforelse
    </div>
  </div>
</section>

<x-custom-blocks page="formations" />

</main>

</x-public-layout>
