{{-- Bouton d'accès de la page de vente. Invité : lien direct vers la ressource protégée (pas
     /login) — le middleware auth mémorise l'URL et redirect()->intended() y ramène l'invité. --}}
@auth
  <a href="{{ \App\Filament\Espace\Pages\CoursePlayer::getUrl(['formation' => $formation]) }}" class="btn gold">{{ __('site.formation.access_button') }}</a>
@else
  @if ($formation->isFree())
    <a href="{{ \App\Filament\Espace\Pages\CoursePlayer::getUrl(['formation' => $formation]) }}" class="btn gold">{{ __('site.formation.free_cta') }}</a>
  @else
    <a href="{{ \App\Filament\Espace\Pages\FormationCheckout::getUrl(['formation' => $formation]) }}" class="btn gold">{{ __('site.formation.buy_cta') }}</a>
  @endif
@endauth
