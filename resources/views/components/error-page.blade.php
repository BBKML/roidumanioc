{{-- Page d'erreur commune (403/404/419/429) : même en-tête/pied que le site, bandeau compact,
     boutons passés dans l'emplacement par défaut. Titre et texte modifiables dans Contenu du
     site · Pages → « Pages d'erreur » (champs `{kind}_title` / `{kind}_lead`) ; champ vide =
     texte par défaut (lang `site.errors.*`). `rescue()` : une page d'erreur ne doit jamais
     échouer elle-même sur la base. --}}
@props(['code', 'kind'])
@php
    $erreurs = rescue(fn () => \App\Models\SiteContent::section('erreurs', []), [], false);
    $errorText = fn (string $field) => filled($erreurs[$field] ?? null) ? $erreurs[$field] : __('site.errors.'.$field);
    $title = $errorText($kind.'_title');
@endphp
<x-public-layout :title="$title">

<main id="main">
<span id="top"></span>

<x-page-hero
  variant="compact"
  class="page-hero--error"
  :eyebrow="__('site.errors.eyebrow', ['code' => $code])"
  :title="$title"
  :lead="$errorText($kind.'_lead')"
  :image="asset(data_get($erreurs, 'image.src') ?: 'img/sol-billons.jpg')"
  :image-alt="data_get($erreurs, 'image.alt', '')"
  :crumbs="[[__('site.errors.eyebrow', ['code' => $code])]]"
>
  <x-slot:actions>
    {{ $slot }}
  </x-slot:actions>
</x-page-hero>

</main>

</x-public-layout>
