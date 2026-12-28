{{-- Appel à l'action du bas de page. --}}
@php $ctaFinal = $content['cta'] ?? []; @endphp

<section class="section final" id="rejoindre">
  <div class="wrap">
    <p class="eyebrow center">{{ $ctaFinal['eyebrow'] ?? 'Rejoindre le royaume' }}</p>
    <h2>{{ $ctaFinal['title'] ?? '' }}</h2>
    <p class="lead">{{ $ctaFinal['lead'] ?? '' }}</p>
    <div class="final-actions">
      <a href="{{ route('register') }}" class="btn gold">{{ $ctaFinal['button1'] ?? 'Créer mon compte gratuit' }}</a>
      <a href="{{ route('contact') }}" class="btn ghost">{{ $ctaFinal['button2'] ?? 'Nous contacter' }}</a>
    </div>
  </div>
</section>
