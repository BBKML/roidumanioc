@php
    $img = fn ($path, $fallback = 'img/champ-manioc.jpg') => asset($path ?: $fallback);
@endphp
<x-public-layout :title="$content['title'] ?? 'Placali du Roi'" :description="$content['text'] ?? null">

<main id="main">
<span id="top"></span>

<x-page-hero
  :eyebrow="$content['eyebrow'] ?? null"
  :title="$content['title'] ?? 'Placali du Roi'"
  :lead="$content['text'] ?? null"
  :crumbs="[[__('site.footer.placali')]]"
>
  <x-slot:media>
    <figure class="page-hero-figure">
      <img src="{{ $img(data_get($content, 'image_product.src'), 'img/placali-etal.jpg') }}" alt="{{ data_get($content, 'image_product.alt', '') }}" decoding="async" fetchpriority="high">
      <div class="seal" aria-hidden="true">{!! __('site.placali.seal') !!}</div>
    </figure>
  </x-slot:media>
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
