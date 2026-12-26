# Le Roi du Manioc — Application

Reconstruction en Laravel de la maquette (`../index.html` + `../tableau-de-bord.html`).
Voir la **feuille de route** (9 phases) pour le plan complet.

- **Laravel** 13 · **PHP** 8.3 · **MySQL** 8
- **Front** : Blade + Livewire 4 (Vite, CSS maison)
- **Back-office** : Filament 5 sur `/admin` (l'ancien back-office Livewire reste sur `/admin-ancien`
  le temps de la validation client)
- **Espace membre** : Filament 5 sur `/mon-espace` — apprenants, producteurs, acheteurs, écrans de
  connexion/inscription compris (l'ancien espace Livewire reste sur `/mon-espace-ancien`)
- **Auth** : Laravel Breeze (Blade) + 2 rôles : `admin`, `apprenant`

État : **back-office Filament + formations façon systeme.io** (branche `feature/filament`) —
tout le back-office est porté sur Filament (paiements, commandes, membres, messages, mise en
relation, boutique, marketplace, contenu du site bilingue, campagnes, journal…), et les formations
fonctionnent comme sur systeme.io : modules > leçons en glisser-déposer, ouverture programmée
(drip) ou séquentielle, quiz, commentaires sous les leçons, certificat vérifiable, page de vente
complète (objectifs, programme, formateur, FAQ). Voir `CLAUDE.md` § « Back-office Filament ».
L'espace membre (tableau de bord, formations, boutique, mise en relation, collaborations,
commandes producteur, compte) est lui aussi un panneau Filament — `CLAUDE.md` § « Panneau
Filament Mon espace ».

