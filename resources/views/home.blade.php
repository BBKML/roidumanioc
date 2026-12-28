{{-- Vitrine — portée de la maquette index.html (design validé). 100 % base de données.
     Le bandeau principal reste toujours en haut ; les autres blocs (sections du site et blocs
     ajoutés depuis le back-office) suivent l'ordre de la liste « Contenu du site » — un bloc
     masqué n'apparaît pas (SiteContent::homeLayout()). Un bloc = resources/views/home/sections/{clé}. --}}
<x-public-layout>

@php
    $img = fn ($path, $fallback = 'img/champ-manioc.jpg') => asset($path ?: $fallback);
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $initials = fn ($name) => \Illuminate\Support\Str::of($name)
        ->explode(' ')
        ->filter()
        ->map(fn ($w) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($w, 0, 1)))
        ->take(2)
        ->implode('');
@endphp

<main id="main">
<span id="top"></span>

@include('home.sections.hero')

@foreach ($layout as $block)
  @if ($block['kind'] === \App\Models\SiteContent::KIND_BLOCK)
    <x-custom-block :id="$block['key']" :data="$content[$block['key']] ?? []" />
  @elseif (view()->exists('home.sections.'.$block['key']))
    @include('home.sections.'.$block['key'])
  @endif
@endforeach

</main>

</x-public-layout>
