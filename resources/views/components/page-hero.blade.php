@props([
    // Même style pour toutes les pages ; la variante ne change que la hauteur et la taille
    // du titre. default : page principale · search : catalogue (barre de recherche) ·
    // detail : fiche (formation, produit, producteur) · compact : contact, textes légaux,
    // erreurs.
    'variant' => 'default',
    'eyebrow' => null,
    'title' => null,
    'lead' => null,
    // URL complète de la photo de fond (asset()/Storage déjà appliqué par l'appelant).
    // Sans photo, une photo du site par défaut : aucun bandeau ne reste sans image.
    'image' => null,
    'imageAlt' => '',
    // Fil d'Ariane après « Accueil » (ajouté d'office) : [['Libellé', url], …, ['Page courante']].
    'crumbs' => [],
])
{{--
    Bandeau de haut de page commun à TOUT le site public : le même langage que le hero de
    l'accueil (grande photo plein cadre, voile sombre, texte clair ancré en bas à gauche),
    pour que toutes les pages se ressemblent.
    Emplacements facultatifs : `top` (au-dessus du sur-titre — ex. onglets du Marché),
    `heading` (titre en HTML au lieu de `title`), le contenu par défaut (sous le texte :
    barre de recherche, infos clés…), `actions` (boutons), `stats` (chiffres réels), `after`
    (sous les boutons — ex. compte à rebours, vignettes d'une galerie), `background`
    (remplace la photo de fond — ex. galerie d'une fiche produit) et `aside` (élément à droite
    sur ordinateur, sous le texte sur mobile — ex. visionneuse du sachet de Placali ; il peut
    être interactif, c'est à son contenu de masquer ce qui est décoratif).
--}}
@php
    $trail = [[__('site.nav.home'), route('home')], ...$crumbs];
    $bgImage = filled($image) ? $image : asset('img/champ-manioc.jpg');
@endphp
<section {{ $attributes->class(['page-hero', 'page-hero--'.$variant, 'has-aside' => isset($aside)]) }}>
  <div class="page-hero-bg">
    @isset($background)
      {{ $background }}
    @else
      <img src="{{ $bgImage }}" alt="{{ $imageAlt }}" decoding="async" fetchpriority="high">
    @endisset
  </div>
  <div class="hero-scrim" aria-hidden="true"></div>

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

    @isset($aside)
      <div class="page-hero-aside">{{ $aside }}</div>
    @endisset
  </div>
</section>
