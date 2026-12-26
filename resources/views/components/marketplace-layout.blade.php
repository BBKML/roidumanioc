@props(['title' => null, 'description' => null])

@php
    $c = \App\Models\SiteContent::payload();
    $seo = $c['seo'] ?? [];
    $baseTitle = $seo['title'] ?? 'Le Roi du Manioc';
    $pageTitle = $title ? $title.' — '.$baseTitle : $baseTitle;
    $metaDesc = $description ?? ($seo['description'] ?? '');

    $navLinks = [
        ['url' => route('products.index'), 'label' => 'Produits', 'active' => request()->routeIs('products.*')],
        ['url' => route('producers.index'), 'label' => 'Producteurs & Coopératives', 'active' => request()->routeIs('producers.*')],
        ['url' => route('needs.index'), 'label' => 'Demandes des acheteurs', 'active' => request()->routeIs('needs.*')],
    ];
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $metaDesc }}">
<link rel="icon" href="{{ asset('img/logo.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
@vite(['resources/css/marketplace.css', 'resources/js/marketplace.js'])
@livewireStyles
</head>
<body style="margin:0">
{{--
    F06 (audit Stitch) : header/footer étaient frères de {{ $slot }}, sans ancêtre `.mkt` —
    leurs var(--mkt-*) (déclarées uniquement sous le sélecteur `.mkt{}` de marketplace.css,
    jamais sur :root) ne résolvaient donc à rien. On les enveloppe avec le slot dans un
    conteneur `.mkt` NU (ni `.mkt-page` ni `.mkt-embedded`) : chaque vue met déjà son propre
    `<div class="mkt mkt-page">` autour de SON contenu (padding-top:112px pour dégager le
    header fixe) — ajouter `.mkt-page` ici aussi doublerait ce padding. Le `.mkt` nu ne fait
    que fournir les variables/fond/police de base au header et au footer, qui n'en avaient
    aucune ailleurs.
--}}
<div class="mkt">

