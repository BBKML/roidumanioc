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

/* -------------------------------------------------------------------------
 |  Menu mobile du header (< 960px) — #mktNavToggle / #mktMobileMenu, posés sur
 |  les 5 pages servies par marketplace-layout.blade.php. Même motif que
 |  #navToggle/#mobileMenu de vitrine.js (Échap referme + rend le focus, scroll
 |  du body bloqué pendant l'ouverture), sous les ids .mkt* de ce monde CSS.
 * ---------------------------------------------------------------------- */
function bindMobileNav() {
  const toggle = document.getElementById('mktNavToggle');
  const menu = document.getElementById('mktMobileMenu');
  if (!toggle || !menu || toggle.dataset.bound) return;
  toggle.dataset.bound = '1';

  const setMenu = (open) => {
    menu.classList.toggle('open', open);
    menu.setAttribute('aria-hidden', open ? 'false' : 'true');
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
    document.body.style.overflow = open ? 'hidden' : '';
  };

  toggle.addEventListener('click', () => setMenu(!menu.classList.contains('open')));
  menu.addEventListener('click', (e) => { if (e.target.tagName === 'A') setMenu(false); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && menu.classList.contains('open')) {
      setMenu(false);
      toggle.focus();
    }
  });
}

function boot() {
  bindFiltersDrawer();
  bindMobileNav();
}

document.addEventListener('DOMContentLoaded', boot);
document.addEventListener('livewire:navigated', boot);
