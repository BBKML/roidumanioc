@php
    $img = fn ($path, $fallback = 'img/champ-manioc.jpg') => asset($path ?: $fallback);

    // Visionneuse du sachet : les « Vues » du CMS (photos sous plusieurs angles), sinon
    // l'ancienne photo unique du sachet, sinon la photo livrée avec le site.
    $views = collect($content['views'] ?? [])
        ->filter(fn ($view) => filled(data_get($view, 'image.src')))
        ->map(fn ($view) => [
            'src' => $img(data_get($view, 'image.src')),
            'label' => (string) ($view['label'] ?? ''),
            'alt' => (string) (data_get($view, 'image.alt') ?: ($view['label'] ?? '')),
        ])
        ->values();
    if ($views->isEmpty()) {
        $views = collect([[
            'src' => $img(data_get($content, 'image_product.src'), 'img/placali-etal.jpg'),
            'label' => '',
            'alt' => (string) data_get($content, 'image_product.alt', ''),
        ]]);
    }
@endphp
<x-public-layout :title="$content['title'] ?? 'Placali du Roi'" :description="$content['text'] ?? null">

<main id="main">
<span id="top"></span>

<x-page-hero
  :eyebrow="$content['eyebrow'] ?? null"
  :title="$content['title'] ?? 'Placali du Roi'"
  :lead="$content['text'] ?? null"
  :image="$img(data_get($content, 'image_bg.src'), 'img/placali-champ.jpg')"
  :image-alt="data_get($content, 'image_bg.alt', '')"
  :crumbs="[[__('site.footer.placali')]]"
>
  <x-slot:aside>
    {{-- Le sachet « tourne » d'une photo à l'autre (vitrine.js, [data-product-viewer]) :
         vignettes, flèches, glisser du doigt, flèches du clavier, rotation automatique
         (coupée dès que le visiteur prend la main ou sous prefers-reduced-motion). --}}
    <div class="product-viewer" data-product-viewer role="group" aria-roledescription="carrousel" aria-label="{{ __('site.placali.viewer') }}">
      <div class="pv-stage">
        @foreach ($views as $i => $view)
          <img class="pv-view{{ $i === 0 ? ' is-active' : '' }}" src="{{ $view['src'] }}" alt="{{ $view['alt'] }}" data-label="{{ $view['label'] }}" decoding="async" draggable="false" @if ($i > 0) aria-hidden="true" @endif>
        @endforeach
        <div class="seal" aria-hidden="true">{!! __('site.placali.seal') !!}</div>
        @if ($views->count() > 1)
          <button type="button" class="pv-arrow pv-prev" data-pv-prev aria-label="{{ __('site.placali.viewer_prev') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
          </button>
          <button type="button" class="pv-arrow pv-next" data-pv-next aria-label="{{ __('site.placali.viewer_next') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
          </button>
        @endif
      </div>
      @if ($views->count() > 1)
        <div class="pv-thumbs">
          @foreach ($views as $i => $view)
            <button type="button" data-pv-go="{{ $i }}" aria-current="{{ $i === 0 ? 'true' : 'false' }}" aria-label="{{ filled($view['label']) ? $view['label'] : __('site.placali.viewer_view', ['n' => $i + 1]) }}">
              <img src="{{ $view['src'] }}" alt="" loading="lazy" decoding="async" draggable="false">
            </button>
          @endforeach
        </div>
        <p class="pv-caption" aria-live="off"><b data-pv-label>{{ $views[0]['label'] }}</b> <span data-pv-count>1 / {{ $views->count() }}</span></p>
        <p class="pv-hint">{{ __('site.placali.viewer_hint') }}</p>
      @endif
    </div>
  </x-slot:aside>
  @if (filled($content['atouts'] ?? []))
    <ul class="page-hero-meta">
      @foreach ($content['atouts'] as $atout)
        <li>{{ $atout }}</li>
      @endforeach
    </ul>
  @endif
  @if (filled($content['price'] ?? null))
    <p class="page-hero-price"><b>{{ $content['price'] }}</b> <span>{{ $content['price_detail'] ?? '' }}</span></p>
  @endif
  <x-slot:actions>
    <a href="{{ route('contact') }}" class="btn gold">{{ filled($content['button'] ?? null) ? $content['button'] : __('site.placali.contact_button') }}</a>
    <a href="{{ route('marketplace.index') }}" class="btn ghost">{{ __('site.market.shop') }}</a>
  </x-slot:actions>
</x-page-hero>

@php
    // Fiche produit : les textes de l'étiquette du sachet (CMS), lisibles sur téléphone.
    $ingredients = array_values(array_filter((array) ($content['ingredients'] ?? []), 'filled'));
    $prepSteps = array_values(array_filter((array) ($content['prep_steps'] ?? []), 'filled'));
@endphp
@if (filled($content['description'] ?? null) || $prepSteps)
  <section class="section after-hero placali-info" id="fiche">
    <div class="wrap">
      <div class="placali-info-grid">
        <div class="placali-about reveal">
          @if (filled($content['info_eyebrow'] ?? null))
            <p class="eyebrow">{{ $content['info_eyebrow'] }}</p>
          @endif
          @if (filled($content['info_title'] ?? null))
            <h2>{{ $content['info_title'] }}</h2>
          @endif
          @if (filled($content['description'] ?? null))
            <p class="lead">{{ $content['description'] }}</p>
          @endif
          <div class="placali-facts">
            @if ($ingredients)
              <div class="placali-fact">
                <h3>{{ __('site.placali.ingredients') }}</h3>
                <ul class="placali-checks">
                  @foreach ($ingredients as $ingredient)
                    <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>{{ $ingredient }}</li>
                  @endforeach
                </ul>
              </div>
            @endif
            @if (filled($content['conservation'] ?? null))
              <div class="placali-fact">
                <h3>{{ __('site.placali.conservation') }}</h3>
                <p>{{ $content['conservation'] }}</p>
              </div>
            @endif
            @if (filled($content['origin'] ?? null))
              <div class="placali-fact">
                <h3>{{ __('site.placali.origin') }}</h3>
                <p><span class="flag-ci" aria-hidden="true"></span>{{ $content['origin'] }}</p>
              </div>
            @endif
          </div>
        </div>

        @if ($prepSteps)
          <div class="placali-prep reveal">
            @if (filled($content['prep_title'] ?? null))
              <h3>{{ $content['prep_title'] }}</h3>
            @endif
            <ol class="placali-steps">
              @foreach ($prepSteps as $step)
                <li><span class="n" aria-hidden="true">{{ $loop->iteration }}</span><p>{{ $step }}</p></li>
              @endforeach
            </ol>
            @if (filled($content['water'] ?? null))
              <p class="placali-water"><span>{{ __('site.placali.water') }}</span><b>{{ $content['water'] }}</b></p>
            @endif
          </div>
        @endif
      </div>
    </div>
  </section>
@endif

</main>

</x-public-layout>
