// Monde "marketplace" (catalogue produits / fiche produit / profil producteur, public).
// Alpine.js est déjà embarqué par @livewireScripts (voir admin.js pour le même principe) —
// ce fichier ne gère que ce qu'Alpine ne couvre pas nativement : le tiroir de filtres mobile.
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('mktFiltersToggle');
    const panel = document.getElementById('mktFiltersPanel');
    if (!toggle || !panel) return;

    toggle.addEventListener('click', () => {
        const isOpen = panel.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
});
