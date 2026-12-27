@php $fSection = $content['formations_section'] ?? []; @endphp

<section class="section" id="formations">
  {{-- Trois formations à la une seulement : le catalogue complet vit sur /formations. --}}
  <div class="section-head reveal">
    <p class="eyebrow">{{ $fSection['eyebrow'] ?? 'Formations' }}</p>
    <h2>{{ $fSection['title'] ?? '' }}</h2>
    @if (! empty($fSection['lead']))
      <p class="lead">{{ $fSection['lead'] }}</p>
    @endif
  </div>
  <div class="wrap">
    <div class="courses reveal stagger">
      @foreach ($formations as $formation)
        <a href="{{ route('formations.show', $formation) }}" class="course" style="text-decoration:none;color:inherit">
          <div class="ph">
            <img loading="lazy" decoding="async" src="{{ $formation->imageUrl() ?? $img(null) }}" alt="{{ $formation->title }}">
            <span class="tag{{ $formation->isFree() ? ' free' : '' }}">{{ $formation->isFree() ? __('site.formation.free_tag') : __('site.formation.premium_tag') }}</span>
          </div>
          <div class="cb">
            <h3>{{ $formation->title }}</h3>
            <div class="meta">
              <span>{{ $formation->lessons_count }} {{ $formation->lessons_count > 1 ? __('site.formation.lessons_plural') : __('site.formation.lessons_singular') }}</span>
              @if ($formation->duration_label)<span>{{ $formation->duration_label }}</span>@endif
            </div>
            <span class="price{{ $formation->isFree() ? ' free' : '' }}">{{ $formation->isFree() ? __('site.formation.free_tag') : $fcfa($formation->price) }}</span>
          </div>
        </a>
      @endforeach
    </div>
    <div class="market-foot reveal">
      <a href="{{ route('formations.index') }}" class="btn">{{ __('site.formation.see_all_button') }}</a>
    </div>
  </div>
</section>
