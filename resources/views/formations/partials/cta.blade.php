{{-- Bouton d'accès de la page de vente, selon la situation RÉELLE du visiteur :
     - peut suivre (a acheté, formation gratuite, admin)   → accès direct au cours ;
     - paiement déclaré, en vérification                   → bouton inactif + explication ;
     - accès expiré                                        → « Renouveler mon accès » ;
     - sinon                                               → achat (`formations.start`).
     Un invité passe par `formations.start`, qui l'envoie sur la création de compte puis le
     ramène au paiement (ou au cours si la formation est gratuite). --}}
@php
  $viewer = auth()->user();
  $canFollow = $viewer && $viewer->can('follow', $formation);
  $isPending = $viewer && ! $canFollow && $viewer->hasPendingPaymentFor($formation);
  $isExpired = $viewer && ! $canFollow && ! $isPending
      && $formation->enrollments()->where('user_id', $viewer->id)->get()->contains(fn ($e) => $e->isExpired());
@endphp
@if ($canFollow)
  <a href="{{ \App\Filament\Espace\Pages\CoursePlayer::getUrl(['formation' => $formation]) }}" class="btn gold">{{ $formation->isFree() && ! $viewer->isEnrolledIn($formation) ? __('site.formation.free_cta') : __('site.formation.access_button') }}</a>
@elseif ($isPending)
  <span class="btn ghost" aria-disabled="true">{{ __('site.formation.pending_cta') }}</span>
  <p class="fs-cta-note">{{ __('site.formation.pending_note') }}</p>
@elseif ($isExpired)
  <a href="{{ route('formations.start', $formation) }}" class="btn gold">{{ __('site.formation.renew_cta') }}</a>
@else
  <a href="{{ route('formations.start', $formation) }}" class="btn gold">{{ $formation->isFree() ? __('site.formation.free_cta') : __('site.formation.buy_cta') }}</a>
@endif
