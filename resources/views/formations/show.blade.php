@php
    $img = fn ($path, $fallback = 'img/champ-manioc.jpg') => asset($path ?: $fallback);
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $outcomes = collect($formation->learning_outcomes ?? [])->filter(fn ($o) => filled($o));
    $faq = collect($formation->faq ?? [])->filter(fn ($item) => filled($item['question'] ?? null) && filled($item['answer'] ?? null));
    $hasInstructor = filled($formation->instructor_name);
    $lessonsLabel = $lessonsCount.' '.($lessonsCount > 1 ? __('site.formation.lessons_plural') : __('site.formation.lessons_singular'));
@endphp
<x-public-layout :title="$formation->title" :description="\Illuminate\Support\Str::limit($formation->subtitle ?: $formation->description, 155)">

<main id="main">
<span id="top"></span>

{{-- ---------- En-tête de la page de vente (même en-tête de fiche que produits/producteurs) ---------- --}}
<x-page-hero
  variant="detail"
  :eyebrow="$formation->category ?: __('site.footer.formations')"
  :title="$formation->title"
  :lead="$formation->subtitle"
  :image="$formation->imageUrl() ?? $img(null)"
  :image-alt="$formation->title"
  :crumbs="[[__('site.footer.formations'), route('formations.index')], [$formation->title]]"
>
  @if (filled($formation->description))
    <p class="page-hero-desc">{{ $formation->description }}</p>
  @endif
  <ul class="page-hero-meta">
    <li>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
      {{ $lessonsLabel }}
    </li>
    @if ($formation->duration_label)
      <li>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
        {{ $formation->duration_label }}
      </li>
    @endif
    @if ($formation->certificate_enabled)
      <li class="is-verified">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="9" r="6"/><path d="m8.5 14-1.5 8 5-3 5 3-1.5-8"/></svg>
        {{ __('site.formation.certificate_badge') }}
      </li>
    @endif
  </ul>
  <p class="page-hero-price"><b>{{ $formation->isFree() ? __('site.formation.free_tag') : $fcfa($formation->price) }}</b></p>
  <x-slot:actions>
    @include('formations.partials.cta', ['formation' => $formation])
    <a href="{{ route('formations.index') }}" class="btn ghost">{{ __('site.formation.back_to_all') }}</a>
  </x-slot:actions>
</x-page-hero>

{{-- ---------- Objectifs ---------- --}}
@if ($outcomes->isNotEmpty())
<section class="section fs-section reveal">
  <div class="wrap">
    <div class="fs-card">
      <h2 class="fs-h2">{{ __('site.formation.outcomes_title') }}</h2>
      <ul class="fs-outcomes">
        @foreach ($outcomes as $outcome)
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            <span>{{ $outcome }}</span>
          </li>
        @endforeach
      </ul>
    </div>
  </div>
</section>
@endif

{{-- ---------- Programme ---------- --}}
@if ($modules->isNotEmpty())
<section class="section fs-section reveal">
  <div class="wrap fs-narrow">
    <h2 class="fs-h2">{{ __('site.formation.programme_title') }}</h2>
    <p class="fs-muted">{{ __('site.formation.programme_summary', ['modules' => $modules->count(), 'lessons' => $lessonsCount]) }}</p>
    <div class="fs-curriculum">
      @foreach ($modules as $module)
        <details class="fs-module" @if ($loop->first) open @endif>
          <summary>
            <span>
              <small>{{ __('site.formation.module_label', ['n' => $loop->iteration]) }}</small>
              {{ $module->title }}
            </span>
            <span class="fs-count">{{ $module->lessons->count() }}</span>
          </summary>
          @if ($module->description)
            <p class="fs-module-desc">{{ $module->description }}</p>
          @endif
          <ol>
            @foreach ($module->lessons as $lesson)
              <li>
                <span class="fs-lesson-ic" aria-hidden="true">
                  @if ($lesson->isQuiz())
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17h.01"/></svg>
                  @else
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                  @endif
                </span>
                <span class="fs-lesson-title">{{ $lesson->title }}</span>
                <span class="fs-lesson-meta">
                  @if ($lesson->isQuiz()) {{ __('site.formation.quiz_tag') }} @elseif ($lesson->duration_label) {{ $lesson->duration_label }} @endif
                  @if ($lesson->drip_days) · {{ __('site.formation.drip_hint', ['days' => $lesson->drip_days]) }} @endif
                </span>
              </li>
            @endforeach
          </ol>
        </details>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- ---------- Formateur ---------- --}}
@if ($hasInstructor)
<section class="section fs-section reveal">
  <div class="wrap fs-narrow">
    <div class="fs-instructor">
      @if ($formation->instructorAvatarUrl())
        <img src="{{ $formation->instructorAvatarUrl() }}" alt="{{ $formation->instructor_name }}" loading="lazy">
      @endif
      <div>
        <p class="eyebrow">{{ __('site.formation.instructor_title') }}</p>
        <h2 class="fs-h2" style="margin:.2rem 0">{{ $formation->instructor_name }}</h2>
        @if ($formation->instructor_title)
          <p class="fs-muted" style="margin:0 0 .6rem">{{ $formation->instructor_title }}</p>
        @endif
        @if ($formation->instructor_bio)
          <p style="margin:0;white-space:pre-line">{{ $formation->instructor_bio }}</p>
        @endif
      </div>
    </div>
  </div>
</section>
@endif

{{-- ---------- FAQ ---------- --}}
@if ($faq->isNotEmpty())
<section class="section fs-section reveal">
  <div class="wrap fs-narrow">
    <h2 class="fs-h2">{{ __('site.formation.faq_title') }}</h2>
    <div class="fs-faq">
      @foreach ($faq as $item)
        <details>
          <summary>{{ $item['question'] }}</summary>
          <p>{{ $item['answer'] }}</p>
        </details>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- ---------- Appel final ---------- --}}
@if ($outcomes->isNotEmpty() || $modules->isNotEmpty() || $faq->isNotEmpty())
<section class="section fs-section reveal">
  <div class="wrap fs-narrow">
    <div class="fs-final">
      <h2 class="fs-h2">{{ __('site.formation.cta_title') }}</h2>
      <p class="fs-muted">{{ $formation->title }} · {{ $lessonsLabel }} · {{ $formation->isFree() ? __('site.formation.free_tag') : $fcfa($formation->price) }}</p>
      @include('formations.partials.cta', ['formation' => $formation])
    </div>
  </div>
</section>
@endif

</main>

</x-public-layout>
