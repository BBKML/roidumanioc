{{-- Les chiffres clés. --}}
@php $chiffres = $content['chiffres']['items'] ?? []; @endphp

<section class="stats reveal" aria-label="Le royaume en chiffres">
  <div class="wrap">
    <div class="stats-grid">
      @foreach ($chiffres as $stat)
        <div class="stat"><b class="count-up">{{ $stat['value'] ?? '' }}</b><span>{{ $stat['label'] ?? '' }}</span></div>
      @endforeach
    </div>
  </div>
</section>
