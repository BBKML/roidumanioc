<?php

/*
 * Schéma d'édition du contenu du site (CMS).
 * Chaque section reflète la structure réelle stockée dans site_contents.data
 * — celle que consomment les vues publiques (accueil, pages dédiées).
 *
 * Types de champ : text | textarea | html | list | image
 * (list et image sont traités à part dans la vue / le composant)
 *
 * 4ᵉ élément facultatif d'un champ = options lues par le back-office Filament
 * (SiteContentResource) : `editor` => 'rich' (éditeur de texte riche au lieu d'une zone de
 * texte HTML brute), `max` => longueur maximale (sinon : valeur par défaut du type).
 *
 * `nav` (facultatif, lu par le back-office Filament) : entrée de menu propre à la section —
 * `group` (`accueil` | `pages` | `general`, cf. SiteContentResource::NAV_GROUPS), libellé
 * court, icône, et `preview` = page publique où voir la section (nom de route, `#ancre`
 * facultative). Une section sans `nav` a quand même son entrée, dans « Général », avec son
 * `label`. Dans chaque groupe, les entrées suivent l'ordre de ce fichier : les sections du
 * groupe `accueil` sont donc rangées dans l'ordre de la page d'accueil.
 */
return [
    'seo' => [
        'label' => 'Référencement (SEO)',
        'nav' => ['group' => 'general', 'label' => 'Référencement (SEO)', 'icon' => 'heroicon-o-magnifying-glass', 'preview' => 'home'],
        'hint' => "titre d'onglet & description Google",
        'fields' => [
            ['title', 'text', "Titre affiché dans l'onglet du navigateur"],
            ['description', 'textarea', 'Description (extrait dans les résultats Google)'],
        ],
    ],
    'entete' => [
        'label' => 'En-tête & identité',
        'nav' => ['group' => 'general', 'label' => 'En-tête & menu', 'icon' => 'heroicon-o-bars-3', 'preview' => 'home'],
        'hint' => 'nom, slogan, menu, bouton',
        'fields' => [
            ['brand', 'text', 'Nom de la marque'],
            ['tagline', 'text', 'Slogan'],
            ['menu', 'list', 'Liens du menu (une entrée par ligne)'],
            ['cta', 'text', 'Texte du bouton principal'],
        ],
    ],
    'pied' => [
        'label' => 'Pied de page',
        'nav' => ['group' => 'general', 'label' => 'Pied de page & contact', 'icon' => 'heroicon-o-map-pin', 'preview' => 'contact'],
        'hint' => 'description, réseaux, contact, newsletter, carte de la page Contact',
        'fields' => [
            ['description', 'textarea', 'Phrase de description'],
            ['city', 'text', 'Ville / adresse'],
            ['email', 'text', 'E-mail de contact'],
            ['hours', 'text', 'Horaires (ex : Lun–Ven, 8h–17h) — facultatif'],
            ['tiktok', 'text', 'Lien TikTok'],
            ['facebook', 'text', 'Lien Facebook'],
            ['youtube', 'text', 'Lien YouTube'],
            ['instagram', 'text', 'Lien Instagram'],
            ['whatsapp', 'text', 'Numéro WhatsApp (ex : +225 07 00 00 00 00) ou lien complet'],
            ['linkedin', 'text', 'Lien LinkedIn'],
            ['newsletter', 'text', 'Accroche newsletter'],
            ['copyright', 'text', 'Mention de copyright'],
            // Carte de la page Contact — masquée si latitude/longitude absentes (cf. contact.blade.php).
            ['map_lat', 'text', 'Carte — latitude (ex : 6.8206)'],
            ['map_lng', 'text', 'Carte — longitude (ex : -5.2767)'],
            ['map_zoom', 'text', 'Carte — niveau de zoom (défaut 14)'],
        ],
    ],

    // ---------- Page d'accueil (dans l'ordre de la page) ----------
    'hero' => [
        'label' => 'Accueil — bandeau principal',
        'nav' => ['group' => 'accueil', 'label' => 'Bandeau principal (hero)', 'icon' => 'heroicon-o-sparkles', 'preview' => 'home#top'],
        'hint' => 'le grand titre en haut du site',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre (petit texte doré)'],
            ['title', 'text', 'Titre — texte simple (sert au SEO et au partage)'],
            ['title_html', 'html', 'Titre affiché — HTML autorisé (<br>, <em>)'],
            ['text', 'textarea', "Texte d'introduction"],
            ['button1', 'text', 'Bouton 1 — mène aux formations'],
            ['button2', 'text', 'Bouton 2 — mène au marché'],
            ['trust', 'list', 'Ligne de confiance sous les boutons (une entrée par ligne)'],
            ['image', 'image', 'Image principale (champ)'],
            ['portrait', 'image', 'Portrait rond (fondateur)'],
        ],
    ],
    'bandeau' => [
        'label' => 'Bandeau « Ils nous distinguent »',
        'nav' => ['group' => 'accueil', 'label' => 'Bandeau « Ils nous distinguent »', 'icon' => 'heroicon-o-star', 'preview' => 'home'],
        'hint' => 'mentions défilant sous le hero',
        'fields' => [
            ['items', 'list', 'Mentions (une par ligne)'],
        ],
    ],
    'piliers' => [
        'label' => 'Les 4 piliers',
        'nav' => ['group' => 'accueil', 'label' => 'Les 4 portes (piliers)', 'icon' => 'heroicon-o-squares-2x2', 'preview' => 'home#piliers'],
        'hint' => 'intro + les 4 cartes, chacune mène à sa page : 1 Formations, 2 Le Marché, 3 Boutique officielle (boutures & intrants), 4 Placali du Roi',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'text', 'Titre'],
            ['lead', 'textarea', "Texte d'intro"],
        ],
        'repeater' => ['path' => 'cards', 'fixed' => true, 'label' => 'Carte', 'fields' => [
            ['title', 'text', 'Titre'],
            ['text', 'textarea', 'Texte'],
            ['image', 'image', 'Image'],
        ]],
    ],
    'mission' => [
        'label' => "Notre raison d'être",
        'nav' => ['group' => 'accueil', 'label' => 'Notre raison d\'être', 'icon' => 'heroicon-o-heart', 'preview' => 'home#mission'],
        'hint' => 'texte de mission + citation + image — suivi d\'un lien vers la page du fondateur',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'text', 'Titre'],
            ['p1', 'textarea', 'Paragraphe 1'],
            ['p2', 'textarea', 'Paragraphe 2'],
            ['quote', 'textarea', 'Citation encadrée'],
            ['image', 'image', 'Image'],
        ],
    ],
    'chiffres' => [
        'label' => 'Les chiffres clés',
        'nav' => ['group' => 'accueil', 'label' => 'Chiffres clés', 'icon' => 'heroicon-o-chart-bar', 'preview' => 'home#mission'],
        'hint' => 'les 4 grands nombres, juste sous « Notre raison d\'être »',
        'repeater' => ['path' => 'items', 'fixed' => true, 'label' => 'Chiffre', 'fields' => [
            ['value', 'text', 'Valeur'],
            ['label', 'text', 'Libellé'],
        ]],
        'fields' => [],
    ],
    'formations_section' => [
        'label' => 'Section Formations (titres)',
        'nav' => ['group' => 'accueil', 'label' => 'Section Formations', 'icon' => 'heroicon-o-academic-cap', 'preview' => 'home#formations'],
        'hint' => 'titres du bloc Formations de l\'accueil (qui montre les 3 premières fiches, gérées dans « Formations ») — le bandeau de la page /formations a sa propre entrée : « Page Formations »',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'text', 'Titre'],
            ['lead', 'textarea', "Texte d'intro"],
        ],
    ],
    'producteurs_section' => [
        'label' => 'Section Le Marché (accueil)',
        'nav' => ['group' => 'accueil', 'label' => 'Section Le Marché', 'icon' => 'heroicon-o-arrows-right-left', 'preview' => 'home#marche'],
        'hint' => 'présentation du marché sur l\'accueil — les étapes « Comment ça marche » se modifient dans « Pages du Marché »',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'text', 'Titre'],
            ['lead', 'textarea', "Texte d'intro"],
            ['image', 'image', 'Photo'],
            ['button_producer', 'text', 'Texte du bouton « Je suis producteur »'],
            ['button_buyer', 'text', 'Texte du bouton « Je suis acheteur »'],
        ],
    ],
    'communaute' => [
        'label' => 'Communauté (accueil)',
        'nav' => ['group' => 'accueil', 'label' => 'Communauté & témoignages', 'icon' => 'heroicon-o-chat-bubble-left-right', 'preview' => 'home#communaute'],
        'hint' => 'titres du bloc témoignages de l\'accueil (les témoignages se gèrent dans « Témoignages ») — la page /communaute a sa propre entrée : « Page Communauté »',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'text', 'Titre'],
        ],
    ],
    'cta' => [
        'label' => "Appel à l'action (bas de page)",
        'nav' => ['group' => 'accueil', 'label' => 'Appel à l\'action (bas de page)', 'icon' => 'heroicon-o-cursor-arrow-rays', 'preview' => 'home#rejoindre'],
        'hint' => 'le grand encart vert avant le pied de page',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'text', 'Titre'],
            ['lead', 'textarea', 'Texte'],
            ['button1', 'text', 'Bouton 1'],
            ['button2', 'text', 'Bouton 2'],
        ],
    ],

    // ---------- Pages du site (une entrée par page, dans l'ordre du menu du site) ----------
    // Chaque page publique ouvre sur un bandeau (<x-page-hero>) : ses textes, sa photo et ses
    // boutons se modifient ici (champs « Bandeau — … »). La destination d'un bouton est fixe,
    // seul son texte change. Les fiches (formation, produit, producteur) prennent leur bandeau
    // dans l'élément lui-même (Formations, offre du producteur, profil du producteur).
    'formations_page' => [
        'label' => 'Page Formations',
        'nav' => ['group' => 'pages', 'label' => 'Page Formations', 'icon' => 'heroicon-o-academic-cap', 'preview' => 'formations.index'],
        'hint' => 'bandeau de la page /formations — les fiches se gèrent dans « Formations »',
        'fields' => [
            ['eyebrow', 'text', 'Bandeau — sur-titre'],
            ['title', 'text', 'Bandeau — titre'],
            ['lead', 'textarea', "Bandeau — texte d'intro"],
            ['image', 'image', 'Bandeau — photo'],
            ['button1', 'text', 'Bandeau — bouton 1 (descend vers le catalogue)'],
            ['button2', 'text', 'Bandeau — bouton 2 (mène aux formations en présentiel / événements)'],
        ],
    ],
    'marche' => [
        'label' => 'Pages du Marché',
        'nav' => ['group' => 'pages', 'label' => 'Pages du Marché', 'icon' => 'heroicon-o-building-storefront', 'preview' => 'products.index'],
        'hint' => 'bandeaux des pages Produits, Producteurs et Besoins des acheteurs (la Boutique officielle a sa propre entrée), et la fenêtre « Comment ça marche » — dont les étapes s\'affichent aussi sur l\'accueil',
        'fields' => [
            ['eyebrow', 'text', 'Bandeau — sur-titre commun aux pages du Marché'],
            ['products_title', 'text', 'Bandeau de la page Produits — titre'],
            ['products_lead', 'textarea', 'Bandeau de la page Produits — texte'],
            ['products_image', 'image', 'Bandeau de la page Produits — photo de fond'],
            ['producers_title', 'text', 'Bandeau de la page Producteurs — titre'],
            ['producers_lead', 'textarea', 'Bandeau de la page Producteurs — texte'],
            ['producers_image', 'image', 'Bandeau de la page Producteurs — photo de fond'],
            ['needs_title', 'text', 'Bandeau de la page Besoins des acheteurs — titre'],
            ['needs_lead', 'textarea', 'Bandeau de la page Besoins des acheteurs — texte'],
            ['needs_image', 'image', 'Bandeau de la page Besoins des acheteurs — photo de fond'],
            ['how_title', 'text', '« Comment ça marche » — titre'],
            ['how_lead', 'textarea', '« Comment ça marche » — texte d\'intro'],
        ],
        'repeater' => ['path' => 'steps', 'label' => 'Étape', 'fields' => [
            ['title', 'text', 'Titre de l\'étape'],
            ['text', 'textarea', 'Explication'],
        ]],
    ],
    'marketplace_section' => [
        'label' => 'Page Boutique officielle',
        'nav' => ['group' => 'pages', 'label' => 'Page Boutique officielle', 'icon' => 'heroicon-o-shopping-bag', 'preview' => 'marketplace.index'],
        'hint' => 'bandeau de la page /marketplace (annonces et boutique officielle, rubrique du Marché) — les offres se gèrent dans « Boutique » et « Annonces marketplace »',
        'fields' => [
            ['eyebrow', 'text', 'Bandeau — sur-titre'],
            ['title', 'text', 'Bandeau — titre'],
            ['lead', 'textarea', "Bandeau — texte d'intro"],
            ['image', 'image', 'Bandeau — photo de fond'],
        ],
    ],
    'communaute_page' => [
        'label' => 'Page Communauté',
        'nav' => ['group' => 'pages', 'label' => 'Page Communauté', 'icon' => 'heroicon-o-user-group', 'preview' => 'communaute.show'],
        'hint' => 'page /communaute : bandeau, titre des partenaires et des témoignages (témoignages et logos se gèrent dans « Témoignages » et « Partenaires »)',
        'fields' => [
            ['eyebrow', 'text', 'Bandeau — sur-titre'],
            ['title', 'text', 'Bandeau — titre'],
            ['lead', 'textarea', "Bandeau — texte d'intro"],
            ['image', 'image', 'Bandeau — photo'],
            ['button1', 'text', 'Bandeau — bouton 1 (mène à la création de compte ; un membre connecté voit « Mon espace »)'],
            ['button2', 'text', 'Bandeau — bouton 2 (descend vers les témoignages)'],
            ['partners_title', 'text', 'Titre de la bande des partenaires'],
            ['testimonials_eyebrow', 'text', 'Témoignages — sur-titre'],
            ['testimonials_title', 'text', 'Témoignages — titre'],
            ['testimonials_lead', 'textarea', 'Témoignages — texte'],
        ],
    ],
    'evenements_section' => [
        'label' => 'Page Événements',
        'nav' => ['group' => 'pages', 'label' => 'Page Événements', 'icon' => 'heroicon-o-calendar-days', 'preview' => 'events.index'],
        'hint' => 'bandeau de la page /evenements — les événements se gèrent dans « Événements »',
        'fields' => [
            ['eyebrow', 'text', 'Bandeau — sur-titre'],
            ['title', 'html', 'Bandeau — titre (balise <em> pour la partie en couleur, <br> pour couper la ligne)'],
            ['lead', 'textarea', "Bandeau — texte d'intro"],
            ['image', 'image', 'Bandeau — photo'],
            ['button1', 'text', 'Bandeau — bouton 1 (descend vers la liste des événements)'],
            ['button2', 'text', 'Bandeau — bouton 2 (mène à la page Contact)'],
        ],
    ],
    'placali' => [
        'label' => 'Page Placali du Roi',
        'nav' => ['group' => 'pages', 'label' => 'Page Placali du Roi', 'icon' => 'heroicon-o-gift', 'preview' => 'placali.show'],
        'hint' => 'page du produit signature (/placali) : le bandeau, la fiche produit en dessous (reprise de l\'étiquette du sachet) et, tout en bas, les « Vues » — les photos du sachet que le visiteur fait tourner (face avant, dos, côté…), dans l\'ordre d\'affichage',
        'fields' => [
            ['eyebrow', 'text', 'Bandeau — sur-titre'],
            ['title', 'text', 'Bandeau — titre'],
            ['text', 'textarea', 'Bandeau — description'],
            ['atouts', 'list', 'Bandeau — étiquettes / atouts (une par ligne)'],
            ['price', 'text', 'Bandeau — prix'],
            ['price_detail', 'text', 'Bandeau — détail du prix'],
            ['button', 'text', 'Bandeau — texte du bouton (mène à la page Contact)'],
            ['image_bg', 'image', 'Bandeau — photo de fond'],
            // Fiche produit sous le bandeau (textes de l'étiquette du sachet, lisibles sur
            // téléphone). Masquée tant que la description et la préparation sont vides.
            ['info_eyebrow', 'text', 'Fiche produit — sur-titre'],
            ['info_title', 'text', 'Fiche produit — titre'],
            ['description', 'textarea', 'Fiche produit — description'],
            ['ingredients', 'list', 'Fiche produit — ingrédients (un par ligne)'],
            ['conservation', 'textarea', 'Fiche produit — conservation'],
            ['origin', 'text', 'Fiche produit — origine'],
            ['prep_title', 'text', 'Fiche produit — titre du mode de préparation'],
            ['prep_steps', 'list', 'Fiche produit — étapes de préparation (une par ligne)'],
            ['water', 'text', "Fiche produit — quantité d'eau (ex. 2,5 à 3 L)"],
        ],
        // Visionneuse du produit (à droite du bandeau) : chaque vue = une photo du sachet
        // sous un angle différent ; le visiteur passe de l'une à l'autre (le sachet « tourne »).
        'repeater' => ['path' => 'views', 'label' => 'Vue', 'fields' => [
            ['label', 'text', 'Nom de la vue (ex. Face avant, Dos, Côté)'],
            ['image', 'image', 'Photo'],
        ]],
    ],
    'fondateur' => [
        'label' => 'Page du fondateur',
        'nav' => ['group' => 'pages', 'label' => 'Page du fondateur', 'icon' => 'heroicon-o-user', 'preview' => 'fondateur.show'],
        'hint' => 'bandeau de la page /fondateur (nom, rôle, citation, photo) — la suite de la page : « Distinctions (titres) »',
        'fields' => [
            ['eyebrow', 'text', 'Bandeau — sur-titre'],
            ['name', 'text', 'Bandeau — titre (nom)'],
            ['role', 'text', 'Bandeau — texte sous le nom (rôle / fonction)'],
            ['quote', 'textarea', 'Bandeau — citation'],
            ['image', 'image', 'Bandeau — photo'],
            ['button', 'text', 'Bandeau — texte du bouton (mène aux formations)'],
        ],
    ],
    'distinctions' => [
        'label' => 'Distinctions (titres + image)',
        'nav' => ['group' => 'pages', 'label' => 'Distinctions (titres)', 'icon' => 'heroicon-o-trophy', 'preview' => 'fondateur.show'],
        'hint' => 'section sous le bandeau de la page du fondateur — la liste des prix se gère dans « Distinctions »',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'text', 'Titre'],
            ['image', 'image', 'Image'],
        ],
    ],
    'contact' => [
        'label' => 'Page Contact',
        'nav' => ['group' => 'pages', 'label' => 'Page Contact', 'icon' => 'heroicon-o-envelope', 'preview' => 'contact'],
        'hint' => 'bandeau de la page /contact — adresse, e-mail, WhatsApp, horaires et carte : « Pied de page & contact »',
        'fields' => [
            ['eyebrow', 'text', 'Bandeau — sur-titre'],
            ['title', 'text', 'Bandeau — titre'],
            ['lead', 'textarea', "Bandeau — texte d'intro"],
            ['image', 'image', 'Bandeau — photo de fond'],
        ],
    ],
    'legal' => [
        'label' => 'Textes légaux',
        'nav' => ['group' => 'pages', 'label' => 'Textes légaux', 'icon' => 'heroicon-o-scale', 'preview' => 'legal.notice'],
        'hint' => 'les 3 pages légales : bandeau (titre + texte court) puis le texte fourni par Le Roi du Manioc — à coller tel quel, jamais rédigé ici',
        'fields' => [
            ['image', 'image', 'Bandeau des trois pages — photo de fond'],
            ['notice_title', 'text', 'Mentions légales — bandeau : titre'],
            ['notice_lead', 'textarea', 'Mentions légales — bandeau : texte court (facultatif)'],
            ['mentions_legales', 'html', 'Mentions légales / CGU — HTML autorisé', ['editor' => 'rich', 'max' => 100000]],
            ['privacy_title', 'text', 'Politique de confidentialité — bandeau : titre'],
            ['privacy_lead', 'textarea', 'Politique de confidentialité — bandeau : texte court (facultatif)'],
            ['politique_confidentialite', 'html', 'Politique de confidentialité — HTML autorisé', ['editor' => 'rich', 'max' => 100000]],
            // Regroupe volontairement 4 sujets du §44 (audit V1) en un seul document — cf.
            // commentaire dans routes/web.php sur le choix de ne pas créer 4 pages distinctes.
            ['charter_title', 'text', "Charte d'utilisation — bandeau : titre"],
            ['charter_lead', 'textarea', "Charte d'utilisation — bandeau : texte court (facultatif)"],
            ['charte_utilisation', 'html', "Charte d'utilisation — règles de publication, règles de comportement, gestion des litiges et politique de paiement — HTML autorisé", ['editor' => 'rich', 'max' => 100000]],
        ],
    ],
    'erreurs' => [
        'label' => "Pages d'erreur",
        // Pas de `preview` : une page d'erreur n'a pas d'adresse à ouvrir.
        'nav' => ['group' => 'pages', 'label' => "Pages d'erreur", 'icon' => 'heroicon-o-exclamation-triangle', 'preview' => null],
        'hint' => 'bandeau des pages affichées en cas de lien cassé (404), d\'accès refusé (403), de page expirée (419) ou de trop nombreuses tentatives (429)',
        'fields' => [
            ['image', 'image', 'Bandeau des pages d\'erreur — photo de fond'],
            ['not_found_title', 'text', 'Page introuvable (404) — titre'],
            ['not_found_lead', 'textarea', 'Page introuvable (404) — texte'],
            ['forbidden_title', 'text', 'Accès refusé (403) — titre'],
            ['forbidden_lead', 'textarea', 'Accès refusé (403) — texte'],
            ['expired_title', 'text', 'Page expirée (419) — titre'],
            ['expired_lead', 'textarea', 'Page expirée (419) — texte'],
            ['too_many_title', 'text', 'Trop de tentatives (429) — titre'],
            ['too_many_lead', 'textarea', 'Trop de tentatives (429) — texte'],
        ],
    ],
];
