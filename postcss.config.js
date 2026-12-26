// Tailwind ne passe plus par PostCSS : la v4 est branchée via @tailwindcss/vite (vite.config.js),
// uniquement pour les thèmes Filament. Les feuilles du site (vitrine/admin/auth/marketplace)
// restent du CSS maison.
export default {
    plugins: {
        autoprefixer: {},
    },
};
