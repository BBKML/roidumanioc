{{-- Bloc libre ajouté depuis le back-office (« Contenu du site » → « Ajouter un bloc ») :
     sur-titre, titre, texte riche, photo à gauche ou à droite, bouton. Fond clair, crème ou
     vert foncé. Le texte est nettoyé à l'enregistrement ET ici (affiché comme du HTML) ; le
     lien du bouton passe par SiteContent::linkUrl() (une page du site, « /chemin » ou
     « http(s)://… » seulement). `reveal` = false dans une page Livewire : l'animation
     d'apparition ajoute une classe côté navigateur, qu'un rafraîchissement Livewire retirerait. --}}
@props(['id', 'data' => [], 'reveal' => true])

@php
    use App\Models\SiteContent;
    use Illuminate\Support\Str;

    $style = in_array($data['style'] ?? null, ['light', 'tint', 'dark'], true) ? $data['style'] : 'light';
    $side = ($data['image_side'] ?? 'right') === 'left' ? 'left' : 'right';
    $imageSrc = data_get($data, 'image.src');
    $text = filled($data['text'] ?? null) ? Str::sanitizeHtml((string) $data['text']) : null;
    $buttonUrl = filled($data['button'] ?? null) ? SiteContent::linkUrl($data['button_link'] ?? null, $data['button_url'] ?? null) : null;
    $external = $buttonUrl && preg_match('#^https?://#i', $buttonUrl) && ! str_starts_with($buttonUrl, url('/'));
    $hasContent = filled($data['eyebrow'] ?? null) || filled($data['title'] ?? null) || filled($text) || filled($imageSrc);
@endphp

@if ($hasContent)
<section @class(['section custom-block', 'tint' => $style === 'tint', 'is-dark' => $style === 'dark']) id="{{ $id }}">
  <div class="wrap">
    <div @class(['custom-block-grid', 'has-image' => filled($imageSrc), 'image-left' => $side === 'left', 'reveal' => $reveal])>
      <div class="custom-block-copy">
        @if (filled($data['eyebrow'] ?? null))
          <p class="eyebrow">{{ $data['eyebrow'] }}</p>
        @endif
        @if (filled($data['title'] ?? null))
          <h2>{{ $data['title'] }}</h2>
        @endif
        @if ($text)
          <div class="custom-block-text">{!! $text !!}</div>
        @endif
        @if ($buttonUrl)
          <div class="custom-block-actions">
            <a href="{{ $buttonUrl }}" @class(['btn', 'gold' => $style === 'dark']) @if ($external) target="_blank" rel="noopener" @endif>{{ $data['button'] }}</a>
          </div>
        @endif
      </div>
      @if (filled($imageSrc))
        <figure class="custom-block-figure">
          <img loading="lazy" decoding="async" src="{{ asset($imageSrc) }}" alt="{{ data_get($data, 'image.alt', '') }}">
        </figure>
      @endif
    </div>
  </div>
</section>
@endif
