@php
    $img = fn ($path, $fallback = 'img/champ-manioc.jpg') => asset($path ?: $fallback);
    $initials = fn ($name) => \Illuminate\Support\Str::of($name)
        ->explode(' ')
        ->filter()
        ->map(fn ($w) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($w, 0, 1)))
        ->take(2)
        ->implode('');
@endphp
@php
    $text = fn (string $field, string $fallbackKey) => filled($content[$field] ?? null) ? $content[$field] : __($fallbackKey);
@endphp
<x-public-layout :title="$text('title', 'site.pages.community_title')" :description="$content['lead'] ?? null">

<main id="main">
<span id="top"></span>

<x-page-hero
    :eyebrow="$text('eyebrow', 'site.pages.community_eyebrow')"
    :title="$text('title', 'site.pages.community_title')"
    :lead="$content['lead'] ?? null"
    :image="$img(data_get($content, 'image.src'), 'img/communaute-champ.jpg')"
    :image-alt="data_get($content, 'image.alt', '')"
    :crumbs="[[__('site.footer.community')]]">
  <x-slot:actions>
    @auth
      <a href="{{ route('dashboard') }}" class="btn gold">{{ __('site.nav.my_space') }}</a>
    @else
      <a href="{{ route('register') }}" class="btn gold">{{ $text('button1', 'site.pages.community_join_button') }}</a>
    @endauth
    <a href="#temoignages" class="btn ghost">{{ $text('button2', 'site.pages.community_testimonials_button') }}</a>
  </x-slot:actions>
</x-page-hero>

<x-custom-blocks page="communaute" placement="top" />

{{-- Logos partenaires réels (modèle dédié), défilement continu — masqué tant qu'aucun
     n'est publié avec un logo. Dupliqué une fois dans le DOM pour un défilement sans
     coupure (technique CSS pure) ; sous prefers-reduced-motion:reduce, l'animation est
     coupée et le second jeu masqué (cf. vitrine.css), affichant une simple rangée fixe. --}}
@if ($partners->isNotEmpty())
<section class="partners-strip" aria-label="Nos partenaires">
  <div class="wrap"><p class="eyebrow center">{{ $text('partners_title', 'site.pages.community_partners_title') }}</p></div>
  <div class="partners-marquee">
    <div class="partners-track">
      {{-- Pas de loading="lazy" ici : un ancêtre en boucle avec transform (le défilement)
           perturbe le calcul d'intersection du navigateur pour le chargement différé, ce
           qui peut faire échouer silencieusement le chargement de certains logos. La
           liste reste courte (quelques logos), le chargement immédiat ne coûte rien. --}}
      <div class="partners-set">
        @foreach ($partners as $partner)
          <img src="{{ \Illuminate\Support\Facades\Storage::url($partner->logo_path) }}" alt="{{ $partner->name }}">
        @endforeach
      </div>
      <div class="partners-set" aria-hidden="true">
        @foreach ($partners as $partner)
          <img src="{{ \Illuminate\Support\Facades\Storage::url($partner->logo_path) }}" alt="">
        @endforeach
      </div>
    </div>
  </div>
</section>
@endif

<section class="section" id="temoignages">
  <div class="section-head reveal">
    <p class="eyebrow">{{ $text('testimonials_eyebrow', 'site.pages.community_testimonials_eyebrow') }}</p>
    <h2>{{ $text('testimonials_title', 'site.pages.community_testimonials_title') }}</h2>
    {{-- Clarifie la différence entre cette page (publique, lecture seule) et le forum
         réservé aux membres (/mon-espace/communaute) — sans quoi le mot "communauté"
         désigne deux choses différentes sans qu'on le sache. --}}
    <p class="lead">{{ $text('testimonials_lead', 'site.pages.community_testimonials_lead') }}</p>
  </div>
  <div class="wrap">
    <div class="community-grid reveal stagger">
      @forelse ($testimonials as $t)
        <figure class="quote">
          <p>« {{ $t->localized('quote') }} »</p>
          <figcaption class="who">
            <span class="av">{{ $initials($t->author_name) }}</span>
            <span class="who-name"><b>{{ $t->author_name }}</b><span>{{ $t->localized('author_role') }}</span></span>
          </figcaption>
        </figure>
      @empty
        <div class="empty-state">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          <p>{{ __('site.pages.community_empty') }}</p>
          <span>{{ __('site.pages.community_empty_hint') }}</span>
        </div>
      @endforelse
    </div>
  </div>
</section>

<x-custom-blocks page="communaute" />

</main>

</x-public-layout>
