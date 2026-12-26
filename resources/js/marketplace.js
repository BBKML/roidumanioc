// Pages du Marché (produits, producteurs, besoins, boutique) et blocs `.mkt` de l'espace
// membre. Interactions minimales — même idiome que admin.js (boot() + DOMContentLoaded/
// livewire:navigated). L'en-tête, le pied de page et le menu mobile sont ceux du site
// (vitrine.js) : le Marché n'a plus de mise en page à lui.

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
 |  Fenêtre « Comment ça marche » du Marché — #marketHowModal, rendue par
 |  <x-market-nav> en tête des 4 pages du Marché, ouverte par tout bouton
 |  [data-how-open]. Échap, clic sur le fond ou [data-how-close] referment ;
 |  le focus reste piégé dans la fenêtre et revient au bouton d'origine.
 * ---------------------------------------------------------------------- */
function bindHowItWorksModal() {
  const back = document.getElementById('marketHowModal');
  const toggles = Array.from(document.querySelectorAll('[data-how-open]'));
  if (!back || !toggles.length || back.dataset.bound) return;
  back.dataset.bound = '1';

  const panel = back.querySelector('[role="dialog"]');
  const closeBtn = back.querySelector('[data-how-close]');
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
    back.setAttribute('aria-hidden', 'true');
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
    back.setAttribute('aria-hidden', 'false');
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
  bindHowItWorksModal();
}

document.addEventListener('DOMContentLoaded', boot);
document.addEventListener('livewire:navigated', boot);
