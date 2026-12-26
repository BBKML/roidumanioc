{{-- Vitrine — portée de la maquette index.html (design validé). 100 % base de données. --}}
<x-public-layout>

@php
    $hero        = $content['hero'] ?? [];
    $bandeau     = $content['bandeau'] ?? [];
    $mission     = $content['mission'] ?? [];
    $chiffres    = $content['chiffres']['items'] ?? [];
    $piliers     = $content['piliers'] ?? [];
    $fSection    = $content['formations_section'] ?? [];
    $pSection    = $content['producteurs_section'] ?? [];
    $marche      = $content['marche'] ?? [];
    $communaute  = $content['communaute'] ?? [];
    $ctaFinal    = $content['cta'] ?? [];

    $img = fn ($path, $fallback = 'img/champ-manioc.jpg') => asset($path ?: $fallback);
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $initials = fn ($name) => \Illuminate\Support\Str::of($name)
        ->explode(' ')
        ->filter()
        ->map(fn ($w) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($w, 0, 1)))
        ->take(2)
        ->implode('');

    // Liens fixes des 4 portes (structure de navigation, pas du contenu éditorial) : l'accueil
    // présente le site et renvoie vers les vraies pages — l'ordre des cartes du CMS suit
    // celui-ci (1 Formations, 2 Le Marché, 3 Boutique officielle, 4 Placali).
    $piliersLinks = [
        [route('formations.index'), __('site.pillar_links.formations')],
        [route('products.index'), __('site.pillar_links.marketplace')],
        [route('marketplace.index'), __('site.pillar_links.shop')],
        [route('placali.show'), __('site.pillar_links.placali')],
    ];
@endphp

<main id="main">
<span id="top"></span>

<section class="hero">
  <img class="hero-bg" src="{{ $img(data_get($hero, 'image.src')) }}" alt="{{ data_get($hero, 'image.alt', '') }}" fetchpriority="high">
  <div class="hero-scrim" aria-hidden="true"></div>
  <div class="wrap hero-content">
    <p class="eyebrow">{{ $hero['eyebrow'] ?? '' }}</p>
    <h1>{!! $hero['title_html'] ?? e($hero['title'] ?? '') !!}</h1>
    <p class="lead">{{ $hero['text'] ?? '' }}</p>
    <div class="hero-actions">
      <a href="{{ route('formations.index') }}" class="btn">{{ $hero['button1'] ?? __('site.formation.see_all_button') }}</a>
      <a href="{{ route('products.index') }}" class="btn on-dark ghost">{{ $hero['button2'] ?? __('site.market.go') }}</a>
    </div>
    <div class="hero-trust">
      @foreach (($hero['trust'] ?? []) as $item)
        <span class="dot"></span><span>{{ $item }}</span>
      @endforeach
    </div>
  </div>
</section>

<section class="press" aria-label="Distinctions et partenaires">
  <div class="wrap">
    <div class="marquee">
      <div class="marquee-track">
        <div class="marquee-set">
          <span>{{ __('site.press.trusted_by') }}</span>
          @foreach (($bandeau['items'] ?? []) as $item)
            <span>{{ $item }}</span>
          @endforeach
        </div>
        <div class="marquee-set" aria-hidden="true">
          <span>{{ __('site.press.trusted_by') }}</span>
          @foreach (($bandeau['items'] ?? []) as $item)
            <span>{{ $item }}</span>
          @endforeach
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section" id="piliers">
  <div class="section-head center reveal">
    <p class="eyebrow center">{{ $piliers['eyebrow'] ?? '' }}</p>
    <h2>{{ $piliers['title'] ?? '' }}</h2>
    <p class="lead">{{ $piliers['lead'] ?? '' }}</p>
  </div>
  <div class="wrap">
    <div class="pillars reveal stagger">
      @foreach (($piliers['cards'] ?? []) as $i => $card)
        <article class="pillar">
          <div class="ph"><img loading="lazy" decoding="async" src="{{ $img(data_get($card, 'image.src')) }}" alt="{{ data_get($card, 'image.alt', '') }}"></div>
          <div class="pb">
            <span class="num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
            <h3>{{ $card['title'] ?? '' }}</h3>
            <p>{{ $card['text'] ?? '' }}</p>
            <a href="{{ $piliersLinks[$i][0] ?? '#' }}" class="go">{{ $piliersLinks[$i][1] ?? __('site.pillar_links.default') }}</a>
          </div>
        </article>
      @endforeach
    </div>
  </div>
</section>

<section class="section tint" id="mission">
  <div class="wrap">
    <div class="mission">
      <div>
        <p class="eyebrow">{{ $mission['eyebrow'] ?? '' }}</p>
        <h2>{{ $mission['title'] ?? '' }}</h2>
        <p>{{ $mission['p1'] ?? '' }}</p>
        <p>{{ $mission['p2'] ?? '' }}</p>
        <p class="pull">« {{ $mission['quote'] ?? '' }} »</p>
        <div class="mission-actions">
          <a href="{{ route('fondateur.show') }}" class="btn ghost">{{ __('site.home.founder_link') }}</a>
        </div>
      </div>
      <div class="mission-figure">
        <img loading="lazy" decoding="async" src="{{ $img(data_get($mission, 'image.src'), 'img/producteur-agent.jpg') }}" alt="{{ data_get($mission, 'image.alt', '') }}">
      </div>
    </div>
  </div>
</section>

<section class="stats reveal" aria-label="Le royaume en chiffres">
  <div class="wrap">
    <div class="stats-grid">
      @foreach ($chiffres as $stat)
        <div class="stat"><b class="count-up">{{ $stat['value'] ?? '' }}</b><span>{{ $stat['label'] ?? '' }}</span></div>
      @endforeach
    </div>
  </div>
