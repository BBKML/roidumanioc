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
        'hint' => 'les fiches se gèrent dans « Formations » — l\'accueil montre les 3 premières ; textes et photo repris dans le bandeau de la page /formations',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'text', 'Titre'],
            ['lead', 'textarea', "Texte d'intro"],
            ['image', 'image', 'Photo du bandeau (page /formations)'],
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
        'label' => 'Communauté',
        'nav' => ['group' => 'accueil', 'label' => 'Communauté & témoignages', 'icon' => 'heroicon-o-chat-bubble-left-right', 'preview' => 'home#communaute'],
        'hint' => 'titres des témoignages de l\'accueil — et bandeau de la page /communaute (titres, texte, photo)',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'text', 'Titre'],
            ['lead', 'textarea', "Texte d'intro (page /communaute)"],
            ['image', 'image', 'Photo du bandeau (page /communaute)'],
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

    // ---------- Pages dédiées ----------
    'marche' => [
        'label' => 'Pages du Marché',
        'nav' => ['group' => 'pages', 'label' => 'Pages du Marché', 'icon' => 'heroicon-o-building-storefront', 'preview' => 'products.index'],
        'hint' => 'bandeaux des pages Produits, Producteurs et Besoins des acheteurs (la Boutique officielle a sa propre entrée), et la fenêtre « Comment ça marche » — dont les étapes s\'affichent aussi sur l\'accueil',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre commun aux pages du marché'],
            ['products_title', 'text', 'Page Produits — titre'],
            ['products_lead', 'textarea', 'Page Produits — texte'],
            ['producers_title', 'text', 'Page Producteurs — titre'],
            ['producers_lead', 'textarea', 'Page Producteurs — texte'],
            ['needs_title', 'text', 'Page Besoins des acheteurs — titre'],
            ['needs_lead', 'textarea', 'Page Besoins des acheteurs — texte'],
            ['how_title', 'text', '« Comment ça marche » — titre'],
            ['how_lead', 'textarea', '« Comment ça marche » — texte d\'intro'],
        ],
        'repeater' => ['path' => 'steps', 'label' => 'Étape', 'fields' => [
            ['title', 'text', 'Titre de l\'étape'],
            ['text', 'textarea', 'Explication'],
        ]],
    ],
    'marketplace_section' => [
        'label' => 'Boutique officielle (titres)',
        'nav' => ['group' => 'pages', 'label' => 'Page Boutique officielle', 'icon' => 'heroicon-o-shopping-bag', 'preview' => 'marketplace.index'],
        'hint' => 'bandeau de la page /marketplace (annonces et boutique officielle, rubrique du Marché) — les offres se gèrent dans « Boutique » et « Annonces marketplace »',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'text', 'Titre'],
            ['lead', 'textarea', "Texte d'intro"],
        ],
    ],
    'placali' => [
        'label' => 'Placali du Roi',
        'nav' => ['group' => 'pages', 'label' => 'Page Placali du Roi', 'icon' => 'heroicon-o-gift', 'preview' => 'placali.show'],
        'hint' => 'page du produit signature (/placali)',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'text', 'Titre'],
            ['text', 'textarea', 'Description'],
            ['atouts', 'list', 'Étiquettes / atouts (une par ligne)'],
            ['price', 'text', 'Prix'],
            ['price_detail', 'text', 'Détail du prix'],
            ['button', 'text', 'Texte du bouton (mène à la page Contact)'],
            ['image_bg', 'image', 'Image de fond'],
            ['image_product', 'image', 'Photo du sachet'],
        ],
    ],
    'fondateur' => [
        'label' => 'Le fondateur',
        'nav' => ['group' => 'pages', 'label' => 'Page du fondateur', 'icon' => 'heroicon-o-user', 'preview' => 'fondateur.show'],
        'hint' => 'citation + nom + rôle + photo (page /fondateur)',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['quote', 'textarea', 'Citation'],
            ['name', 'text', 'Nom'],
            ['role', 'text', 'Rôle / fonction'],
            ['image', 'image', 'Photo'],
        ],
    ],
    'distinctions' => [
        'label' => 'Distinctions (titres + image)',
        'nav' => ['group' => 'pages', 'label' => 'Distinctions (titres)', 'icon' => 'heroicon-o-trophy', 'preview' => 'fondateur.show'],
        'hint' => 'section de la page du fondateur — la liste des prix se gère dans « Distinctions »',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'text', 'Titre'],
            ['image', 'image', 'Image'],
        ],
    ],
    'evenements_section' => [
        'label' => 'Section Événements (titres)',
        'nav' => ['group' => 'pages', 'label' => 'Page Événements', 'icon' => 'heroicon-o-calendar-days', 'preview' => 'events.index'],
        'hint' => 'les événements se gèrent dans « Événements » — ici, les titres et la photo du bandeau de la page /evenements',
        'fields' => [
            ['eyebrow', 'text', 'Sur-titre'],
            ['title', 'html', 'Titre (balise <em> pour la partie en doré, <br> pour couper la ligne)'],
            ['lead', 'textarea', "Texte d'intro"],
            ['image', 'image', 'Photo du bandeau (page /evenements)'],
        ],
    ],
    'legal' => [
        'label' => 'Mentions légales & confidentialité',
        'nav' => ['group' => 'pages', 'label' => 'Mentions légales & confidentialité', 'icon' => 'heroicon-o-scale', 'preview' => 'legal.notice'],
        'hint' => 'texte fourni par Le Roi du Manioc — à coller tel quel, jamais rédigé ici',
        'fields' => [
            ['mentions_legales', 'html', 'Mentions légales / CGU — HTML autorisé', ['editor' => 'rich', 'max' => 100000]],
            ['politique_confidentialite', 'html', 'Politique de confidentialité — HTML autorisé', ['editor' => 'rich', 'max' => 100000]],
            // Regroupe volontairement 4 sujets du §44 (audit V1) en un seul document — cf.
            // commentaire dans routes/web.php sur le choix de ne pas créer 4 pages distinctes.
            ['charte_utilisation', 'html', "Charte d'utilisation — règles de publication, règles de comportement, gestion des litiges et politique de paiement — HTML autorisé", ['editor' => 'rich', 'max' => 100000]],
        ],
    ],
];
