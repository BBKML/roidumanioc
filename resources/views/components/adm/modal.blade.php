{{--
    F12 (audit Stitch) : rôle/aria + Échap + piège de focus + retour de focus au
    déclencheur gérés côté client dans resources/js/admin.js (bindModalA11y), puisque
    l'ouverture/fermeture est pilotée par Livewire (classe `.open`) plutôt que par un
    état client — voir le commentaire de bindModalA11y() pour le détail.
--}}
@props(['show' => false, 'title' => '', 'close' => "\$set('showForm', false)", 'wide' => false])
@php($modalTitleId = 'modal-title-'.\Illuminate\Support\Str::random(8))
<div class="modal-back {{ $show ? 'open' : '' }}" @if($show) wire:key="modal-open" @endif>
  <div class="modal{{ $wide ? ' modal-wide' : '' }}" role="dialog" aria-modal="true" aria-labelledby="{{ $modalTitleId }}">
    <div class="modal-head">
      <h3 id="{{ $modalTitleId }}">{{ $title }}</h3>
      <button type="button" wire:click="{{ $close }}" aria-label="Fermer">&times;</button>
    </div>
    <div class="modal-body">
      {{ $slot }}
    </div>
    @isset($footer)
      <div class="modal-foot">{{ $footer }}</div>
    @endisset
  </div>
</div>
