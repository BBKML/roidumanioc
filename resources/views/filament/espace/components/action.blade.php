{{-- Affiche une action Filament seulement si elle est visible pour l'utilisateur courant :
     rendue seule (`$this->fooAction` entre accolades doubles), Filament l'afficherait
     toujours, quelle que soit sa visibilité. --}}
@props(['action'])
@if ($action->isVisible()){{ $action }}@endif
