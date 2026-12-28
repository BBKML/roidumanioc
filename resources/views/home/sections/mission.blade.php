{{-- Notre raison d'être (+ lien vers la page du fondateur). --}}
@php $mission = $content['mission'] ?? []; @endphp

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
