# Le Roi du Manioc — repères pour l'IA / les devs

Application Laravel 13 (Blade + Livewire 4, MySQL). Reconstruit la maquette
`../index.html` (vitrine) et `../tableau-de-bord.html` (admin + apprenant).
Voir `README.md` pour l'installation et le mapping des tables.

**Back-office = Filament 5 sur `/admin`** (thème Filament, voir la section « Back-office
Filament ») ; l'ancien back-office Livewire reste sur `/admin-ancien` le temps de la
validation client. **Espace membre = un 2ᵉ panneau Filament « Mon espace » sur
`/mon-espace`** (apprenants, producteurs, acheteurs — connexion/inscription comprises, voir
la section « Panneau Filament Mon espace ») ; l'ancien espace Livewire reste sur
`/mon-espace-ancien` (mêmes noms de routes `learner.*`) le temps de la validation.

**4 « mondes » CSS/JS séparés (entrées Vite)** — pas de Tailwind côté app :
`vitrine.{css,js}` (site public), `admin.{css,js}` (back-office **et** espace apprenant),
`auth.{css,js}` (connexion/inscription, layout `layouts/guest.blade.php` à 2 colonnes repris
de la maquette). `app.{css,js}` (Tailwind Breeze) est résiduel et n'est plus chargé nulle part.
**Un seul site public** (Phase « Site unifié », voir sa section) : TOUTES les pages publiques
passent par `components.public-layout` (même en-tête, même pied de page), y compris le Marché
(`/produits`, `/producteurs`, `/besoins`, fiches produit et producteur — composants Livewire
`App\Livewire\Public\*`, `->layout('components.public-layout', [...])` dans `render()`).
Ce layout charge `vitrine.{css,js}` **et** `marketplace.{css,js}` (le contenu `.mkt-*` du
Marché) plus `@livewireStyles`/`@livewireScripts` (+ meta `csrf-token`). L'ancien
`components/marketplace-layout.blade.php` (en-tête/pied propres au Marché) est supprimé — ne
pas le recréer.

## Conventions

- **Statuts = enums PHP** dans `app/Enums/`, colonnes `string` en base.
- **Rôles** : `admin`, `apprenant` (`users.role`). Un admin actif passe toutes les Gates
  (`AppServiceProvider::boot`). Middleware `admin` sur `/admin`, `active` (déconnecte les
  comptes suspendus) sur `/mon-espace` et `/mon-compte`. `EnsureUserIsAdmin`/`EnsureUserIsActive`
  sont **persistants Livewire** (`Livewire::addPersistentMiddleware`) → re-vérifiés à chaque
  `wire:click`, pas seulement au GET initial.
- **Comptes** : `role`/`status` ne viennent JAMAIS d'une requête utilisateur (valeurs par défaut
  BDD ou `forceFill` explicite). `App\Livewire\Account\Settings` (`/mon-compte`, layout choisi
  selon le rôle). `App\Livewire\Admin\Members` : gardes anti-verrouillage
  (`User::isLastActiveAdmin()`, pas d'action sur soi-même, suppression bloquée si historique de
  paiements → suspendre). Reset mdp admin = mot de passe temporaire montré une fois + activitylog.
  - **Connexion par e-mail OU téléphone** : beaucoup de clients n'ont pas d'e-mail mais ont tous
    un téléphone. `users.email` est `nullable` (unique si renseigné), `users.phone` est
    `nullable`+**unique**, toujours stocké normalisé — chiffres uniquement, indicatif `225`/`00225`
    retiré (`App\Support\PhoneNumber::normalize()`, appliqué via un mutateur `Attribute` sur
    `User::phone()` **et** explicitement avant chaque validation qui vérifie l'unicité, car
    `unique:` compare la valeur brute soumise, pas la valeur mutée). Formulaire d'inscription
    (`RegisteredUserController`) et création de membre (`Admin\Members`) : `email`/`phone` sont
    tous deux `nullable` + `required_without` l'un de l'autre (au moins un des deux obligatoire) —
    même règle dans `Account\Settings::updateProfile`. Connexion (`LoginRequest`, un seul champ
    `login`) : détecte e-mail vs téléphone via la présence d'un `@`, normalise si téléphone, puis
    `Auth::attempt(['email'|'phone' => ..., 'password' => ...])` (colonne `phone` interrogée
    nativement, pas de `UserProvider` custom nécessaire). Un compte créé sans e-mail ne peut pas
    utiliser "mot de passe oublié" (toujours par e-mail) — non traité en v1, contacter l'admin.
    Google Sign-In reste exclusivement par e-mail (inchangé, cf. ci-dessous). Ne jamais réintroduire
    un stockage de téléphone "au format libre" (espaces, indicatif variable) sans repasser par
    `PhoneNumber::normalize()`, sous peine de casser la connexion et l'unicité.
  - **Notifications e-mail liées aux comptes** : une inscription publique (`RegisteredUserController`)
    notifie l'admin actif par e-mail (`NewMemberMail`, `try/catch` comme les autres notifications —
    ne bloque jamais l'inscription). Une création manuelle par l'admin (`Admin\Members::createMember`)
    envoie l'identifiant + mot de passe temporaire au membre par e-mail s'il a une adresse
    (`MemberWelcomeMail`) ; même chose pour une réinitialisation de mot de passe par l'admin
    (`MemberPasswordResetMail`). Rien n'est envoyé si le membre n'a qu'un téléphone (v1, pas de SMS) —
    le mot de passe reste alors affiché une seule fois à l'admin comme avant.
- **Google Sign-In** : `App\Services\GoogleOAuth` (OAuth2 « authorization code » sans dépendance,
  via `Http::`), `Auth\GoogleController`. `state` anti-CSRF, `email_verified` obligatoire,
  liaison par e-mail vérifié, compte créé = apprenant actif (jamais admin), compte suspendu
  refusé. Désactivé si `GOOGLE_CLIENT_ID` vide (bouton masqué + routes 404).
