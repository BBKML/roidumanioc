import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/vitrine.css',  // site public
                'resources/js/vitrine.js',
                'resources/css/admin.css',    // back-office + espace apprenant (Livewire)
                'resources/js/admin.js',
                'resources/css/auth.css',     // connexion / inscription
                'resources/js/auth.js',
                'resources/css/marketplace.css', // catalogue produits / fiche produit / profil producteur (public)
                'resources/js/marketplace.js',
                'resources/css/filament-admin.css', // compléments du back-office Filament (/admin)
                'resources/css/filament/admin/theme.css', // thème Filament du back-office (/admin, Tailwind v4)
                'resources/css/filament/espace/theme.css', // thème Filament de « Mon espace » (Tailwind v4)
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
