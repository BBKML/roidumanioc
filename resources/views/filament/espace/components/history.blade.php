{{--
  Historique (spatie/activitylog) d'un objet à statuts. `enum` = classe de l'enum de statut ;
  `tryFrom` (jamais `from`) : un statut retiré depuis reste lisible dans l'historique figé.
--}}
@props(['activities', 'enum', 'createdLabel' => 'Créé'])

@if ($activities->isEmpty())
    <p class="text-sm text-gray-500 dark:text-gray-400">Aucun historique.</p>
@else
    <ul class="grid gap-2.5 text-sm">
        @foreach ($activities as $activity)
            @php
                $newStatus = $activity->properties['attributes']['status'] ?? null;
                $label = match (true) {
                    $activity->event === 'created' => $createdLabel,
                    $newStatus !== null => 'Statut : '.($enum::tryFrom($newStatus)?->label() ?? \Illuminate\Support\Str::of($newStatus)->replace('_', ' ')->ucfirst()),
                    default => 'Mise à jour',
                };
            @endphp
            <li class="flex justify-between gap-4">
                <span class="text-gray-700 dark:text-gray-300">{{ $label }}</span>
                <time class="shrink-0 text-xs text-gray-500">{{ $activity->created_at->translatedFormat('d/m/Y H:i') }}</time>
            </li>
        @endforeach
    </ul>
@endif