- **Vitrine 100 % base de données** : `SiteContent` (CMS, 1 ligne/section), `Testimonial`,
  `Award`, + les modèles catalogue. Rien en dur dans les vues. Layout unique
  `resources/views/components/public-layout.blade.php` (en-tête/pied + SEO/OG dynamiques) ;
  assets `resources/{css/vitrine.css,js/vitrine.js}` (entrées Vite séparées).
  - **Mise à niveau design des 6 pages publiques + Contact** (chantier dédié, sans refonte
    de palette ni de typographie — Fraunces/Manrope inchangés à cette époque ; **devenu
    obsolète depuis la Phase Stitch** ci-dessous, qui a retinté la palette et changé la
    police du corps de `vitrine.css` pour Plus Jakarta Sans) : chaque page dédiée
    (`/formations`, `/marketplace`, `/communaute`) a désormais son propre hero composé
    via un nouveau bloc réutilisable **`.page-hero`** (même langage visuel que `.hero` de
    l'accueil — cadre photo à ombre/bordure identique, padding-top compensant le header
    fixe — mais volontairement plus sobre : une seule image, pas de portrait/couronne
    superposés, qui restent la signature exclusive de l'accueil). `/placali` et
    `/fondateur` avaient déjà un vrai hero (`.placali`/`.founder`) — seul un CTA a été
    ajouté sur `/fondateur` (`.btn.on-dark.ghost`, jusque-là sans aucun bouton).
    - **Ligne de stats réelles dans le hero** (`.page-hero-stats`) sur Formations/
      Marketplace : comptages calculés depuis les collections déjà chargées par le
      contrôleur (`$formations->count()`/`->filter(fn($f)=>$f->isFree())->count()`,
      répartition annonces producteur / boutique officielle sur `$offers`) — jamais un
      chiffre inventé, même esprit que l'indicateur communauté de l'accueil (Phase 11).
    - **Dé-duplication des accroches** : les mini-sections de l'accueil
      (`#formations`/`#marketplace`/`#communaute`) et les pages dédiées lisent les MÊMES
      clés CMS (`formations_section.lead`, etc.) — pour ne pas répéter mot pour mot le
      même paragraphe deux fois de suite dans le parcours d'un visiteur, l'accueil
      n'affiche plus que `eyebrow`+`title` sur ces trois sections (le `lead` complet ne
      vit plus que sur la page dédiée). Décision volontairement limitée à ces 3 sections
      (celles retravaillées cette phase) — `#placali`/`#fondateur` gardent leur traitement
      existant, hors périmètre ici.
    - **États vides** (`.empty-state`, icône + texte + sous-texte, `grid-column:1/-1`
      dans une grille) sur Formations/Marketplace/Communauté/Fondateur(distinctions) — un
      `@empty` explicite plutôt qu'un `<p class="muted">` (classe qui n'existe même pas
      dans `vitrine.css` — l'espace restait donc silencieux, non stylé).
    - **Système de boutons unifié** : `.offer .order` (marketplace) n'utilisait pas
      `.btn` — remplacé par `.btn.sm` (nouveau modificateur de taille) sur
      `marketplace/index.blade.php` **et** `home.blade.php` (même carte). Le bouton
      newsletter du pied de page reste un contrôle distinct (fusionné visuellement dans
      un champ pilule, pas un `.btn` autonome) mais a reçu les mêmes états manquants
      (hover/active/focus-visible/désactivé) directement. `.btn` a gagné `:active`
      (léger enfoncement), `.sm`, et un état `.is-loading` (spinner `currentColor`,
      `animation` ralentie sous `prefers-reduced-motion`) — posé sur les boutons submit
      de Contact/Newsletter via un petit script dans `vitrine.js` (`disabled` + classe +
      spinner injecté au `submit`, jamais de double-soumission possible). `:focus-visible`
      (`outline:2px solid var(--gold)`) est une règle globale sur `.btn`, donc déjà
      correcte sur les sections à fond sombre (`.founder`) sans règle dédiée — vérifié,
      pas juste supposé.
    - **`.reveal`** (scroll-reveal `IntersectionObserver`, `vitrine.js`) existait déjà
      pour la quasi-totalité des sections de l'accueil ; ramené de 700 ms à ~420 ms
      (translateY 26px→18px) pour rester « léger » comme demandé, et étendu aux pages
      dédiées qui ne l'avaient pas du tout. Toujours entièrement désactivé sous
      `prefers-reduced-motion:reduce` (CSS **et** JS — l'IntersectionObserver n'est même
      pas instancié). Hover cohérent (translateY -4px + `var(--shadow)`, même motif que
      `.pillar`/`.course`) désormais aussi sur `.offer` et `.quote`, qui ne l'avaient pas.
    - **Page 404** (`resources/views/errors/404.blade.php`, nouveau — Laravel n'avait que
      la page d'erreur générique du framework) : même layout public, bloc `.error-page`.
    - **Carte de la page Contact** (`/contact`, refondue en 2 colonnes formulaire/
      coordonnées) : **Leaflet auto-hébergé** (`npm install leaflet`, PAS de `<script>`
      CDN — la CSP `script-src` n'a donc pas besoin d'être élargie). Chargement en
      **import dynamique** (`import('leaflet')`/`import('leaflet/dist/leaflet.css')`
      dans `vitrine.js`, uniquement si `#contactMap` existe dans le DOM) plutôt qu'un
      import statique en tête de fichier : Leaflet (~150 Ko JS + ~10 Ko CSS) n'est ainsi
      jamais chargé sur les 5 autres pages vitrine qui n'ont pas de carte — vérifié via
      `manifest.json` après build (chunk séparé `leaflet-src-*.js`/`leaflet-*.css`, pas
      dans les dépendances statiques de l'entrée `vitrine.js`). Les icônes par défaut de
      Leaflet (chemins relatifs qui ne survivent pas au bundling) sont réimportées
      explicitement et injectées via `L.Icon.Default.mergeOptions()`.
      - **CSP non modifiée — vérifié, pas supposé** : les tuiles OpenStreetMap sont des
        `<img>` (`https://tile.openstreetmap.org/...`), déjà couvertes par la règle
        `img-src 'self' data: https: blob:` existante (`SecurityHeaders`). Aucune
        nouvelle entrée `connect-src`/`script-src`/`style-src` n'était nécessaire.
      - **Coordonnées pilotées par le CMS**, jamais codées en dur : `pied.map_lat`/
        `map_lng`/`map_zoom` (nouveaux champs texte, `content-sections.php`) + `pied.city`
        (réutilisé comme adresse affichée, déjà là) + `pied.hours` (nouveau, facultatif).
        Si `map_lat`/`map_lng` sont absents ou non numériques, `contact.blade.php` ne
        rend tout simplement pas `#contactMap` (`$hasMap` calculé côté Blade) — la carte
        est masquée proprement, jamais une tentative d'init Leaflet sur des coordonnées
        invalides. `formations_section`/`marketplace_section` ont aussi gagné un champ
        `image` (hero dédié) — les deux nouveaux fichiers `img/formation-champ.jpg`/
        `img/attieke-marche.jpg` existaient déjà dans `public/img/` (jamais utilisés
        jusqu'ici), pas de nouvel asset à fournir.
      - Bandeau de succès (`session('contact_sent')`) stylé en vrai composant
        (`.alert-ok` avec icône, existait déjà comme classe mais sans icône) plutôt qu'une
        ligne de texte brute.
- **Catalogues publics producteurs / besoins** (`/producteurs`, `/besoins`) : distincts de
  `/marketplace` (qui reste le panneau d'annonces `MarketplaceListing` tel quel) — un annuaire
  structuré et filtrable des `producer_profiles` (vérifiés ou non, dès qu'ils ont ≥1
  `crop_offers` publiée) et des `buyer_needs` ouverts. `App\Livewire\Public\Producers`/`Needs`,
  recherche + filtres avec `#[Url]`/`updating{Prop}()`/`resetPage()` (même schéma que
  `Admin\Members`), pagination Livewire via un gabarit dédié
  `resources/views/vendor/pagination/vitrine.blade.php` (ne pas laisser ces pages hériter du
  gabarit `adm` — `Paginator::defaultView` dans `AppServiceProvider` est celui du back-office,
  passer explicitement `->links('vendor.pagination.vitrine')`). Filtres producteurs : recherche
  (nom/produit), zone, `activity_type`, vérifié, « disponible maintenant » (`available_from`
  nul ou passé) ; filtres besoins : recherche (produit), zone. **Le filtre « note » est affiché
  mais désactivé** (`<select disabled>`, aucun `wire:model`) — les avis n'existent pas avant la
  Phase 8, à brancher à ce moment-là. Visibilité publique centralisée dans des scopes Eloquent
  (jamais un profil/une offre/un besoin d'un compte suspendu, ni une offre/besoin non publié(e)) :
  `CropOffer::scopePublished()` et `BuyerNeed::scopeOpen()` excluent désormais aussi les comptes
  `suspendu` (`whereHas('...user', ...)`) ; `ProducerProfile::scopeActive()` (compte non
  suspendu) et `::scopeVerified()` (`verified_at` renseigné) sont nouveaux. Aucune coordonnée
  personnelle affichée sur ces cartes (§8.2) — seule la zone ; pas de fiche détail. Chaque offre
  listée dans une carte producteur (`.offer-links`) et chaque bouton « Répondre » d'une carte
  besoin (`.order`) pointent désormais vers les routes de mise en relation (voir ci-dessous) —
  `auth`/`producer`/`buyer` font le guest→connexion→retour et l'onboarding manquant
  automatiquement, aucune logique de redirection à coder ici. Cartes réutilisant le style
  `.offer`/`.offers` de la marketplace publique (cohérence visuelle demandée) plutôt qu'une
  nouvelle grille. Pas de throttle sur la recherche (requêtes indexées simples, lecture seule) —
  à revoir si les jointures/filtres deviennent coûteux.
  Nouvelle section CMS bilingue `producteurs_section` (`content-sections.php` /
  `ContentManager::LIST_PATHS`) sur `home.blade.php`, entre `#marketplace` et `#communaute` :
  titres + liste d'opportunités + texte « mise en relation » + boutons CMS « Je suis
  producteur »/« Je suis acheteur » (liens fixes vers `learner.producer`/`learner.buyer` — Laravel
  redirige un invité vers la connexion puis le ramène sur l'URL demandée, pas de logique de
  redirection à coder) + liens « Voir les producteurs »/« Voir les besoins » (`site.producteurs.*`
  dans `lang/{fr,en}/site.php`, structurels donc traduits, contrairement au contenu CMS qui reste
  en français). Liens ajoutés au pied de page (colonne « Explorer ») pour la découvrabilité — le
  menu d'en-tête n'est pas touché (tableau positionnel à 5 entrées fixes, cf. commentaire dans
  `public-layout.blade.php`).
- **Contact / infolettre** : `/contact` stocke en base (`contact_messages`) **puis** envoie
  l'e-mail dans un `try/catch` (aucun prospect perdu si le SMTP tombe). Honeypot `website`
  + `throttle` sur les POST. `sitemap.xml` via `SitemapController`. Le message part vers l'adresse
  configurée dans le CMS (Contenu du site → Pied de page → E-mail) **et en copie (Cc) vers les
  admins actifs** (`User::activeAdminEmails()`, sans doublon si l'admin est déjà le destinataire
  principal) — même mécanique pour `RegistrationLeadMail` (prospects de campagne). Les notifications
  qui ciblent déjà directement l'admin (nouveau membre, paiement à vérifier, nouvelle commande)
  n'ont pas besoin de ce Cc, elles utilisent déjà l'e-mail du compte admin actif comme destinataire.
- **Boîte de réception admin** (`Admin\Messages`, `/admin/messages`) : `contact_messages.status`
  (`nouveau → lu → traite` / `spam`), ouverture = passe en `lu`, **réponse par e-mail depuis
  l'app** (`ContactReplyMail` → `replied_at` + `traite`), note interne, liens mailto/WhatsApp.
  Badge nav = messages `nouveau`. `Admin\Newsletter` (`/admin/infolettre`) : liste,
  (dés)inscription, ajout manuel, **export CSV** (`admin.newsletter.export`). Le ré-abonnement
  via le footer réactive un e-mail désinscrit.
- **Formulaires d'inscription (campagnes réseaux sociaux)** : `RegistrationForm` (une page
  publique par campagne, `/inscription/{slug}`). `Admin\RegistrationForms` (`/admin/inscriptions/
  formulaires`) n'est plus qu'une liste (statut, copier-le-lien, supprimer) ; la création/édition
  se fait sur une page dédiée plein écran **façon Google Forms** — `Admin\RegistrationFormBuilder`
  (`admin.registration-forms.create` / `.edit`, liée par `{form:slug}`), volontairement séparée de
  la liste pour avoir sa propre URL (retour navigateur, partage) plutôt qu'une modale. Barre d'outils
  collante (titre modifiable en ligne, slug généré puis figé dès qu'on le touche, bascule
  brouillon/publié, copier-le-lien, ouvrir en public, bascule aperçu). Les champs à points
  (objectifs, programme, tarif…) sont stockés en base comme du texte brut (`**gras**` /
  `## sous-titre`, consommé par `RegistrationForm::renderLines()`/`renderText()`), mais l'admin ne
  tape jamais cette syntaxe — le composant convertit ce texte en tableau `items` (label/texte/type
  éditables, boutons ajouter/monter/descendre/supprimer via `addItem`/`moveItem`/`removeItem`,
  resynchronisés par le hook `updated()`) et inversement au fil de l'édition
  (`parseItemsFromText()`/`serializeItems()`, partiel réutilisable
  `livewire/admin/partials/registration-form-items.blade.php`). Colonne d'aperçu en direct
  (`previewHtml()`, bascule mobile/web) qui réutilise le vrai template public (`preview: true`
  désarme le `<form>` et affiche un bandeau) dans une `<iframe srcdoc>`.
  `RegistrationLead` (soumissions, suivi manuel dans `Admin\RegistrationLeads` —
  `/admin/inscriptions/prospects`, statuts `nouveau → contacte → inscrit` / `abandonne`, note
  interne, liens mailto/WhatsApp). Champs du formulaire public fixes (identité, contact,
  niveau d'expérience, statut/fonction, tranche d'âge, motivations, moyen de paiement) ; seul
  le contenu (titre, programme, tarif, image, WhatsApp…) est éditable. L'e-mail est facultatif
  (le téléphone suffit à recontacter) ; `RegistrationLead::mailtoLink()` retourne `null` si
  absent. Le champ « Statut/fonction » est un choix fermé (`RegistrationFormController::
  STATUS_FUNCTIONS`) avec option « Autre » + saisie libre (`profession_other`, fusionné dans
  `profession` par le contrôleur, même mécanique que `motivation_other`). Aucun lien avec
  Enrollment/Payment — ce sont des prospects de
  campagnes externes, pas des inscriptions au catalogue interne. `RegistrationLeadMail` notifie
  l'admin par e-mail (`try/catch`, comme le formulaire de contact). Badge nav = prospects `nouveau`.
  - **Section « Votre investissement »** : offre « premiers inscrits » à échéance configurable
    (`registration_forms.early_bird_deadline`, `datetime`) affichant un compte à rebours JS
    (jours/heures/minutes, recalculé côté client depuis `data-deadline` en ISO 8601 — le serveur
    tourne en UTC et Abidjan est UTC+0, donc l'heure saisie dans l'admin (`datetime-local`,
    pas de fuseau) correspond directement à l'heure réelle) ; passé l'échéance, affiche
    automatiquement un message de fin d'offre au lieu d'un compteur négatif. Réservation de place à
    acompte réduit via `deposit_amount` (texte libre, ex. « 50 000 FCFA ») + `deposit_note`
    (conditions du solde/bonus), affichée à côté du paiement intégral (`price_amount`). Les deux
    champs sont facultatifs et par formulaire (aucune date ni aucun montant par défaut) ; tout est
    éditable dans `Admin\RegistrationFormBuilder`, section « Votre investissement ». N'affecte pas
    `RegistrationLead` : le pré-inscrit choisit seulement un `payment_method` dans le formulaire,
    l'arbitrage intégral/réservation se fait ensuite manuellement avec l'équipe (même logique que
    le reste du paiement manuel du site). `early_bird_deadline` est en `dateTime` (pas
    `timestamp`) — MySQL convertit les colonnes `timestamp` selon le fuseau *session* du serveur
    (`SYSTEM`, pas forcément UTC) à l'écriture et à la lecture, ce qui peut faire dériver
    silencieusement l'échéance affichée si ce fuseau serveur change un jour (bascule DST,
    changement d'hébergement) ; `dateTime` stocke la valeur telle quelle, cohérent avec le reste
    de l'app qui raisonne uniquement en UTC (`config('app.timezone')`).
- **Formations** : accès uniquement APRÈS confirmation du paiement (`FormationPolicy@follow`).
- **Annonces producteurs** (`MarketplaceListing`) : `ListingCheckout` → crée une `Order`
  polymorphe (orderable = listing), `payment_mode = direct`, `amount = 0` (« à convenir »).
  Le Roi du Manioc **ne touche pas l'argent** — il notifie le producteur (`ListingOrderMail`)
  + l'admin, historise, et garde un lien WhatsApp vers le vendeur. Suivi dans `Admin\Orders`
  (statuts *nouvelle → en cours → conclue*).
- **Produits (boutique)** : `ShopCheckout` → 2 modes : **`online`** (preuve + vérif admin → commande *à préparer*)
  ou **`on_delivery`** (paiement à la réception → commande directement *à préparer*). Adresse +
  téléphone toujours demandés. `Order` : `reference` (CMD-XXXX), `payment_mode`, `delivery_*`,
  `delivery_fee` (Paramètres), lifecycle `paiement → validee → expediee → livree` (+ `refuse`).
  Le stock `ShopProduct` est **réservé à la création** et **réintégré à l'annulation** (events
  `Order::booted()`). `Admin\Orders` : expédier / livrer / annuler-avec-motif + « Prévenir sur
  WhatsApp » (deep-link gratuit) + e-mails client (`OrderUpdateMail`).
  **Anti-abus livraison** : `users.delivery_strikes` — annulation « client absent » = +1 ;
  à 2 → `User::canPayOnDelivery()` false, checkout limité au paiement en ligne (admin remet à
  zéro dans Membres). Max 3 commandes `on_delivery` ouvertes par client.
- **`php artisan payments:expire-pending`** (cron quotidien) : annule les commandes `paiement`
  (>5 j) et inscriptions `paiement` (>7 j) **sans capture téléversée** → stock rendu, client
  prévenu. Les dossiers avec preuve restent à l'admin.
- **Paiement manuel (anti-fraude)** — voir [[paiement-securite]] :
  - `App\Actions\DeclarePayment` : point d'entrée unique (formation ou produit). Le montant
    ATTENDU est calculé serveur (jamais reçu du client) ; 1 seul paiement `a_verifier` par
    (client, objet) ; compte suspendu bloqué ; rate limit ; capture stockée sur le disque
    **privé** `local` + hash SHA-256.
  - `Payment::runAutoCheck()` : compare le montant déclaré, détecte n° de transaction /
    capture réutilisés et paiements multiples → `check_result['flags']` + `risk` (low/medium/high).
    **Ne débloque jamais rien** — aide au tri.
  - `Payment::confirm($admin)` / `reject($admin, $reason)` : idempotents (no-op si plus
    `a_verifier`), transaction DB, `LogsActivity`. `confirm()` valide l'`Enrollment` ou l'`Order`.
  - Écran admin `Admin\Payments` : verdict + signaux, capture via route gardée
    `payments.proof` (admin **ou** propriétaire), **case « j'ai vérifié la réception »
    obligatoire** avant de confirmer. 4 e-mails (`app/Mail/Payment*`).
- **Back-office officiel = Filament sur `/admin`** (voir « Back-office Filament » plus bas).
  Ce qui suit décrit l'**ancien back-office Livewire, en sursis sur `/admin-ancien`** jusqu'à
  validation du client : `app/Livewire/Admin/` (composants *classe*, pas SFC),
  layout `components.layouts.admin`, assets `resources/{css/admin.css,js/admin.js}`.
  Routes nommées `admin.*` sous middleware `['auth','admin']`. Feedback via
  `$this->dispatch('notify', message: …)` (toast JS). Modale réutilisable : `<x-adm.modal>`,
  pastilles : `<x-adm.pill :status="…">`.
- **Compteurs quasi-live (sans websocket)** : la nav latérale est le composant
  `App\Livewire\Admin\Nav` (`<livewire:admin.nav />` dans le layout) — `wire:poll.30s`
  rafraîchit les badges (paiements `a_verifier`, commandes `validee`, messages `nouveau`,
  annonces `en_attente`, posts `signale`). Le tableau de bord fait `wire:poll.60s`.
- **Pagination** : `Members` (25), `Messages` (15), `Newsletter` (30), `Payments` (15),
  `Orders` (20), `ActivityLog` (40) utilisent `WithPagination` + `->paginate()` + `{{ $x->links() }}`.
  Gabarit maison `resources/views/vendor/pagination/adm.blade.php` (défini par défaut dans
  `AppServiceProvider`, styles `.adm-pagination` dans `admin.css`). `updatingSearch` /
  `setFilter` → `resetPage()`. Formations / Boutique / Événements restent non paginés (catalogue borné).
- **Confirmations** : PAS de `wire:confirm` (dialogue navigateur moche). On met
  `data-confirm="Message ?"` (+ `data-confirm-label`, `data-confirm-danger`) sur le
  `<button wire:click>` ; `resources/js/admin.js` intercepte le clic en capture, affiche
  `<x-adm.confirm-dialog>` (dans les 2 layouts) et rejoue le clic à la validation. Même principe
  pour copier un lien dans le presse-papier : `data-copy="valeur"` sur un bouton, intercepté par
  `admin.js` (toast "Lien copié !").
- **CMS "Contenu du site"** : `ContentManager` + schéma `app/Livewire/Admin/content-sections.php`
  (décrit chaque section telle qu'elle est stockée dans `site_contents.data`, càd ce que
  `home.blade.php` consomme, et déclare le type de chaque champ : `text|textarea|html|list|image`).
  Témoignages et distinctions = modèles dédiés édités dans le même écran. `SiteContent::payload()`
  est mis en cache `rememberForever` (une clé par langue, `site_content.{fr,en}`) et invalidé via
  les events Eloquent `saved`/`deleted` (`booted()`) — donc toute écriture doit passer par une
  instance de modèle (`->update()`/`->save()`), **jamais** par `Model::where(...)->update()`
  (bypass les events → site public figé sur l'ancien contenu). Champs `image` : upload direct
  (`WithFileUploads`, disque `public`, dossier `site-content/`, ancien fichier supprimé au
  remplacement — même pattern que `RegistrationFormBuilder`/`cover_image_path`), propriété miroir
  `imageFiles` (mêmes chemins que `data`), traité par `storeUploadedImages()` avant la validation
  dans `save()`. Réseaux sociaux (section `pied`) : `facebook`/`instagram`/`tiktok`/`youtube`/
  `whatsapp`/`linkedin`, rendus dans `public-layout.blade.php` avec icônes aux couleurs de marque,
  masqués individuellement si vides (`whatsapp` accepte un numéro brut ou un lien complet, normalisé
  en `https://wa.me/...`).
  - **Contenu bilingue FR/EN** : chaque champ localisable (tous les types sauf `image`) est stocké
    en base comme `{"fr": "...", "en": "..."}` — y compris à l'intérieur d'un `repeater` (ex.
    `piliers.cards[].text`). `SiteContent::localizeSection()` résout cette forme brute vers la
    langue courante avec **repli automatique sur le français** si la traduction anglaise est vide
    (`filled($value[$locale])`), donc une section jamais traduite reste lisible en anglais. Écran
    admin : `cms-field.blade.php` affiche une paire de champs FR/EN côte à côte (`.bilingual-grid`)
    pour tout ce qui n'est pas une image ; les témoignages/distinctions ont leurs propres colonnes
    `quote_en`/`author_role_en` et `title_en`/`description_en` (accesseur `->localized('champ')`
    sur `Testimonial`/`Award`, même logique de repli). Langues disponibles centralisées dans
    `config/locales.php` (`supported`/`default`), lu par `SetLocale`, la route `locale.switch` et
    `SiteContent`. `SiteContent::wrapMonolingual($data, $key)` convertit une donnée "à plat" (une
    seule langue) vers la forme bilingue en s'appuyant sur `content-sections.php` — utilisé par
    `SiteContentSeeder` et par la migration ponctuelle `2026_09_13_000002_localize_site_content_data`
    qui a converti les données déjà en base. Ne pas revenir à un stockage "une seule langue" pour un
    champ CMS sans repasser par ces mêmes helpers, sous peine de corrompre la lecture bilingue.
- **Espace apprenant** : `app/Livewire/Learner/`, layout `components.layouts.learner`
  (même CSS/JS que l'admin). Formations gratuites → inscription immédiate (`Enrollment` validée) ;
  premium → `Checkout` crée `Enrollment` (statut `paiement`) + `Payment` (`a_verifier`) —
  la confirmation admin + l'upload de preuve arrivent en Phase 5. Progression =
  `LessonProgress` + `Formation::progressFor($user)`. `FormationPolicy` (`follow`/`enroll`)
  garde l'accès aux cours.
- **Espaces producteur / acheteur** : `producer_profiles` / `buyer_profiles`, superposés à un
  compte existant (FK `user_id` unique, `cascadeOnDelete`) — `users.role`/`status` ne changent
  pas, un même compte peut être apprenant + producteur + acheteur en même temps
  (`User::producerProfile()`/`buyerProfile()` (`hasOne`), `isProducer()`/`isBuyer()`).
  Onboarding + édition sur une seule page/composant par profil (`App\Livewire\Learner\
  ProducerProfile`/`BuyerProfile`, `/mon-espace/producteur`/`acheteur` — même route pour créer
  et modifier, le composant regarde si `producerProfile`/`buyerProfile` existe déjà). CTA
  d'activation sur `/mon-compte` (`Account\Settings`) ; dans la nav du layout learner, le groupe
  « Mon royaume » affiche « Profil producteur » (+ « Mes offres » une fois activé) / « Espace
  acheteur » si le profil existe, sinon « Devenir producteur/acheteur » (même route, badge
  `Activer`). `activity_type` (`App\Enums\ActivityType`) reprend à l'origine le vocabulaire de
  `MarketplaceListing.type` (Récolte/Bouture/Transformé/Intrant) mais stocké comme enum PHP à
  valeurs slug, pas les libellés bruts utilisés par `MarketplaceListing` — **+ `Elevage`
  ajouté sur demande explicite** : la plateforme n'a jamais été restreinte au manioc ni même
  aux cultures au niveau des données (`CropOffer.product_name`/`BuyerNeed.product_wanted`
  sont du texte libre sans liste de produits autorisés depuis le début), seule cette
  catégorisation de profil ne couvrait pas l'élevage. `buyer_type` :
  `App\Enums\BuyerType`. Logo producteur : même pattern d'upload que
  `ContentManager::storeUploadedImages()` (disque `public`, dossier `producer-profiles/`).
  `verified_at`/`verified_by` (`ProducerProfile`) volontairement absents du `$fillable` — jamais
  renseignables par l'utilisateur, réservés à un `forceFill` admin (vérification producteur,
  Phase 8, pas encore implémentée ; `ProducerProfile::isVerified()` existe déjà et servira au
  badge « Producteur vérifié ✅ » côté public en Phase 4). Middlewares persistants Livewire
  `producer`/`buyer` (`EnsureUserIsProducer`/`EnsureUserIsBuyer`, calqués sur
  `EnsureUserIsActive`) — ne gardent volontairement pas les routes d'onboarding elles-mêmes
  (sinon boucle de redirection), mais gardent `/mon-espace/producteur/offres*`,
  `/mon-espace/acheteur/besoins*` et les routes de mise en relation (`offres/{offer}/contacter`,
  `besoins/{need}/repondre`, `demandes`) — voir ci-dessous.
- **Offres producteur** (catalogue interne, alimente la recherche publique et la mise en
  relation ci-dessous) : `crop_offers` (FK `producer_profile_id`, `cascadeOnDelete`, `SoftDeletes`)
  + `crop_offer_photos` (table enfant plutôt qu'un JSON, max 5 photos imposé côté composant,
  pas en base). `unit` : `App\Enums\CropUnit` (kg/sac/tonne/unite) ; `status` :
  `App\Enums\CropOfferStatus` (brouillon/publiee/indisponible/archivee) — distinct du booléen
  `is_available`, basculé sans confirmation (`Producer\Offers::toggleAvailability`, action non
  destructive) pour signaler une rupture temporaire sans dépublier l'offre. `App\Livewire\
  Producer\Offers` (liste paginée, 9/page, `/mon-espace/producteur/offres`) + `Producer\
  OfferForm` (création/édition sur la même page, `/offres/creer` et `/offres/{offer}/modifier` —
  redirige vers `.edit` après création, comme `RegistrationFormBuilder`), upload multiple
  (`WithFileUploads` + `wire:model` sur un tableau, `newPhotos.*`) plafonné à 5 photos au total
  (existantes + nouvelles) par une règle de validation `Closure` sur `newPhotos`, une photo à la
  fois supprimable immédiatement (`removeExistingPhoto`, sans passer par `save()`). Les
  coordonnées du producteur ne figurent jamais sur une offre — seule `location` (zone) est
  stockée, jamais un contact direct (§8.2). `CropOfferPolicy` (`update`/`delete`, propriétaire ou
  admin). Rate limit création : `throttle:6,1` (même famille que `contact.send`) sur la route
  `/offres/creer`, ajouté à `Livewire::addPersistentMiddleware` via
  `Illuminate\Routing\Middleware\ThrottleRequests::class` pour rester actif sur les `wire:click`
  de la page (pas seulement le chargement initial) — même mécanique que `EnsureUserIsActive`.
- **Besoins acheteur** (symétrique des offres producteur ci-dessus, même catalogue interne /
  mise en relation) : `buyer_needs` (FK `buyer_profile_id`,
  `cascadeOnDelete`, `SoftDeletes`), pas de table de photos. `unit` réutilise `App\Enums\
  CropUnit` (même vocabulaire des deux côtés du marché). `frequency` est une simple colonne
  string (`ponctuel`/`recurrent`) — volontairement PAS un enum PHP dédié malgré la convention
  habituelle : deux valeurs, jamais réutilisées ailleurs, validées par `Rule::in()` dans
  `Buyer\NeedForm`. `status` : `App\Enums\BuyerNeedStatus` (ouvert/satisfait/expire/ferme).
  `App\Livewire\Buyer\Needs` (liste paginée, 9/page, `/mon-espace/acheteur/besoins`) +
  `Buyer\NeedForm` (création/édition, même schéma de routes/redirection que `Producer\
  OfferForm`), `BuyerNeedPolicy` (`update`/`delete`, propriétaire ou admin), même rate limit
  `throttle:6,1` sur `/besoins/creer`. `php artisan needs:expire-outdated` (cron quotidien,
  `routes/console.php`) : passe en `expire` les besoins `ouvert` dont `wanted_date` est
  dépassée — mise à jour en masse (`BuyerNeed::where(...)->update(...)`, pas d'e-mail ni de
  stock à réintégrer contrairement à `payments:expire-pending`, donc pas besoin du traitement
  instance par instance). Aucune coordonnée personnelle sur un besoin — pas de route publique
  de détail (le catalogue `/besoins` liste les besoins, la mise en relation se fait depuis là,
  voir ci-dessous).
- **Mise en relation** (§14 — « le cœur de la V1 ») : `connection_requests`, machine à états
  `App\Enums\ConnectionRequestStatus` (chemin nominal `en_attente → acceptee → negociation →
  proposition → collaboration_confirmee` ; `refusee`/`annulee` = issues négatives terminales).
  Exactement une de `crop_offer_id`/`buyer_need_id` (jamais les deux, jamais aucune) — vérifié
  dans `ConnectionRequest::booted()` (`creating`), pas par contrainte SQL. `producer_profile_id`/
  `buyer_profile_id` toujours résolus et stockés à la création (simplifie les boîtes de
  réception, pas besoin de traverser `crop_offer.producerProfile` à chaque requête).
  - **`refuse()` vs `cancel()`, deux intentions différentes** : `refuse()` = l'une des deux
    parties décline/met fin (possible depuis `en_attente` — mais seulement pour le
    *destinataire* — puis `acceptee`/`negociation`/`proposition`, n'importe quelle partie).
    `cancel()` = le *demandeur* retire sa propre demande avant toute réponse (possible
    uniquement depuis `en_attente`). Ce sont deux méthodes distinctes précisément pour garder
    cette nuance dans l'historique, plutôt qu'un `refuse()` unique avec une logique d'acteur
    conditionnelle à l'état — `cancel()` n'était pas dans la liste de méthodes du cahier des
    charges mais `annulee` y figurait sans point d'entrée : sans elle, ce statut n'était jamais
    atteignable.
  - **Gardes en double couche, jamais divergentes** : chaque transition a un prédicat
    `canXxxBy(User $actor): bool` sur le modèle (ex. `canBeAcceptedBy`), utilisé à la fois par
    `ConnectionRequestPolicy` (couche UI, `$this->authorize(...)` dans `Connect\Show`) et par la
    méthode de transition elle-même (`accept()`, etc.) — même esprit que
    `Payment::confirm()`/`reject()` : **idempotent**, renvoie `false` sans lever d'exception si
    l'état ou l'acteur ne correspond pas (jamais de `abort`/exception dans le modèle lui-même).
  - **Stepper vertical** (`App\Livewire\Connect\Show`, `/mon-espace/demandes/{connectionRequest}`,
    écran le plus soigné de la V1) : au plus une étape « active » à l'écran.
    `ConnectionRequest::furthestHappyPathIndex()` détermine jusqu'où colorer le stepper en
    « fait » — si le statut courant est dans le chemin nominal, c'est simplement sa position ;
    si `refusee`/`annulee`, déduit de la dernière entrée `LogsActivity`
    (`properties['old']['status']`, fiable ici car `refuse()`/`cancel()` sont les seuls points
    d'entrée qui posent ces statuts) plutôt que d'ajouter une colonne dédiée. Le même journal
    `LogsActivity` (`logOnly(['status'])`) sert aussi tel quel d'historique affiché sous le
    stepper — pas de table d'historique séparée.
  - **Amorce du parcours** : les catalogues publics Phase 4 restent le seul point d'entrée
    (`/producteurs` liste chaque offre d'un producteur avec un lien direct
    `learner.buyer.offers.contact` ; `/besoins` a un bouton `learner.producer.needs.respond` par
    carte) → `Connect\RequestOffer`/`RequestNeed` (message facultatif) → `App\Actions\
    CreateConnectionRequest` (point d'entrée unique, même esprit que `DeclarePayment` : compte
    suspendu bloqué, `RateLimiter` par utilisateur, **pas deux demandes OUVERTES** — statuts hors
    `refusee`/`annulee`/`collaboration_confirmee` — entre le même producteur et le même acheteur
    sur la même offre/le même besoin ; redevient possible après refus/annulation) → redirige vers
    `requests.show`. Auto-mise-en-relation bloquée (`abort_if` dans `mount()`) : un producteur ne
    peut pas contacter sa propre offre, un acheteur ne peut pas répondre à son propre besoin.
  - Boîtes de réception `App\Livewire\Producer\Requests` / `Buyer\Requests`
    (`/mon-espace/{producteur,acheteur}/demandes`, filtre par statut façon `Admin\Members`).
  - **Notifications branchées en Phase 9** : chaque transition dispatche un event dédié
    (`App\Events\ConnectionRequest{Created,Accepted,Refused,Cancelled,MovedToNegotiation,
    Proposed,Confirmed}`) ; seuls `Created`/`Accepted`/`Proposed`/`Confirmed` ont un
    listener (les 4 événements couverts par §24 côté mise en relation) — `Refused`/
    `Cancelled`/`MovedToNegotiation` restent de purs points d'extension sans consommateur,
    volontairement (le cahier des charges §24 énumère 8 événements précis, pas « toute
    transition » — cf. Notifications ci-dessous).
- **Messagerie interne** (§16, « fonctionnalité stratégique ») : `conversations` (1 par
  `connection_requests`, créée **à la volée au premier message** — pas à la création de la
  demande, pour éviter des lignes vides) + `conversation_messages` (`sender_id`, `body`,
  `contains_flagged_content`, `flagged_patterns` JSON). Bulles classiques sous le stepper de
  `Connect\Show` (`App\Livewire\Connect\Conversation`, intégré en composant enfant
  `<livewire:connect.conversation>`), actualisées par `wire:poll.5s` (pas de websocket, même
  principe que les badges admin quasi-live).
  - **`App\Support\ContactDetector`** (classe pure, testée isolément dans `tests/Unit/
    ContactDetectionTest.php`, sans dépendance Laravel) : détecte téléphone (par comptage de
    chiffres après nettoyage des séparateurs — 8 à 15 chiffres, couvre local/+225/00225 sans
    énumérer chaque format), e-mail, liens wa.me/whatsapp, liens facebook/instagram, et
    quelques tournures françaises (« appelez-moi », « mon whatsapp »…). **Aide au tri, jamais
    un blocage** (même philosophie que `Payment::runAutoCheck()`, cf. cahier des charges §16
    « Important » — aucune regex ne peut garantir une détection à 100 %) : le message est
    **toujours enregistré tel quel** dans `body` (traçabilité admin), seul l'AFFICHAGE aux
    deux parties est masqué — `ConversationMessage::displayBody($unmasked = false)` réapplique
    `ContactDetector::mask()` sur `body` à partir des `flagged_patterns` stockés (rien de
    masqué n'est jamais écrit en base). Les tournures détectées (`formule_contact`) ne sont
    volontairement PAS masquées à l'affichage (aucune coordonnée réelle à cacher dans « appelez-
    moi » lui-même) — seules les catégories qui contiennent une vraie donnée le sont.
  - `App\Actions\SendConversationMessage` (point d'entrée unique, même famille que
    `DeclarePayment`/`CreateConnectionRequest`) : compte suspendu bloqué, `RateLimiter` par
    utilisateur, taille max (`SendConversationMessage::MAX_LENGTH`, 2000), crée la conversation
    si besoin (`firstOrCreate`) puis fait trancher `ConversationPolicy::send()` via
    `Gate::forUser($sender)->authorize(...)`.
  - **Premier cas où le contournement admin (`Gate::before` dans `AppServiceProvider`) est
    volontairement exclu** : un administrateur a un accès lecture seule pour modérer (§16),
    jamais le droit d'écrire à la place d'une des deux parties. `Gate::before` refuse
    maintenant de court-circuiter spécifiquement l'ability `send` sur un `Conversation` (elle
    laisse alors `ConversationPolicy::send()` répondre normalement, qui exige
    `connectionRequest->isParty($user)` — vrai pour un admin uniquement s'il est *aussi*, par
    ailleurs, l'une des deux parties réelles). Si une future policy a besoin de la même
    exclusion, suivre ce même motif (`$ability === '...' && $arguments[0] instanceof ...`)
    plutôt que de complexifier `Gate::before` avec une liste d'exceptions génériques.
  - **Modération admin** : `App\Livewire\Admin\Conversations` (`/admin/conversations`, lecture
    seule, liste toute conversation ayant ≥ 1 message signalé) + badge quasi-live dans
    `Admin\Nav` (« Conversations signalées », `wire:poll.30s` existant) compté uniquement à
    partir de `Conversation::FLAG_THRESHOLD` (3) messages signalés sur la même conversation —
    volontairement un seuil différent de la liste (qui montre tout signal dès le premier, pour
    laisser l'admin consulter) afin que le badge reste un signal de bruit faible.
    `Conversation::flaggedMessagesCount()`/`needsModeration()` : calculés à la volée
    (`COUNT` sur `conversation_messages`), aucun compteur dénormalisé en base — évite un champ
    qui pourrait diverger du contenu réel.
  - Échappement HTML garanti par défaut (Blade `{{ }}`, jamais `{!! !!}` sur un message) —
    aucun traitement supplémentaire nécessaire, testé explicitement (`assertSee()` sur un
    message contenant `<script>`, qui n'est trouvé que sous sa forme échappée).
- **Collaboration** (§18/§19 — formalise l'accord une fois `collaboration_confirmee`) :
  `collaborations` (1 par `connection_requests`), `collaboration_payments`,
  `collaboration_deliveries`. **Décision d'architecture à respecter** : ne réutilise
  jamais `Order`/`Payment` — ces modèles encaissent pour la plateforme et seul l'admin y
  confirme ; ici c'est un flux **pair-à-pair** où l'acheteur déclare et le **producteur**
  confirme, Le Roi du Manioc ne touche pas l'argent (§18). `method` sur
  `collaboration_payments` est un texte libre (« Mobile Money », « espèces »…), pas
  `App\Enums\PaymentMethod` (canaux vers la plateforme — sémantique différente).
  - **Création automatique, pas manuelle** : `App\Livewire\Connect\Show::confirmCollaboration()`
    crée la `Collaboration` (+ sa `CollaborationDelivery`, `prevue`) dès que la transition
    réussit — `agreed_product`/`quantity`/`unit` repris de l'offre ou du besoin d'origine,
    `terms_note` du `message_initial` ; `firstOrCreate` (idempotent, jamais de doublon même
    en double-clic). Aucun de ces champs n'est modifiable ensuite dans cette V1 (pas
    demandé — la négociation reste dans la messagerie, Phase 6).
  - **`livraison_confirmee` n'est jamais une valeur persistée** : le dernier maillon de la
    livraison (`receptionnee`) fait directement passer `Collaboration.status` à `terminee`
    (rien ne distingue les deux dans cette V1). Le stepper (même algorithme `furthestIndex`/
    `currentIndex` que `Connect\Show`, Phase 5) affiche la dernière étape comme « acquise »
    (coche verte) dès que `terminee` est atteint — **correctif ⚠️ (bug signalé en usage
    réel)** : contrairement à ce qu'affirmait cette section avant l'audit, ce n'était PAS
    le cas — la formule `is-current`/`is-done` d'origine traitait la DERNIÈRE étape
    atteinte comme « en cours » même une fois le parcours terminé (aucune coche, cercle
    vide affiché indéfiniment). Corrigé dans `Connect\Show`/`Collaboration\Show`/
    `CropOrder\Show` (même défaut copié-collé dans les trois stepper) : une étape n'est
    `is-current` que si elle n'est PAS la dernière du parcours — la dernière étape,
    une fois atteinte, est toujours `is-done`, jamais `is-current`.
  - **`refuse`/`cancel` d'un paiement, deux issues différentes** : `contestPayment()` (producteur,
    « je n'ai rien reçu ») **ne bascule PAS en `litige`** — retour direct à `en_cours` pour que
    l'acheteur redéclare (`CollaborationPaymentStatus::Conteste` reste sur CE paiement précis,
    dans son propre historique). `litige` est réservé exclusivement à `markDisputed()`, un
    pouvoir **admin uniquement** (§ Sécurité : « jamais confirmer à la place d'une partie ») —
    motif journalisé via le helper `activity()` de spatie/activitylog directement (pas de
    colonne `dispute_reason` en base, volontairement absente du schéma demandé).
  - **Deuxième exclusion du contournement admin** (après `Conversation::send`, Phase 6) :
    `Gate::before` (`AppServiceProvider`) exclut maintenant aussi `declarePayment`,
    `confirmPayment`, `contestPayment`, `markDeliveryStep` et `cancel` quand le sujet est une
    `Collaboration` — l'admin garde un accès lecture seule (+ `markDisputed`, son seul pouvoir
    propre). Toute nouvelle ability du même genre (une partie agit, jamais l'admin à sa place)
    doit suivre exactement ce motif (`$ability === '...' && $subject instanceof ...`).
  - Écran « Ma collaboration » (`App\Livewire\Collaboration\Show`,
    `/mon-espace/collaborations/{collaboration}`, gardé par `CollaborationPolicy`, jamais par
    `producer`/`buyer` — un admin doit pouvoir l'ouvrir en lecture seule) : stepper global
    (même langage visuel que Phase 5) + 3 blocs Accord/Paiement/Livraison, chacun avec ses
    propres actions contextuelles. `Connect\Show` affiche un bandeau « Voir ma collaboration →
    » dès que `collaboration` existe. Formulaire de déclaration = montant, moyen (texte libre)
    et note facultative, **seulement** — jamais de champ ressemblant à un vrai formulaire de
    paiement (pas de « numéro de carte ») pour ne pas suggérer une sécurité bancaire qui
    n'existe pas ; l'avertissement légal du §19 est affiché à la fois à la déclaration et à la
    confirmation.
- **Évaluations & vérification producteur** (§21/§23) : `reviews` (unique
  `(collaboration_id, rater_id)` — une fois par partie et par collaboration), possible
  uniquement si `collaboration.status === terminee`. `direction`
  (`App\Enums\ReviewDirection`) a des critères différents selon qui note qui
  (`ReviewDirection::criteria()`) : acheteur→producteur = qualité/quantité/respect des
  engagements/ponctualité/communication (5) ; producteur→acheteur = respect des
  engagements/paiement/communication/ponctualité (4). `App\Actions\SubmitReview` ne garde
  que les clés de critère attendues pour la direction déduite (jamais reçues du client) et
  rejette si une clé manque — empêche l'injection d'une clé arbitraire dans le JSON.
  **Immuable** : aucune méthode d'édition/suppression nulle part dans l'app (§ Sécurité).
  - **Troisième exclusion du contournement admin** (après `Conversation::send` Phase 6 et
    les actions `Collaboration` Phase 7) : `Gate::before` exclut `Review::create` — un
    administrateur n'est jamais partie à une collaboration, il ne doit jamais pouvoir
    déposer un avis. Particularité : c'est la seule ability de la liste appelée avec
    `authorize('create', [Review::class, $collaboration])` (création sans instance),
    donc `$arguments[0]` reçu par `Gate::before` est le **nom de classe** (string), pas
    une instance — comparaison `$subject === Review::class`, pas `instanceof`
    (voir le commentaire dans `AppServiceProvider::boot()` qui explique pourquoi, via
    `Gate::raw()`/`callBeforeCallbacks()`).
  - `ProducerProfile::receivedReviews()` : `hasMany(Review::class, 'ratee_id', 'user_id')`
    — pas de FK directe (`reviews.ratee_id` référence `users.id`, pas
    `producer_profiles.id`), d'où ces clés personnalisées plutôt qu'une relation standard.
    `averageRating()`/`reviewsCount()` ne comptent que les avis **reçus en tant que
    producteur** (`direction = acheteur_vers_producteur`) — un avis qu'un producteur
    dépose sur un acheteur n'affecte jamais sa propre moyenne. Sur une liste (catalogue
    public), préférer `withAvg('receivedReviews as avg_rating', 'rating')` +
    `withCount(... as reviews_count)` à ces deux méthodes (qui interrogent la base à
    chaque appel) pour éviter le N+1.
  - **⚠️ Filtre « note » sur `/producteurs`** (`Public\Producers`, branché à cette phase) :
    n'utilise **jamais** `having()` sur l'alias `withAvg` — fonctionne en MySQL mais
    provoque `HAVING clause on a non-aggregate query` sous SQLite (moteur des tests).
    N'utilise pas non plus `whereRaw('... >= ?', [$floatValue])` seul : un float PHP lié
    tel quel échoue silencieusement la comparaison sous SQLite (la sous-requête ne
    remonte aucune ligne même quand la moyenne dépasse le seuil réellement). La forme qui
    marche identiquement sur les deux moteurs : sous-requête corrélée dans un `whereRaw`
    comparée à `CAST(? AS DECIMAL(4,2))` — **la précision `(4,2)` est obligatoire**,
    `CAST(? AS DECIMAL)` sans précision arrondit en MySQL (ex. 4.5 → 5), ce qui rendrait
    le seuil « 4,5★ et plus » plus strict que prévu. Revalider ce même piège si un futur
    filtre numérique similaire (ex. sur `/besoins`) doit comparer une moyenne calculée à
    un seuil.
  - **Vérification producteur** (§23) : `ProducerProfile::verify()`/`rejectVerification()`
    — idempotentes comme `Payment::confirm()`, pas de policy dédiée (protégées comme le
    reste du back-office par le middleware `admin`, même famille qu'`Admin\Members`).
    `rejectVerification()` **révoque** une vérification existante (`verified_at`/
    `verified_by` remis à `null`) plutôt que d'être un no-op définitif — donne un vrai
    second usage à la méthode (ex. producteur signalé après coup), pas juste l'inverse de
    `verify()`. `ProducerProfile` utilise maintenant `LogsActivity`
    (`logOnly(['verified_at', 'verified_by'])`, même pattern que `Payment`). Écran
    `Admin\ProducerVerification` (`/admin/producteurs`) : case « j'ai vérifié l'identité »
    obligatoire avant le bouton Vérifier (`x-data`/`x-model`/`x-bind:disabled` Alpine,
    **exactement** le motif de `Admin\Payments` — case côté client, jamais un champ
    Livewire). Badge quasi-live dans `Admin\Nav` (nombre de profils `verified_at` null,
    pas de policy ni de filtre d'activité supplémentaire — volontairement simple).
- **Notifications** (§24, Phase 9) : système natif `Illuminate\Notifications` — table
  standard `notifications` (`DatabaseNotification`), pas de table maison, `User` a
  `Notifiable` depuis le début du projet. 8 événements couverts, PAS « toute transition
  possible » (décision volontaire, cohérente avec « sans sur-notifier » du §24) :
  nouvelle demande (`ConnectionRequestCreated`), demande acceptée (`Accepted`),
  proposition reçue (`Proposed`), collaboration confirmée (`Confirmed`), paiement déclaré
  (`CollaborationPaymentDeclared`), étape de livraison franchie
  (`CollaborationDeliveryStepMarked`), nouvelle évaluation (`ReviewSubmitted`), nouveau
  message (`ConversationMessageSent`) — `Refused`/`Cancelled`/`MovedToNegotiation`
  (Phase 5) restent volontairement sans listener. `ConversationMessageSent`/
  `CollaborationPaymentDeclared`/`CollaborationDeliveryStepMarked`/`ReviewSubmitted`
  étaient des points d'extension laissés en Phases 6/7/8 (events déjà présents dans le
  modèle mais jamais dispatchés) — branchés ici sans toucher aux garde-fous existants.
  - **Un listener Laravel dédié par event** (`App\Listeners\Send*Notification[s]`),
    auto-découverts (pas d'`EventServiceProvider` dans ce projet — `handle()` typé
    suffit, vérifié via `php artisan event:list`). Chaque listener résout le
    **destinataire correct** (celui qui n'a pas agi, jamais l'auteur de l'action) via un
    helper `otherParty(User $actor): User` sur `ConnectionRequest` **et** sur
    `Collaboration` (deux implémentations séparées, chacune adaptée à sa propre notion de
    « parties » — `requester`/`receiverUser()` vs `producerProfile.user`/
    `buyerProfile.user`) ; `ConnectionRequestAccepted`/`CollaborationPaymentDeclared`
    n'ont pas besoin de cet arbitrage (acteur toujours déterminé par la garde de la
    transition — seul le destinataire peut accepter, seul l'acheteur peut déclarer).
  - **In-app systématique, e-mail seulement pour 3 événements à fort enjeu** (nouvelle
    demande, collaboration confirmée, paiement déclaré) — 3 classes `Mail` dédiées
    (`App\Mail\NewConnectionRequestMail`/`CollaborationConfirmedMail`/
    `CollaborationPaymentDeclaredMail`, même nommage que `Payment*Mail`), envoyées dans un
    `try/catch` avec `report($e)`, **exactement le motif de `DeclarePayment::notify()`** —
    ne bloque jamais la transition métier si le SMTP tombe (vérifié en test via
    `Mail::shouldReceive('to')->andThrow(...)`, et en smoke-test réel contre le SMTP de
    prod : `Mail::to()->send()` fonctionne bien de bout en bout). Rien n'est envoyé si le
    destinataire n'a pas d'e-mail (compte téléphone seul) — même garde que partout
    ailleurs (§ Comptes).
  - **Sécurité e-mail (cohérent avec la Phase 6)** : le corps d'un e-mail entre les deux
    parties ne contient **jamais** de coordonnée personnelle de l'autre partie (ni
    téléphone, ni e-mail) — seulement un nom et un renvoi (`<x-mail::button>`) vers la
    plateforme, testé explicitement (`assertStringNotContainsString` sur l'e-mail/le
    téléphone de l'autre partie, sur le HTML rendu de chaque Mailable).
  - **Cloche** (`App\Livewire\Learner\NotificationBell`, `<livewire:learner.notification-
    bell />` dans le topbar du layout learner) : même pattern de compteur quasi-live que
    `Admin\Nav` (`wire:poll.30s`, pas de websocket). `markAsRead($id)`/`markAllAsRead()`
    scoping toujours par `auth()->user()->notifications()` — un utilisateur ne peut
    jamais marquer comme lue la notification d'un autre (testé). Dropdown ouverte/fermée
    en Alpine côté client (`x-data`/`@click.outside`, Alpine embarqué par
    `@livewireScripts`, pas d'import séparé nécessaire) ; 10 notifications les plus
    récentes affichées, clic = `markAsRead` + navigation vers `data['url']`.
  - `App\Notifications\*` — chaque classe a `via() => ['database']` uniquement (le canal
    `mail` natif n'est PAS utilisé : les 3 e-mails à fort enjeu passent par des Mailables
    dédiées séparées, pas par `toMail()`, pour garder le contrôle fin du contenu et de la
    politique d'envoi). `toDatabase()` renvoie toujours la même forme
    `['type','title','message','url']`, consommée telle quelle par la cloche.
    `ConnectionRequest::productLabel()` (offre ou besoin) factorise le libellé affiché,
    réutilisé par plusieurs notifications/e-mails.
- **Supervision admin de la mise en relation** (§25/§37, Phase 10) : nouveau groupe de nav
  « Mise en relation » (`Admin\Nav`) — vue d'ensemble chiffrée + 6 écrans de supervision,
  tous protégés par le seul middleware `admin` (aucune policy dédiée, même raisonnement
  que `MarketplaceModeration`/l'ancien `ProducerVerification` : ces écrans sont purement
  administratifs, aucune des policies Connect n'expose d'ability `viewAny`).
  - **`Admin\Producers`** (`/admin/producteurs`) remplace et étend l'ancien
    `Admin\ProducerVerification` (Phase 8, supprimé) : même vérification/révocation
    (`ProducerProfile::verify()`/`rejectVerification()`), plus une recherche
    (business_name/zone) et un lien vers **`Admin\ProducerShow`** (`/admin/producteurs/
    {producerProfile}`, nouvelle fiche détail — profil, vérification, offres, demandes et
    collaborations récentes, chacune reliée aux écrans partagés `learner.requests.show`/
    `learner.collaborations.show` plutôt que dupliqués, cf. point suivant). Tests fusionnés
    dans `ConnectProducersTest.php` (l'ancien `ProducerVerificationTest.php` a été
    supprimé, pas doublé).
  - **Réutilisation délibérée des écrans partagés** : `Connect\Show`
    (`learner.requests.show`) et `Collaboration\Show` (`learner.collaborations.show`)
    autorisent déjà `view` via le contournement générique admin de `Gate::before`
    (seules les *transitions* de parties en sont exclues) — donc `Admin\ConnectionRequests`
    et les liens « Voir » d'`Admin\Collaborations`/`Admin\ProducerShow` pointent vers ces
    mêmes écrans plutôt que de reconstruire une fiche détail redondante. Signaler un litige
    a lui aussi déjà son propre flux sur `Collaboration\Show` (`isViewerAdmin` +
    `markDisputed()`, en place depuis la Phase 7) — non dupliqué ici.
  - **`Admin\ConnectionRequests`** (`/admin/demandes`) : supervision **passive** — aucune
    action de mutation, uniquement liste + filtre par statut (tous les cas de
    `ConnectionRequestStatus`, même gabarit d'onglets que `Producer\Requests`/
    `Buyer\Requests`) + lien vers le détail partagé.
  - **`Admin\Collaborations`** (`/admin/collaborations`, onglet par défaut `litige`) : vue
    d'ensemble + **résolution** des litiges — inédit avant cette phase.
    `Collaboration::resolveDispute(User $admin, string $resolution): bool` est le pendant
    symétrique de `markDisputed()` (même garde `canResolveDisputeBy`, même journalisation
    via `activity()` sans colonne dédiée) mais remet `en_cours`, **jamais** `terminee` —
    ce n'est pas à l'admin de décider que les parties se sont entendues, seulement de
    débloquer la machine à états pour qu'elles reprennent la main. `CollaborationPolicy::
    resolveDispute()` ajouté par cohérence (même si, comme `markDisputed`, aucun
    `authorize()` n'est appelé depuis le Livewire — la garde `canResolveDisputeBy` suffit,
    même choix que `ProducerVerification`).
  - **`Admin\CropOffers`/`Admin\BuyerNeeds`** (`/admin/offres`, `/admin/besoins`) :
    contrairement à `MarketplaceListing`, une offre/un besoin n'a pas de file d'attente à
    valider (publication directe par le producteur/l'acheteur) — le seul pouvoir admin est
    de retirer un contenu problématique (`archivee`/`ferme`) et de le restaurer. Mise à
    jour directe du statut (`->update()`), pas de méthode dédiée sur ces deux modèles :
    même choix que `MarketplaceModeration` (pas de state machine idempotente ici).
  - **`Admin\Buyers`** (`/admin/acheteurs`) : pas de vérification d'identité côté acheteur
    (aucun badge public équivalent) — la seule action propre est la suspension du compte,
    via exactement le même mécanisme que `Admin\Members::toggleSuspend()` (bascule
    `User.status`, mêmes garde-fous anti-verrouillage — auto-suspension et dernier admin
    actif — appliqués même si un acheteur n'est jamais admin en pratique, coût nul).
  - **`Admin\ConnectStats`** (`/admin/mise-en-relation`) : composant à part plutôt qu'une
    extension d'`Admin\Dashboard` (déjà chargé), même esprit « agrégats seuls, pas de
    filtres/pagination ». **`Collaboration::estimatedValue(): int`** — à l'origine (Phase 6-10)
    `agreed_price_total` n'était renseigné par aucun écran et valait donc toujours `null` en
    pratique, d'où le repli sur le prix/budget indicatif (`price_indicative`/
    `budget_indicative`) de l'offre ou du besoin d'origine. **Depuis la Phase 14** (carte de
    proposition structurée dans le chat, cf. plus bas), une proposition peut porter un prix
    et `ConnectionRequest::createCollaborationAgreement()` le reprend dans
    `agreed_price_total` — donc `estimatedValue()` peut désormais retourner le montant
    RÉELLEMENT négocié plutôt que l'estimé, tout en gardant son repli pour les
    collaborations sans proposition chiffrée. Le nom de la méthode reste « estimated » par
    cohérence historique même si la valeur n'est plus toujours un estimé. Hors périmètre
    (explicite, §37) : pas de tableau de bord BI avancé, seulement les compteurs demandés.
    (`Admin\ConnectStats` lui-même a été supprimé en Phase 16, fusionné dans
    `Admin\Dashboard` — voir plus bas.)
- **Indicateur communauté sur l'accueil** (§8.1, Phase 11) : `HomeController::index()`
  calcule `verifiedProducersCount`/`completedCollaborationsCount` depuis la base
  (`ProducerProfile::verified()->active()->count()` / `Collaboration::where('status',
  'terminee')->count()`) et les passe à `home.blade.php`. **Volontairement masqué tant
  que les deux compteurs sont à zéro** (`@if`) — un site tout juste lancé n'affiche
  jamais « 0 producteur vérifié », ce serait contre-productif. Distinct des « chiffres
  clés » (§ CMS `chiffres`, 4 valeurs texte libres tapées par l'admin) : celui-ci est le
  seul chiffre de la page réellement recalculé à chaque chargement, pas un texte édité à
  la main. Affiché dans la section « Producteurs & acheteurs » (`#producteurs`, pas
  `#communaute`) depuis l'audit design de la Phase 12 ci-dessous — sa vraie place
  thématique, et le seul endroit de l'accueil qui a désormais un vrai traitement « gros
  chiffre » pour ce genre de preuve sociale.
- **Mention légale à l'activation d'un espace producteur/acheteur** (§44, Phase 11) :
  `App\Livewire\Learner\ProducerProfile`/`BuyerProfile` exposent une case `acceptedTerms`,
  **obligatoire uniquement à la toute première activation** (`$wasNew = ! $profile->exists`
  avant validation — la règle `accepted` n'est ajoutée à la validation que dans ce cas,
  jamais redemandée sur une simple édition ensuite). À l'acceptation,
  `terms_accepted_at` (nouvelle colonne, `producer_profiles`/`buyer_profiles`,
  volontairement absente du `$fillable` comme `verified_at` — écrite uniquement via
  `forceFill()` dans le composant, jamais reçue telle quelle du client) est posée à
  `now()` : une case cochée sans trace horodatée ne vaudrait rien en cas de litige. Les
  deux cases pointent vers `route('legal.notice')`/`route('legal.privacy')`
  (`/mentions-legales`, `/politique-de-confidentialite`, `PageController::legalNotice()`/
  `privacyPolicy()`), dont le contenu est une **nouvelle section CMS `legal`**
  (`content-sections.php`, deux champs `html`) — **texte à coller tel quel par Le Roi du
  Manioc, jamais rédigé dans le code** (`SiteContentSeeder` la seed vide ; la page
  affiche un message d'attente tant qu'elle l'est). Les deux liens `#` du pied de page
  (`site.footer.legal_notice`/`privacy`) pointent maintenant vers ces routes réelles.
- **Binding de modèle dans une action Livewire** : le paramètre typé est résolu par
  `getRouteKeyName()`. `Formation` utilise `slug` → dans les *actions* passer `int $id`
  + `findOrFail` (le binding par route param dans `mount()` reste OK, l'URL porte le slug).
- Français partout dans l'UI et les libellés.

## Sécurité / perf / sauvegardes (Phase 7)

- `SecurityHeaders` (append au groupe `web`) : nosniff, `X-Frame-Options`, `Referrer-Policy`,
  `Permissions-Policy`, CSP modérée (`object-src 'none'`, `frame-ancestors 'self'`, `frame-src`
  limité à YouTube/Vimeo/Bunny ; pas de restriction `script-src` — Livewire/Alpine). HSTS si HTTPS.
  Les réponses `Content-Disposition` (preuves, pièces jointes, CSV) n'ont pas la CSP (elle
  casserait le lecteur PDF) mais gardent nosniff / `X-Frame-Options` (Phase « Sécurité »).
- `Password::defaults()` : 8+ caractères, lettres + chiffres ; `uncompromised()` en production.
- `/dashboard` = `DashboardController` invocable (plus de closure) → `route:cache` fonctionne.
- Journal d'audit : `Admin\ActivityLog` (`/admin/journal`), lit `spatie/activitylog`
  (Payment + User loggés).
- Sauvegardes : `php artisan backup:run` (mysqldump + zip de `storage/app/private`, garde 14) —
  planifié dans `routes/console.php` (`Schedule::`). `DB_DUMP_BINARY` si mysqldump hors PATH.
- **Média de leçon** (`config/media.php`) : la leçon a une `type` (video / document / quiz) et
  une source vidéo `video_provider` (`none` / `link` / `bunny` / `upload`).
  - `link` → YouTube/Vimeo auto-détecté ; `bunny` → embed signé/expirant si `services.bunny.token_key` ;
    `upload` → fichier sur le disque **privé** `local`, servi par `LessonMediaController@video`
    (route `lessons.video`, gardée par `FormationPolicy@follow`, `response()->file()` = Range/seek OK).
  - `LessonAttachment` : PDF/fiches jointes, disque privé, route `lessons.attachment`
    (`inline` pour les PDF). Une leçon `document` affiche son 1er PDF en `<iframe>`.
  - `Lesson::mediaKind()` = `embed | file | document | none` pilote l'affichage du lecteur.
  - Filigrane nom + téléphone masqué sur les vidéos `upload` des formations payantes.
  - ⚠️ Upload direct plafonné par `MEDIA_VIDEO_MAX_MB` + `upload_max_filesize` du serveur —
    pour de la vidéo à l'échelle : source `bunny` ou `MEDIA_VIDEO_DISK=s3`.
- **Langue de la vitrine (FR par défaut / EN au choix)** : bascule FR/EN — deux icônes drapeau
  (🇫🇷/🇬🇧, pas un simple toggle) dans l'en-tête + menu mobile de `public-layout.blade.php` et dans
  `layouts/guest.blade.php` (écrans de connexion/inscription) — `route('locale.switch', $locale)`,
  stockée dans un cookie `locale` (persistant, `Cookie::forever()`) appliqué par le middleware `App\Http\Middleware\SetLocale`
  (append sur le groupe `web`, cf. `bootstrap/app.php`). Seule l'**interface statique** est traduite :
  `lang/{fr,en}/site.php` (vitrine : menus, boutons, titres non éditoriaux, pied de page, page
  Contact) et `lang/{fr,en}/guest.php` (connexion/inscription/mot de passe oublié/vérification
  e-mail, monde CSS/JS `auth.{css,js}`) — le contenu tapé dans le CMS/les modèles (`SiteContent`,
  `Formation`, `MarketplaceListing`…) reste toujours en français, quel que soit le cookie. Pages
  encore 100 % françaises (non traduites) : back-office admin, espace apprenant, catalogue/
  boutique/marketplace publics dans `home.blade.php` (les cartes elles-mêmes viennent des modèles),
  formulaires d'inscription aux campagnes (`public/registration-form.blade.php`). Ne pas étendre
  cette traduction au contenu éditorial sans décision explicite (ça impliquerait de dupliquer les
  champs CMS FR/EN — chantier à part).

## Revue de clôture V1 — sécurité & QA (Phase 11)

Passe finale transverse sur les Phases 1-10 (§32 : couverture du périmètre V1 de bout en
bout ; §33 : vérifier qu'aucune fonctionnalité hors périmètre ne s'est glissée dans le
code). Rien de la liste du §33 (paiement en ligne réel, portefeuille électronique, escrow,
gestion de transporteurs, calcul d'itinéraire, application mobile native, commission
automatique, abonnement Premium, publicité automatisée) n'a été trouvé dans le code —
confirmé explicitement plutôt que supposé (audit par recherche exhaustive de mots-clés) :
les seuls faux positifs étaient `FormationAccess::Premium` (label « payant » vs
« gratuit » d'une formation, pas un abonnement récurrent à la plateforme) et le champ
`PaymentSetting::intl_link` (un simple lien externe optionnel vers un moyen de paiement
tiers configuré par l'admin, pas une intégration de gateway — cohérent avec « Le Roi du
Manioc ne touche pas l'argent »).

- **Audit des policies et du contournement admin** : chaque policy (`CropOfferPolicy`,
  `BuyerNeedPolicy`, `ProducerProfilePolicy`, `BuyerProfilePolicy`, `ConnectionRequestPolicy`,
  `CollaborationPolicy`, `ConversationPolicy`, `ReviewPolicy`, `FormationPolicy`) délègue
  bien à un prédicat du modèle (ownership ou `canXxxBy`) — aucune ne réimplémente sa propre
  logique. Aucune ne revérifie `isActive()` explicitement : c'est **volontairement**
  délégué au middleware `active` (routes + persistant Livewire), jamais dupliqué dans la
  couche policy — cohérence confirmée, pas un oubli.
  - **Asymétrie corrigée dans `Gate::before`** (`AppServiceProvider::boot()`) : l'exclusion
    du contournement admin sur les actions « une partie agit à la place d'une autre »
    couvrait déjà `Collaboration` (`declarePayment`/`confirmPayment`/`contestPayment`/
    `markDeliveryStep`/`cancel`) mais pas `ConnectionRequest` (`accept`/`cancel`/`refuse`/
    `moveToNegotiation`/`propose`/`confirmCollaboration`) — un admin passait donc la
    policy générique sur ces dernières (sans jamais pouvoir réellement muter l'état, le
    garde-fou du modèle `canXxxBy()` le bloquant quand même : aucune faille exploitable,
    mais la policy elle-même répondait faux). Ajout d'une deuxième liste
    `$connectionRequestPartyOnly` symétrique à `$collaborationPartyOnly` — les deux
    listes existent pour que la couche **policy seule** (`Gate::allows()` isolé, sans
    appeler la transition) réponde toujours correctement, pas seulement le modèle.
  - **`Admin\Collaborations::resolveDispute()`** appelait le modèle directement sans
    `$this->authorize('resolveDispute', ...)`, contrairement à toutes les autres actions
    de transition sur `Collaboration`/`ConnectionRequest` (qui passent systématiquement
    par `authorize()` avant d'appeler le modèle, même quand la garde du modèle suffirait
    seule) — corrigé pour rester cohérent avec cette convention établie.
  - **`Connect\Conversation`** (composant enfant, jamais routé directement aujourd'hui —
    imbriqué sous `Connect\Show`, déjà autorisé) n'avait aucune vérification propre :
    un tiers qui l'atteindrait quand même (si un jour exposé autrement) verrait le
    contenu des messages. Plutôt que bloquer `mount()` (ce qui aurait cassé le
    comportement volontaire déjà testé « un tiers peut ouvrir le composant, voir qu'il ne
    peut pas écrire, mais jamais envoyer » — cf. `MessagingTest`), le garde-fou est posé
    dans `render()` : `$messages` reste une collection vide pour quiconque n'est ni partie
    ni admin, alors que `canSend`/le formulaire restent gérés comme avant.
- **Audit du rate limiting** : les actions déjà couvertes (`CreateConnectionRequest`,
  `SendConversationMessage`, `DeclarePayment`, formulaires publics `contact.send`/
  `newsletter.store`/`inscription.store`) l'étaient déjà correctement. Gaps comblés,
  tous suivant le même idiome `RateLimiter::tooManyAttempts()`/`hit()` avec une clé
  `'action:'.$user->id` (même famille que l'existant) :
  - `Learner\ProducerProfile`/`BuyerProfile::save()` — aucune limite auparavant (ni
    `RateLimiter`, ni `throttle:` sur la route `/producteur`/`/acheteur`) ; 10 tentatives/h,
    couvre create ET édition puisque les deux passent par la même méthode.
  - `Producer\OfferForm`/`Buyer\NeedForm::save()` — la route `.create` avait déjà
    `throttle:6,1` (re-appliqué à chaque `wire:click` via
    `Livewire::addPersistentMiddleware`), mais **`.edit` n'avait rien** : ajout d'un
    `RateLimiter` directement dans `save()` (6/60s), qui couvre les deux routes
    uniformément plutôt que de dupliquer un `throttle:` sur `.edit`.
  - `Actions\SubmitReview` — aucune limite (la contrainte unique `(collaboration_id,
    rater_id)` limite déjà l'abus réel, mais rien n'empêchait un martèlement de
    soumissions invalides) ; 10 tentatives/h.
- **Audit de la CSP** (`SecurityHeaders`) : recherche exhaustive de toute ressource externe
  référencée dans `resources/` (polices, scripts, iframes) confrontée aux directives
  actuelles — **aucun écart trouvé**, tout hôte externe réellement utilisé
  (`fonts.googleapis.com`/`fonts.gstatic.com`, `youtube-nocookie.com`, `player.vimeo.com`,
  `iframe.mediadelivery.net`) est déjà couvert par la bonne directive. Rien à changer ; la
  CSP n'a donc pas été modifiée dans cette phase — confirmé par audit, pas supposé.
- **Densité de couverture des tests** : chaque transition d'état (`ConnectionRequest`,
  `Collaboration`, `Payment`, `Order`, `ProducerProfile::rejectVerification()`,
  `ContactMessage::markRead()`) a maintenant un test pour CHAQUE branche de refus
  identifiée (mauvais acteur, mauvais statut source, no-op sur un état déjà atteint,
  transition depuis un état terminal) — pas seulement le chemin heureux. Exemples ajoutés
  cette phase : `refuse()` testé depuis chacun des 3 statuts non-terminaux où il est
  autorisé (`acceptee`/`negociation` des deux côtés/`proposition`) ET depuis les 2 états
  terminaux où il ne l'est plus (`refusee`/`annulee`, en plus de `collaboration_confirmee`
  déjà couvert) ; `propose()`/`confirmCollaboration()` testés contre un tiers, pas
  seulement un mauvais statut ; `Collaboration::cancel()` testé contre un tiers ;
  `markDisputed()`/`Payment::reject()` testés pour leur propre idempotence (pas seulement
  celle de leur pendant `confirm()`/`resolveDispute()`) ; `Order::cancel()`/
  `markValidated()` testés sur leurs branches de garde (statut déjà terminal, mauvais
  statut source).

## Audit design — visibilité de la mise en relation (Phase 12)

Constat (audit communication/design) : la mise en relation producteurs↔acheteurs (§14,
« le cœur de la V1 ») n'avait **aucune** entrée dans la navigation principale (seulement
un lien noyé au pied de page parmi 8 autres), était traitée sur l'accueil comme un bloc
de texte générique sans photo, et les pages `/producteurs`/`/besoins` n'avaient aucun
hero (contrairement à Formations/Marketplace qui en ont un depuis la mise à niveau
design). Corrections, sans toucher à la palette/aux polices existantes :

- **Nav** : nouveau lien structurel « Producteurs & Acheteurs » (`lang/site.php` →
  `site.nav.connect`, pas le tableau positionnel `entete.menu` — même statut
  qu'Accueil/Contact) injecté entre Marketplace et Communauté dans
  `public-layout.blade.php`, avec un traitement visuel distinct (`.nav-highlight`,
  pastille dorée + icône) plutôt qu'un simple lien texte de plus, pour qu'il ne soit
  plus invisible. Pointe vers `producers.index` ; `aria-current` réagit aussi aux routes
  `needs.*`.
- **Accueil** : la section `#producteurs` (désormais classe `.connect`, pas
  `.section` générique) passe en fond sombre `--soil` + accent doré radial (même
  esprit que `.stats`), avec une vraie photo (nouveau champ CMS `image` sur
  `producteurs_section`, même mécanique que `formations_section`/`marketplace_section`)
  et un badge « Producteur vérifié » flottant sur la photo. L'indicateur communauté
  (§8.1) y a été déplacé (pas dupliqué) depuis `#communaute`.
- **Pages `/producteurs` et `/besoins`** : nouveau `.page-hero` (même gabarit que
  Formations/Marketplace), alimenté par la même section CMS `producteurs_section` et
  des chiffres calculés à la volée dans `Public\Producers`/`Public\Needs` (producteurs
  vérifiés, zones couvertes, offres/besoins actifs — jamais inventés). Les anciens
  `section-head` codés en dur (« Annuaire », etc.) ont été retirés au profit du hero.
  `.page-hero-badge` (nouveau, pastille verte flottante sur la photo) signale la
  confiance dès l'arrivée sur `/producteurs`, avant même la grille de cartes.

## Audit de conformité V1 — écarts comblés (Phase 13)

Audit croisé entre `Cahier_des_charges_Roi_de_Manioc_1.docx` (V1) et le code réel : le
périmètre §32 était déjà respecté presque intégralement (confirmé par recherche directe
dans le code, pas seulement par CLAUDE.md), à l'exception de 4 écrans/documents demandés
explicitement par le cahier mais jamais construits. Comblés ici :

- **Tableaux de bord producteur/acheteur** (§9/§11) : `App\Livewire\Producer\Dashboard`
  (`/mon-espace/producteur/tableau-de-bord`) et `App\Livewire\Buyer\Dashboard`
  (`/mon-espace/acheteur/tableau-de-bord`) — jusqu'ici, ces métriques existaient déjà en
  base mais éparpillées entre `Offers`/`Needs`/`Requests` sans écran de synthèse. Chacun
  agrège en tuiles `<x-adm.stat>` (réutilisé tel quel, même monde CSS `admin.css` que le
  layout learner) exactement les champs demandés par le cahier : produits publiés/
  demandes reçues/collaborations en cours et terminées/note moyenne/notifications côté
  producteur ; besoins publiés/demandes reçues/collaborations/favoris/notifications côté
  acheteur — plus un tableau des 5 dernières demandes (historique). Devient le premier
  lien de « Mon royaume » une fois le profil activé (`components/layouts/learner.blade.php`).
- **Favoris** (§11) : table pivot `favorites` (`user_id`, `producer_profile_id`, unique) —
  pas de modèle Eloquent dédié, consommée via `User::favoriteProducers()`
  (`belongsToMany` + `toggle()`/`detach()` natifs, aucune logique à réinventer). Ouvert à
  **tout utilisateur connecté** (pas seulement un `buyer_profiles` déjà créé) — favoriter
  en parcourant `/producteurs` peut précéder l'activation de l'espace acheteur.
  `FavoriteController` (invocable, `POST /producteurs/{producerProfile}/favori`,
  middleware `auth`) plutôt qu'une action Livewire : un visiteur non connecté qui clique
  le cœur profite gratuitement du guest→connexion→retour standard de Laravel sur une
  vraie navigation — un formulaire (pas un lien) pour rester en POST, jamais de mutation
  sur une requête GET. Bouton cœur flottant sur chaque carte de `/producteurs`
  (`.fav-btn`, `resources/css/vitrine.css`), état reflété via `favoriteIds` (une seule
  requête pour toute la page). Liste dédiée `App\Livewire\Buyer\Favorites`
  (`/mon-espace/acheteur/favoris`, non paginée — même logique que Formations/Boutique/
  Événements, un utilisateur en a toujours un nombre borné).
- **Modération des avis côté admin** (§25 — « Marketplace : évaluations », jusque-là
  seulement un compteur en lecture seule sur `Admin\ProducerShow`) : `App\Livewire\
  Admin\Reviews` (`/admin/avis`). Ne permet **jamais** d'éditer/supprimer le contenu d'un
  avis (`Review` reste immuable après soumission, cf. Phase 8/Sécurité) — seulement de le
  **masquer** de l'affichage public en cas d'abus (`Review::hide()`/`unhide()`, colonnes
  `hidden_at`/`hidden_by`/`hidden_reason`, jamais dans `$fillable`, `forceFill` uniquement
  — même patron que `ProducerProfile::verify()`/`rejectVerification()`, idempotent,
  motif obligatoire et journalisé via `LogsActivity`). Pas de policy dédiée : protégé
  comme le reste par le seul middleware `admin`, même choix que `ProducerVerification`.
  `ProducerProfile::receivedReviews()` exclut désormais `whereNull('hidden_at')` — un
  seul endroit filtré, dont bénéficient automatiquement `averageRating()`/
  `reviewsCount()` ET les `withAvg`/`withCount` publics de `Public\Producers`, sans
  toucher à ces appelants.
- **Documents juridiques** (§44 — le cahier en demande 6 : CGU, confidentialité, règles
  de publication, règles de comportement, gestion des litiges, politique de paiement ;
  seuls 2 existaient). Choix éditorial délibéré : regroupés en **un seul** nouveau
  document plutôt que 4 pages distinctes — ces 4 sujets se lisent naturellement comme les
  chapitres d'une même charte, et 6 liens de pied de page auraient nui à la lisibilité du
  footer pour un gain nul. Nouveau champ CMS `legal.charte_utilisation` (même mécanique
  HTML libre que les 2 champs existants), route `/charte-d-utilisation`
  (`legal.charter`), `PageController::usageCharter()` — réutilise le même gabarit
  générique `pages/legal.blade.php` (message d'attente tant que le champ est vide). Lien
  ajouté au pied de page public à la suite des deux liens légaux existants.

Tests : `tests/Feature/Producer/DashboardTest.php`, `tests/Feature/Buyer/DashboardTest.php`,
`tests/Feature/Buyer/FavoritesTest.php` (bascule, garde-fous, reflet sur le catalogue
public, propriété — un utilisateur ne voit que ses propres favoris),
`tests/Feature/Admin/ReviewsTest.php` (accès réservé à l'admin, masquage/démasquage,
motif obligatoire, idempotence, contenu jamais altéré, exclusion de la moyenne/du
catalogue public une fois masqué), `tests/Feature/PublicPagesTest.php` (étendu pour la
charte d'utilisation — mêmes 3 tests que les 2 pages légales existantes).

- **Correctif UX — un admin en supervision ne doit jamais ressembler à un client** :
  `Connect\Show`/`Collaboration\Show` (`/mon-espace/demandes/{id}`,
  `/mon-espace/collaborations/{id}`) sont des écrans **partagés**, ouvrables par un admin
  en lecture seule (Phase 10, §37) — mais ils tournent sous `components.layouts.learner`,
  dont le menu était calculé uniquement à partir de `isProducer()`/`isBuyer()` de
  l'utilisateur courant. Un admin (qui n'a ni l'un ni l'autre) voyait donc le label
  « Apprenant », les accroches « Devenir producteur »/« Devenir acheteur » et aucun moyen
  de revenir à l'administration — exactement comme n'importe quel client, signalé en
  usage réel. Corrigé sans toucher au menu réel des vrais apprenants :
  - `components/layouts/learner.blade.php` : `$isAdmin` masque les accroches
    « Devenir... » (un groupe « Mon royaume » qui deviendrait vide est retiré du menu,
    `array_filter`), le label devient « Administrateur » / le tag de marque « Vue
    administrateur », et un lien « ← Retour à l'administration » (`admin.dashboard`)
    s'ajoute au pied de la barre latérale.
  - `Connect\Show`/`Collaboration\Show::render()` exposent chacun `isViewerAdmin`
    (`$user->isAdmin() && ! $model->isParty($user)`, même calcul que celui déjà utilisé
    par `Collaboration\Show` pour le bouton « Signaler un litige ») — les deux vues
    affichent désormais un bandeau dédié (« Vue administrateur — lecture seule ») avec un
    lien de retour vers l'écran de supervision correspondant (`admin.connection-requests`/
    `admin.collaborations`), plutôt que de laisser l'admin deviner qu'il est en train de
    consulter un écran client. Testé dans `ConnectConnectionRequestsTest`/
    `ConnectCollaborationsTest` (`test_the_admin_sees_a_read_only_banner_and_no_customer_upsell`).

## Négociation façon messagerie instantanée (Phase 14)

Deux évolutions demandées ensemble : l'acheteur doit voir des offres producteur dès sa
connexion (§11), et la messagerie d'une demande doit se sentir comme une vraie discussion
(façon WhatsApp) avec de vraies propositions dedans, pas un simple bouton générique
« Faire une proposition » déconnecté du fil.

- **Offres sur le tableau de bord acheteur** : `Buyer\Dashboard` ajoute `recentOffers`
  (6 dernières `CropOffer::published()`, avec le producteur), affichées en cartes avec un
  bouton « Contacter » direct — un raccourci vers `/producteurs` reste disponible pour
  filtrer plus finement. Pas de logique nouvelle, juste la même requête que le catalogue
  public, réutilisée à l'endroit où l'acheteur atterrit déjà.
- **Messagerie en plein cadre** : `Connect\Show`/`connect/show.blade.php` sont restructurés
  en deux zones (`.connect-shell` > `.connect-layout`) — le chat (`.chat-panel`, flex:1)
  prend toute la hauteur disponible (`calc(100vh - 210px)`, defilement interne, zone de
  saisie fixée en bas) et un panneau latéral (`.connect-side`, largeur fixe, scroll
  indépendant) regroupe Progression/Détails/Historique. Empilé verticalement sous 900px
  (`.chat-panel{height:560px}` fixe sur mobile, pas de hauteur pilotée par le viewport qui
  n'aurait pas de sens en dessous du clavier virtuel).
- **Propositions structurées dans le chat, pas un bouton à part** : le bouton générique
  « Faire une proposition » du panneau Progression a été retiré (c'était le seul appelant
  de `Connect\Show::propose()`, supprimé) — remplacé par un composeur dans
  `Connect\Conversation` (`startProposal`/`sendProposal`/`cancelProposal`, formulaire
  quantité/unité/prix/note) qui envoie une **carte de proposition** dédiée dans le fil
  (`ConversationMessage.type = 'proposition'`, `proposal_terms` JSON — `type` reste une
  colonne string simple plutôt qu'un enum PHP dédié, même raisonnement que
  `BuyerNeed.frequency`). La transition de statut sous-jacente (`negociation` →
  `proposition`) est **exactement** celle qui existait déjà (`ConnectionRequest::propose()`,
  ability `propose` de `ConnectionRequestPolicy`) — `App\Actions\SendConnectionProposal`
  (nouvelle action, même famille que `SendConversationMessage`/`CreateConnectionRequest`)
  ne fait qu'y accoler le message enrichi, sans dupliquer la garde. La note facultative qui
  accompagne une proposition reste soumise à `ContactDetector` comme n'importe quel message
  (§16) — seuls les champs structurés (quantité/unité/prix) échappent au scan, puisque ce
  sont des nombres/énumérations, jamais du texte libre.
  - **Accepter/Refuser directement sur la carte** : tant que le statut reste `proposition`,
    la DERNIÈRE carte de proposition du fil affiche des boutons Accepter/Refuser — mêmes
    abilities que le panneau latéral (`confirmCollaboration`/`refuse`), donc aucune règle
    d'autorisation dupliquée. Comme la machine à états ne permet pas de reproposer depuis
    `proposition` (seuls confirm/refuse en sortent, cf. `ConnectionRequestStatus`), il ne
    peut jamais exister plus d'une carte « active » à la fois — pas besoin d'un statut
    propre sur le message, la dernière carte de type `proposition` EST la carte en cours
    tant que `connectionRequest.status === proposition`.
  - **Composant enfant → parent, sans dupliquer la logique métier** : `Connect\Conversation`
    (enfant) appelle directement les mêmes transitions de modèle que `Connect\Show`
    (parent) pour Accepter/Refuser — les deux ne sont que de fins appels
    `authorize() + transition()`, aucune règle propre à l'un ou l'autre. Après une action
    dans le chat, l'enfant dispatch un événement `connection-request-updated` que le parent
    écoute (`#[On(...)]`) pour rafraîchir SA PROPRE instance du modèle (stepper, pastille de
    statut) — sans ça, le panneau latéral resterait figé sur l'ancien statut après une
    action faite depuis le chat.
  - **Refactor associé — avec un changement de comportement réel, corrigeant un bug** : la
    création de la `Collaboration` (+ sa `CollaborationDelivery`) à la confirmation vivait
    auparavant dans une méthode privée de `Connect\Show` (`createCollaboration()`) —
    déplacée dans `ConnectionRequest::confirmCollaboration()`/`createCollaborationAgreement()`
    lui-même (toujours idempotent via `firstOrCreate`, toujours dans une transaction) pour
    que N'IMPORTE QUEL appelant (l'écran principal, la carte de proposition dans le chat, un
    futur point d'entrée) obtienne le même comportement automatique sans dupliquer cette
    création. **Correction ⚠️ (audit Phase 20)** : contrairement à ce qu'affirmait cette
    section avant l'audit, ce n'est PAS un changement neutre — le docblock de
    `createCollaborationAgreement()` explique lui-même que `agreed_quantity`/`unit`/
    `agreed_price_total` sont désormais repris de la DERNIÈRE proposition structurée quand
    il y en a une, plutôt que systématiquement de l'offre/besoin d'origine comme avant («
    constat en usage réel : `agreed_price_total` restait toujours `null` et la quantité
    n'était jamais celle négociée »). Les tests existants restaient verts simplement parce
    qu'aucun ne couvrait un scénario avec proposition chiffrée avant confirmation — pas
    parce que la sortie était réellement identique. Voir aussi la note mise à jour sur
    `Collaboration::estimatedValue()` plus haut.

Tests : `tests/Feature/Connect/ProposalTest.php` (carte créée + statut avancé, garde de
statut/acteur via l'ability `propose` existante, note toujours scannée/masquée §16,
acceptation depuis le chat crée bien la collaboration, refus depuis le chat clôt la
demande, le panneau parent se resynchronise après une action de l'enfant, l'ancien bouton
générique a disparu, rendu de la page complète en HTTP réel avec la nouvelle mise en
page, erreur de validation du prix affichée sous le bon champ — bug de correspondance de
noms détecté à l'écriture des tests, corrigé avant livraison). `tests/Feature/Buyer/
DashboardTest.php` étendu (offres publiées visibles, brouillons exclus, lien de contact
correct).

- **Bug UX signalé en usage réel — « on dirait qu'il y a deux tableaux de bord »** : un
  compte cumulant les deux espaces (producteur ET acheteur — cumul explicitement supporté,
  cf. § Espaces producteur/acheteur) voyait dans « Mon royaume » deux liens de menu
  strictement identiques (« Tableau de bord », sans plus de précision). Un premier
  correctif avait juste renommé les deux libellés (« Tableau de bord producteur »/
  « ... acheteur ») — mais l'utilisateur a demandé mieux : un tableau de bord **unique**
  plutôt que deux pages distinctes juste mieux nommées. Voir Phase 15 ci-dessous pour la
  vraie fusion qui a suivi (les deux `Livewire\Producer\Dashboard`/`Buyer\Dashboard`
  créés en Phase 13 ont été supprimés au profit d'un seul écran).

## Commandes structurées producteur↔acheteur — CropOrder (§1/§2/§7)

Un parcours de commande structuré façon « bouton Commander », **délibérément séparé** du
système de mise en relation par chat (`ConnectionRequest`/`Conversation`/`Collaboration`) —
pas de discussion libre ici, un objet métier à statuts explicites
(`App\Enums\CropOrderStatus`).

**Simplifié à l'extrême (audit produit ultérieur, cf. section suivante)** : la version
initiale (13 statuts, validation admin des conditions de livraison, négociation des frais
ligne par ligne, « Aide livraison » suivie par l'admin, mode auto-organisé distinct) a été
entièrement retirée au profit du flux ci-dessous — **cette section ne décrit QUE l'état
actuel**, voir la section suivante pour l'historique du changement et pourquoi.

- **Flux (8 statuts)** : l'acheteur passe commande sur une offre
  (`App\Livewire\Buyer\CropOrderForm`, action `App\Actions\CreateCropOrder`) → le
  producteur accepte/refuse → (si accepté) le producteur soumet un prix total + des frais
  de livraison (`CropOrder::submitPriceProposal()`), **visibles IMMÉDIATEMENT de
  l'acheteur** (aucune étape admin entre les deux) → l'acheteur accepte
  (`acceptPriceProposal()` → commande `confirmee`, `total_amount` figé pour de bon) ou
  refuse (`refusePriceProposal()` → retour à `acceptee`, le producteur peut simplement
  resoumettre un nouveau prix — pas de contre-propositions tracées, un aller-retour
  simple) → une fois confirmée, **producteur et acheteur organisent la livraison
  directement entre eux** (aucun suivi applicatif, juste un lien de contact WhatsApp,
  `CropOrder::whatsappLinkFor()`, même mécanique que `Order::whatsappLink()`) → l'acheteur
  marque la commande reçue (`markDelivered()`, seul geste de livraison qui subsiste) →
  `livree`.
- **Paiement, inchangé** : toujours un side channel pair-à-pair
  (`declarePayment()`/`confirmPayment()`/`contestPayment()`, table `crop_order_payments`,
  Phase 22 ci-dessous) — ne bloque jamais la livraison, Le Roi du Manioc ne touche pas
  l'argent (§8).
- **Litige, inchangé dans son principe mais SEUL pouvoir normal de l'admin restant** :
  `markDisputed()`/`resolveDispute()`, pouvoir admin exclusif, gèle/restaure le statut
  (`disputed_from_status`). En dehors d'un litige, **l'admin n'intervient jamais** dans le
  déroulement d'une commande (§7 : « fonctionnement normal = admin aucune intervention »).
- **Même doctrine de garde-fous que Collaboration/ConnectionRequest** : chaque transition a
  son `canXxxBy()`, `CropOrderPolicy` délègue 1:1, et `AppServiceProvider::boot()` exclut
  les actions « une partie agit » (`$cropOrderPartyOnly`) du contournement admin générique
  — seuls `markDisputed`/`resolveDispute` restent des pouvoirs admin propres.
- **Supervision admin** : `Admin\CropOrders` (`/admin/commandes-produits`) — lecture seule +
  résolution des litiges, SEULE action de mutation possible depuis cet écran. Plus d'écran
  `Admin\DeliveryAssists` (supprimé). Nav sous le groupe « Mise en relation ».

Tests : `tests/Feature/CropOrder/{CreateCropOrderTest,CropOrderFormAndListsTest,
CropOrderNotificationsTest,CropOrderShowTest,CropOrderTransitionsTest,
CropOrderDisputeTest,CropOrderPaymentTest,CropOrderReviewTest}.php`,
`tests/Feature/Admin/AdminCropOrdersTest.php`.

### Simplification radicale du parcours (audit produit)

Demande directe, formulée après usage réel du parcours initial (13 statuts) : « Le Roi du
Manioc est uniquement une marketplace qui met en relation producteur et acheteur —
producteur et acheteur s'accordent directement sur le produit, le prix, la livraison et le
paiement [...] L'admin ne doit donc plus intervenir dans le déroulement normal d'une
commande ». Diagnostic : le parcours initial avait fini par ressembler à un gestionnaire
logistique (validation admin obligatoire du prix, négociation de frais tracée ligne par
ligne, checklist de livraison suivie par l'admin, 3 sous-modes de livraison) — exactement
ce que le cahier des charges (§33) excluait déjà du périmètre V1 en esprit, même si
techniquement rien n'y contredisait *littéralement* le hors-scope (pas de vrai
transporteur, pas de calcul d'itinéraire).

- **Retiré entièrement** : `CropOrderStatus::{EnAttenteValidationAdmin,NegociationLivraison,
  AccordFinal,AideLivraison,LivraisonEnPreparation,LivraisonEnCours,LivraisonAutoOrganisee}` ;
  `App\Models\DeliveryAssist` (+ table `delivery_assists`, + `App\Enums\DeliveryAssistStatus`) ;
  `App\Models\CropOrderDeliveryProposal` (+ table `crop_order_delivery_proposals`, +
  `App\Enums\DeliveryProposalStatus`) ; `App\Livewire\Admin\DeliveryAssists` (+ sa vue, + sa
  route `admin.delivery-assists`) ; les méthodes `CropOrder::{approveDeliveryConditions,
  rejectDeliveryConditions,proposeDeliveryFee,acceptDeliveryFee,requestDeliveryAssistance,
  declareSelfArrangedDelivery,confirmSelfArrangedDelivery,cancelSelfArrangedDelivery,
  markDeliveryAssistStep}` (et leurs abilities `CropOrderPolicy` correspondantes) ; les
  colonnes `crop_orders.{pending_product_price_total,pending_delivery_fee,admin_review_note,
  self_arranged_mode,self_arranged_by,self_arranged_at,delivery_assist_requested_at}` ; les
  events/listeners/notifications/mails dédiés à l'admin-validation, la négociation de frais,
  l'aide livraison et le mode auto-organisé.
- **Renommé/repurposé plutôt que dupliqué** : `CropOrderDeliveryFeeProposed` (event +
  listener + notification + mail) devient `CropOrderPriceProposed` — même mécanique
  (in-app + e-mail, fort enjeu), mais déclenché par `submitPriceProposal()` et adressé
  UNIQUEMENT à l'acheteur (avant : `otherParty()` générique, pertinent pour une négociation
  à deux sens qui n'existe plus). Nouveau `CropOrderPriceRefused` (in-app seulement, pas de
  mail — pas fort enjeu, le producteur n'a qu'à resoumettre) pour l'aller-retour
  acheteur-refuse/producteur-resoumet. `CropOrderDelivered`/`DeliveryDoneMail` inchangés,
  simplement déclenchés par `markDelivered()` au lieu de `confirmSelfArrangedDelivery()`.
- **Migration de données** (`2026_10_02_000001_remap_removed_crop_order_statuses`, doit
  s'exécuter AVANT les migrations de suppression de colonnes/tables) : toute commande
  encore dans un statut retiré au moment de la migration est remappée vers son équivalent
  le plus proche plutôt que laissée dans un état invalide pour l'enum PHP —
  `en_attente_validation_admin`/`negociation_livraison`/`accord_final` → `proposition_
  envoyee` (le prix en attente devient le prix réel) ; `aide_livraison`/`livraison_en_
  preparation`/`livraison_en_cours`/`livraison_auto_organisee` → `commande_confirmee` (déjà
  confirmée, seul le suivi disparaît) ; un `disputed_from_status` pointant vers l'un de ces
  statuts est remappé de la même façon. `down()` volontairement no-op (perte d'information
  assumée, même doctrine que `2026_09_13_000002_localize_site_content_data`).
- **Contact post-confirmation** : `CropOrder::whatsappLinkFor(User $viewer)` — lien wa.me
  vers l'AUTRE partie, même construction que `Order::whatsappLink()` (`users.phone` garde
  le `0` initial d'un numéro local, `ltrim($phone, '0')` avant de préfixer `225`). Affiché
  sur `CropOrder\Show` dès `commande_confirmee`, jamais avant — cohérent avec §8.2 (aucune
  coordonnée personnelle avant un accord réel entre les deux parties).
- **Refus du prix → retour au producteur, pas une fin de parcours** (décision explicite,
  option choisie parmi 2) : contrairement au refus initial (`EnAttenteProducteur →
  Refusee`, terminal), un refus de prix (`PropositionEnvoyee → Acceptee`) permet au
  producteur de simplement resoumettre — pas de négociation tracée, juste « nouveau prix,
  nouvelle réponse ».
- **Le litige (Phase 22 ci-dessous) et le paiement pair-à-pair (Phase 22) sont INCHANGÉS
  dans leur mécanique** — seul le nombre de statuts « normaux » que `disputed_from_status`
  peut restaurer a diminué (8 au lieu de 13), et `canDeclarePaymentBy()` continue de
  fonctionner à l'identique (dépend de `total_amount !== null`, pas d'un statut précis).
- **`Admin\Dashboard`/`Admin\Nav`** : les compteurs `cropOrdersInNegotiation`/
  `cropOrdersInDelivery`/`deliveryAssistsPending` disparaissent (remplacés par
  `cropOrdersAwaitingBuyer` et `cropOrdersDisputed`) — le badge de nav `admin.crop-orders`
  ne compte plus que les litiges (avant : comptait aussi les commandes en attente de
  validation admin, pouvoir qui n'existe plus).

Migrations : `2026_10_02_000001_remap_removed_crop_order_statuses`,
`2026_10_02_000002_drop_delivery_admin_columns_from_crop_orders_table`,
`2026_10_02_000003_drop_crop_order_delivery_proposals_table`,
`2026_10_02_000004_drop_delivery_assists_table`.

## Refonte visuelle du tableau de bord apprenant (mockup Stitch appliqué)

Demande directe à partir d'une capture d'écran d'une maquette Stitch (dossier non versionné
`stitch_le_roi_du_manioc/`) montrant un tableau de bord à 2 colonnes (bandeau d'accueil,
tuiles KPI à icônes colorées, colonne latérale statut/communauté/raccourcis). Constat avant
d'agir : la coquille (sidebar `components/layouts/learner.blade.php`, groupes « Ma
formation »/« Le royaume »/« Mon royaume », topbar avec cloche) correspondait déjà presque
mot pour mot à la maquette — seul le CONTENU de la page (`livewire/learner/dashboard.blade.php`,
jusque-là un simple empilement de `.mkt-card`) ne reprenait pas son langage visuel. La
fusion producteur+acheteur+apprenant sur une seule page (Phase 15/16 ci-dessous) n'a PAS été
défaite — la maquette montrant un espace producteur isolé a été adaptée à cette architecture
déjà actée, pas l'inverse.

- **Bandeau d'accueil** (`.mkt-dash-hero`) : dégradé `--mkt-p700`→`--mkt-p900`, citation
  motivante, CTA `.mkt-btn.white` (nouveau modificateur — bouton blanc/texte vert, pour rester
  lisible sur fond coloré, `.mkt-btn` classique se fondant dans le dégradé) + photo ronde
  (`img/producteur-agent.jpg`, asset déjà existant — aucune illustration inventée, masquée
  sous 720px).
- **Tuiles KPI recolorées** : `.mkt-kpi-ic` gagne des variantes `.blue`/`.purple`/`.amber`/
  `.red` (une couleur par catégorie de métrique — demandes/collaborations/note/commandes)
  au lieu du badge vert unique précédent. Purement additif : `.mkt-kpi-ic` nu (admin,
  ailleurs) reste inchangé.
- **Colonne latérale** (`.mkt-dash-grid`/`.mkt-dash-side`, nouveau — grid CSS 2 colonnes,
  1 seule sous 960px) : visible uniquement si `$isProducer || $isBuyer` (jamais pour un
  apprenant pur, testé explicitement) — carte(s) de statut d'espace (« Actif » + CTA),
  widget « Communauté » (**nombre réel** de publications visibles postées cette semaine,
  `CommunityPost::visible()->where('created_at','>=',now()->subWeek())->count()` — jamais un
  chiffre inventé comme « nouveaux membres », donnée qui n'existe pas dans ce modèle), et un
  bloc « Raccourcis » (grille de 4 liens, adaptés au(x) rôle(s) actif(s) : « Publier un
  produit »/« Publier un besoin » selon producteur ou acheteur, + Mes commandes/Mes
  demandes/Mon profil communs).
- **Tableaux avec en-têtes explicites** : les listes « Demandes des acheteurs »/« Commandes
  en cours » (producteur et acheteur) gagnent un vrai `<thead>` (Produit/Quantité/Statut/
  Date/Action, `.mkt-table thead` déjà stylé ailleurs) au lieu de 3 colonnes sans en-tête —
  Quantité affichée seulement pour `CropOrder` (champ réel disponible), pas pour
  `ConnectionRequest`/`Collaboration` (pas de quantité unique propre à ces modèles).
- **`Dashboard::render()`** gagne `communityPostsThisWeekCount` (calculé seulement si
  `$isProducer || $isBuyer`, comme `connectUnreadNotificationsCount`/`unreadMessages`).

Tests : `tests/Feature/Learner/DashboardTest.php` étendu
(`test_the_producer_sees_the_redesigned_hero_and_side_rail`, plus l'assertion sur l'absence
de `.mkt-dash-side` ajoutée au test apprenant-pur existant).

## Tableau de bord UNIQUE par compte (Phase 15)

Suite directe de la Phase 13 (voir juste au-dessus) : renommer les deux libellés ne
suffisait pas — l'utilisateur voulait UN SEUL tableau de bord par compte, avec les
informations de chaque rôle actif réunies dessus, jamais des pages séparées. Décision
symétrique pour les trois profils qui peuvent coexister sur un même compte (apprenant/
producteur/acheteur) : plus un utilisateur cumule de rôles, plus la page affiche de
sections — jamais plus de liens de menu.

- **`App\Livewire\Producer\Dashboard` et `App\Livewire\Buyer\Dashboard` (Phase 13) sont
  supprimés** (classes + vues) — leurs requêtes ont été rapatriées directement dans
  `App\Livewire\Learner\Dashboard::render()`, préfixées `producer*`/`buyer*` pour éviter
  toute collision de clés dans le tableau passé à la vue. Les routes `learner.producer.
  dashboard`/`learner.buyer.dashboard` sont retirées de `routes/web.php` (plus aucune page
  à cette adresse).
- **Une seule page, des sections conditionnelles** : `resources/views/livewire/learner/
  dashboard.blade.php` affiche toujours la progression des formations, PUIS — si
  `$isProducer` — un bloc « Espace producteur » (mêmes tuiles `<x-adm.stat>` que l'ancien
  écran dédié : produits publiés/demandes reçues/collaborations/note moyenne), PUIS — si
  `$isBuyer` — un bloc « Espace acheteur » (besoins/demandes/collaborations/favoris + les
  3 dernières offres producteur publiées, avec bouton Contacter). Un compte cumulant les
  deux voit les DEUX blocs à la suite sur la même page ; un apprenant pur ne voit ni l'un
  ni l'autre (juste ses formations + le bloc d'accroche « Devenir producteur/acheteur »
  existant, inchangé).
- **Nav simplifiée** : le lien « Mon espace » (en tête de « Ma formation ») est renommé
  « Tableau de bord » tout court — puisque c'est désormais VRAIMENT le seul tableau de
  bord de tout le compte. Les groupes « Mon royaume » (producteur/acheteur) perdent leur
  lien « Tableau de bord » respectif ; il ne reste que les pages d'action (Profil, Mes
  offres/besoins, Mes demandes, Mes favoris).
- **Admin non touché, par cohérence plutôt que par nécessité** : `/admin` (« Vue
  d'ensemble ») était déjà un tableau de bord unique — aucune duplication analogue n'y
  existait (§37 tient `admin.dashboard`/`admin.connect-stats` volontairement distincts par
  leur objet, pas par accident, cf. Phase 10). Rien à fusionner de ce côté.

Tests : `tests/Feature/Learner/DashboardTest.php` (nouveau, remplace les anciens
`Producer\DashboardTest`/`Buyer\DashboardTest` supprimés) — section producteur/acheteur
affichée seulement quand applicable, propriété (un producteur ne voit que ses propres
offres), les deux sections apparaissent ensemble pour un compte cumulant les deux rôles,
absence totale des anciens libellés qualifiés, un seul élément de nav actif à la fois, et
confirmation explicite que les deux anciennes routes n'existent plus
(`Route::has(...)` false). `DashboardProducerBuyerCtaTest` (bloc d'accroche) inchangé et
toujours vert.

## Tableau de bord UNIQUE côté admin aussi (Phase 16)

Demande directe de suite à la Phase 15 : « je veux un tableau de bord unique chez admin
aussi ». `/admin` (« Vue d'ensemble ») et `/admin/mise-en-relation` (« Chiffres de la mise
en relation ») étaient déjà deux écrans à LIBELLÉS distincts (pas le bug exact de la
Phase 15), mais restaient malgré tout deux destinations candidates au rôle de « vue
d'ensemble » de l'admin — même défaut de fond, cohérence oblige.

- **`App\Livewire\Admin\ConnectStats` (Phase 10) est supprimé** (classe + vue + route
  `admin.connect-stats` + lien de nav « Chiffres de la mise en relation ») — ses 8
  agrégats (producteurs/acheteurs/offres/besoins/demandes/collaborations/litiges/volume
  estimé, mêmes règles qu'avant, y compris l'exclusion des collaborations annulées du
  volume) sont rapatriés tels quels dans `App\Livewire\Admin\Dashboard::render()`, affichés
  comme une section « Mise en relation » supplémentaire tout en bas de `/admin`, après les
  paiements à vérifier.
- **Non touché, volontairement** : les autres écrans de supervision (`admin.producers`,
  `admin.buyers`, `admin.crop-offers`, `admin.buyer-needs`, `admin.connection-requests`,
  `admin.collaborations`, `admin.reviews`) restent des pages séparées — ce ne sont PAS des
  « vues d'ensemble » concurrentes, ce sont des écrans d'action/liste avec leur propre
  objet (gérer, filtrer, agir), la même distinction que Paiements/Commandes/Messages n'ont
  jamais été candidats à fusionner dans `/admin` non plus. Seuls les écrans purement
  agrégats (sans liste ni action) sont concernés par ce principe.

Tests : `tests/Feature/Admin/DashboardTest.php` (nouveau, remplace `ConnectStatsTest`
supprimé) — mêmes scénarios (compteurs corrects, volume excluant les annulées, accès
réservé à l'admin) rejoués contre le composant fusionné, plus deux vérifications propres à
la fusion : la route `admin.connect-stats` n'existe plus (`Route::has()` false) et le menu
n'affiche plus qu'un seul lien de navigation actif à la fois.

## Message reçu mis en avant sur le tableau de bord (Phase 17)

Demande directe : « il faut que le message envoyé par acheteurs ou producteurs attire
l'attention une fois connecté dans son tableau de bord » — la petite cloche du topbar
(`NotificationBell`, Phase 9) existait déjà mais restait trop discrète pour un événement
aussi actionnable qu'un nouveau message de négociation.

- **Bannière dédiée, tout en haut de `/mon-espace`** — avant même les formations, pour
  qu'elle soit la toute première chose vue à la connexion. N'apparaît QUE pour les
  notifications de type `ConversationMessageSentNotification` (jamais pour les 7 autres
  types du §24 — demande acceptée, paiement déclaré, etc. — qui restent couvertes par la
  cloche existante, cf. le rappel discret ajouté juste en dessous : « N autre(s)
  notification(s)… — voir la cloche »). Chaque ligne est cliquable (marque lu + ouvre la
  demande, `wire:navigate`), plus un « Tout marquer comme lu » qui ne touche QUE les
  notifications de message (`markAllMessagesRead()`, `where('type', ConversationMessage
  SentNotification::class)` — jamais les autres types, sans quoi une notification "demande
  acceptée" encore utile disparaîtrait de la cloche sans avoir été vue).
- **Le corps du message n'apparaît toujours pas** dans la bannière (texte générique
  « X vous a envoyé un message à propos de « Y » » — cf. `ConversationMessageSentNotification`,
  décision Phase 9 inchangée) : seule sa PRÉSENCE doit attirer l'attention, pas son
  contenu, cohérent avec le fait que la coordonnée éventuelle d'un message reste de toute
  façon masquée à l'affichage (§16).
- `Learner\Dashboard::markMessageRead()`/`markAllMessagesRead()` — mêmes méthodes que
  `NotificationBell`, dupliquées ici à dessein plutôt que factorisées : ce sont de purs
  appels `notifications()->whereKey(...)->markAsRead()`/`update(['read_at' => now()])`
  sans logique propre, et les deux composants n'ont pas de relation parent/enfant qui
  permettrait de partager une méthode sans complexifier l'un des deux pour l'autre.

Tests : `tests/Feature/Learner/DashboardTest.php` étendu — un nouveau message se voit sur
le tableau de bord du destinataire (jamais chez l'expéditeur), marquer un message lu (ou
tout marquer) le retire de la bannière sans toucher aux autres types de notification, et
les notifications hors message ne déclenchent jamais cette bannière (seulement le rappel
discret).

## Le message initial doit apparaître dans le fil de discussion (Phase 18)

Signalé en usage réel avec une capture d'écran : une demande passée à « Acceptée »
affichait un fil de discussion vide (« Aucun message pour l'instant »), alors que
l'acheteur avait pourtant écrit un message en amorçant la demande — « je vois même pas le
message de l'acheteur, comment acceptée alors ». Cause : le texte tapé au moment de
contacter une offre/répondre à un besoin (`message_initial`, capturé par `Connect\
RequestOffer`/`RequestNeed`) n'a jamais été qu'une colonne sur `connection_requests` — il
n'a jamais transité par le système de messagerie (`conversations`/`conversation_messages`)
lui-même. Il n'existait qu'à un seul endroit : le paragraphe « Message initial » du
panneau « Détails », que l'admin/apprenant n'associe pas mentalement au chat.

- **`CreateConnectionRequest::handle()`** poste désormais ce texte comme la toute première
  `ConversationMessage` du fil, juste après avoir créé la demande — en passant par
  `SendConversationMessage` (même détection de coordonnées §16, même validation) plutôt
  que de l'insérer à la main, pour qu'il se comporte à tous égards comme un message
  normal. Un échec (rate limit de messagerie atteint pile à ce moment) est avalé
  silencieusement : `message_initial` reste de toute façon stocké sur la demande elle-même
  (et sert toujours de `terms_note` à la Collaboration une fois confirmée, cf. §18) — la
  création de la demande, l'action principale, ne doit jamais échouer pour ça.
- **`SendConversationMessage::handle()` gagne un paramètre `notify: bool = true`** — pour
  ce cas précis, `notify: false` : « nouvelle demande » (déjà déclenchée par
  `ConnectionRequestCreated`) reste LA notification de cette action ; émettre en plus
  « nouveau message » pour le même geste aurait doublé la notification pour la même action
  et contredit le §24 (« sans sur-notifier ») — confirmé par 4 tests déjà existants
  (`NotificationsTest`) qui comptaient précisément 1 notification à ce stade et ont
  immédiatement viré au rouge le temps de ce garde-fou.
- **Le paragraphe « Message initial » du panneau « Détails »** (`connect/show.blade.php`)
  est retiré — il ferait doublon avec la première bulle du fil, qui porte désormais
  exactement le même texte.

Tests : `tests/Feature/Connect/ConnectionRequestTest.php` étendu — le message initial
devient la première (et seule) `ConversationMessage` du fil ; aucune conversation n'est
créée quand le champ message est laissé vide (toujours facultatif) ; aucune notification
dupliquée ; le texte reste soumis à `ContactDetector` comme n'importe quel message.

## Audit de logique transverse (Phase 20)

Tout le travail des Phases 2 à 18 (+ CropOrder ci-dessus) existait uniquement dans le
répertoire de travail, jamais commité (seuls « Phase 1 » et « docs: CLAUDE.md » étaient
sur `master`) — **committé en bloc à cette phase** avant tout correctif, comme filet de
sécurité. Audit ciblé (4 passes : machine à états mise en relation/paiement, sécurité
comptes/rôles, CropOrder, CMS/i18n/catalogues publics) contre le code réel, 657 tests
verts avant et après. Correctifs appliqués :

- **`App\Support\PhoneNumber::normalize()` ne retirait pas le préfixe `00225`** (seul
  `225`/`+225` l'était) — un numéro saisi en `00225 07...` échappait à la déduplication et
  rendait le compte injoignable en connexion sous tout autre format. Corrigé (vérifie
  `00225` avant `225`) ; nouveau `tests/Unit/PhoneNumberTest.php`.
- **Blocage définitif d'une CropOrder** en cas de nouvelle demande d'aide-livraison après
  annulation — voir § CropOrder ci-dessus pour le détail.
- **Comptes suspendus gardant l'accès à du contenu sensible en session déjà ouverte** :
  `producers.favorite.toggle`, `payments.proof`, `lessons.video`/`lessons.attachment`
  n'étaient gardées que par `auth`, jamais `active` — un compte suspendu qui ne visitait
  aucune route `active` gardait donc le streaming vidéo/téléchargement de preuve/favoris
  indéfiniment. Les trois routes portent désormais `['auth', 'active']`.
- **Race condition (TOCTOU) sur l'anti-verrouillage admin** : `Admin\Members::changeRole/
  toggleSuspend/deleteMember` lisaient `isLastActiveAdmin()` puis écrivaient sans
  transaction ni verrou — deux suspensions croisées quasi simultanées entre les 2 seuls
  admins actifs pouvaient chacune passer le garde-fou et aboutir à zéro admin actif.
  `User::isLastActiveAdmin(bool $lockForUpdate = false)` accepte désormais un verrou
  (`lockForUpdate()` sur TOUS les admins actifs, soi-même inclus — verrouiller seulement
  « les autres » ne sérialiserait jamais deux transactions ciblant deux comptes
  différents), posé par les trois méthodes de `Admin\Members` dans un `DB::transaction()`
  qui verrouille aussi la ligne cible (`User::query()->lockForUpdate()->findOrFail(...)`).
  `Admin\Buyers::toggleSuspend()` réutilise sciemment le même garde-fou non verrouillé
  (défense en profondeur sur un compte qui n'est jamais admin en pratique) — laissé tel
  quel, aucun risque réel.
- **`role`/`status` de `User` retirés de `$fillable`** — ils y figuraient malgré la
  convention documentée plus haut (« ne viennent JAMAIS d'une requête utilisateur »), sans
  qu'aucun site d'appel actuel n'exploite la faille, mais sans aucun garde-fou structurel
  contre un futur `fill($request->all())`/`create($request->validated())` qui les
  inclurait par erreur — élévation de privilège instantanée le jour où ça arrive. Les deux
  seuls sites légitimes (`Admin\Members::createMember`, déjà en `forceFill` ; et
  `Auth\GoogleController::resolveUser`, converti de `User::create()` à `forceFill()` à
  cette phase) n'en dépendaient pas.
- **Un admin pouvait confirmer/rejeter son propre paiement** (`Payment::confirm()`/
  `reject()` ne vérifiaient que le statut `a_verifier`, jamais que l'admin n'était pas
  aussi le client) — aucun garde-fou structurel n'empêchait un compte admin, s'il devenait
  aussi client de la plateforme, de s'auto-valider. Nouveau `Payment::canBeDecidedBy()`
  (même idiome `canXxxBy` que Collaboration/ConnectionRequest) : refuse si
  `$payment->user_id === $admin->id`, idempotent comme le reste.
- **Documentation obsolète corrigée** : la Phase 14 affirmait à tort qu'aucun changement
  de comportement n'accompagnait le déplacement de la création de `Collaboration` dans le
  modèle (faux — voir la note ajoutée à cette section) ; le docblock de
  `CollaborationStatus` affirmait à tort que `litige` pouvait être atteint automatiquement
  depuis `contestPayment()` (faux — `contestPayment()` ramène toujours à `en_cours`) ;
  fil d'ariane admin (`components/layouts/admin.blade.php`) complété pour
  `admin.crop-orders`/`admin.delivery-assists`, oubliés lors de leur ajout.
- **Repéré, non corrigé (risque jugé négligeable ou hors périmètre d'un audit de
  logique)** : `database/migrations/..._add_evenements_section_to_site_contents.php::down()`
  invalide le cache `SiteContent` via un `Model::where(...)->delete()` plutôt qu'une
  instance (contourne l'invalidation par events) — un rollback de migration est rare en
  production, laissé tel quel plutôt que de complexifier une migration ponctuelle déjà
  appliquée ; le cookie de langue (`Cookie::forever('locale', ...)`) dure en réalité ~5 ans,
  pas « 1 an » comme décrit plus haut — cosmétique, `Cookie::forever()` reste le bon choix
  fonctionnel.
- **`Testimonial`/`Award::localized()` — corrigé après coup** : les deux modèles
  dupliquaient (au lieu de partager) une logique de repli FR/EN identique, byte pour byte,
  à celle de `SiteContent::localizeSection()` — pas fusionnée avec elle car forme de
  stockage différente (paire de colonnes `$field`/`${field}_en` ici, valeur bilingue brute
  `{"fr":...,"en":...}` là-bas), mais la duplication ENTRE `Testimonial` et `Award`
  eux-mêmes n'avait aucune raison d'exister. Extraite dans
  `App\Models\Concerns\HasLocalizedFallback` (trait), utilisé par les deux modèles — un
  seul endroit à faire évoluer désormais. `tests/Unit/HasLocalizedFallbackTest.php`
  (nouveau, aucun test ne couvrait `localized()` avant) verrouille le comportement des deux
  modèles à travers le trait.

## Ouverture explicite à toute culture et à l'élevage (Phase 21)

Demande directe : « il faut laisser les gens mettre ce qu'ils veulent, tout ce qui concerne
élevage et agriculture ». Constat avant d'agir : la plateforme n'a **jamais** été
techniquement limitée au manioc — `CropOffer.product_name`/`BuyerNeed.product_wanted` sont
du texte libre sans liste de produits autorisés depuis la Phase 2 (rien n'empêchait déjà de
publier « Maïs », « Poulet », « Mouton », « Bœuf »…). Le seul vrai manque : la
catégorisation de profil `App\Enums\ActivityType` (Récolte/Bouture/Transformé/Intrant)
n'avait aucune option pour l'élevage, forçant un éleveur à choisir une case qui ne lui
correspond pas.

- **`ActivityType::Elevage` ajouté** (valeur `elevage`, libellé « Élevage ») — apparaît
  automatiquement partout où l'enum est consommé sans liste codée en dur ailleurs :
  onglets de filtre sur `/producteurs` (`Public\Producers`, `ActivityType::cases()`),
  formulaire d'activation du profil producteur (`Learner\ProducerProfile`, même
  `cases()` + `Rule::enum(ActivityType::class)`), fiche admin (`Admin\Producers`/
  `ProducerShow`, simple `->label()`). Aucun de ces call sites n'avait de liste figée à
  mettre à jour à la main — seul le `match()` exhaustif de `ActivityType::label()`
  lui-même devait gagner ce cas (sans quoi `UnhandledMatchError` au premier appel).
- **`MarketplaceListing.type`** (l'ancien panneau d'annonces, distinct du catalogue
  producteur/acheteur — cf. plus haut) n'a jamais eu de liste fermée : c'est une colonne
  string libre, sans formulaire de création self-service dans cette V1 (seulement
  seedée/gérée par l'admin) — rien à changer là, il acceptait déjà n'importe quel `type`.
- **Textes qui énuméraient exhaustivement les 4 anciennes catégories** (et laissaient donc
  croire, à tort, que l'élevage n'était pas bienvenu) corrigés pour mentionner l'élevage :
  méta-description SEO de `/producteurs` (`Public\Producers`), accroche « Devenir
  producteur » sur `/mon-compte` (texte codé en dur dans `account/settings.blade.php`,
  pas du CMS), et le texte par défaut de la section CMS `producteurs_section.opportunities`
  dans `SiteContentSeeder` (éditable ensuite dans Contenu du site → si déjà seedé en
  production, le nouveau texte par défaut ne s'applique qu'aux nouvelles installations —
  modifier le texte existant se fait comme d'habitude depuis l'écran admin, pas en
  re-seedant).
- **Hors périmètre de cette demande, volontairement non touché** : le nom de la
  plateforme (« Le Roi du Manioc ») et son identité visuelle restent inchangés — la
  demande porte sur ce que les gens peuvent PUBLIER, pas sur un rebranding. `BuyerType`
  (Transformateur/Commerçant/Restaurant/Grossiste/Distributeur/Autre) était déjà
  générique et couvre un acheteur de bétail sans modification.

## Marketplace B2B façon Alibaba — écarts comblés (Phase 22)

Demande explicite d'aligner le fonctionnement de la marketplace producteur↔acheteur sur
la logique fonctionnelle d'Alibaba.com (recherche → devis/RFQ → négociation → commande →
paiement → expédition → litige), tout en restant adaptée à l'agricole. Audit préalable :
le workflow existant (CropOffer/BuyerNeed/ConnectionRequest/Conversation/Collaboration +
CropOrder, cf. sections ci-dessus) correspondait déjà à ~90 % du modèle cible — les DEUX
modes demandés (achat direct / devis-négociation, §6 du cahier) existaient déjà sous les
noms `CropOrder` et `ConnectionRequest`+`Collaboration` respectivement. Seuls 4 écarts
réels ont été comblés, validés un par un avec l'utilisateur avant tout code :

- **Litige sur `CropOrder`** (§14/§25) : `CropOrderStatus::Litige` (nouveau case, absent
  de `happyPath()`/`isTerminal()`) + `CropOrder::markDisputed()`/`resolveDispute()`,
  calqués sur `Collaboration::markDisputed()`/`resolveDispute()` — pouvoir admin exclusif
  (jamais dans `$cropOrderPartyOnly`, comme son pendant Collaboration), motif/résolution
  journalisés via l'activity log (pas de colonne dédiée). Différence structurelle
  nécessaire : `CropOrder` n'a pas un unique statut « actif » comme
  `Collaboration::EnCours` (plusieurs statuts « normaux » possibles selon l'avancement —
  initialement 13, réduits à 8 par la simplification du parcours ci-dessus, mais le
  principe reste) — `resolveDispute()` ne peut donc pas remettre un statut fixe. Nouvelle
  colonne `disputed_from_status` (retient le statut
  juste avant le litige) que `resolveDispute()` restaure exactement. UI : bouton
  « Signaler un litige » sur `CropOrder\Show` réservé à `isViewerAdmin` (même patron que
  Collaboration\Show) ; résolution depuis `Admin\CropOrders` (nouvel onglet « Litiges »,
  action `resolveDispute`, calquée sur `Admin\Collaborations::resolveDispute()`).
- **Paiement pair-à-pair sur `CropOrder`** (§12/§18) : jusqu'ici `total_amount` était
  calculé (prix produit + frais de livraison acceptés) mais rien ne traçait le règlement
  réel, contrairement à `Collaboration` (`CollaborationPayment` déclaré/confirmé/
  contesté). Nouvelle table `crop_order_payments` (même structure, réutilise
  `App\Enums\CollaborationPaymentStatus` — vocabulaire identique, aucune sémantique
  propre à Collaboration à dupliquer) + `CropOrder::declarePayment()`/`confirmPayment()`/
  `contestPayment()`/`amountPaid()`/`amountRemaining()`. **Différence volontaire avec
  Collaboration** : ceci reste un SIDE CHANNEL — contrairement à `CollaborationStatus`
  (où `paiement_declare`/`paiement_confirme` sont des statuts qui bloquent la suite), une
  déclaration de paiement ne change JAMAIS `CropOrder.status` et ne bloque jamais les
  transitions de livraison déjà existantes (éviter de casser le workflow confirmé/testé
  depuis la Phase CropOrder) — plusieurs déclarations restent possibles (paiements
  partiels en B2B), `amountPaid()` ne somme que les confirmées. `declarePayment()`
  dispatche `CropOrderPaymentDeclared` → in-app + e-mail (fort enjeu, même patron que
  `SendCollaborationPaymentDeclaredNotifications`) vers le producteur uniquement.
  `declarePayment`/`confirmPayment`/`contestPayment` ajoutés à `$cropOrderPartyOnly`
  (`AppServiceProvider`) — jamais l'admin à la place d'une partie.
- **Avis étendus à `CropOrder`** (§16/§21) : `reviews.collaboration_id` devient nullable,
  nouvelle colonne nullable `reviews.crop_order_id` (unique avec `rater_id`) —
  `Review::booted()` exige exactement l'une des deux (même garde que
  `ConnectionRequest::booted()` pour crop_offer_id/buyer_need_id). `App\Actions\
  SubmitReview` et `App\Livewire\Connect\ReviewForm` acceptent maintenant
  `Collaboration|CropOrder $subject` (renommé depuis `$collaboration` — les deux modèles
  exposent la même API `isProducer()`/`canBeReviewedBy()`/`reviews()`, donc aucune branche
  spécifique n'était nécessaire au-delà du choix de la colonne FK). `ReviewPolicy::
  create()` généralisé de même. `Review::subject()`/`subjectProductLabel()`/
  `subjectUrl()` (nouveaux) résolvent l'origine réelle pour un affichage générique
  (notifications) sans que l'appelant ait à tester les deux FK lui-même.
  `ProducerProfile::receivedReviews()`/`averageRating()` n'ont PAS eu besoin de changer
  (keyed sur `ratee_id`/`direction`, jamais sur l'origine) — un avis déposé après un
  `CropOrder` livré compte donc automatiquement dans la moyenne publique du producteur.
- **Comparaison de devis multi-fournisseurs** (§7 — le morceau conceptuel manquant, le
  plus proche du RFQ Alibaba) : `/besoins` permettait déjà à PLUSIEURS producteurs de
  répondre à un même `BuyerNeed` (chacun via son propre `ConnectionRequest`, capturant un
  chiffrage initial dans `initial_proposal_terms` dès le contact, Phase 5), mais rien
  n'agrégeait ces réponses pour comparer côte à côte — l'acheteur devait ouvrir chaque
  fil séparément. Purement additif, aucune nouvelle donnée : `BuyerNeed::
  connectionRequests()` (nouvelle relation `hasMany`) + `App\Livewire\Buyer\NeedQuotes`
  (`/mon-espace/acheteur/besoins/{need}/devis`, nouveau — `BuyerNeedPolicy::view()`
  ajouté, propriétaire uniquement) affiche pour chaque producteur ayant répondu son
  dernier chiffrage connu (`ConnectionRequest::latestProposal()` si la négociation a
  avancé dans le chat, sinon `initial_proposal_terms`), avec un lien direct vers le fil.
  Badge « N devis reçus » sur `Buyer\Needs` (`withCount('connectionRequests as
  quotes_count')`, une seule requête pour toute la page) qui renvoie vers cet écran.
- **Corrigé au passage** (bug d'égalité `created_at`, même piège déjà documenté pour
  `CropOrder::latestDeliveryProposal()`) : `CropOrder::canRespondToPaymentBy()`/
  `confirmPayment()`/`contestPayment()` utilisaient `payments()->latest()` (tri sur
  `created_at`, granularité à la seconde) — deux déclarations rapprochées dans le même
  test/la même requête pouvaient faire égalité et faire agir la confirmation sur la
  MAUVAISE ligne. Extrait dans `CropOrder::latestPayment()`, trié par `id`.
- **Volontairement non touché** (décision explicite, validée avec l'utilisateur) : pas de
  modèle `Category` — `product_name`/`product_wanted` restent du texte libre, cohérent
  avec la décision déjà actée en Phase 21 d'ouvrir à toute culture/élevage sans liste
  fermée.

Tests : `tests/Feature/CropOrder/{CropOrderDisputeTest,CropOrderPaymentTest,
CropOrderReviewTest}.php` (nouveaux), `tests/Feature/Buyer/NeedQuotesTest.php` (nouveau),
`tests/Feature/Admin/AdminCropOrdersTest.php` étendu (résolution de litige depuis la
liste). `tests/Feature/Connect/ReviewTest.php`/`NotificationsTest.php` mis à jour
(`ReviewForm::class, ['subject' => ...]`, suite au renommage du prop) — comportement
inchangé, 702 tests verts.

## Refonte visuelle Stitch + audit de correction (Phase Stitch)

Refonte visuelle menée à partir de maquettes Stitch (dossier non versionné
`stitch_le_roi_du_manioc/`, un sous-dossier par écran + un rapport d'export de design
system) — introduit un **5ᵉ monde CSS/JS**, jusque-là absent de ce document, puis un audit
en lecture seule exhaustif de tout le projet a identifié 19 constats (F01–F23, numérotation
non continue) sur l'état réel de cette refonte, corrigés phase par phase ci-dessous.

- **⚠️ Obsolète en partie depuis la Phase « Site unifié »** : `marketplace-layout` n'existe
  plus, les 5 écrans publics du Marché passent par `public-layout` et `.mkt.mkt-page` n'est
  plus utilisé (contenu en `.mkt.mkt-embedded.mkt-site` sous un `<x-page-hero>`). Le reste
  (variables `--mkt-*` scopées sous `.mkt`, usage embarqué dans le back-office) est inchangé.
- **5 mondes CSS/JS, pas 4** : `resources/{css/marketplace.css,js/marketplace.js}`
  (nouveau) — catalogue produits B2B public (`/produits`, `/produits/{cropOffer}`),
  `/producteurs`, `/producteurs/{id}`, `/besoins`, servis par un layout dédié
  `components/marketplace-layout.blade.php` (jamais par `x-public-layout`). Design
  system Stitch « AgriTrade B2B Pure » : Plus Jakarta Sans, palette verte institutionnelle,
  toutes les variables (`--mkt-p700` etc.) scopées **uniquement** sous une classe `.mkt`
  (jamais sur `:root`) — tout élément `.mkt-*` doit avoir un ancêtre portant la classe `mkt`
  nue, sans quoi ses `var(--mkt-*)` ne résolvent à rien (bug réel trouvé et corrigé, voir
  F06 ci-dessous). Deux usages : `.mkt.mkt-page` (page complète, header/footer fixes,
  `padding-top:112px` pour les dégager) sur les 5 écrans publics ci-dessus, et
  `.mkt.mkt-embedded` (`padding-top:0`, transparent, pas de header/footer) posé comme
  fragment à l'intérieur d'un écran par ailleurs `admin.css`/`layouts.admin`/`layouts.learner` —
  c'est le cas de la quasi-totalité du back-office et de l'espace apprenant/producteur/
  acheteur (28 des 30 écrans admin, tous les écrans producteur/acheteur/apprenant sauf la
  sidebar admin et la cloche de notifications, jamais migrées). `marketplace.css`/`.js` sont
  donc chargés en **complément** de `vitrine.css`/`.js` (dans `public-layout`) et de
  `admin.css`/`.js` (dans `layouts.admin` et `layouts.learner`), jamais seuls sauf sur
  `marketplace-layout`. `vitrine.css` et `admin.css` (+ `auth.css`) ont par ailleurs été
  **retintés** séparément — mêmes NOMS de variables qu'avant (`--soil`/`--leaf`/`--gold`/…),
  mêmes valeurs hexadécimales que la palette `--mkt-*` (couleur unifiée), mais classes et
  typographie propres à chaque monde restées distinctes. **F07 (décision : option
  « aligner admin↔marketplace uniquement »)** : `admin.css` `.btn` a été reshapé en CSS
  pur pour correspondre exactement à `.mkt-btn` (rayon 12px, padding `.65rem 1.2rem`,
  poids 600, police `.86rem`, `.sm` en 8px, états `:active`/`:focus-visible`/`[disabled]`
  ajoutés) — aucune classe renommée, aucun markup touché, seuls les modificateurs
  sémantiques (`.ghost`/`.gold`/`.sm`/`.danger`) gardent leurs couleurs propres à
  `admin.css`. `#confirmDialog` est explicitement exclu (`.confirm-dialog .btn{...}`,
  règle « ne jamais changer sa forme ») et garde ses valeurs d'avant F07. `vitrine.css`
  **reste volontairement distinct** (pilule 999px) — c'est un choix assumé documenté
  dans le fichier lui-même depuis la refonte (« le reste du site public garde sa palette
  Fraunces/Manrope chaleureuse, ce sous-espace a son propre langage visuel »), pas une
  incohérence oubliée : la vitrine et le monde B2B/back-office ne coexistent jamais sur
  le même écran (sauf `home.blade.php`, déjà traité par F04 en séparant les deux
  sections plutôt qu'en unifiant leurs boutons).
- **F11 (décision : option « modal seul, en CSS »)** : `<x-adm.modal>` a été harmonisé
  avec le langage `.mkt` — son rayon (16px) était déjà identique à `--mkt-r-xl`,
  seule son ombre (désormais aussi plate que `--mkt-shadow-md`) et son pied (fond
  `var(--cream)` retiré, `.mkt-card` ne teinte jamais une sous-zone) ont changé. CSS
  uniquement : structure HTML, attributs ARIA et JS (`bindModalA11y`, Phase 7)
  inchangés. `#confirmDialog` partage `.modal`/`.modal-foot` avec `<x-adm.modal>` mais
  est explicitement exclu (même motif que F07) et garde son ombre/pied d'avant F11. **La
  barre latérale admin (`admin/nav.blade.php`) et la cloche de notifications restent en
  l'état** — choix assumé, pas un oubli : ce sont les deux seuls éléments de chrome
  présents sur littéralement chaque écran admin/apprenant, un changement visuel là
  aurait le plus grand rayon d'impact de toute la refonte pour le bénéfice le plus
  faible (couleur déjà unifiée, seule la forme diffère), et la cloche vient de recevoir
  tout le travail d'accessibilité de la Phase 7 (F13) qu'un remaniement visuel risquerait
  de fragiliser sans nécessité.
- **F19 (décision : documenter, ne pas aligner)** : les trois mondes replient leur
  navigation à des seuils différents, chacun pour sa propre raison — pas un oubli :
  `vitrine.css` (`.nav`) replie à **1220px**, seuil délibérément haut car le lien de nav
  structurel « Producteurs & Acheteurs » (Phase 12) a poussé la largeur nécessaire
  au-delà du seuil « générique » ; `marketplace.css` (`.mkt-header-nav`) replie à
  **960px**, une nav plus courte (3 liens) qui a besoin de moins de place ;
  `admin.css` (sidebar) replie à **820px**, une barre latérale verticale (pas une nav
  horizontale) qui répond à une contrainte différente (largeur de contenu du back-office,
  pas nombre de liens). Aucun des trois n'a été retouché par cet audit. **À remesurer
  manuellement dans un navigateur réel avant toute décision d'alignement** (indisponible
  dans cet environnement) — en particulier vérifier si 1220px reste nécessaire pour
  `vitrine.css` maintenant que la refonte Stitch a changé sa police (Plus Jakarta Sans a
  une largeur de caractère différente de l'ancienne Fraunces/Manrope, ce qui peut avoir
  déplacé le seuil réel).
- **Typographie : Plus Jakarta Sans partout** (obsolète depuis la Phase « Design » : Fraunces est revenue pour les grands titres), y compris le corps de `vitrine.css` — corrige
  la mention « Fraunces/Manrope inchangés » de la section Vitrine ci-dessus, exacte à
  l'époque de la Phase « Mise à niveau design », obsolète depuis cette refonte.
- **Pagination** : `vendor.pagination.marketplace` (nouveau — `<a href>` **et**
  `wire:click.prevent`, cf. F09) pour les 5 pages publiques ci-dessus **et** certaines vues
  producteur/acheteur (`producer/offers`, `producer/requests`, `buyer/needs`,
  `buyer/requests`) ; `vendor.pagination.adm` reste le défaut (`Paginator::defaultView`,
  `AppServiceProvider`) pour le reste du back-office/espace apprenant ;
  `vendor.pagination.vitrine` **supprimé** (F05, plus aucun appelant — toutes les pages qui
  l'utilisaient sont passées à `.marketplace`).
- **`public-layout` ne charge ni `admin.js` ni `<x-adm.confirm-dialog>`** — un
  `data-confirm` posé un jour sur une page publique (Marché compris) n'aurait aucun
  gestionnaire (ni le dialogue maison, ni même le repli `window.confirm()`, puisque ce
  code vit dans `admin.js`, non chargé là). Vérifier ce point avant d'ajouter la moindre
  action destructive sur ces pages.
- **Trois choses distinctes portent un nom voisin — ne pas confondre** : (1) `/marketplace`
  (`marketplace/index.blade.php`, contrôleur classique, monde `vitrine.css`) est l'ancien
  panneau d'annonces `MarketplaceListing`, entièrement épargné par cette refonte,
  toujours en `.offer`/`.offers` ; (2) le « monde marketplace.css » désigne la feuille
  `resources/css/marketplace.css` et tout ce qui porte `.mkt-*` ; (3) le catalogue B2B
  public `/produits` (`App\Livewire\Public\Catalogue`/`ProductShow`) est la page qui
  consomme réellement ce monde CSS pour le modèle `CropOffer`. Les deux modèles
  (`MarketplaceListing` vs `CropOffer`) restent distincts et non fusionnés — Phase 22 les
  traite déjà comme deux parcours volontairement séparés (achat direct vs devis/négociation).
  Conséquence visuelle résolue par **F04 (décision : option « séparer clairement »)** :
  chaque grille de cartes garde sa propre forme (`.offer`/`.offers` pour `MarketplaceListing`
  dans la section « Marketplace », `.mkt-product-card` pour `CropOffer` dans la section
  « Producteurs & acheteurs ») ; un sur-titre/titre CMS (`producteurs_section.
  catalog_eyebrow`/`catalog_title`, défauts « Catalogue produits » / « Les derniers lots
  publiés par nos producteurs ») introduit désormais explicitement la grille `.mkt-product-
  card` dans `home.blade.php`, qui jusque-là suivait sans transition la section Marketplace
  au-dessus. **Fusionner `MarketplaceListing` dans `CropOffer` (ou l'inverse) reste une
  décision produit ouverte, non tranchée par cet audit** — les deux modèles répondent à des
  besoins différents (annonces/boutique à prix fixe et paiement plateforme vs. catalogue
  B2B avec devis/négociation, cf. Phase 22) et rien n'indique qu'ils doivent converger.
- **`.rfb-*` (constructeur de formulaire d'inscription plein écran) et
  `<x-adm.confirm-dialog>`** : autonomie **volontaire**, confirmée par l'audit — zéro classe
  `.mkt-*` dans le premier, zéro couleur codée en dur dans le second (tous deux héritent
  correctement de la palette partagée `--leaf`/`--gold`/`--soil`, seule leur forme reste
  propre). **Ne pas les migrer vers `.mkt-*`.**
- **Fonctionnalités des maquettes volontairement hors V1**, confirmées absentes du code par
  recherche exhaustive (cohérent avec `MEMORY.md` et le §33 déjà audité en Phase 11) :
  séquestre/escrow, portefeuille multi-devises (BIDC), gestion de transporteurs/flotte,
  suivi télématique, contrat OHADA/signature électronique, arbitrage CCJA, laboratoire
  tiers auditeur, centre de facturation/fiscalité, centre d'aide/FAQ, écran dédié de
  gestion des droits.

### Corrections appliquées (audit F01–F23)

| # | Constat | Statut |
|---|---|---|
| F01 | `admin.css` `.lesson-body p` en ancienne couleur (`#33402f`) | Corrigé → `var(--ink-soft)` |
| F02 | `vitrine.css` `.placali-tags span` — ancien `--gold-soft` figé en `rgba()` | Corrigé → `color-mix(in srgb, var(--gold-soft) 35%, transparent)` |
| F03 | `admin.css` `.chip` défini deux fois (topbar **et** cloche de notifications, cascade non voulue) | Corrigé — second bloc renommé `.chip-btn`, un seul appelant (`notification-bell.blade.php`) mis à jour |
| F04 | Deux systèmes de carte produit sur l'accueil (`.mkt-product-card` vs `.offer`) | Corrigé — sur-titre/titre CMS ajoutés (décision : séparer clairement, pas de fusion) |
| F05 | CSS mort `vitrine.css` (`.catalog-layout`, `.catalog-filters*`, `.offer-tags*`, `.rating-row`, `.rating-stars*`, `.page-hero-badge`, `.badge-verified`, `.back-link`, `.producer-profile*`, `.vt-pagination`/`.vt-page*`) + `vendor/pagination/vitrine.blade.php` orphelin | Corrigé — supprimés (approuvé) |
| F06 | `marketplace-layout.blade.php` : header/footer hors de tout ancêtre `.mkt`, `var(--mkt-*)` non résolues | Corrigé — enveloppés dans un `.mkt` nu |
| F07 | Trois systèmes de bouton non réconciliés (pilule / 9px / 12px) | Corrigé — `admin.css` `.btn` aligné en CSS pur sur `.mkt-btn` (décision : option « admin↔marketplace uniquement », `vitrine.css` reste distinct, `#confirmDialog` exclu) |
| F08 | `admin.css` `.stat`/`.k`/`.v`/`.d`/`.card.stat-card` orphelines (`<x-adm.stat>` émet du `.mkt-kpi*`) | Corrigé — supprimées, composant documenté (non renommé) |
| F09 | `vendor/pagination/marketplace.blade.php` : `<a href>` + `wire:click` sans `.prevent` | Corrigé → `wire:click.prevent` |
| F10 | `marketplace.js` : tiroir de filtres mobile ciblant des ids absents du DOM | Corrigé — implémenté sur `/produits` et `/producteurs` |
| F11 | Sidebar admin / `<x-adm.modal>` / cloche restés en forme `admin.css` dans des pages `.mkt-embedded` | Corrigé pour `<x-adm.modal>` (ombre/pied alignés sur `.mkt`, CSS seul) ; sidebar et cloche laissées en l'état (décision : choix assumé) |
| F12 | `<x-adm.modal>` sans rôle/aria/Échap/piège de focus | Corrigé — `role="dialog"`/`aria-modal`/`aria-labelledby` + gestion client dans `admin.js` (`bindModalA11y`) |
| F13 | Cloche de notifications sans `aria-haspopup`/`aria-expanded`/Échap | Corrigé (Alpine) |
| F14 | Menu mobile vitrine sans `aria-hidden`/Échap/retour de focus | Corrigé |
| F15 | `quality_grade`/`min_order_quantity`/paliers de prix/photo de couverture/RCCM/showcase affichés publiquement sans formulaire producteur | Corrigé — `Producer\OfferForm` + `Learner\ProducerProfile` |
| F16 | `Public\Catalogue`/`ProductShow` sans aucun test | Corrigé — `tests/Feature/Public/{CatalogueTest,ProductShowTest}.php` |
| F17 | Couleurs hors token (`#b3432b`, `#fbf3de`/`#e9d9a8`, `#c0392b`, `#0b3d1e`) | Corrigé, voir tokens ci-dessus |
| F18 | CSS mort `.pay-ref`/`.active-items`/`.active-item` ; `.mkt-steps*` inutilisée | `.pay-ref`/`.active-items` supprimés ; `.mkt-steps*` conservée (décision) pour un usage futur |
| F19 | Seuils de repli de nav incohérents (1220/960/820px) | Documenté (décision : chaque seuil justifié séparément, non aligné — à remesurer manuellement) |
| F21 | 13 composants Breeze morts + `app.css`/`app.js` | Corrigé — supprimés, retirés de `vite.config.js` |
| F23 | Refonte Stitch totalement absente de `CLAUDE.md` | Corrigé — cette section |

## Back-office Filament (`/admin`) + formations façon systeme.io (Phase Filament)

Demande du client : un back-office « professionnel » et, pour les formations, le
fonctionnement de **systeme.io** (sa préférence). Branche `feature/filament`.

### Le panneau

- **Filament 5** (`App\Providers\Filament\AdminPanelProvider`), servi sur **`/admin`**,
  écrans dans `app/Filament/` (Resources, Pages, Widgets — découverte automatique). C'est un
  **5ᵉ monde visuel**, distinct des 4 mondes CSS du site : thème Filament (Tailwind interne au
  paquet) + petite feuille maison `resources/css/filament-admin.css` (entrée Vite chargée par
  un render hook `HEAD_END` — classes `.rdm-*` : lignes non lues/atténuées, fil de
  conversation, constructeur de programme `.rdm-curr*`). Assets Filament publiés dans
  `public/{css,js,fonts}/filament` (ignorés par git, `php artisan filament:assets` — lancé
  aussi par `post-autoload-dump`).
- **Accès** : `User::canAccessPanel()` = admin **et** actif. Pas d'écran de connexion propre :
  l'invité passe par `route('login')` (e-mail/téléphone/Google) puis revient. `EnsureUserIsActive`
  est un middleware d'auth **persistant** du panneau (rejoué à chaque requête Livewire).
  `SecurityHeaders` ajouté explicitement (les routes du panneau ne sont pas dans le groupe `web`).
  Police Google Fonts (autorisée par la CSP), pas Bunny. **Avatar = initiales générées
  localement** (`App\Filament\Support\InitialsAvatarProvider`) — jamais ui-avatars.com, qui
  recevrait le nom de chaque membre.
- `/dashboard` (`DashboardController`) envoie l'admin sur `filament.admin.pages.dashboard`.
  Tableau de bord unique (`App\Filament\Pages\Dashboard`, « Vue d'ensemble ») : widgets
  `PilotageStats`, `EnrollmentsChart`, `PendingPayments` (`poll 60s`), `ConnectStats`.
- **Groupes de navigation** : Pilotage (Paiements, Commandes, Messages), Formations
  (Formations, Questions des apprenants, Certificats), Mise en relation (Producteurs,
  Acheteurs, Offres, Besoins, Demandes, Collaborations, Commandes producteur, Avis,
  Conversations), Boutique & marketplace (Boutique, Annonces marketplace), **Contenu du
  site** (« Pages & blocs » — la liste de tous les textes et images du site, voir Phase
  « Liste » —, puis Témoignages, Distinctions, Partenaires, Événements, Communauté),
  Campagnes (Formulaires d'inscription, Prospects), Gestion (Membres, Infolettre, Journal
  d'activité, Paramètres de paiement). Les badges (paiements à vérifier, annonces en attente,
  questions signalées, prospects nouveaux…) sont des `getNavigationBadge()` de chaque resource.
- **Règles métier inchangées et jamais dupliquées** : les écrans Filament appellent les mêmes
  points d'entrée que l'ancien back-office — `App\Actions\Admin\{DecidePayment, HandleOrder,
  ManageMember}` (extraits des anciens composants `Payments`/`Orders`/`Members`, qui les
  utilisent aussi), `Payment::confirm()`/`reject()`, `ProducerProfile::verify()`,
  `Collaboration`/`CropOrder::markDisputed()`/`resolveDispute()` (actions partagées
  `App\Filament\Support\DisputeActions`), `Review::hide()`… La case « j'ai vérifié la
  réception » reste obligatoire avant de confirmer un paiement. `Gate::before` inchangé : les
  abilities « une partie agit » restent exclues (l'admin consulte, n'agit jamais à la place
  d'une partie) — c'est pourquoi `ReviewResource::canCreate()` est `false`.
- **Fichiers du disque `public`** : `App\Filament\Support\ManagesPublicFiles` (trait des pages
  d'édition) recopie sur le disque une photo d'exemple livrée avec le site (`img/...`, sinon le
  champ d'upload la viderait au premier enregistrement) et supprime le fichier remplacé ou
  retiré ; `ManagesPublicFiles::deletePublicFiles()` à la suppression. Utilisé par Formations,
  Boutique, Événements, Formulaires de campagne (et Partenaires à la suppression).
- **CMS « Contenu du site »** (`SiteContentResource`, liste `/admin/contenu`, édition
  `/admin/contenu/{key}`) : UNE liste de tous les blocs du site (onglets, interrupteur
  « Affiché », ordre de l'accueil, blocs ajoutés — détail dans la Phase « Liste » plus bas ;
  l'ancienne « une entrée de menu par section » n'existe plus). Le stockage reste UNE table
  `site_contents`, une ligne par bloc — volontairement pas une table par section : c'est ce
  qui garde l'invalidation du cache public en un seul endroit (`SiteContent::booted()`). Le
  **formulaire est construit depuis `app/Livewire/Admin/content-sections.php`** (toujours la
  source de vérité, aussi lue par `SiteContent` — ne pas supprimer ce fichier avec l'ancien
  back-office, le déplacer). Paires FR/EN (EN facultatif = repli FR), listes éditées ligne
  par ligne (colonnes Français | English), images + texte alternatif, répéteurs (cartes,
  chiffres, étapes, vues : ajout, suppression, ordre, case « Affiché sur le site »).
  `EditSiteContent` : convertit `src` (`storage/...` ↔ chemin du disque, copie des
  `img/...`), **nettoie le HTML** (`Str::sanitizeHtml`, affiché brut sur le site — d'où la
  vue `/evenements` qui gère `<br />`/entités pour son `<title>`), **fusionne** sur la
  donnée stockée (seuls les champs du schéma sont réécrits) et enregistre par l'instance
  (`update()` → cache public invalidé). 4ᵉ élément facultatif d'un champ du schéma =
  options Filament (`editor => 'rich'`, `max`, `options`/`default` d'un `select`, `other`
  d'un `link`, `when` d'un `url`) : les 3 textes légaux ont un éditeur riche et acceptent
  100 000 caractères (l'ancien écran les plafonnait à 600).
- **Campagnes** : `RegistrationFormResource` — les blocs « à points » sont des répéteurs,
  convertis par `App\Support\RegistrationFormItems` (seule implémentation, aussi utilisée par
  l'ancien éditeur) ; aperçu de la vraie page publique dans une modale (`iframe srcdoc`,
  mobile/ordinateur) ; suppression refusée si des prospects existent.
  `RegistrationLeadResource` : suivi nouveau → contacté → inscrit/abandonné, note, WhatsApp,
  **import CSV** (`ImportRegistrationLeads`) et export.
- **Téléchargements CSV** (infolettre, prospects, modèle d'import) : routes Laravel classiques
  sous **`/admin/exports/*`** (mêmes noms `admin.*.export`), hors du groupe `/admin-ancien`.
- **Limite d'upload** : `config/livewire.php` (nouveau, surcharge partielle) relève le plafond
  des fichiers temporaires Livewire (12 Mo par défaut, qui bloquait toute vidéo de leçon) au
  plus gros média autorisé (`MEDIA_VIDEO_MAX_MB`) et la durée d'envoi à 30 min. Chaque champ
  garde sa limite propre. Côté serveur, `upload_max_filesize`/`post_max_size` doivent suivre.

### Ancien back-office en sursis : `/admin-ancien`

Toujours joignable (mêmes noms de routes `admin.*`, mêmes tests `tests/Feature/Admin/`) le
temps que le client valide, avec un bandeau « Ancien back-office → ouvrir le nouveau ».
**Aucun lien hors de cet ancien back-office ne doit y pointer** (redirection post-connexion,
e-mails admin — qui ouvrent désormais la fiche Filament exacte : membre, commande, paiement,
prospect —, bandeaux « Vue administrateur » de `Connect\Show`/`Collaboration\Show`/
`CropOrder\Show`, lien « Retour à l'administration » du layout apprenant). À la validation :
supprimer le groupe de routes, `app/Livewire/Admin/*` (sauf `content-sections.php`, à
déplacer), `resources/views/livewire/admin/*`, `components/layouts/admin.blade.php`, les
composants `<x-adm.*>` qui ne servent plus à l'espace apprenant, et les tests
`tests/Feature/Admin/*` qui ciblent ces composants (leurs scénarios sont rejoués dans
`tests/Feature/Filament/`).

### Formations façon systeme.io

- **Modules > leçons** (`formation_modules`, `lessons.formation_module_id`, `position`
  relative au module ; une migration a créé un module « Contenu de la formation » pour chaque
  formation existante). Module ou leçon désactivable (`is_active`) sans être supprimé.
- **Accès** : ouverture **programmée** (`lessons.drip_days` = N jours après l'inscription) et
  parcours **séquentiel** (`formations.sequential_access` : leçon suivante ouverte quand la
  précédente est terminée). **Une seule source de vérité : `App\Support\Curriculum`**
  (`lock()`, `canAccess()`, `progress()`, `resumeLesson()`, `next()`/`previous()`, etc. —
  l'aperçu admin n'a aucun verrou). `LessonMediaController::ensureUnlocked()` renvoie 403 sur
  la vidéo/la pièce jointe d'une leçon verrouillée ou masquée — un verrou n'est jamais
  seulement visuel. `progressFor()` ne compte que les leçons visibles.
- **Quiz** (`lessons.quiz_questions` JSON, `quiz_pass_percent`, `quiz_attempts`) : une leçon
  quiz ne se coche pas à la main, elle est validée quand le quiz est réussi
  (`Lesson::gradeQuiz()`, rate limit 10/min).
- **Commentaires** sous les leçons (`lesson_comments`, activables par leçon, rate limit 5/min) ;
  l'admin répond depuis « Questions des apprenants » (`LessonCommentResource`, notification
  cloche `LessonCommentRepliedNotification`) ou masque.
- **Certificat** (`certificates`, option `formations.certificate_enabled`) : émis
  automatiquement à 100 % (`Certificate::issueIfEligible()`), page imprimable publique
  `/certificats/{code}` (code `RDM-XXXX-XXXX`, `noindex`, `throttle`) qui sert aussi de
  vérification d'authenticité.
- **Page de vente** (`formations/show.blade.php`) : sous-titre, « ce que vous allez apprendre »,
  programme dépliable, formateur, FAQ, CTA final (`formations.subtitle`, `learning_outcomes`,
  `faq`, `instructor_*`, `show_module_titles`). Textes structurels traduits
  (`site.formation.*`), contenu en français comme le reste du catalogue.
- **Côté admin** : `FormationResource` (fiche : Informations / Page de vente / Parcours &
  certificat) + **`ManageCurriculum`** (`/admin/formations/{slug}/programme`) : constructeur de
  programme, glisser-déposer des modules et des leçons (`reorderModules`/`reorderLessons`, avec
  contrôle d'appartenance), ajout/édition de leçon en modale (`Schemas\LessonForm` : vidéo
  lien/Bunny/fichier, texte riche, pièces jointes, quiz, ouverture programmée, commentaires),
  duplication (fichiers copiés), activation. `EnrollmentsRelationManager` : donner/retirer/
  rétablir un accès à la main, journalisé (`activity('enrollment')`).
- **Côté apprenant** : `Learner\CourseViewer` (barre latérale modules/leçons avec coches et
  cadenas, `?lecon=` pour un lien direct, quiz, commentaires, bandeau de fin + certificat) ;
  `Learner\Catalog` en deux onglets « Mes formations » / « Explorer ».
- **`php artisan formations:notify-unlocked-lessons`** (planifiée 07:00) : prévient l'apprenant
  dans la cloche quand des leçons programmées s'ouvrent pour lui — regroupé par formation et
  par jour, rattrapage sur 3 jours, jamais deux fois la même ouverture, comptes suspendus et
  inscriptions non validées ignorés.
- `App\Support\RichText::toHtml()` : texte de leçon ancien (texte brut → `nl2br(e())`) ou
  nouveau (HTML de l'éditeur riche → `Str::sanitizeHtml`).

Tests : `tests/Feature/Filament/` (`FormationResourceTest`, `ConnectResourcesTest`,
`OperationsResourcesTest`, `ContentResourcesTest`, `SiteContentResourcesTest`,
`DashboardTest`), `tests/Feature/Learner/CoursePlayerTest.php`,
`tests/Feature/Learner/DripNotificationsTest.php`. Les relation managers se chargent en
différé : les tester directement (`Livewire::test(RM::class, ['ownerRecord' => …,
'pageClass' => …])`), pas via le HTML de la page.

## Panneau Filament « Mon espace » (`/mon-espace`, Phase Espace)

Demande du client après le back-office : « je veux tous les tableaux de bord en Filament,
pour tout le monde ». Deuxième panneau `App\Providers\Filament\EspacePanelProvider` (id
`espace`), écrans dans `app/Filament/Espace/` (Pages, Resources, Livewire, Concerns, Auth,
Support), vues dans `resources/views/filament/espace/`.

- **Connexion / inscription / mot de passe oublié = pages Filament du panneau**
  (`/mon-espace/connexion`, `/inscription`, `/mot-de-passe/oublie`) : `Espace\Auth\Login`
  (un seul champ `login`, e-mail OU téléphone normalisé — mêmes règles que `LoginRequest`,
  compte suspendu refusé avec message) et `Espace\Auth\Register` (e-mail/téléphone
  `required_without`, unicité sur la valeur normalisée, `account_type`). Bouton Google,
  retour au site et bascule FR/EN ajoutés par render hook (`filament/espace/auth/
  before-form.blade.php`). **Ces écrans restent bilingues** comme les anciens : les routes
  du panneau ne passent pas par le groupe `web` (donc pas par `SetLocale`) — le trait
  `Espace\Auth\Concerns\UsesVisitorLocale` (`bootUsesVisitorLocale()` →
  `SetLocale::applyFrom()`) applique le cookie `locale` à chaque requête de Login/Register/
  RequestPasswordReset/ResetPassword, textes dans `lang/{fr,en}/guest.php`. Le reste du
  panneau reste en français (comme l'ancien espace) — ne pas mettre `SetLocale` dans les
  middlewares du panneau, les libellés Filament passeraient en anglais autour de nos
  libellés français. Les anciennes URL `GET /login`, `/register`, `/forgot-password`
  redirigent vers ces pages (`routes/auth.php`, avec `session()->reflash()` pour garder un
  message d'erreur flashé — compte suspendu, échec Google) ; les `POST` d'origine
  (`login`, `register`, `password.email`…) restent en place. Après connexion :
  `Espace\Auth\Responses\LoginResponse` (page demandée, sinon admin → `/admin`, membre →
  `/mon-espace`) ; `route('dashboard')` (`DashboardController`) fait le même aiguillage.
- **Accès** : `User::canAccessPanel()` — `espace` = compte actif (admins compris : ils y
  voient un lien « Administration » dans le menu utilisateur). Pages producteur/acheteur
  gardées par les traits `RequiresProducerProfile`/`RequiresBuyerProfile` (renvoient vers
  l'onboarding, équivalent des middlewares `producer`/`buyer` de l'ancien espace).
- **⚠️ Ordre des middlewares (les deux panneaux)** : Laravel remonte `Authenticate` en tête
  (priorité des middlewares) — un compte suspendu, pour qui `canAccessPanel()` est faux,
  prenait donc un 403 sec au lieu d'être déconnecté avec un message. `EnsureUserIsActive`
  est placé dans `->middleware([...])` juste après `ShareErrorsFromSession` **et** déclaré
  `->persistentMiddleware()` (rejoué à chaque requête Livewire) ; `authMiddleware` =
  `[Authenticate::class]` seul. Ne pas le redescendre après `Authenticate`.
- **`EspacePage`/`EspaceResource`** (`app/Filament/Espace/Support/`) : `getUrl()` vise
  TOUJOURS le panneau `espace` par défaut (appelée depuis un e-mail, une notification, une
  page publique ou le back-office, Filament prendrait sinon le panneau courant/par défaut
  `admin`) ; `getRelativeRouteName()` retire les `{param}` du nom de route
  (`filament.espace.pages.acheteur.offres.commander`, pas `…offres.{offer}.commander`).
  Toute nouvelle page du panneau doit étendre `EspacePage`. Inversement, une URL du
  back-office appelée hors de `/admin` passe `panel: 'admin'` (`XResource::getUrl(...,
  panel: 'admin')`).
- **⚠️ Une action rendue seule (`{{ $this->xxxAction }}`) ne vérifie PAS sa visibilité** —
  bug réel (un producteur voyait « Déclarer un paiement »). Dans les vues du panneau,
  toujours `<x-espace::action :action="$this->xxxAction" />`. Les actions d'en-tête
  (`getHeaderActions()`) sont filtrées par Filament, elles.
- **Règles métier jamais dupliquées** : les écrans appellent les mêmes points d'entrée que
  l'ancien espace — `DeclarePayment`, `CreateConnectionRequest`, `SendConversationMessage`,
  `SendConnectionProposal`, `SubmitReview`, `CreateCropOrder`, `Curriculum`, transitions de
  modèle (`ConnectionRequest`/`Collaboration`/`CropOrder::…`) derrière `authorize()`. Trois
  actions extraites des anciens composants à cette phase, utilisées par les deux espaces :
  `App\Actions\PlaceShopOrder` (commande boutique, modes `online`/`on_delivery`, plafond
  de 3 commandes à la livraison ouvertes, anti-abus `delivery_strikes`, stock vérifié, une
  déclaration de paiement refusée annule la commande — transaction), `PlaceListingOrder`
  (demande sur une annonce, une seule ouverte par acheteur et par annonce) et
  `AcceptConnectionRequest` (accepter → négociation → proposition initiale éventuelle →
  confirmation).
- **Écrans** : tableau de bord (`App\Support\MemberDashboard`, mêmes chiffres que
  `Learner\Dashboard`), formations (`Catalog`, `CoursePlayer` — `?lecon=`, quiz,
  commentaires, certificat —, `Progress`, `FormationCheckout`), boutique/marketplace
  (`Marketplace`, `ShopCheckout`, `ListingCheckout`, `Orders`), communauté, profils
  producteur/acheteur, offres/besoins (`CropOfferResource`, `BuyerNeedResource` + devis
  comparés), demandes (`ProducerRequests`/`BuyerRequests`, `ConnectionRequestDetail` avec
  le chat `Espace\Livewire\Conversation` — `wire:poll.5s`, carte de proposition),
  `CollaborationDetail`, `CropOrderDetail`, `ContactOffer`/`RespondToNeed`/`OrderOffer`,
  favoris, cloche (`Espace\Livewire\NotificationBell`, render hook `TOPBAR_END`). Petits
  composants Blade anonymes `<x-espace::…>` (status, stat, stepper, order-summary,
  history, admin-banner, callout, pay-instructions, action…).
- **« Mon compte » = une seule page servie dans les DEUX panneaux** : `Espace\Pages\Account`
  (`/mon-espace/compte`), aussi enregistrée dans le back-office (`->pages([Account::class])`,
  `/admin/compte`, menu utilisateur — `shouldRegisterNavigation()` la garde hors de la
  barre latérale admin). `/mon-compte` (`AccountRedirectController`, route `account`)
  renvoie chacun vers la sienne ; l'ancien écran Livewire est sur `/mon-compte-ancien`
  (nom `account.edit` conservé pour les anciens layouts).
- **Liens** : tout lien hors des anciens espaces (e-mails, notifications, pages publiques,
  back-office Filament) pointe vers les pages du panneau (`Page::getUrl([...])`), jamais
  vers `route('learner.*')`. **Pas de `wire:navigate`** sur un lien d'une page publique
  vers le panneau (changement de mise en page complet).
- **Thèmes Vite (Tailwind v4, `@tailwindcss/vite`)** : `resources/css/filament/espace/
  theme.css` et `resources/css/filament/admin/theme.css` (les deux importent le thème de
  Filament et ajoutent leurs `@source`) — les classes Tailwind des vues sur mesure ne sont
  générées que si leur fichier est couvert par un `@source`. Tailwind ne sert qu'à ces
  deux thèmes ; les 4 mondes CSS du site n'en utilisent toujours pas.

- **Corrigé au passage** : `User::$attributes` porte maintenant les valeurs par défaut de
  la base (`role` apprenant, `status` actif, `delivery_strikes` 0). Depuis le retrait de
  `role`/`status` du `$fillable` (Phase 20), un compte créé par `User::create()` les avait
  à `null` EN MÉMOIRE — l'e-mail « nouveau membre » (`$user->role->label()`) plantait en
  silence (try/catch) et l'admin n'était jamais prévenu d'une inscription. Invisible avec
  `Mail::fake()` seul (le message n'est pas rendu) : les tests rendent désormais l'e-mail
  (`$mail->render()`).

Tests : `tests/Feature/Espace/` (`EspaceTestCase` — fixtures apprenant/producteur/acheteur/
admin/tiers —, `PagesRenderTest`, `AuthTest`, `ActionsTest`, `AccountRoutingTest`). Dans un
test Livewire d'une page du panneau : `Filament::setCurrentPanel(Filament::getPanel('espace'))`.

## Accès aux formations façon systeme.io + menu selon le profil (Phase Accès)

Retour client après la Phase Espace : « quelqu'un qui achète une formation voit trop de choses
qui n'ont rien à voir avec ce qu'il a acheté » + vérifier que l'ajout d'élèves fonctionne comme
systeme.io. Analyse faite en rendant les pages réelles, puis tout corrigé.

- **Menu et tableau de bord selon ce que le membre a VRAIMENT** : `App\Support\MemberSpaces`
  (calculé une fois par requête, `request()->attributes`, `forget()` pour invalider) décide des
  entrées de la barre latérale de « Mon espace » (`shouldRegisterNavigation()` de chaque page).
  Groupes : **Espace producteur** / **Espace acheteur** (seulement si le profil est activé),
  **Formations** (si le membre suit/a payé une formation, ou s'il n'est ni producteur ni
  acheteur), **Marketplace** (Marketplace, Mes commandes, Communauté — pour les producteurs/
  acheteurs, ou qui a déjà acheté en boutique/sur une annonce ; la communauté seulement pour
  producteurs/acheteurs), **Compte**. Les « Devenir producteur/acheteur » (+ badge « Activer »)
  ne sont **plus** dans le menu : ils vivent dans « Mon compte » (cartes existantes) et sur le
  tableau de bord d'un compte tout neuf (3 portes « Me former / Vendre / Acheter »,
  `MemberSpaces::isNewcomer()`). **On ne masque que des entrées de menu** : chaque page reste
  joignable par son adresse avec ses propres règles d'accès. Bandeau d'accueil du tableau de
  bord selon le profil (un producteur ne lit plus « reprenez votre apprentissage ») ; l'encart
  « Vous produisez ou recherchez… » est supprimé ; les événements ne s'affichent que s'il y en
  a. « Mon compte » propose « Découvrir nos formations » à qui ne voit pas le groupe Formations.
  Le bouton « Rejoindre le royaume » de l'en-tête public devient « Mon espace » pour un membre
  connecté (`site.nav.my_space`).
- **« Mes paiements »** (`Espace\Pages\MyPayments`, `/mon-espace/paiements`, groupe Formations) :
  les paiements de FORMATIONS. « Mes commandes » ne montre plus que les paiements d'achats
  (`order_id`) — tableau partagé `filament/espace/partials/payments-table.blade.php`.
- **Parcours d'achat sans page d'erreur** : la page de vente (`formations/partials/cta`) suit la
  situation réelle du visiteur (accès → « Accéder à ma formation » ; paiement en vérification →
  bouton inactif + note ; accès expiré → « Renouveler mon accès » ; sinon → achat). Bug corrigé :
  un membre connecté qui n'avait PAS acheté voyait « Accéder à ma formation » → 403.
  `formations.start` (`/formations/{slug}/commencer`) : invité → **création de compte** (plus la
  connexion) avec retour mémorisé (`url.intended`) vers le paiement ou le cours ; membre →
  directement à destination. `CoursePlayer`/`FormationCheckout` redirigent au lieu d'un 403/404
  (paiement en vérification → « Mes formations » ; à acheter/expiré → paiement ; déjà acheté →
  cours ; gratuite → cours) via `HttpResponseException` dans `mount()`. « Mes formations »
  (`Catalog`) liste aussi les formations en vérification de paiement et les accès expirés (une
  formation dépubliée reste visible pour qui la suit). `Formation::openFreeAccessFor()` : seul
  point d'ouverture d'une formation gratuite (catalogue + lecteur, ancien espace compris).
- **Décision sur un paiement = cloche ET e-mail** : `DecidePayment` envoie aussi
  `PaymentConfirmedNotification`/`PaymentRejectedNotification` (un compte « téléphone seul »
  n'avait jusque-là aucun avis). Le bouton de l'e-mail de confirmation ouvre le **cours**, plus
  le tableau de bord.
- **Types d'accès** (`enrollments.access_type`, `App\Enums\EnrollmentAccess`) — les 3 choix de
  systeme.io : **progressif** (le programme tel que configuré, valeur par défaut, donné par tout
  achat), **complet** (aucune attente d'ouverture programmée), **partiel** (seulement
  `enrollments.module_ids`). Toujours tranché par `App\Support\Curriculum::lock()` (nouveau
  verrou `partial` ; en accès séquentiel, la leçon « précédente » se cherche parmi les leçons
  ACCESSIBLES, sinon un module fermé bloquerait tout) — le verrou protège donc aussi les médias.
  `Curriculum::lockHint()` = infobulle commune aux deux lecteurs.
- **Durée d'accès** (`formations.access_days`, vide = à vie ; jamais pour une formation
  gratuite) → `enrollments.expires_at`. **« A accès » = `Enrollment::scopeActive()`** (validée ET
  non expirée) — `User::validEnrollments()`/`isEnrolledIn()` (donc `FormationPolicy::follow`),
  `Curriculum`, le tableau de bord, « Ma progression » et la commande des leçons programmées s'y
  appuient. Un accès expiré peut être racheté (`enroll` le permet) : `Enrollment::markValidated()`
  ouvre une NOUVELLE période (`access_days` à partir d'aujourd'hui) mais **ne déplace jamais
  `enrolled_at`** (= première ouverture, point de départ des leçons programmées) — un élève qui
  renouvelle ne re-attend pas ses leçons. Un achat redonne toujours un accès « progressif » complet.
- **Ajout manuel d'un élève** (`Formations\RelationManagers\EnrollmentsRelationManager`, règle
  dans `App\Actions\Admin\GrantFormationAccess`) : membre existant OU **nouveau compte créé à la
  volée** (nom + e-mail ou téléphone, via `ManageMember::create(..., sendWelcome: false)`, rôle
  apprenant forcé), type d'accès, modules (partiel — toujours filtrés sur ceux de la formation),
  fin d'accès (par défaut `access_days`), « Envoyer l'accès » (cloche
  `FormationAccessGrantedNotification` + `FormationAccessGrantedMail`, un seul e-mail qui contient
  le mot de passe temporaire d'un compte neuf). Actions de ligne : **Modifier l'accès**, **Renvoyer
  l'accès** (option nouveau mot de passe temporaire — `ManageMember::resetPassword(...,
  sendMail: false)`), retirer/rendre. Mot de passe temporaire toujours montré une fois à l'admin
  (notification persistante). Colonnes type d'accès + fin d'accès (« Illimité »/« Expiré »).
- **Leçons programmées** : `formations:notify-unlocked-lessons` ignore les accès expirés et
  « complets », filtre par modules pour un accès partiel, et envoie aussi `LessonsUnlockedMail`
  si l'élève a un e-mail (try/catch).
- **Publication** : impossible de PASSER une formation en « publiée » sans au moins une leçon
  active (`Formation::hasVisibleLessons()`, règle sur le champ statut + action « Publier » de la
  liste). Une formation déjà en ligne reste modifiable.

Tests : `tests/Feature/Espace/MemberMenuTest.php`, `tests/Feature/Espace/FormationAccessTest.php`.

## Site public unifié — un seul site, un Marché, un accueil court (Phase « Site unifié »)

Retour client : « si je vais sur marketplace j'ai l'impression d'avoir quitté le site », des
héros tous différents (certaines pages sans héros), un accueil trop long alors qu'il doit
présenter le site et renvoyer vers les vraies pages. Plan validé et appliqué tel quel
(back-office, espace membre, données et règles métier hors périmètre).

- **Un seul site** : `marketplace-layout` et `catalog-mode-tabs` supprimés ; les 5 écrans
  du Marché utilisent `public-layout`. **Le Marché = une section à onglets** :
  `<x-market-nav active="products|producers|needs|shop">` (Produits · Producteurs · Besoins
  des acheteurs · Boutique officielle `/marketplace`), posé dans l'emplacement `top` du
  bandeau des 4 pages, + bouton « Comment ça marche » qui ouvre une fenêtre (`#marketHowModal`,
  `marketplace.js` : Échap, clic dehors, piège de focus, `aria-hidden`). Le lien « Marché »
  de l'en-tête (`site.nav.connect`, `.nav-highlight`) reste allumé sur les quatre. Pied de
  page : colonne « Le Marché » dédiée.
- **Une famille de bandeaux** : `<x-page-hero>` (`resources/views/components/page-hero.blade.php`)
  sur TOUTES les pages publiques sauf l'accueil (qui garde sa grande photo plein cadre).
  Variantes `default` (pages principales : texte + photo encadrée + boutons + chiffres réels),
  `search` (catalogues : barre de recherche à la place des boutons), `detail` (fiches
  formation/produit/producteur), `compact` (Contact, textes légaux, 403/404 — sans photo).
  Fil d'Ariane commun (« Accueil » ajouté d'office, `site.crumbs`). Emplacements `top`,
  `heading` (titre HTML, ex. Événements), défaut, `actions`, `stats`, `after` (ex. compte à
  rebours des événements), `media` (ex. galerie de la fiche produit, sceau Placali). La
  section qui suit un bandeau prend `.section.after-hero` (padding réduit). Les anciens
  héros propres à chaque page (`.mkt-hero`, `.events-hero`, `.contact-hero`, `.error-page`,
  sections `.placali`/`.founder`) et leur CSS sont supprimés.
- **Accueil en 8 blocs** (`HomeController` ne charge plus que 3 formations, 3 témoignages et
  les 2 compteurs réels) : héros (boutons → `/formations` et `/produits`), bandeau
  « Ils nous distinguent », les 4 portes (piliers CMS ; liens fixes dans la vue : Formations,
  Le Marché `/produits`, Boutique officielle `/marketplace`, Placali), mission + chiffres +
  lien vers le fondateur, 3 formations + « Voir toutes les formations », **Le Marché**
  (`id="marche"`, fond sombre, compteurs §8.1, boutons Je suis producteur/acheteur, les 4
  étapes `<x-market-steps>` lues dans `marche.steps` — plus de grille de produits), 3
  témoignages + lien vers `/communaute`, appel final. Placali, fondateur, distinctions et
  boutique ne sont plus sur l'accueil, ils gardent leurs pages.
- **CMS** (`content-sections.php`) : nouvelle section **`marche`** (groupe **« Contenu du site ·
  Pages »**, nouveau — `SiteContentResource::NAV_GROUPS['pages']`) : titres/accroches des
  pages Produits/Producteurs/Besoins, titre/accroche de « Comment ça marche » et étapes
  (répéteur libre). `producteurs_section` (section « Le Marché » de l'accueil) perd
  `opportunities`/`relation_text`/`catalog_*` ; `marketplace_section` devient les titres de
  la Boutique officielle (plus d'image) ; le bouton de `placali` mène désormais à Contact
  depuis la page `/placali` (un ancien audit interdit d'y promettre une commande en ligne).
  Migration `2026_12_28_000001_restructure_public_site_content` : crée `marche` si absente
  et ne remplace un texte que s'il est encore la valeur d'origine (un texte personnalisé
  par l'équipe est gardé), écriture par instance (`save()`) pour invalider le cache.
  `placali.image_bg` n'est plus affichée nulle part (champ laissé en place).
- **Textes structurels** (jamais en dur) : `lang/{fr,en}/site.php` → `crumbs`, `market.*`
  (onglets, « Comment ça marche », compteurs `trans_choice`, badge « Producteur vérifié »),
  `home.*`, `errors.*` (403/404), `legal.pending`, `founder.*`, `placali.contact_button`,
  `footer.*`. Les pages 403/404 sont désormais traduites (repli FR si la route n'a pas
  traversé `SetLocale`).
- **Boutons** : même pilule partout sur le site public — `.btn` (vitrine) et
  `.mkt-site .mkt-btn` (contenu du Marché, rayon 999px).
- Corrigés au passage : cartes témoignages rétrécies par la marge par défaut de `<figure>`
  (`.quote{margin:0}`) ; onglets du Marché en grille 2 × 2 sous 640px.
- **Captures d'écran sans fenêtre** (outil de vérification, pas le site) : Chrome headless
  impose une largeur minimale (~500px) — pour un rendu mobile 390px, capturer la page dans
  une `<iframe>` de 390px ; un profil Chrome réutilisé peut garder une image corrompue en
  cache (portrait vide) — utiliser un profil neuf.

Tests : `tests/Feature/PublicPagesTest.php` (`test_the_market_pages_share_one_tab_bar`,
`test_every_public_page_opens_with_the_shared_page_hero`, liens du héros et des 4 portes de
l'accueil, bouton Placali → Contact), `tests/Feature/HomePageTest.php`
(`test_home_is_trimmed_to_its_presentation_blocks` — ordre des 8 blocs, sections retirées,
≤ 3 formations/témoignages, étapes du Marché), `tests/Feature/Public/ProductShowTest.php`
(en-tête/pied de page communs), `tests/Feature/RestructureSiteContentMigrationTest.php`.

## Un bandeau modifiable par page (Phase « Bandeaux »)

Demande client : « chaque page du site doit avoir un hero, modifiable dans le back-office ».
Toutes les pages publiques avaient déjà `<x-page-hero>` (Phase Site unifié), mais une partie
de leurs textes (boutons, sur-titres de secours, Contact, textes légaux, erreurs) restait
dans les vues ou dans `lang/`.

- **Une entrée par page dans Contenu du site · Pages** (depuis la Phase « Liste » : une ligne
  par page dans l'onglet « Pages du site » de la liste « Contenu du site »), dans l'ordre du menu du site :
  Page Formations (`formations_page`, nouvelle), Pages du Marché (`marche`), Page Boutique
  officielle (`marketplace_section`), Page Communauté (`communaute_page`, nouvelle), Page
  Événements (`evenements_section`), Page Placali du Roi, Page du fondateur, Distinctions
  (titres), Page Contact (`contact`, nouvelle), Textes légaux (`legal`), Pages d'erreur
  (`erreurs`, nouvelle). Les champs du bandeau sont libellés « Bandeau — … ». La destination
  d'un bouton reste fixe dans la vue, seul son texte change. Les fiches (formation, produit,
  producteur) prennent leur bandeau dans l'élément lui-même ; la page de campagne
  `/inscription/{slug}` se règle dans « Formulaires d'inscription ».
- **Accueil et page dédiée séparés** : `formations_section` (sans photo) et `communaute`
  (sur-titre + titre seulement) ne servent plus qu'aux blocs de l'accueil ; avant, ils
  pilotaient aussi les bandeaux de /formations et /communaute, si bien qu'une modification
  touchait deux endroits.
- **Secours** : dans chaque vue, un champ vide affiche le texte par défaut des fichiers de
  langue (`site.pages.*`, `site.contact.*`, `site.legal.*_title`, `site.errors.*`,
  `site.founder.formations_button`, `site.placali.contact_button`) — motif
  `filled($x[$f] ?? null) ? $x[$f] : __('…')`, jamais `??` (une chaîne vide ne déclencherait
  pas le secours).
- **`SiteContent::LANG_DEFAULTS`** (champ → clé de langue) + `SiteContent::bilingualFromLang()` :
  ces champs sont pré-remplis en français ET en anglais (entités décodées) par
  `SiteContentSeeder` et par la migration `2026_12_28_000002_add_page_hero_content`. Celle-ci
  crée les sections manquantes en RECOPIANT les textes et la photo déjà saisis dans les
  sections de l'accueil (traduction comprise), retire de l'accueil ce qui n'y est plus
  affiché, ne remplit un champ que s'il est vide, et écrit par instance (`save()`).
- **Pages d'erreur** : composant `<x-error-page code kind>` (bandeau compact, boutons dans
  l'emplacement par défaut, `rescue()` autour de la lecture CMS) pour 403, 404 et les
  nouvelles 419 (page expirée) et 429 (trop de tentatives). 500/503 restent celles de Laravel :
  elles doivent s'afficher même base de données en panne. `erreurs` n'a pas d'adresse :
  `nav.preview => null`, et `SiteContentResource::previewUrlFor()` renvoie alors `null`, ce
  qui masque le bouton « Voir sur le site ».

Tests : `tests/Feature/PageHeroContentTest.php` (chaque texte de bandeau modifié par
l'instance apparaît dans le bandeau de sa page, 33 cas ; secours si champ vide ; anglais
pré-rempli ; 419/429 dans le layout du site), `tests/Feature/PageHeroContentMigrationTest.php`,
`SiteContentResourcesTest` (aperçu par page, pas de bouton « Voir sur le site » sur les pages
d'erreur).

## Mise en relation en 4 étapes + bandeaux façon accueil (Phase « Simple »)

Retour client : « je trouve ça très sophistiqué et très long, rends-le facile et très
simple » + « fais les héros pro, comme pour l'accueil — trop de héros différents, le site
fait bizarre ». Option choisie par le client : **parcours en 4 étapes**.

### Le parcours : Demande → Discussion → Accord → Reçu (+ avis)

- **Un seul bouton « Commander »** sur chaque offre (`site.market.order_button` — fiche
  produit, fiche producteur, catalogue, cartes d'offre de « Mon espace », ancien tableau de
  bord) → `Espace\Pages\ContactOffer` (titre « Commander », bouton « Envoyer ma
  commande »), qui ouvre une `ConnectionRequest` avec discussion. Les anciens « Demander un
  devis » / « Passer une commande » / « Négocier » n'existent plus. `OrderOffer` (page) et
  la route `learner.buyer.crop-orders.create` **redirigent** vers `ContactOffer`.
- **Une seule page par affaire** : `Espace\Pages\ConnectionRequestDetail`. Stepper à 4
  étapes (`ConnectionRequest::STAGES` + `stage()` → `['index', 'terminal']`, l'accord et sa
  réception compris), une phrase « prochaine étape » (`nextStep()`), le chat, puis, une fois
  l'accord conclu, un **bouton WhatsApp vers l'autre partie** (paiement et livraison se
  règlent entre eux, hors du site), « J'ai bien reçu la marchandise » (acheteur), « Annuler
  l'accord », l'avis une fois terminé. Admin : lecture seule + « Signaler un litige » (sur
  l'accord). `CollaborationDetail` n'est plus qu'une **redirection** vers cette page (les
  anciens liens d'e-mails/notifications continuent de marcher).
- **`Collaboration` = « l'accord »** (le nom de table reste) : statuts réduits à
  `en_cours` (« Accord conclu ») / `terminee` / `litige` / `annulee`. **Retirés** : la
  déclaration/confirmation/contestation de paiement et les 4 étapes de livraison
  (`CollaborationPayment`, `CollaborationDelivery`, `CollaborationDeliveryStatus`, leurs
  events/listeners/notifications/mail `CollaborationPaymentDeclared*`/
  `CollaborationDeliveryStepMarked*`). À la place : `Collaboration::markReceived(User)`
  (acheteur seul, depuis `en_cours`) → `terminee` + `completed_at` + event
  `CollaborationReceived` → `CollaborationReceivedNotification` (cloche du producteur, pas
  d'e-mail) ; `whatsappLinkFor(User)` (partie seulement, pas une fois annulé).
  `CollaborationPolicy::markReceived` ; `Gate::before` exclut `markReceived`/`cancel` sur un
  accord (`$collaborationPartyOnly`). `CollaborationPaymentStatus` est **gardé** (utilisé par
  `CropOrderPayment`). Migration `2026_12_28_000003_simplify_collaborations` : anciens
  statuts → `en_cours` (livraison confirmée → `terminee`) ; tables
  `collaboration_payments`/`collaboration_deliveries` **gardées en archive**, plus lues.
  Les sections « Collaboration » et « Notifications » plus haut décrivent l'ancien parcours :
  ce qui concerne paiement/livraison n'est plus vrai.
- **`CropOrder` en sursis** : plus aucune commande structurée ne peut être créée
  (formulaire supprimé, `CreateCropOrder` gardé pour les tests et les commandes
  existantes). Les commandes déjà en cours restent consultables (`CropOrderDetail`, « Mes
  commandes » — sections « Anciennes commandes » affichées seulement s'il y en a, tuile
  « Anciennes commandes » du tableau de bord idem). À supprimer quand il n'y en a plus.
- **Vocabulaire** : statuts de demande « En discussion », « Proposition à valider »,
  « Accord conclu » ; tableau de bord « Accords en cours », « Mes affaires en cours » ;
  back-office « Accords conclus » (`CollaborationResource`, lien « Ouvrir l'affaire »).
- **Bugs corrigés au passage** : (1) liens WhatsApp — l'ancien code retirait le 0 initial,
  or les numéros ivoiriens ont 10 chiffres depuis 2021 et gardent ce 0 à l'international
  (+225 07…) : lien vers un mauvais numéro. Un seul helper `PhoneNumber::whatsappNumber()`/
  `whatsappUrl()`, utilisé par `Order`, `PlaceListingOrder`, `ContactMessage`,
  `RegistrationLead`, `CropOrder`, `Collaboration`. (2) « Commander » pré-remplissait le
  prix UNITAIRE comme prix TOTAL : `CropOffer::indicativeTotalFor($qty)` (palier de prix
  applicable, sinon prix indicatif × quantité).
- **« Comment ça marche »** (`marche.steps`) : les 4 étapes Commandez / Discutez /
  Mettez-vous d'accord / Confirmez la réception (seeder + migration
  `2026_12_28_000004_update_market_steps`, qui ne remplace que des étapes jamais modifiées).

### Tous les bandeaux dans le style de l'accueil

- `<x-page-hero>` : **grande photo plein cadre + même voile sombre (`.hero-scrim`) + texte
  clair ancré en bas**, sur TOUTES les pages (plus de photo encadrée ni de fond crème). La
  variante ne change que la hauteur/la taille du titre (`default`, `detail`, `search`,
  `compact`). Sans photo, une photo du site par défaut. Emplacements : `top`, `heading`,
  défaut, `actions`, `stats`, `after`, **`background`** (remplace la photo — galerie de la
  fiche produit, dont les vignettes dans `after` changent la photo de fond) et **`aside`**
  (élément décoratif à droite, masqué sur mobile — sachet + sceau du Placali). L'ancien
  emplacement `media` n'existe plus. Boutons `.btn.ghost`, pastilles de filtre, fil
  d'Ariane, chiffres et infos clés ont leur version claire sous `.page-hero`.
- **Nouvelles photos de fond modifiables** (Contenu du site · Pages) : `marche.products_image`
  / `producers_image` / `needs_image`, `marketplace_section.image`, `contact.image`,
  `legal.image` (les 3 pages), `erreurs.image` ; `placali.image_bg` est de nouveau affichée
  (fond du bandeau), `image_product` = le sachet à droite. Photos par défaut dans le seeder
  et la migration `2026_12_28_000005_add_page_hero_images` (seulement si le champ est vide).

Tests : `tests/Feature/Espace/FourStepJourneyTest.php` (étapes, WhatsApp après l'accord,
prix total pré-rempli, paliers), `tests/Feature/Connect/CollaborationTest.php` (réécrit :
réception, WhatsApp, admin jamais à la place d'une partie), `tests/Unit/PhoneNumberTest.php`
(format WhatsApp), `tests/Feature/MarketStepsMigrationTest.php`,
`tests/Feature/PageHeroImagesTest.php`.

## Refonte visuelle « Terre & prestige » (Phase « Design »)

Retour client : « moi j'aime pas trop ce que je vois » (polices, couleurs, animations). Trois
maquettes montrées (A « Terre royale », B « Agritech moderne », C « Prestige ») ; consigne :
« prenez les bonnes choses ». Mélange appliqué — aucune donnée, route ni règle métier touchée.

- **Typographie** : retour de **Fraunces** pour les grands titres (`h1`/`h2`, titres des
  piliers, chiffres, citations, prix, nom de marque), **Plus Jakarta Sans** pour tout le reste
  (texte, boutons, menus, titres de cartes). Variables `--serif`/`--sans` dans `vitrine.css`.
  Le lien Google Fonts de `public-layout` ne charge plus que ces deux familles (Manrope retiré).
  L'italique `<em>` saisi dans le CMS ressort en doré dans les bandeaux.
- **Couleurs** (`vitrine.css` `:root`) : fond de page plus clair (`--cream:#faf6ec`), cartes
  blanches (`--paper:#fff`), sections alternées `.section.tint` (`--tint`). **`--gold-ink`
  (#8a5f14)** pour tout TEXTE doré sur fond clair (sur-titres, libellés) — le doré d'origine
  `--gold` ne fait que 2,5:1 sur fond clair ; il reste pour boutons/filets/texte sur fond
  sombre. Sur fond sombre les chiffres et `<em>` utilisent `#e9c46a`.
- **Signature « pagne »** (`--pagne`, bandes terre/or/vert) : sous le bandeau de l'accueil et
  de chaque `<x-page-hero>` (`::after`), en haut du pied de page (`::before`, retiré quand la
  page n'est faite que du bandeau) et en miniature devant chaque sur-titre (`.eyebrow::before`).
  Ne pas l'utiliser ailleurs : elle doit rester un repère.
- **Cartes** (`.pillar`, `.course`, `.offer`, `.quote`, `.event-row`, et `.mkt-site
  .mkt-product-card`/`.mkt-supplier-card` dans `marketplace.css`) : blanches, rayon ~20-22px,
  ombre douce `--shadow-sm`, se soulèvent au survol et leur photo zoome. Toute la carte
  pilier est cliquable (lien étendu). Rien de tout ça sous `prefers-reduced-motion`.
- **En-tête** : transparent (léger dégradé sombre) au-dessus d'un bandeau photo
  (`body:has(.hero,.page-hero)`), plein dès qu'on fait défiler — reste plein sans `:has()`.
  Toute nouvelle page publique doit donc commencer par un bandeau sombre.
- **Animations** : la frappe du titre de l'accueil (`typeHero`, demande explicite d'origine)
  ne tape plus qu'**une fois** (plus de boucle effacer/retaper toutes les 2 s, qui rendait le
  titre illisible) ; `aria-label` garde le titre complet pour les lecteurs d'écran. Photo des
  bandeaux qui recule doucement à l'arrivée, texte des bandeaux en cascade, cartes des grilles
  qui arrivent l'une après l'autre (`.reveal.stagger`, animation en remplissage `backwards`
  pour ne pas bloquer le survol). Tout est coupé sous `prefers-reduced-motion`.
- **Espacements** : `--section` réduit (clamp 3,75 → 6,5rem), textes des cartes agrandis.
- **Panneaux Filament** (admin + Mon espace) : `App\Filament\Support\BrandColors::primary()`
  remplace `Color::hex('#2f7a41')` — Filament recalculait la gamme et le vert des boutons
  sortait plus clair et plus « fluo » que celui du site ; la nuance 600 est maintenant
  exactement `--leaf`. `filament-admin.css` (chargé par les deux panneaux) : titres de page et
  nom de marque en Fraunces, pages de connexion/inscription sur fond crème avec la bande
  pagne en haut de la carte.
- Corrigé au passage : sous `prefers-reduced-motion`, les noms du bandeau « Ils nous
  distinguent » se collaient (`.marquee` sans `gap`).
- **Visionneuse du sachet de Placali** (demande client : « voir tous les côtés du produit »)
  — emplacement `aside` du bandeau de `/placali` : les photos du sachet sous plusieurs
  angles, empilées ; on passe de l'une à l'autre par une rotation 3D (`rotateY`, sens
  `--pv-dir`) comme si on tournait le sachet dans la main, + léger basculement qui suit la
  souris. Vignettes, flèches, flèches du clavier, glisser du doigt ; rotation automatique
  toutes les 4,5 s (pause au survol/focus/onglet caché, arrêtée dès que le visiteur prend la
  main, jamais sous `prefers-reduced-motion` où ce n'est plus qu'un fondu). La légende n'est
  annoncée aux lecteurs d'écran (`aria-live`) qu'après une action du visiteur. Code :
  `[data-product-viewer]` dans `vitrine.js`, `.product-viewer`/`.pv-*` dans `vitrine.css`.
  Photos = **répéteur CMS `placali.views`** (nom de la vue + photo, ordre = ordre
  d'affichage), qui remplace l'ancien champ unique `image_product` (encore lu en secours si
  aucune vue). Migration `2026_12_28_000006_add_placali_product_views` : 3 vues par défaut
  (Face avant / En main / Au champ — les seules photos du sachet livrées), une photo du
  sachet déjà téléversée devient la 1re vue ; ne touche pas des vues déjà saisies. Pour le
  vrai effet « tous les côtés », l'équipe doit ajouter des photos du dos et des côtés. Le
  composant `<x-page-hero>` ne met plus `aria-hidden` sur `aside` (contenu interactif) et
  l'affiche sous le texte sur mobile au lieu de le masquer.
- **Dos du sachet + fiche produit** (à partir de la photo de l'étiquette du dos fournie par
  le client) : vue **« Dos »** (`img/placali-dos.jpg`) insérée après « Face avant » — c'est
  un **montage** (photo de face retournée, étiquette du dos posée en perspective à la place
  de celle de devant), à remplacer par une vraie photo du dos quand l'équipe en a une. Le
  texte de l'étiquette, illisible sur une petite photo, est repris en **fiche produit** sous
  le bandeau (`#fiche`, `.placali-info*` dans `vitrine.css`) : champs CMS `placali.
  info_eyebrow`/`info_title`/`description`/`ingredients` (liste)/`conservation`/`origin`/
  `prep_title`/`prep_steps` (liste)/`water`, intitulés « Fiche produit — … » ; chaque bloc
  vide est masqué, toute la fiche l'est si description ET étapes sont vides. Intitulés fixes
  (Ingrédients, Conservation, Origine, Quantité d'eau) dans `site.placali.*`. Le téléphone et
  les logos partenaires de l'étiquette ne sont volontairement pas repris. Migration
  `2026_12_28_000007_add_placali_back_and_product_sheet` : remplit la fiche en FR + EN
  champ par champ si vide, et n'insère « Dos » que si les vues 2 et 3 sont encore celles
  d'origine (comparées par **nom de fichier** : un enregistrement dans le back-office recopie
  `img/…` en `storage/site-content/seed-…-<nom>`).
- **Sachet en 3D, construit avec Blender** (demande client : « que ça marche avec Blender +
  Claude », comme les sachets animés vus sur TikTok) — une vue **« En 3D »** en tête de la
  visionneuse de `/placali`, avant les photos du CMS : le vrai modèle du sachet, que le
  visiteur fait tourner du doigt/à la souris (avec élan) ou aux flèches gauche/droite quand
  il a le focus ; sinon il tourne lentement en flottant (ombre au sol qui suit,
  `--pv-lift`). Sous `prefers-reduced-motion` : ni rotation automatique, ni flottement, ni
  élan. Tant que la vue 3D existe, la visionneuse ne change plus de vue toute seule et
  glisser tourne le sachet au lieu de changer de photo.
  - **Modèle** : `public/models/placali-du-roi.glb` (≈ 1 Mo, textures JPEG intégrées) +
    **affiche** `placali-du-roi.webp` (rendu Blender, même cadrage que la caméra 3D :
    montrée pendant le chargement, et seule si le navigateur n'a pas de WebGL2 ou si le
    chargement échoue — la visionneuse retrouve alors son défilement de photos). Réglage
    `config/media.php` → `placali_model`/`placali_model_poster` ; la vue n'apparaît que si
    le fichier existe (vider le réglage la retire). C'est un **fichier livré avec le site**,
    pas un contenu du CMS — les photos, elles, restent dans Contenu du site.
  - **Sources versionnées** dans `resources/3d/placali/` (`build_pouch.py` + `tex-front.jpg`/
    `tex-back.jpg` + `README.md`) : tout est généré par script (`blender -b
    --factory-startup -P resources/3d/placali/build_pouch.py -- <sortie> glb stills
    turntable`), reproductible à l'octet près ; le README explique comment changer
    l'étiquette et refaire l'affiche (recadrage `ZOOM` 1,15). Le même script produit les
    rendus PNG transparents et la vidéo 360° (`placali-du-roi-360.mp4`) pour les réseaux.
  - **three.js** (`npm`, dépendance comme Leaflet) chargé par **import dynamique**
    (`resources/js/product-3d.js`, morceau séparé d'environ 160 Ko compressés) seulement si
    `[data-product-3d]` est dans la page et après l'événement `load` — jamais sur les autres
    pages. Boucle d'affichage arrêtée hors écran, onglet caché ou vue 3D non active ;
    nettoyage WebGL si la page est quittée.
  - **CSP** : `connect-src 'self' blob:` (au lieu de `'self'`) — `GLTFLoader` lit les images
    intégrées au modèle par `fetch()` sur une adresse `blob:` créée par la page elle-même.
    Rien d'autre n'a changé dans la CSP.
  - Vérifier en vrai : Chrome sans fenêtre n'a pas de carte graphique (rendu logiciel
    SwiftShader, `--use-angle=swiftshader --enable-unsafe-swiftshader`) → le modèle y met
    ~15 s à s'afficher (≈ 1 s sur un vrai téléphone ou ordinateur) ; attendre ~30 s avant
    la capture.

## « Contenu du site » en liste : modifier, masquer, ajouter (Phase « Liste »)

Demande client : « les contenus du site devraient être en liste, comme ça je peux modifier,
masquer du site ou encore ajouter d'autres ». Avant : une entrée de menu par section
(~22 entrées dans 3 groupes), chacune ouvrant un formulaire ; impossible de masquer quoi que
ce soit, d'ajouter un bloc, ou de changer le nombre de cartes/chiffres (répéteurs « fixes »).

- **Une seule entrée de menu**, « Pages & blocs » (groupe « Contenu du site », avec les
  listes Témoignages/Distinctions/Partenaires/Événements/Communauté). La liste
  (`ListSiteContents`) a 3 onglets (`SiteContentResource::TABS`) : **Accueil**, **Pages du
  site** (colonne Page), **Réglages généraux** (SEO, en-tête, pied de page, pages
  d'erreur). Chaque ligne : interrupteur **« Affiché »**, Modifier, Voir sur le site ;
  Supprimer pour un bloc ajouté seulement. Une ligne masquée est grisée.
- **Colonnes ajoutées à `site_contents`** (migration `2026_12_28_000008_add_layout_columns_to_site_contents`) :
  `page` (`SiteContent::PAGES`), `kind` (`section` = prévu par le site, schéma dans
  content-sections.php ; `bloc` = bloc libre, clé `bloc-…`, schéma
  `SiteContent::blockSchema()`), `is_visible`, `placement` (bloc libre hors accueil : `top`
  sous le bandeau / `bottom` en bas de page). `position` = ordre dans la liste ; sur l'accueil
  c'est l'ordre de la page. La migration donne à chaque section sa page et sa position par
  défaut (`SiteContent::defaultPage()`/`defaultPosition()`, l'ordre du site ne bouge pas).
- **Qui peut être masqué** : seules les sections marquées `hideable` dans le schéma
  (bandeau « Ils nous distinguent », portes, raison d'être, chiffres, sections Formations /
  Le Marché / Communauté de l'accueil, appel à l'action, distinctions de la page du
  fondateur) et les blocs libres. Jamais un bandeau de page, l'en-tête, le pied de page ni
  un réglage. Garde-fou dans `SiteContent::booted()` (`saving`), quel que soit le chemin
  d'écriture, et interrupteur désactivé côté serveur dans la liste. Masquer ne perd rien :
  le contenu reste en base.
- **Ordre de l'accueil** : bouton « Changer l'ordre » de l'onglet Accueil seulement
  (`reorderable` conditionnel) ; le glisser-déposer de Filament écrit en masse, donc
  `afterReordering` appelle `SiteContent::normalizeHomeOrder()`, qui renumérote 10, 20, 30…
  par l'instance (cache vidé) et remet le bandeau principal en tête. `home.blade.php` n'est
  plus qu'une boucle : bandeau principal, puis `SiteContent::homeLayout()` (blocs affichés
  dans l'ordre, sections ET blocs libres) ; chaque section = `resources/views/home/sections/{clé}.blade.php`.
- **« Ajouter un bloc »** (page, emplacement, titre → `SiteContent::createBlock()`, puis la
  page d'édition) : sur-titre, titre, texte riche, photo à gauche/droite, fond clair / crème /
  vert foncé, bouton vers une page du site (`SiteContent::LINK_TARGETS`) ou « Autre
  adresse » (`/chemin` ou `http(s)://…` seulement : règle `regex` du champ ET
  `SiteContent::safeUrl()`/`linkUrl()` à l'affichage — jamais `javascript:`, jamais
  `//autre-site`). Sur l'accueil, un nouveau bloc se range juste avant l'appel à l'action.
  Changer la page d'un bloc le range à la fin de sa nouvelle page (`SiteContent::moveBlock()`).
  Supprimer un bloc supprime sa photo téléversée. Affichage : `<x-custom-block>` (texte
  re-nettoyé à l'affichage), `<x-custom-blocks page placement>` posé sous le bandeau et en
  bas de page de Formations, Produits, Producteurs, Besoins, Boutique officielle, Communauté,
  Événements, Placali, fondateur, Contact (`:reveal="false"` dans les 3 pages Livewire :
  l'animation d'apparition ajoute une classe côté navigateur qu'un rafraîchissement Livewire
  retirerait). CSS `.custom-block*` dans `vitrine.css`.
- **Éléments de liste** (répéteurs) : ajoutables, supprimables, réordonnables (glisser ou
  flèches), plafonnés (`max` du schéma : 8 cartes, 6 chiffres, 8 étapes, 12 vues), et chacun
  a sa case « Affiché sur le site » (clé `visible`, filtrée par `SiteContent::payload()`).
  Les **portes de l'accueil** ont maintenant leur page de destination (`link`) et le texte
  de leur lien (`link_label`) — avant, fixés dans la vue selon le rang de la carte, ce qui
  rendait impossible d'en ajouter/réordonner une ; la migration les a remplis rang par rang
  (un lien déjà choisi n'est jamais remplacé), la vue garde l'ancien lien par rang en secours.
- **Champs « liste »** (menu, ligne de confiance, mentions, atouts, ingrédients, étapes de
  préparation) : un tableau Français | English, une ligne par entrée, au lieu de deux zones
  « une entrée par ligne ». Stockage inchangé (`{"fr": [...], "en": [...]}`, colonnes
  alignées) ; `SiteContent::localizeList()` reprend désormais le français **ligne par
  ligne** quand une traduction manque (avant : liste anglaise entière ou rien).
- **Nouveaux types de champ du schéma** : `link` (une page du site), `url` (adresse
  saisie), `select` (choix fixe) — valeurs simples, jamais traduites. L'ancien back-office
  (`cms-field.blade.php`) sait les afficher.
- **Corrigés au passage** : (1) les liens « Modifier » de l'ancienne liste pointaient vers
  `/admin/contenu/{id}` alors que la page d'édition est liée par `key` → 404 ;
  `SiteContent::getRouteKeyName()` = `key`. (2) La CSP bloquait le « worker » que le champ
  photo de Filament (FilePond) crée depuis une adresse `blob:` pour l'aperçu → ajout de
  `worker-src 'self' blob:` (`SecurityHeaders`, testé dans `HardeningTest`). (3) Le titre
  de la liste s'affichait « Contenu Du Site » (`$hasTitleCaseModelLabel = false`).

Tests : `tests/Feature/Filament/SiteContentResourcesTest.php` (menu unique, onglets,
masquer/afficher et effet sur le site, bandeau jamais masquable, glisser-déposer → ordre de
l'accueil, réordonnancement seulement sur l'onglet Accueil, ajout d'un bloc avant l'appel à
l'action, bloc complet sur sa page, adresse du bouton refusée si dangereuse, bloc masqué /
déplacé / supprimé avec sa photo, seuls les blocs se suppriment, éléments ajoutés / masqués /
plafonnés, listes ligne par ligne avec repli FR, portes vers la page choisie),
`tests/Feature/SiteContentLayoutMigrationTest.php`.

## Sécurisation du site (Phase « Sécurité »)

Demande client : « sécurise le site ». Audit complet (routes et protections, configuration,
envois de fichiers, HTML affiché, SQL, droits d'accès, redirections, dépendances), puis
correctifs. Rien trouvé côté SQL (tout est lié par paramètres), droits d'accès des espaces
(chaque page revérifie la propriété, modèles Livewire verrouillés) ni `composer audit`.

- **Photos : jamais de SVG** — `FileUpload::image()` de Filament accepte `image/*`, donc le
  SVG (qui peut contenir du script, exécuté sur le domaine du site si on ouvre le fichier).
  Tous les champs photo des deux panneaux : `->image()->acceptedFileTypes(Uploads::IMAGE_TYPES)`
  (`App\Support\Uploads`, jpeg/png/webp/gif). **Tout nouveau champ photo doit faire de même.**
  La règle `image` de Laravel (ancien back-office) refuse déjà le SVG. `svg` retiré aussi des
  `preview_mimes` de Livewire.
- **Fichiers en cours d'envoi sur le disque PRIVÉ** — `config/livewire.php`
  `temporary_file_upload.disk` = `local` par défaut : avant, le disque par défaut
  (`FILESYSTEM_DISK=public`) gardait captures de paiement et vidéos de leçon lisibles à
  `/storage/livewire-tmp/…` jusqu'à leur enregistrement (24 h si abandonnées). **En
  production : supprimer le dossier `storage/app/public/livewire-tmp`** (plus nettoyé
  automatiquement depuis le changement de disque).
- **Disque privé servi seulement par lien signé** — `filesystems.disks.local.serve = true`
  (routes `storage/{path}` GET/PUT) : vérifié dans le code de Laravel, ces routes exigent une
  signature (créée par l'application, 5 min) ; elles servent aux aperçus Filament des vidéos
  de leçon. Ne pas passer ce disque en `visibility => public`.
- **Recopie des photos d'exemple** (`img/...`) : `Uploads::bundledImage()` (chemin réel
  contrôlé sous `public/img`) — `img/../../.env` aurait recopié la configuration dans un
  dossier public depuis l'état du formulaire (`EditSiteContent`, `ManagesPublicFiles`).
- **HTML du back-office re-nettoyé à l'affichage** (`Str::sanitizeHtml`) : textes légaux,
  titre du bandeau d'accueil (`title_html`), titre de /evenements — l'ancien back-office
  enregistrait ce HTML tel quel. Tout texte saisi par les visiteurs reste échappé (`{{ }}`).
- **Domaine de confiance** (`bootstrap/app.php`, `trustHosts`) : en production, un en-tête
  Host qui n'est pas celui d'APP_URL (avec ou sans « www », sous-domaines compris) est refusé
  — sinon les liens des e-mails (mot de passe oublié) pouvaient pointer vers un autre site.
  **APP_URL doit donc être exact en production.** Sans effet en local et en test.
- **Proxy de l'hébergeur** : `config/trustedproxy.php` (`TRUSTED_PROXIES`, vide = aucun).
  À renseigner derrière Cloudflare / un équilibreur, sinon HTTPS n'est pas reconnu (pas de
  HSTS) et toutes les limites de tentatives visent l'adresse du proxy.
- **Cookie de session « Secure »** par défaut dès qu'APP_URL est en `https://`
  (`config/session.php`).
- **Mot de passe changé = autres appareils déconnectés partout** :
  `$middleware->authenticateSessions()` (les panneaux avaient déjà `AuthenticateSession`,
  les routes du site — vidéos, preuves — non). « Changer le mot de passe » de « Mon compte »
  limité à 5 essais/min.
- **Limites de tentatives** : les POST historiques `register`, `forgot-password`,
  `reset-password`, `confirm-password`, `PUT password` ont désormais `throttle:6,1,<usage>`.
  ⚠️ Sans 3ᵉ paramètre, toutes les routes `throttle:6,1` d'un même visiteur partagent UN
  compteur (clé = IP ou id du compte) — contact, infolettre et inscription de campagne le
  partagent encore (existant, gardé tel quel).
- **Retour après changement de langue** (`locale.switch`) : seulement vers une page de ce
  site (la page précédente vient du Referer, qu'un autre site peut choisir), sinon l'accueil.
- **Fichiers servis par Laravel** (`SecurityHeaders`) : nosniff + `X-Frame-Options` aussi sur
  les réponses `Content-Disposition`. **`public/.htaccess`** (Apache) : fichiers cachés
  refusés (sauf `/.well-known`), aucun script exécutable sous `/storage`, nosniff sur les
  fichiers statiques, SVG servis avec une CSP `sandbox`. Sur Nginx, reprendre ces règles
  dans la configuration du serveur (`.htaccess` y est ignoré).
- **Connexion en deux étapes (administrateurs, facultative)** : application
  d'authentification (Google/Microsoft Authenticator), fournie par Filament
  (`AppAuthentication`, codes de secours) — `pragmarx/google2fa` et `chillerlan/php-qrcode`
  étaient déjà installés, aucun paquet ajouté. Déclarée sur les DEUX panneaux (la connexion
  passe toujours par la page de « Mon espace », qui demande le code) ; bloc « Connexion en
  deux étapes » dans « Mon compte » pour les admins seulement (activer / désactiver /
  nouveaux codes de secours, mot de passe actuel demandé). Colonnes
  `users.app_authentication_secret` / `app_authentication_recovery_codes` (chiffrées par
  APP_KEY, masquées dans `toArray()`, migration `2026_12_28_000009`). **Aucun autre chemin
  de connexion ne s'en passe** : `GoogleController` et l'ancien `LoginRequest` (désormais
  `Auth::validate()` puis `Auth::login()`) refusent un compte protégé
  (`User::hasTwoFactorLogin()`) et renvoient vers la page de connexion. Tout nouveau point
  de connexion doit faire de même.
- **Dépendances** : `composer audit` propre ; `npm audit fix` (es-toolkit, ws — outils de
  développement, jamais envoyés au navigateur ; Vite 8.4 au passage).
- **Laissé tel quel, volontairement** : `script-src 'unsafe-inline' 'unsafe-eval'` (requis
  par Livewire/Alpine) ; `currentLessonId` du lecteur de cours non verrouillé (`#[Url]` +
  retour navigateur), chaque usage repasse par `Curriculum` ; recherches publiques non
  plafonnées en longueur (lecture seule, requêtes liées).

**Avant la mise en ligne** : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` exact en
`https://`, `LOG_LEVEL=warning` ou plus, `TRUSTED_PROXIES` si proxy, `php artisan migrate`,
supprimer `storage/app/public/livewire-tmp`, `php artisan config:cache route:cache`.

Tests : `tests/Feature/Espace/UploadSecurityTest.php` (SVG refusé, photo normale acceptée,
disque privé des envois), `tests/Feature/Espace/TwoFactorLoginTest.php` (mot de passe seul
insuffisant, bon / mauvais code, ancien formulaire, secret chiffré, bloc réservé aux
admins), `GoogleLoginTest::test_google_cannot_skip_the_login_code_of_a_protected_account`,
`HardeningTest` (en-têtes des fichiers servis, domaine de confiance, limites des anciens
formulaires, HTML re-nettoyé, `bundledImage`), `LocaleSwitchTest`
(`test_locale_switch_returns_to_the_page_of_this_site_only`).

## Guides d'utilisation (PDF)

`docs/guides/` : 4 guides illustrés destinés à l'équipe et aux membres (administrateur,
apprenant, producteur, acheteur). Captures faites sur une base séparée à données fictives
(`GuideDemoSeeder`, qui refuse toute base dont le nom ne contient pas « guide »). À refaire
quand les écrans décrits changent.

**⚠️ `@js(...)` n'est PAS compilé dans un attribut de composant Blade** (`<x-filament::button
wire:click="… @js(…)">`) : le texte part tel quel et le clic ne fait rien. C'était le cas de
11 boutons du constructeur de programme (dont « + Leçon »), invisible en test car `callAction()`
ne passe pas par le bouton. Utiliser `{{ Js::from(…) }}` — couvert par
`FormationResourceTest::test_the_curriculum_buttons_carry_a_working_click`.

## Gotcha environnement

`NODE_ENV=production` peut être défini globalement → `npm install` saute les devDependencies.
Toujours : `NODE_ENV=development npm install --include=dev` puis `npm run build`.

Socialite / phpseclib ne s'installent pas ici (l'antivirus Windows verrouille l'extraction).
La connexion Google est donc implémentée à la main (`App\Services\GoogleOAuth` + `Http::`).

## Tests

`php artisan test` — 1013 verts (fin de la Phase « Sécurité » — `UploadSecurityTest`, `TwoFactorLoginTest`, `HardeningTest`). Vitrine + contact : `HomePageTest`, `ContactFormTest`
(dont carte de contact pilotée par le CMS — affichée/masquée selon `map_lat`/`map_lng`).
États vides + page 404 des pages publiques : `tests/Feature/PublicEmptyStatesTest.php`
(délibérément séparé de `PublicPagesTest` — base non seedée par `DemoSeeder`, pour ne pas
avoir à supprimer des formations/offres/témoignages après coup).
Back-office : `tests/Feature/Admin/`. Espace apprenant : `tests/Feature/Learner/`.
Paiement / anti-fraude : `tests/Feature/Payment/`. Comptes : `tests/Feature/Account/`,
`tests/Feature/Admin/MembersTest.php`, `tests/Feature/Auth/GoogleLoginTest.php`. Connexion
e-mail/téléphone : `tests/Feature/Auth/AuthenticationTest.php`, `tests/Feature/Auth/RegistrationTest.php`.
Durcissement : `tests/Feature/HardeningTest.php`. Média de leçon :
`tests/Feature/Admin/LessonMediaTest.php` (lien YouTube, upload privé gardé, PDF joint gardé,
suppression → fichiers effacés, leçon document). Formulaires d'inscription :
`RegistrationFormTest` (page publique, honeypot, notification e-mail, compte à rebours « premiers
inscrits », option de réservation à acompte réduit), `tests/Feature/Admin/RegistrationFormsTest.php`
(liste), `tests/Feature/Admin/RegistrationFormBuilderTest.php` (page dédiée, éditeur de points,
aperçu, échéance/acompte), `tests/Feature/Admin/RegistrationLeadsTest.php`. CMS :
`tests/Feature/Admin/ContentManagerTest.php` (invalidation du cache à l'enregistrement, upload/
suppression d'image, témoignages, repli FR/EN du contenu bilingue). Langue de la vitrine :
`tests/Feature/LocaleSwitchTest.php`. Espaces producteur / acheteur :
`tests/Feature/Producer/ProfileTest.php`, `tests/Feature/Buyer/ProfileTest.php` (activation,
édition, unicité par utilisateur, logo, `verified_at`/`verified_by` non modifiables, nav/CTA
selon l'état d'activation, cumul apprenant + producteur + acheteur). Offres producteur :
`tests/Feature/Producer/OffersTest.php` (création, validation quantité/prix, upload/suppression
de photos, plafond de 5 photos, propriété (policy), liste filtrée par producteur, bascule de
disponibilité, suppression, middleware `producer` sur les routes d'offres, nav). Besoins
acheteur : `tests/Feature/Buyer/NeedsTest.php` (publication, validation quantité/fréquence/
budget, édition, propriété (policy), liste filtrée par acheteur, suppression, middleware
`buyer` sur les routes de besoins, nav, commande `needs:expire-outdated`). Catalogues publics :
`tests/Feature/PublicMarketplaceTest.php` (`/producteurs`/`/besoins` — visibilité selon statut
publié/disponible/ouvert et compte suspendu, badge vérifié, filtres, pagination, aucune
coordonnée personnelle exposée, CTA + liens sur la page d'accueil). Mise en relation :
`tests/Feature/Connect/ConnectionRequestTest.php` — création (offre et besoin, exactement une
cible, anti-auto-mise-en-relation, anti-doublon d'une demande ouverte, ré-ouverture possible
après refus), cycle complet jusqu'à `collaboration_confirmee`, chaque transition testée à la
fois autorisée (bon acteur/bon statut) ET refusée (mauvais acteur, tiers, mauvais statut,
no-op idempotent), policy d'accès à l'écran de détail, aucune coordonnée personnelle affichée.
Messagerie : `tests/Unit/ContactDetectionTest.php` (détection pure — formats de téléphone,
e-mail, liens WhatsApp/Facebook/Instagram, tournures françaises, aucun faux positif sur un
message ordinaire, masquage sans toucher au reste du texte) et `tests/Feature/Connect/
MessagingTest.php` (échange entre les deux parties, conversation créée à la volée au premier
message, tiers et admin ne peuvent jamais écrire — admin lecture seule uniquement, texte
non masqué pour lui —, numéro de téléphone masqué à l'affichage mais conservé en clair en
base, jamais de blocage d'un message signalé, échappement HTML, compteur de signalements et
badge de modération au-delà du seuil). Collaboration : `tests/Feature/Connect/
CollaborationTest.php` — création automatique (+ idempotence) à la confirmation de la
demande via le vrai composant Livewire, cycle complet `en_cours` → `terminee` (paiement
déclaré/confirmé, 4 étapes de livraison sans saut possible), contestation d'un paiement
(retour à `en_cours`, pas litige), annulation limitée à `en_cours`, litige réservé à
l'admin et jamais à une partie, **l'admin ne peut jamais déclarer/confirmer/annuler à la
place d'une partie même si `Gate::before` bypasserait normalement** (double vérification
policy + garde-fou modèle), avertissement légal affiché, aucune coordonnée personnelle
exposée. Évaluations : `tests/Feature/Connect/ReviewTest.php` — impossible avant
`terminee`, direction/critères corrects selon qui note qui, une seule fois par partie,
tiers et admin ne peuvent jamais noter, moyenne/compteur du producteur mis à jour
uniquement par les avis reçus (pas ceux déposés), affichage + filtre par note sur le
catalogue public, aucune coordonnée personnelle exposée. Vérification producteur :
couverte par `tests/Feature/Admin/ConnectProducersTest.php` (voir Phase 10 plus bas —
l'ancien `ProducerVerificationTest.php` a été supprimé, fusionné dedans, pas doublé).
Notifications : `tests/Feature/Connect/NotificationsTest.php` — chacun des 8 événements
couverts crée la bonne `DatabaseNotification` pour le bon destinataire (celui qui n'a pas
agi, jamais l'auteur de l'action ni un tiers), les 3 événements à fort enjeu partent aussi
par e-mail (classe Mail correcte, bon destinataire), un SMTP en échec ne bloque jamais la
transition métier sous-jacente, aucun e-mail n'expose la coordonnée personnelle de l'autre
partie, et la cloche (`NotificationBell`) reflète le compteur non lu, marque une
notification (ou toutes) comme lue, et ne laisse jamais un utilisateur marquer comme lue
la notification d'un autre.
Supervision admin de la mise en relation (Phase 10) : `tests/Feature/Admin/
ConnectProducersTest.php` (liste + recherche + vérification/révocation depuis la liste ET
la fiche détail, badge public, accès réservé à l'admin — fusionne et remplace l'ancien
`ProducerVerificationTest.php`), `ConnectBuyersTest.php` (liste + recherche, suspension/
réactivation, garde-fous anti-auto-suspension, filtre suspendus), `ConnectCropOffersTest.php`/
`ConnectBuyerNeedsTest.php` (liste + recherche + filtre par statut, archivage/restauration
ou fermeture/réouverture), `ConnectConnectionRequestsTest.php` (supervision passive —
liste + filtre + lien vers l'écran partagé, aucune action de mutation, admin peut ouvrir le
détail en lecture), `ConnectCollaborationsTest.php` (onglet litiges par défaut, valeur
estimée avec repli sur le prix indicatif, résolution d'un litige — validation du motif,
no-op hors litige, refusée à une partie, journalisée), `ConnectStatsTest.php` (compteurs
plateforme, volume estimé excluant les collaborations annulées, accès réservé à l'admin).
Revue de clôture V1 (Phase 11) : pas de fichier dédié — densification des fichiers
existants (voir § Revue de clôture ci-dessus pour le détail des branches de refus
ajoutées à `ConnectionRequestTest`/`CollaborationTest`/`PaymentVerificationTest`/
`ConnectProducersTest`/`ProductOrderTest`/`MessagesTest`), plus le nouveau garde-fou
`Connect\Conversation` testé dans `MessagingTest::test_a_third_party_cannot_view_the_
composer_or_send` (un tiers qui atteint le composant ne voit plus le contenu des
messages), les 5 nouveaux rate limits testés dans `Producer\ProfileTest`/
`Buyer\ProfileTest`/`Producer\OffersTest`/`Buyer\NeedsTest`/`Connect\ReviewTest`
(`test_saving_*_is_rate_limited`/`test_submitting_a_review_is_rate_limited`),
l'indicateur communauté testé dans `HomePageTest` (affiché avec les vraies données,
masqué tant qu'elles sont à zéro), et la mention légale à l'activation testée dans
`Producer\ProfileTest`/`Buyer\ProfileTest` (`test_activation_is_blocked_without_
accepting_the_terms`) + les pages `/mentions-legales`/`/politique-de-confidentialite`
testées dans `PublicPagesTest` (message d'attente tant que le CMS est vide, contenu
réel une fois rempli, liens du pied de page).

## Ne pas faire

- Ne pas exécuter `DemoSeeder` en production (il ne tourne qu'en `local`/`testing`).
- Ne pas mettre de contenu éditorial en dur dans les Blade — passer par `SiteContent`.
