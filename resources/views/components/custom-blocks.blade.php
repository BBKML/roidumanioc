{{-- Blocs libres d'une page à un emplacement (`top` = juste sous le bandeau, `bottom` = en
     bas de page), dans l'ordre de la liste « Contenu du site » ; les blocs masqués n'y sont
     pas. Voir <x-custom-block>. --}}
@props(['page', 'placement' => 'bottom', 'reveal' => true])

@foreach (\App\Models\SiteContent::blocksFor($page, $placement) as $block)
  <x-custom-block :id="$block['key']" :data="$block['data']" :reveal="$reveal" />
@endforeach
