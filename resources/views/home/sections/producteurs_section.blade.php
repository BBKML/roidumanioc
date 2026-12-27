@php
    $pSection = $content['producteurs_section'] ?? [];
    $marche = $content['marche'] ?? [];
@endphp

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
