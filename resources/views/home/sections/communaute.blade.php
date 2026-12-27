@php $communaute = $content['communaute'] ?? []; @endphp

<section class="section tint" id="communaute">
  {{-- Trois témoignages (le reste, les partenaires et la photo vivent sur /communaute).
       L'indicateur chiffré (producteurs vérifiés / collaborations terminées) est dans la
       section « Le Marché » ci-dessus — sa vraie place. --}}
  <div class="section-head reveal">
    <p class="eyebrow">{{ $communaute['eyebrow'] ?? 'La communauté' }}</p>
    <h2>{{ $communaute['title'] ?? '' }}</h2>
  </div>
  <div class="wrap">
    <div class="community-grid reveal stagger">
      @foreach ($testimonials as $t)
        <figure class="quote">
          <p>« {{ $t->localized('quote') }} »</p>
          <figcaption class="who">
            <span class="av">{{ $initials($t->author_name) }}</span>
            <span class="who-name"><b>{{ $t->author_name }}</b><span>{{ $t->localized('author_role') }}</span></span>
          </figcaption>
        </figure>
      @endforeach
    </div>
    <div class="market-foot reveal">
      <a href="{{ route('communaute.show') }}" class="btn ghost">{{ __('site.home.community_link') }}</a>
    </div>
  </div>
</section>
