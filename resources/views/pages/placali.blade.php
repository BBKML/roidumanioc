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

</main>

</x-public-layout>
