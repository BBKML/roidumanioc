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
    // Le bouton "Comment ça marche" (dans ce menu) ferme le tiroir ET ouvre la modale au
    // même clic (bindHowItWorksModal, target phase, s'exécute avant cette fermeture en
    // bubble phase) — ne pas déverrouiller le scroll si elle est déjà ouverte, sous peine
    // de laisser défiler l'arrière-plan pendant que la modale est affichée.
    const howItWorksOpen = document.getElementById('mktHowItWorksModal')?.classList.contains('open');
    document.body.style.overflow = (open || howItWorksOpen) ? 'hidden' : '';
  };

  toggle.addEventListener('click', () => setMenu(!menu.classList.contains('open')));
  // Ferme aussi sur le bouton "Comment ça marche" (mktHowItWorksToggleMobile) — sinon le
  // tiroir mobile resterait ouvert derrière la modale déclenchée par ce même clic.
  menu.addEventListener('click', (e) => { if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON') setMenu(false); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && menu.classList.contains('open')) {
      setMenu(false);
      toggle.focus();
    }
  });
}

/* -------------------------------------------------------------------------
 |  Modale "Comment ça marche" — #mktHowItWorksModal, ouverte depuis le bouton du header
 |  (desktop #mktHowItWorksToggle, mobile #mktHowItWorksToggleMobile). Remplace l'ancien
 |  lien qui renvoyait vers route('home').'#producteurs' (quittait le catalogue B2B pour
 |  la vitrine) — reste in-context, même esprit accessible que bindModalA11y d'admin.js
 |  (Échap, piège de focus, retour du focus au déclencheur) mais autonome à ce monde CSS.
 * ---------------------------------------------------------------------- */
function bindHowItWorksModal() {
  const back = document.getElementById('mktHowItWorksModal');
  const toggles = [
    document.getElementById('mktHowItWorksToggle'),
    document.getElementById('mktHowItWorksToggleMobile'),
  ].filter(Boolean);
  if (!back || !toggles.length || back.dataset.bound) return;
  back.dataset.bound = '1';

  const panel = back.querySelector('.mkt-modal');
  const closeBtn = back.querySelector('.mkt-modal-close');
  let lastFocused = null;
  let onKey = null;

  const trapFocus = (e) => {
    const focusable = panel.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
    if (!focusable.length) return;
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  };

  const close = () => {
    back.classList.remove('open');
    document.body.style.overflow = '';
    if (onKey) {
      document.removeEventListener('keydown', onKey);
      onKey = null;
    }
    if (lastFocused?.isConnected) lastFocused.focus();
  };

  const open = () => {
    lastFocused = document.activeElement;
    back.classList.add('open');
    document.body.style.overflow = 'hidden';
    closeBtn?.focus();
    onKey = (e) => {
      if (e.key === 'Escape') close();
      else if (e.key === 'Tab') trapFocus(e);
    };
    document.addEventListener('keydown', onKey);
  };

  toggles.forEach((toggle) => toggle.addEventListener('click', open));
  closeBtn?.addEventListener('click', close);
  back.addEventListener('click', (e) => { if (e.target === back) close(); });
}

function boot() {
  bindFiltersDrawer();
  bindMobileNav();
  bindHowItWorksModal();
}

document.addEventListener('DOMContentLoaded', boot);
document.addEventListener('livewire:navigated', boot);
