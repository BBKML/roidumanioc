{{-- Les portes du site : chaque carte mène à la page choisie dans le back-office (`link`,
     `link_label`) ; une carte plus ancienne sans lien garde celui de sa place (1 Formations,
     2 Le Marché, 3 Boutique officielle, 4 Placali). --}}
@php
    $piliers = $content['piliers'] ?? [];
    $piliersLinks = [
        ['formations.index', __('site.pillar_links.formations')],
        ['products.index', __('site.pillar_links.marketplace')],
        ['marketplace.index', __('site.pillar_links.shop')],
        ['placali.show', __('site.pillar_links.placali')],
    ];
@endphp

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
            @php
              $cardUrl = \App\Models\SiteContent::linkUrl($card['link'] ?? null)
                  ?? (isset($piliersLinks[$i]) ? route($piliersLinks[$i][0]) : null);
              $cardLabel = filled($card['link_label'] ?? null) ? $card['link_label'] : ($piliersLinks[$i][1] ?? __('site.pillar_links.default'));
            @endphp
            @if ($cardUrl)
              <a href="{{ $cardUrl }}" class="go">{{ $cardLabel }}</a>
            @endif
          </div>
        </article>
      @endforeach
    </div>
  </div>
</section>
