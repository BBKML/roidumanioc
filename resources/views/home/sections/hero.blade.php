{{-- Accueil — bandeau principal (toujours en haut de la page). --}}
@php $hero = $content['hero'] ?? []; @endphp

<section class="hero">
  <img class="hero-bg" src="{{ $img(data_get($hero, 'image.src')) }}" alt="{{ data_get($hero, 'image.alt', '') }}" fetchpriority="high">
  <div class="hero-scrim" aria-hidden="true"></div>
  <div class="wrap hero-content">
    <p class="eyebrow">{{ $hero['eyebrow'] ?? '' }}</p>
    <h1>{!! filled($hero['title_html'] ?? null) ? Str::sanitizeHtml((string) $hero['title_html']) : e($hero['title'] ?? '') !!}</h1>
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
