// Monde "marketplace" (catalogue produits / fiche produit / profil producteur, public).
// Interactions minimales — même idiome que admin.js (boot() + DOMContentLoaded/livewire:navigated).

/* -------------------------------------------------------------------------
 |  Tiroir de filtres mobile (< 960px) — #mktFiltersToggle / #mktFiltersPanel,
 |  posés sur /produits et /producteurs. Les deux éléments portent wire:ignore.self
 |  côté Blade pour que le re-rendu Livewire déclenché par un changement de filtre
 |  (wire:model.live) ne réinitialise ni la classe .is-open ni aria-expanded — seuls
 |  leurs enfants (les champs de filtre eux-mêmes) continuent d'être mis à jour.
 * ---------------------------------------------------------------------- */
function bindFiltersDrawer() {
  const toggle = document.getElementById('mktFiltersToggle');
  const panel = document.getElementById('mktFiltersPanel');
  if (!toggle || !panel || toggle.dataset.bound) return;
  toggle.dataset.bound = '1';

  let onKey = null;

  const close = () => {
    panel.classList.remove('is-open');
    toggle.setAttribute('aria-expanded', 'false');
    if (onKey) {
      document.removeEventListener('keydown', onKey);
      onKey = null;
    }
  };

  const open = () => {
    panel.classList.add('is-open');
    toggle.setAttribute('aria-expanded', 'true');
    onKey = (e) => {
      if (e.key === 'Escape') {
        close();
        toggle.focus();
      }
    };
    document.addEventListener('keydown', onKey);
  };

  toggle.addEventListener('click', () => {
    if (panel.classList.contains('is-open')) close();
    else open();
  });
}

function boot() {
  bindFiltersDrawer();
}

document.addEventListener('DOMContentLoaded', boot);
document.addEventListener('livewire:navigated', boot);
