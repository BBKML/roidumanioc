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

    // Vue « En 3D » en tête de la visionneuse : le modèle 3D du sachet (construit dans
    // Blender, resources/3d/placali/, réglage media.placali_model) s'il est livré avec le
    // site ; son affiche est un rendu fixe du même sachet, montrée pendant le chargement ou
    // si le navigateur n'a pas de 3D.
    $modelPath = config('media.placali_model');
    $model3d = filled($modelPath) && is_file(public_path($modelPath)) ? asset($modelPath) : null;
    $poster3d = asset((string) config('media.placali_model_poster'));
    $offset = $model3d ? 1 : 0;
    $total = $views->count() + $offset;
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
        @if ($model3d)
          <div class="pv-view pv-3d is-active" data-product-3d data-model="{{ $model3d }}" data-label="{{ __('site.placali.viewer_3d') }}" role="img" aria-label="{{ __('site.placali.viewer_3d_alt') }}">
            <img class="pv-3d-poster" src="{{ $poster3d }}" alt="" decoding="async" draggable="false">
          </div>
        @endif
        @foreach ($views as $i => $view)
          <img class="pv-view{{ $i + $offset === 0 ? ' is-active' : '' }}" src="{{ $view['src'] }}" alt="{{ $view['alt'] }}" data-label="{{ $view['label'] }}" decoding="async" draggable="false" @if ($i + $offset > 0) aria-hidden="true" @endif>
        @endforeach
        <div class="seal" aria-hidden="true">{!! __('site.placali.seal') !!}</div>
        @if ($total > 1)
          <button type="button" class="pv-arrow pv-prev" data-pv-prev aria-label="{{ __('site.placali.viewer_prev') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
          </button>
          <button type="button" class="pv-arrow pv-next" data-pv-next aria-label="{{ __('site.placali.viewer_next') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
          </button>
        @endif
      </div>
      @if ($total > 1)
        <div class="pv-thumbs">
          @if ($model3d)
            <button type="button" class="pv-thumb-3d" data-pv-go="0" aria-current="true" aria-label="{{ __('site.placali.viewer_3d') }}">
              <img src="{{ $poster3d }}" alt="" loading="lazy" decoding="async" draggable="false"><span aria-hidden="true">3D</span>
            </button>
          @endif
          @foreach ($views as $i => $view)
            <button type="button" data-pv-go="{{ $i + $offset }}" aria-current="{{ $i + $offset === 0 ? 'true' : 'false' }}" aria-label="{{ filled($view['label']) ? $view['label'] : __('site.placali.viewer_view', ['n' => $i + $offset + 1]) }}">
              <img src="{{ $view['src'] }}" alt="" loading="lazy" decoding="async" draggable="false">
            </button>
          @endforeach
        </div>
        <p class="pv-caption" aria-live="off"><b data-pv-label>{{ $model3d ? __('site.placali.viewer_3d') : $views[0]['label'] }}</b> <span data-pv-count>1 / {{ $total }}</span></p>
        <p class="pv-hint">{{ $model3d ? __('site.placali.viewer_hint_3d') : __('site.placali.viewer_hint') }}</p>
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

<x-custom-blocks page="placali" placement="top" />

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

<x-custom-blocks page="placali" />

</main>

</x-public-layout>
