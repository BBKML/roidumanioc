{{-- Bandeau « Ils nous distinguent » (mentions défilantes). --}}
@php $bandeau = $content['bandeau'] ?? []; @endphp

<section class="press" aria-label="Distinctions et partenaires">
  <div class="wrap">
    <div class="marquee">
      <div class="marquee-track">
        <div class="marquee-set">
          <span>{{ __('site.press.trusted_by') }}</span>
          @foreach (($bandeau['items'] ?? []) as $item)
            <span>{{ $item }}</span>
          @endforeach
        </div>
        <div class="marquee-set" aria-hidden="true">
          <span>{{ __('site.press.trusted_by') }}</span>
          @foreach (($bandeau['items'] ?? []) as $item)
            <span>{{ $item }}</span>
          @endforeach
        </div>
      </div>
    </div>
  </div>
</section>