Avant cela — **Phase 7** — durcissement (en-têtes + CSP, politique de mot de passe, journal
d'audit admin, `route:cache`, N+1), **sauvegardes** autonomes planifiées (`backup:run`), et
**média de leçon** : chaque leçon accepte un **lien** (YouTube/Vimeo), un **fichier vidéo
téléversé** (privé, servi par une route gardée, filigrane sur les cours payants), une source
**Bunny Stream** (URL signées) ou un/des **PDF joints** ; une leçon peut être de type *Document*.
Phase 6 : gestion des comptes (Mon compte, Membres + gardes, connexion Google).
Phase 5 : paiement manuel complet + anti-fraude (upload preuve, contrôle auto, file admin, e-mails).
Phase 4 : espace apprenant (catalogue, lecteur de formation + progression, marketplace, communauté).
Phase 3 : back-office Livewire (CMS, formations/leçons, boutique, modération, événements, paramètres).
Phase 2 : vitrine sur Blade (100 % BDD), SEO/OG, `sitemap.xml`, contact + infolettre.
Phase 1 : fondations (base de données, modèles, seeders, auth).

---

## Installation (local)

```bash
composer install

# ⚠️ L'environnement de dev peut avoir NODE_ENV=production, ce qui fait que
#    "npm install" saute les devDependencies (vite, tailwind…). Forcer :
NODE_ENV=development npm install --include=dev
NODE_ENV=development npm run build      # ou : npm run dev

cp .env.example .env
php artisan key:generate

# Base : créer une base MySQL "roi_manioc_db" puis ajuster DB_* dans .env
php artisan migrate:fresh --seed        # inclut les données de démo en local
php artisan storage:link

php artisan serve
```

### Comptes de démonstration (local/testing uniquement)

`UserSeeder` (mots de passe volontairement devinables) ne tourne plus qu'en `local`/`testing`
— jamais en production (voir « Déploiement LWS » ci-dessous pour créer le premier admin réel).

| Rôle       | E-mail                    | Mot de passe |
|------------|---------------------------|--------------|
| Admin      | `admin@roidumanioc.ci`    | `admin`      |
| Apprenante | `aicha@exemple.ci`        | `demo`       |

---

## Base de données

~24 tables métier. Correspondance avec la maquette :

| Table                   | Maquette (`DB.*`)      | Rôle |
|-------------------------|------------------------|------|
| `users`                 | `membres`              | comptes (+ `role`, `status`, `phone`, `city`, `provider`) |
| `formations`            | `formations`           | parcours de formation |
| `lessons`               | `formations[].lecons`  | leçons (vidéo / quiz) |
| `enrollments`           | `inscriptions`         | inscription apprenant → formation (`paiement`/`validee`/`refuse`) |
| `lesson_progress`       | `progress`             | leçons terminées (1 ligne / leçon) |
| `marketplace_listings`  | `offres`               | annonces des producteurs (modérées) |
| `shop_products`         | `produits`             | boutique officielle (intrants) |
| `orders`                | `commandes`            | commandes produit / annonce |
| `payments`              | `paiements`            | preuve de paiement + contrôle auto + confirmation |
| `payment_settings`      | `paiementsConfig`      | comptes marchands (1 ligne) |
| `site_contents`         | `siteContent`          | CMS du site vitrine (1 ligne / section, `data` JSON) |
| `testimonials`          | `siteContent.communaute.temoignages` | témoignages |
| `awards`                | `siteContent.distinctions.prix`       | distinctions |
| `community_posts`       | `posts`                | publications communauté |
| `community_replies`     | —                      | réponses (prévu) |
| `events`                | `evenements`           | lives / ateliers / visites |

Les statuts sont des **enums PHP** (`app/Enums/`), stockés en colonnes `string` pour rester
souples au niveau base (pas d'ALTER pénible en prod).

### Le cœur métier — paiement manuel & anti-fraude

**Principe :** la capture d'écran ne prouve rien. Seul l'admin qui voit l'argent sur le compte
marchand confirme. L'automatique ne fait que **trier**.

`app/Actions/DeclarePayment.php` — point d'entrée unique (formation ou produit) :

- le **montant attendu est calculé côté serveur** (jamais celui envoyé par le client) ;
- un seul paiement `a_verifier` par (client, objet) ; compte suspendu bloqué ; rate limit (5/h) ;
- la capture est stockée sur le disque **privé** `local` (jamais exposée au web) + hash SHA-256 ;
- crée l'`Enrollment` (`paiement`) ou l'`Order` (`paiement`) + le `Payment` (`a_verifier`).

`app/Models/Payment.php` :

- `->runAutoCheck()` → `check_result` : `amount` (ok/insufficient/excess), `flags`
  (`duplicate_transaction`, `duplicate_proof`, `multiple_pending`, `proof_missing`…) et
  `risk` (low / medium / high).
- `->confirm($admin)` / `->reject($admin, $reason)` → **idempotents** (no-op si le paiement
  n'est plus `a_verifier`), transaction DB, `LogsActivity`. `confirm()` débloque l'inscription
  ou la commande liée.
- `->canBeViewedBy($user)` → admin **ou** propriétaire (route `payments.proof`).

Écran admin `Livewire\Admin\Payments` : verdict + signaux affichés, aperçu de la capture,
**case « j'ai vérifié la réception » obligatoire** avant le bouton Confirmer.
E-mails : `app/Mail/PaymentSubmittedMail`, `PaymentConfirmedMail`, `PaymentRejectedMail`,
`NewPaymentToVerifyMail`.

### Autorisations

- `Gate::before` (dans `AppServiceProvider`) : un **admin actif** passe tout.
- Middlewares `admin` (rôle) et `active` (bloque les comptes suspendus), alias dans
  `bootstrap/app.php`. Rendus **persistants Livewire** dans `AppServiceProvider` : re-vérifiés
  à chaque `wire:click`, pas seulement au chargement de la page.
- `FormationPolicy@follow` : un apprenant n'accède aux leçons que si la formation est
  gratuite **ou** qu'il a une inscription `validee`.
- Gestion des comptes : `role`/`status` ne sont jamais renseignés depuis une requête
  utilisateur ; `User::isLastActiveAdmin()` empêche de se retrouver sans administrateur.

### Connexion Google (optionnelle)

Créer un ID OAuth « Application Web » sur console.cloud.google.com, autoriser l'URI de redirection
`https://VOTRE-DOMAINE/auth/google/callback`, puis renseigner `GOOGLE_CLIENT_ID` /
`GOOGLE_CLIENT_SECRET` dans `.env`. Sans ces valeurs, le bouton est masqué et les routes
renvoient 404. Un compte créé via Google est toujours un **apprenant actif** ; la liaison à un
compte existant se fait uniquement sur une adresse Google **vérifiée**.

---

## Structure des routes

| Préfixe        | Middleware              | Contenu |
|----------------|-------------------------|---------|
| `/`            | —                       | site vitrine (`HomeController`), 100 % base de données |
| `/contact`     | — (`throttle` sur POST) | formulaire de contact → e-mail + table `contact_messages` |
| `/newsletter`  | `throttle` (POST)       | inscription infolettre → table `newsletter_subscribers` |
| `/sitemap.xml` | —                       | `SitemapController` (XML dynamique) |
| `/formations/{slug}/commencer` | — | bouton « S'inscrire » de la page de vente : invité → création de compte puis paiement (ou cours si gratuit) ; membre → directement au paiement / au cours |
| `/login`, `/register`, `/forgot-password` | `guest` | redirigent vers les écrans Filament `/mon-espace/connexion`, `/inscription`, `/mot-de-passe/oublie` |
| `/dashboard`   | `auth`                  | redirige vers l'espace selon le rôle (`/admin` ou `/mon-espace`) |
| `/auth/google/{redirect,callback}` | `guest` | connexion Google (si `GOOGLE_CLIENT_ID` défini) |
| `/mon-compte`  | `auth`, `active`        | redirige vers « Mon compte » Filament (`/mon-espace/compte`, ou `/admin/compte` pour un admin) |
| `/mon-espace/…` | panneau Filament (compte **actif**) | espace membre officiel (`app/Filament/Espace/`) |
| `/mon-espace-ancien/…`, `/mon-compte-ancien` | `auth`, `active` | ancien espace Livewire (`app/Livewire/Learner/`…), en sursis — à supprimer après validation |
| `/paiements/{payment}/preuve` | `auth` | capture de paiement — admin ou propriétaire uniquement |
| `/admin/…` | panneau Filament (admin **actif** uniquement) | back-office officiel (`app/Filament/`) |
| `/admin/exports/…` (infolettre, prospects, modèle d'import) | `auth`, `admin` | téléchargements CSV |
| `/admin-ancien/…` | `auth`, `admin` | ancien back-office Livewire (`app/Livewire/Admin/`), en sursis — à supprimer après validation |
| `/certificats/{code}` | `throttle` | certificat de fin de formation imprimable (vérification d'authenticité) |

Ancien espace apprenant (et ancien back-office) : composants Livewire *classe*, layouts
`components.layouts.{learner,admin}`, assets partagés `resources/{css/admin.css,js/admin.js}`.
Le CMS (Filament → Contenu du site → Textes & images) édite `site_contents.data` puis vide le cache
`site_content` → la vitrine se met à jour immédiatement. Formation gratuite → inscription
immédiate ; premium → `Checkout` (Enrollment `paiement` + Payment `a_verifier`, confirmation
admin en Phase 5).

La vitrine partage un layout unique : `resources/views/components/public-layout.blade.php`
(en-tête vert foncé + pied de page + SEO/Open Graph dynamiques depuis `SiteContent`).
Assets front dédiés : `resources/css/vitrine.css` + `resources/js/vitrine.js` (entrées Vite séparées
du back-office).

---

## Déploiement LWS

Cible : **hébergement mutualisé LWS** (Terminal SSH + Composer disponibles depuis le Panel,
section *Logiciels* — confirmé par la doc officielle LWS). `.env.production.example` liste
toutes les variables ; ce qui suit est la checklist complète, dans l'ordre.

Un paquet prêt à l'emploi (**`roidumanioc.zip`** : code source, `vendor/` en mode production,
assets compilés `public/build/` et `public/{css,js,fonts}/filament`) se génère **localement** —
il n'est **plus versionné** (`*.zip` dans `.gitignore`) : une copie de travail contenait
`storage/app/private` (vidéos de formations payantes, preuves de paiement de clients), qui ne
doit jamais partir dans git ni dans un paquet. Il exclut `.git`, `node_modules`, `tests/`, la
doc interne et tout `.env` réel, et ne garde de `storage/` que l'arborescence vide :

```bash
NODE_ENV=development npm run build
php artisan filament:assets
rsync -a --exclude={.git,node_modules,tests,vendor,stitch_le_roi_du_manioc,'*.zip','.env'} \
      --exclude='storage/app/private/*/' --exclude='storage/app/public/*/' \
      --exclude='storage/logs/*.log' --exclude='storage/framework/*/*' . /tmp/stage/
cd /tmp/stage && composer install --no-dev --optimize-autoloader
# puis zipper /tmp/stage (chemins UNIX avec "/", jamais "\" — un zip généré sous Windows
# avec System.IO.Compression peut produire des entrées "public\index.php" illisibles par
# unzip sous Linux ; vérifier avec `unzip -l` avant d'uploader)
```

### 1. Côté panel LWS

- Créer la base **MySQL** (Panel → Bases de données) : noter host/nom/utilisateur/mot de passe.
- Choisir **PHP 8.3** pour le domaine (Panel → Gérer le domaine → version PHP).
- Activer le **Terminal SSH** (Panel → Logiciels → Terminal SSH) — permet Composer et `artisan`
  en ligne de commande plutôt qu'un upload FTP de `vendor/`.

### 2. Racine du site → dossier `public/`

Le point le plus important : **le visiteur ne doit jamais atteindre autre chose que le contenu
de `public/`** (jamais `app/`, `vendor/`, `.env`…).

- **Si le panel LWS permet de choisir un dossier racine pour le (sous-)domaine** (Gérer mes
  domaines → dossier racine) : pointer directement sur `public/`. C'est la méthode propre —
  rien d'autre à faire, tout le reste de l'appli reste hors de portée du web.
- **Sinon** (repli documenté par LWS pour Laravel en mutualisé) : déposer toute l'appli à la
  racine du domaine, puis ajouter un `.htaccess` À LA RACINE (à côté de `app/`, PAS dans
  `public/`) :
  ```apache
  RewriteEngine On
  RewriteRule ^(.*)$ public/$1 [L]
  ```
  ⚠️ Dans ce cas précis, `app/`, `vendor/`, `.env`, `storage/`… deviennent des dossiers
  *physiquement* servis par Apache si rien ne les bloque explicitement — la règle ci-dessus ne
  redirige que les URLs qui ne correspondent à AUCUN fichier réel, donc une requête directe sur
  `/.env` ou `/composer.json` resterait servie telle quelle. Ajouter impérativement, dans le
  même `.htaccess` racine :
  ```apache
  <FilesMatch "^\.env|composer\.(json|lock)|artisan|package\.json$">
    Require all denied
  </FilesMatch>
  RewriteRule ^(app|bootstrap|config|database|lang|resources|routes|storage|tests|vendor)/ - [F,L]
  ```
  Préférer la première méthode si le panel le permet — c'est la seule qui rend cette
  précaution inutile par construction.

### 3. Envoyer les fichiers

- **Avec Terminal SSH + Composer** (recommandé) : `git clone`/upload du zip puis, sur le
  serveur, `composer install --no-dev --optimize-autoloader` — pas besoin d'uploader `vendor/`
  par FTP (des milliers de petits fichiers, lent en FTP).
- **FTP seul** : décompresser `roidumanioc.zip` (déjà avec `vendor/` et `public/build/` dedans)
  et uploader l'ensemble.

### 4. Configuration

```bash
cp .env.production.example .env
php artisan key:generate   # ⚠️ ne jamais réutiliser une clé d'un autre environnement
```

Puis éditer `.env` : `APP_URL`, `DB_*` (valeurs notées à l'étape 1), `MAIL_*` (SMTP LWS,
`mail.VOTRE-DOMAINE` ou `mailXX.lwspanel.com` selon le panel), `DB_DUMP_BINARY` si `mysqldump`
n'est pas dans le `PATH`, `GOOGLE_CLIENT_ID/SECRET` si la connexion Google est activée,
`BUNNY_STREAM_*` si les vidéos passent par Bunny.

**Upload de fichiers** (captures de paiement, vidéos de leçon) : sur du mutualisé, créer un
`.user.ini` à la racine de `public/` si les valeurs par défaut du serveur sont trop basses :

```ini
upload_max_filesize = 128M
post_max_size = 130M
max_input_time = 1800
```

Garder `upload_max_filesize` ≥ `MEDIA_VIDEO_MAX_MB` (128 dans `.env.production.example`) : le
back-office accepte les vidéos jusqu'à cette taille (`config/livewire.php` suit la même valeur),
encore faut-il que PHP laisse passer la requête. `max_input_time` laisse le temps d'envoyer une
grosse vidéo depuis une connexion lente.

### 5. Initialisation

```bash
php artisan migrate --force
php artisan db:seed --force        # catalogue/CMS de départ — le DemoSeeder ne tourne PAS hors local/testing
php artisan app:create-admin       # crée le tout premier compte admin (prompts interactifs, mot de passe fort exigé)
php artisan storage:link
php artisan config:cache route:cache view:cache event:cache
```

⚠️ **Avant d'accepter un vrai paiement** : `PaymentSettingSeeder` pose des numéros
**placeholder** (Wave/Orange/MTN/Moov, RIB, lien Flutterwave) — à remplacer par les vraies
coordonnées depuis Admin → Paramètres. Un client qui paierait sur un numéro placeholder
perdrait réellement son argent.

### 6. Tâche planifiée (cron)

Une seule entrée cron suffit — `routes/console.php` définit tout ce qu'elle déclenche
(sauvegarde quotidienne 03h00, purge du journal d'activité le lundi, expiration des paiements/
commandes/besoins non honorés, notification des leçons programmées qui s'ouvrent à 07h00) :

```cron
* * * * * php /home/xxx/artisan schedule:run >> /dev/null 2>&1
```

File d'attente (e-mails de paiement) — `QUEUE_CONNECTION=database` déjà dans `.env` — ajouter :

```cron
* * * * * php /home/xxx/artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
```

### 7. Vérifications finales

- HTTPS actif (LWS fournit Let's Encrypt gratuit) → `SESSION_SECURE_COOKIE=true` déjà dans
  `.env.production.example`.
- `APP_DEBUG=false` impérativement (sinon la moindre erreur affiche la stack trace + le `.env`
  en clair aux visiteurs).
- Se connecter avec le compte créé par `app:create-admin`, vérifier `/admin` (panneau Filament :
  si la page est sans style, relancer `php artisan filament:assets`).
- Tester un parcours complet (inscription formation gratuite, dépôt d'une annonce, formulaire
  de contact) et vérifier la réception des e-mails.
- Vérifier les en-têtes de sécurité (`SecurityHeaders`) via un simple `curl -I`.

---

## Prochaines phases

- **2** — ~~Vitrine sur Blade + SEO + contact~~ ✅
- **3** — ~~Back-office Livewire : contenu du site, formations/leçons, boutique, marketplace, communauté, événements, paramètres~~ ✅
- **4** — ~~Espace apprenant : catalogue, lecteur de formation, progression~~ ✅
- **5** — ~~Parcours de paiement manuel complet + anti-fraude : upload preuve, contrôle auto,
  file admin, confirmation → déblocage, e-mails, commandes produits~~ ✅
- **6** — ~~Gestion des comptes : mon compte, membres, rôles, Google Sign-In~~ ✅
- **7** — ~~Sécurité (en-têtes/CSP, mots de passe, audit), perf, sauvegardes, **média de leçon** (lien / upload privé / Bunny signé + PDF joints)~~ ✅
- **8** — Mise en production LWS (déploiement, cron, monitoring, HTTPS) — *en attente : hébergement LWS à souscrire par le propriétaire*
