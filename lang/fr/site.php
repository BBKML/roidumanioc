<?php

/*
 * Chaînes d'interface statiques de la vitrine publique (menus, boutons, titres
 * de sections, pied de page). Le contenu tapé dans le CMS (SiteContent,
 * Formation, MarketplaceListing…) reste en français quelle que soit la langue
 * choisie par le visiteur — seule l'ossature de l'interface est traduite ici.
 */
return [
    'skip_to_content' => 'Aller au contenu',
    'nav' => [
        'home' => 'Accueil',
        'my_space' => 'Mon espace',
        'login' => 'Connexion',
        'open_menu' => 'Ouvrir le menu',
        'contact' => 'Contact',
        // Renommé depuis "Producteurs & Acheteurs" (trop long dans le header, demande
        // explicite de trouver un mot qui regroupe les deux) — volontairement PAS
        // "Marketplace" : ce mot désigne déjà autre chose dans ce projet (/marketplace,
        // l'ancien panneau d'annonces MarketplaceListing, cf. CLAUDE.md "trois choses
        // distinctes portent un nom voisin") alors que ce lien pointe vers /produits.
        // "Marché" reste intuitif sans créer cette confusion.
        'connect' => 'Marché',
        'events' => 'Événements',
    ],
    // Fil d'Ariane des bandeaux de page (composant <x-page-hero>).
    'crumbs' => "Fil d'Ariane",
    // Rubriques du Marché (composant <x-market-nav>) : structure de navigation, pas du
    // contenu éditorial — les titres et textes des pages viennent du CMS (section `marche`).
    'market' => [
        'tabs_label' => 'Rubriques du marché',
        'products' => 'Produits',
        'producers' => 'Producteurs',
        'needs' => 'Besoins des acheteurs',
        'shop' => 'Boutique officielle',
        'how_it_works' => 'Comment ça marche',
        'close' => 'Fermer',
        'go' => 'Aller au marché',
        'search' => 'Rechercher',
        'all_zones' => 'Toutes zones',
        'verified_producers' => 'producteur vérifié|producteurs vérifiés',
        'completed_collaborations' => 'collaboration terminée|collaborations terminées',
        'verified_badge' => 'Producteur vérifié',
        'verified_badge_hint' => "Identité confirmée par l'équipe",
    ],
    'errors' => [
        'eyebrow' => 'Erreur :code',
        'not_found_title' => "Cette page s'est égarée en chemin.",
        'not_found_lead' => "Le lien est peut-être ancien, ou l'adresse mal orthographiée. Reprenons depuis l'accueil.",
        'forbidden_title' => "Vous n'avez pas l'autorisation d'accéder à cette page.",
        'forbidden_lead' => "Si vous pensez qu'il s'agit d'une erreur, contactez l'administrateur. En attendant, revenez vers un espace accessible.",
        'back_home' => "Retour à l'accueil",
        'back_space' => 'Retour à mon espace',
        'report' => 'Nous signaler le problème',
    ],
    'legal' => [
        'pending' => "Cette page sera complétée prochainement par l'équipe du Roi du Manioc.",
    ],
    'home' => [
        'founder_link' => 'Découvrir le fondateur',
        'community_link' => 'Voir toute la communauté',
    ],
    'press' => [
        'trusted_by' => 'Ils nous distinguent',
    ],
    'placali' => [
        'seal' => 'Qualité<br>royale',
        'learn_more_button' => 'Découvrir le Placali du Roi',
        'contact_button' => 'Nous contacter pour commander',
    ],
    'founder' => [
        'formations_button' => 'Découvrir ses formations',
        'awards_empty' => 'Aucune distinction pour le moment.',
        'awards_empty_hint' => 'Les prochaines reconnaissances seront affichées ici.',
        'read_more_button' => 'Lire son histoire',
    ],
    'formation' => [
        'free_tag' => 'Gratuit',
        'premium_tag' => 'Premium',
        'lessons_plural' => 'leçons',
        'lessons_singular' => 'leçon',
        'access_button' => 'Accéder à ma formation',
        'see_all_button' => 'Voir toutes les formations',
        'outcomes_title' => 'Ce que vous allez apprendre',
        'programme_title' => 'Programme de la formation',
        'programme_summary' => ':modules module(s) · :lessons leçon(s)',
        'module_label' => 'Module :n',
        'instructor_title' => 'Votre formateur',
        'faq_title' => 'Questions fréquentes',
        'certificate_badge' => 'Certificat de réussite inclus',
        'drip_hint' => 'ouvre à J+:days',
        'quiz_tag' => 'Quiz',
        'cta_title' => 'Prêt à commencer ?',
        'free_cta' => 'Commencer gratuitement',
        'buy_cta' => 'S\'inscrire à cette formation',
        'pending_cta' => 'Paiement en cours de vérification',
        'pending_note' => 'Votre accès s\'ouvrira dès que l\'équipe aura confirmé votre paiement. Vous serez prévenu.',
        'renew_cta' => 'Renouveler mon accès',
        'back_to_all' => '← Toutes les formations',
    ],
    'marketplace' => [
        'order_button' => 'Commander',
        'see_all_button' => 'Voir toutes les offres',
    ],
    'producteurs' => [
        'see_producers_button' => 'Voir les producteurs',
        'see_needs_button' => 'Voir les besoins',
    ],
    'pillar_links' => [
        'formations' => 'Voir les formations →',
        'marketplace' => 'Aller au marché →',
        // Boutures et intrants : la boutique officielle, rubrique du Marché (/marketplace).
        'shop' => 'Voir la boutique officielle →',
        'placali' => 'Goûter le Placali du Roi →',
        'default' => 'En savoir plus →',
    ],
    'contact' => [
        'title' => 'Nous contacter',
        'description' => "Écrivez au Royaume du Manioc d'Afrique : formations, marketplace, boutique et Placali du Roi.",
        'eyebrow' => 'Contact',
        'heading' => 'Écrivez-nous',
        'lead' => 'Une question sur les formations, le Marché, la boutique officielle ou le Placali du Roi&nbsp;? Laissez-nous un message, nous répondons sous 48&nbsp;h ouvrées.',
        'honeypot_label' => 'Ne pas remplir',
        'full_name' => 'Nom complet',
        'email' => 'E-mail',
        'phone' => 'Téléphone (facultatif)',
        'subject' => 'Sujet (facultatif)',
        'message' => 'Votre message',
        'submit' => 'Envoyer le message',
        'back_home' => "Retour à l'accueil",
        'coords_heading' => 'Nos coordonnées',
        'map_alt' => 'Carte de localisation',
        'address_label' => 'Adresse',
        'email_label' => 'E-mail',
        'whatsapp_label' => 'WhatsApp',
        'whatsapp_cta' => 'Nous écrire sur WhatsApp',
        'hours_label' => 'Horaires',
    ],
    'footer' => [
        'explore' => 'Explorer',
        'market' => 'Le Marché',
        'formations' => 'Formations',
        'placali' => 'Placali du Roi',
        'founder' => 'Le fondateur',
        'community' => 'Communauté',
        'write_to_us' => 'Nous écrire',
        'member_area' => 'Espace membre',
        'email_placeholder' => 'Votre e-mail',
        'subscribe_button' => "S'inscrire",
        'legal_notice' => 'Mentions légales',
        'privacy' => 'Confidentialité',
        'charter' => "Charte d'utilisation",
    ],
];
