{{--
    Pastille de statut pour le monde marketplace.css (.mkt-badge) — même esprit que
    <x-adm.pill> (monde admin.css), mais avec les classes de sévérité propres à
    .mkt-badge (success/warning/danger/info/neutral). Avant ce composant, chaque tableau
    de bord affichait TOUS les statuts avec le même badge vert par défaut (Refusée,
    Litige, Annulée compris) — aucune information de couleur, et une impression de site
    "tout vert" même là où le vert ne veut rien dire. Même table de correspondance que
    <x-adm.pill> (valeurs identiques), traduite vers les classes .mkt-badge.
--}}
@props(['status'])
@php
    $value = $status instanceof \BackedEnum ? $status->value : $status;
    $label = ($status instanceof \BackedEnum && method_exists($status, 'label')) ? $status->label() : \Illuminate\Support\Str::headline((string) $value);

    $map = [
        'publiee' => 'success', 'validee' => 'success', 'confirme' => 'success', 'actif' => 'success', 'livree' => 'success', 'inscrit' => 'success', 'ouvert' => 'success', 'satisfait' => 'success', 'acceptee' => 'success', 'collaboration_confirmee' => 'success', 'paiement_confirme' => 'success', 'livraison_confirmee' => 'success', 'terminee' => 'success', 'commande_confirmee' => 'success',
        'expediee' => 'info', 'negociation' => 'info', 'proposition' => 'info', 'proposition_envoyee' => 'info', 'en_cours' => 'info', 'livraison_en_cours' => 'info', 'contacte' => 'info',
        'brouillon' => 'neutral', 'masque' => 'neutral', 'termine' => 'neutral', 'ferme' => 'neutral', 'annulee' => 'neutral', 'perimee' => 'neutral', 'archivee' => 'neutral', 'expire' => 'neutral',
        'a_verifier' => 'warning', 'paiement' => 'warning', 'en_attente' => 'warning', 'planifie' => 'warning', 'signale' => 'warning', 'suspendu' => 'warning', 'nouveau' => 'warning', 'indisponible' => 'warning', 'declare' => 'warning', 'paiement_declare' => 'warning', 'en_attente_producteur' => 'warning',
        'refuse' => 'danger', 'abandonne' => 'danger', 'refusee' => 'danger', 'litige' => 'danger', 'conteste' => 'danger',
        'visible' => 'success',
    ];
    $cls = $map[$value] ?? 'neutral';
@endphp
<span {{ $attributes->merge(['class' => "mkt-badge $cls"]) }}><span class="dot"></span>{{ $label }}</span>