</section>

<section class="section" id="formations">
  {{-- Trois formations à la une seulement : le catalogue complet vit sur /formations. --}}
  <div class="section-head reveal">
    <p class="eyebrow">{{ $fSection['eyebrow'] ?? 'Formations' }}</p>
    <h2>{{ $fSection['title'] ?? '' }}</h2>
    @if (! empty($fSection['lead']))
      <p class="lead">{{ $fSection['lead'] }}</p>
    @endif
  </div>
  <div class="wrap">
    <div class="courses reveal stagger">
      @foreach ($formations as $formation)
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
      @endforeach
    </div>
    <div class="market-foot reveal">
      <a href="{{ route('formations.index') }}" class="btn">{{ __('site.formation.see_all_button') }}</a>
    </div>
  </div>
</section>

{{-- Le Marché (mise en relation producteurs/acheteurs, §14 — le cœur de la V1) : fond sombre
     + accent doré, vraie photo, chiffres réels. Pas de grille de produits ici : l'accueil
     explique en 4 étapes et renvoie vers le Marché (/produits), où vit le catalogue. --}}
<section class="connect" id="marche">
  <div class="wrap">
    <div class="connect-grid">
      <div class="connect-copy reveal">
        <p class="eyebrow">{{ $pSection['eyebrow'] ?? __('site.nav.connect') }}</p>
        <h2>{{ $pSection['title'] ?? '' }}</h2>
        @if (filled($pSection['lead'] ?? null))
          <p class="lead">{{ $pSection['lead'] }}</p>
        @endif
        {{-- §8.1 : indicateur tiré des vraies données, masqué tant que les deux compteurs
             sont à zéro (un site tout juste lancé n'affiche jamais « 0 producteur »). --}}
        @if ($verifiedProducersCount > 0 || $completedCollaborationsCount > 0)
          <p class="connect-stat">
            <b class="count-up">{{ $verifiedProducersCount }}</b> {{ trans_choice('site.market.verified_producers', $verifiedProducersCount) }}
            · <b class="count-up">{{ $completedCollaborationsCount }}</b> {{ trans_choice('site.market.completed_collaborations', $completedCollaborationsCount) }}
          </p>
        @endif
        <div class="hero-actions">
          <a href="{{ \App\Filament\Espace\Pages\ProducerProfileSettings::getUrl() }}" class="btn gold">{{ $pSection['button_producer'] ?? 'Je suis producteur' }}</a>
          <a href="{{ \App\Filament\Espace\Pages\BuyerProfileSettings::getUrl() }}" class="btn on-dark ghost">{{ $pSection['button_buyer'] ?? 'Je suis acheteur' }}</a>
        </div>
        <div class="connect-links">
          <a href="{{ route('products.index') }}">{{ __('site.market.go') }} →</a>
          <a href="{{ route('producers.index') }}">{{ __('site.producteurs.see_producers_button') }} →</a>
          <a href="{{ route('needs.index') }}">{{ __('site.producteurs.see_needs_button') }} →</a>
        </div>
      </div>
      <div class="connect-figure reveal">
        <img loading="lazy" decoding="async" src="{{ $img(data_get($pSection, 'image.src'), 'img/recolte-village.jpg') }}" alt="{{ data_get($pSection, 'image.alt', '') }}">
        <div class="connect-badge">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg>
          <div><b>{{ __('site.market.verified_badge') }}</b><span>{{ __('site.market.verified_badge_hint') }}</span></div>
        </div>
      </div>
    </div>

    @if (filled($marche['steps'] ?? []))
      <div class="connect-steps reveal">
        @if (filled($marche['how_title'] ?? null))
          <h3>{{ $marche['how_title'] }}</h3>
        @endif
        <x-market-steps :steps="$marche['steps']" />
      </div>
    @endif
  </div>
</section>

<section class="section tint" id="communaute">
  {{-- Trois témoignages (le reste, les partenaires et la photo vivent sur /communaute).
       L'indicateur chiffré (producteurs vérifiés / collaborations terminées) est dans la
       section « Le Marché » ci-dessus — sa vraie place. --}}
  <div class="section-head reveal">
    <p class="eyebrow">{{ $communaute['eyebrow'] ?? 'La communauté' }}</p>
    <h2>{{ $communaute['title'] ?? '' }}</h2>
  </div>
  <div class="wrap">
    <div class="community-grid reveal stagger">
      @foreach ($testimonials as $t)
        <figure class="quote">
          <p>« {{ $t->localized('quote') }} »</p>
          <figcaption class="who">
            <span class="av">{{ $initials($t->author_name) }}</span>
            <span class="who-name"><b>{{ $t->author_name }}</b><span>{{ $t->localized('author_role') }}</span></span>
          </figcaption>
        </figure>
      @endforeach
    </div>
    <div class="market-foot reveal">
      <a href="{{ route('communaute.show') }}" class="btn ghost">{{ __('site.home.community_link') }}</a>
    </div>
  </div>
</section>

<section class="section final" id="rejoindre">
  <div class="wrap">
    <p class="eyebrow center">{{ $ctaFinal['eyebrow'] ?? 'Rejoindre le royaume' }}</p>
    <h2>{{ $ctaFinal['title'] ?? '' }}</h2>
    <p class="lead">{{ $ctaFinal['lead'] ?? '' }}</p>
    <div class="final-actions">
      <a href="{{ route('register') }}" class="btn gold">{{ $ctaFinal['button1'] ?? 'Créer mon compte gratuit' }}</a>
      <a href="{{ route('contact') }}" class="btn ghost">{{ $ctaFinal['button2'] ?? 'Nous contacter' }}</a>
    </div>
  </div>
</section>

</main>

</x-public-layout>
