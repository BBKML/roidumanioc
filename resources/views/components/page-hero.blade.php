@props([
    // default : page principale (texte + photo encadrée) · search : page de catalogue (barre de
    // recherche à la place des boutons, sans photo) · detail : fiche (formation, produit,
    // producteur) · compact : page utilitaire (contact, textes légaux, erreurs), sans photo.
    'variant' => 'default',
    'eyebrow' => null,
    'title' => null,
    'lead' => null,
    // URL complète de la photo (asset()/Storage déjà appliqué par l'appelant).
    'image' => null,
    'imageAlt' => '',
    // Fil d'Ariane après « Accueil » (ajouté d'office) : [['Libellé', url], …, ['Page courante']].
    'crumbs' => [],
])
{{--
    Bandeau de haut de page commun à TOUT le site public, sauf l'accueil (qui garde sa grande
    photo plein cadre). Même fond, même typographie, même fil d'Ariane partout ; seules la
    présence d'une photo et la densité changent selon la variante.
    Emplacements facultatifs : `top` (au-dessus du sur-titre — ex. onglets du Marché),
    `heading` (titre en HTML au lieu de `title`), le contenu par défaut (sous le texte :
    barre de recherche, infos clés…), `actions` (boutons), `stats` (chiffres réels), `after`
    (sous les boutons — ex. compte à rebours) et `media` (remplace la photo — ex. galerie
    d'une fiche produit).
--}}
@php
    $trail = [[__('site.nav.home'), route('home')], ...$crumbs];
    $hasMedia = isset($media) || filled($image);
@endphp
<section {{ $attributes->class(['page-hero', 'page-hero--'.$variant, 'has-media' => $hasMedia]) }}>
  <div class="wrap">
    <nav class="crumbs" aria-label="{{ __('site.crumbs') }}">
      <ol>
        @foreach ($trail as $crumb)
          <li>
            @if (! $loop->last && filled($crumb[1] ?? null))
              <a href="{{ $crumb[1] }}">{{ $crumb[0] }}</a>
            @else
              <span @if ($loop->last) aria-current="page" @endif>{{ $crumb[0] }}</span>
            @endif
          </li>
        @endforeach
      </ol>
    </nav>

    <div class="page-hero-text">
      {{ $top ?? '' }}
      @if (filled($eyebrow))
        <p class="eyebrow">{{ $eyebrow }}</p>
      @endif
      <h1>@isset($heading){{ $heading }}@else{{ $title }}@endisset</h1>
      @if (filled($lead))
        <p class="lead">{{ $lead }}</p>
      @endif
      {{ $slot }}
      @isset($actions)
        <div class="page-hero-actions">{{ $actions }}</div>
      @endisset
      @isset($stats)
        <div class="page-hero-stats">{{ $stats }}</div>
      @endisset
      {{ $after ?? '' }}
    </div>

    @if ($hasMedia)
      <div class="page-hero-media">
        @isset($media)
          {{ $media }}
        @else
          <figure class="page-hero-figure">
            <img src="{{ $image }}" alt="{{ $imageAlt }}" decoding="async" fetchpriority="high">
          </figure>
        @endisset
      </div>
    @endif
  </div>
</section>