<header class="mkt-header">
  <div class="mkt-header-utility">
    <div class="mkt-header-utility-inner">
      <div><span>Afrique de l'Ouest & Centrale</span><span class="mkt-hide-sm">Devise : FCFA</span></div>
      <div><a href="{{ route('contact') }}">Contacter le support</a></div>
    </div>
  </div>
  <div class="mkt-header-main">
    <a href="{{ route('home') }}" class="mkt-header-brand">
      <img src="{{ asset('img/logo.png') }}" alt="Le Roi du Manioc">
      <b>Le Roi du Manioc</b>
    </a>
    <nav class="mkt-header-nav" aria-label="Navigation marketplace">
      @foreach ($navLinks as $link)
        <a href="{{ $link['url'] }}" wire:navigate @if ($link['active']) class="on" @endif>{{ $link['label'] }}</a>
      @endforeach
      {{--
          Pointait auparavant vers route('home').'#producteurs' — renvoyait donc le
          visiteur hors du catalogue B2B vers la vitrine (autre header/pied de page) pour
          une simple explication du principe. Remplacé par une modale in-context (voir
          #mktHowItWorksModal plus bas) qui réutilise le stepper .mkt-steps/.mkt-step-num,
          présent dans marketplace.css mais jamais consommé jusqu'ici (cf. audit F18).
      --}}
      <button type="button" id="mktHowItWorksToggle" aria-haspopup="dialog" aria-controls="mktHowItWorksModal">Comment ça marche</button>
    </nav>
    <div class="mkt-header-actions">
      @auth
        <a href="{{ route('dashboard') }}" wire:navigate class="mkt-header-avatar" title="{{ auth()->user()->name }}" style="overflow:hidden">
          @if (auth()->user()->avatarUrl())
            <img src="{{ auth()->user()->avatarUrl() }}" alt="" style="width:100%;height:100%;object-fit:cover">
          @else
            {{ \Illuminate\Support\Str::substr(auth()->user()->name, 0, 1) }}
          @endif
        </a>
      @else
        <a href="{{ route('login') }}" wire:navigate class="link mkt-hide-mobile">Connexion</a>
        <a href="{{ route('register') }}" wire:navigate class="mkt-btn sm mkt-hide-mobile">Créer un compte</a>
      @endauth
      {{--
          Le lien de nav (Produits/Producteurs.../Comment ça marche) disparaît en dessous
          de 960px (voir marketplace.css) sans qu'aucun repli n'existait jusqu'ici — sur
          mobile, il n'y avait alors aucun moyen d'atteindre ces pages depuis le header, et
          les liens Connexion/Créer un compte débordaient hors du viewport (signalé en
          audit visuel). Ce bouton + le panneau ci-dessous reprennent exactement le motif
          #navToggle/#mobileMenu de public-layout.blade.php, adapté aux tokens .mkt-*.
      --}}
      <button type="button" class="mkt-nav-toggle" id="mktNavToggle" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="mktMobileMenu">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>
    </div>
  </div>
</header>

<nav class="mkt-mobile-menu" id="mktMobileMenu" aria-label="Menu mobile marketplace" aria-hidden="true">
  @foreach ($navLinks as $link)
    <a href="{{ $link['url'] }}" wire:navigate @if ($link['active']) class="on" @endif>{{ $link['label'] }}</a>
  @endforeach
  <button type="button" id="mktHowItWorksToggleMobile" aria-haspopup="dialog" aria-controls="mktHowItWorksModal">Comment ça marche</button>
  @auth
    <a href="{{ route('dashboard') }}" wire:navigate>Mon espace</a>
  @else
    <a href="{{ route('login') }}" wire:navigate>Connexion</a>
    <a href="{{ route('register') }}" wire:navigate class="mkt-btn">Créer un compte</a>
  @endauth
</nav>

{{ $slot }}

<footer class="mkt-footer">
  <div class="mkt-footer-wrap">
    <div class="mkt-footer-grid">
      <div>
        <h4>Marketplace</h4>
        <ul>
          <li><a href="{{ route('products.index') }}" wire:navigate>Produits</a></li>
          <li><a href="{{ route('producers.index') }}" wire:navigate>Producteurs & coopératives</a></li>
          <li><a href="{{ route('needs.index') }}" wire:navigate>Besoins des acheteurs</a></li>
        </ul>
      </div>
      <div>
        <h4>Acheteurs</h4>
        <ul>
          <li><a href="{{ \App\Filament\Espace\Pages\BuyerProfileSettings::getUrl() }}">Devenir acheteur</a></li>
          <li><a href="{{ route('login') }}" wire:navigate>Suivre mes commandes</a></li>
        </ul>
      </div>
      <div>
        <h4>Producteurs</h4>
        <ul>
          <li><a href="{{ \App\Filament\Espace\Pages\ProducerProfileSettings::getUrl() }}">Vendre sur la marketplace</a></li>
          <li><a href="{{ route('login') }}" wire:navigate>Gérer mes offres</a></li>
        </ul>
      </div>
      <div>
        <h4>Le Roi du Manioc</h4>
        <ul>
          <li><a href="{{ route('home') }}" wire:navigate>Accueil</a></li>
          <li><a href="{{ route('contact') }}" wire:navigate>Contact</a></li>
          <li><a href="{{ route('legal.privacy') }}" wire:navigate>Confidentialité</a></li>
        </ul>
      </div>
    </div>
    <div class="mkt-footer-bottom">
      <p style="margin:0">© {{ date('Y') }} Le Roi du Manioc. Mise en relation directe producteurs & acheteurs.</p>
      <div class="mkt-footer-badges">
        <span>
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>
          Producteurs vérifiés
        </span>
        <span>
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 5h16v11H9l-4 4V5z"/></svg>
          Mise en relation directe, sans commission
        </span>
      </div>
    </div>
  </div>
</footer>

<div class="mkt-modal-back" id="mktHowItWorksModal">
  <div class="mkt-modal" role="dialog" aria-modal="true" aria-labelledby="mktHowItWorksTitle">
    <div class="mkt-modal-head">
      <h2 id="mktHowItWorksTitle">Comment ça marche</h2>
      <button type="button" class="mkt-modal-close" aria-label="Fermer">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
    </div>
    <div class="mkt-modal-body">
      <p class="mkt-modal-lead">Le Roi du Manioc met directement en relation producteurs et acheteurs — aucune commission, aucun intermédiaire sur la transaction.</p>
      <div class="mkt-steps">
        <div class="mkt-step">
          <div class="mkt-step-num">1</div>
          <h4>Trouvez une offre ou un besoin</h4>
          <p>Parcourez le catalogue producteurs ou publiez ce que vous recherchez, filtré par produit et par zone.</p>
        </div>
        <div class="mkt-step">
          <div class="mkt-step-num">2</div>
          <h4>Entrez en contact</h4>
          <p>Envoyez une demande et échangez directement avec l'autre partie dans la messagerie intégrée.</p>
        </div>
        <div class="mkt-step">
          <div class="mkt-step-num">3</div>
          <h4>Négociez et confirmez</h4>
          <p>Recevez une proposition de prix et de quantité, puis confirmez pour valider la collaboration.</p>
        </div>
        <div class="mkt-step">
          <div class="mkt-step-num">4</div>
          <h4>Échangez en direct</h4>
          <p>Organisez la livraison et le paiement entre vous — la plateforme ne touche jamais l'argent.</p>
        </div>
      </div>
    </div>
  </div>
</div>

</div>

@livewireScripts
</body>
</html>
