@props(['steps'])
{{-- Étapes « Comment ça marche » du Marché (CMS : section `marche`, répéteur `steps`) —
     affichées dans la fenêtre des pages du Marché et dans la section Marché de l'accueil. --}}
<ol {{ $attributes->class('steps') }}>
  @foreach ($steps as $step)
    <li>
      <span class="n" aria-hidden="true">{{ $loop->iteration }}</span>
      <h3>{{ $step['title'] ?? '' }}</h3>
      @if (filled($step['text'] ?? null))
        <p>{{ $step['text'] }}</p>
      @endif
    </li>
  @endforeach
</ol>
