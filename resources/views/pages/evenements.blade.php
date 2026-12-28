@php
    $section = \App\Models\SiteContent::section('evenements_section', []);
    $img = fn ($path, $fallback = 'img/ceremonie-attestations.jpg') => asset($path ?: $fallback);
    $text = fn (string $field, string $fallbackKey) => filled($section[$field] ?? null) ? $section[$field] : __($fallbackKey);
    // Nettoyé aussi à l'affichage (l'ancien back-office enregistrait ce HTML tel quel).
    $heading = Str::sanitizeHtml((string) $text('title', 'site.pages.events_title'));
    // Le titre du hero peut contenir <br>/<em> (champ CMS "html") : jamais utilisé tel
    // quel dans <title>/meta, qui doivent rester du texte brut (le HTML est nettoyé à
    // l'enregistrement : `<br>` y devient `<br />`, les apostrophes des entités).
    $titlePlain = trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', ' ', $heading)), ENT_QUOTES | ENT_HTML5));

    // Pas de dépendance à l'extension intl (souvent absente/incomplète sous Windows) :
    // les noms de jours/mois sont mappés à la main plutôt que via Carbon::translatedFormat().
    $joursFull = [0 => 'Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
    $moisFull = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    $fullDate = fn ($d) => $joursFull[(int) $d->format('w')].' '.$d->format('d').' '.$moisFull[(int) $d->format('n')].' '.$d->format('Y');
    // Date relative en texte ("Dans 3 jours") plutôt que le compte à rebours chiffré du
    // hero — plus sobre pour un format éditorial répété sur chaque carte de la liste.
    $relativeDays = function ($date) {
        $days = (int) now()->startOfDay()->diffInDays($date->copy()->startOfDay());

        return match (true) {
            $days === 0 => "Aujourd'hui",
            $days === 1 => 'Demain',
            $days < 7 => "Dans {$days} jours",
            $days < 31 => 'Dans '.intdiv($days, 7).' semaine'.(intdiv($days, 7) > 1 ? 's' : ''),
            default => 'Dans '.intdiv($days, 30).' mois',
        };
    };
@endphp
<x-public-layout :title="$titlePlain" :description="$section['lead'] ?? null">

<main id="main">
<span id="top"></span>

{{-- Bandeau commun (<x-page-hero>) ; le prochain événement réel reste mis en avant par un
     petit compte à rebours sous les boutons. Le titre CMS peut contenir <br>/<em>. --}}
<x-page-hero
    :eyebrow="$text('eyebrow', 'site.pages.events_eyebrow')"
    :lead="$section['lead'] ?? null"
    :image="$img(data_get($section, 'image.src'))"
    :image-alt="data_get($section, 'image.alt', '')"
    :crumbs="[[__('site.nav.events')]]">
  <x-slot:heading>{!! $heading !!}</x-slot:heading>
  <x-slot:actions>
    <a href="#evenements" class="btn">{{ $text('button1', 'site.pages.events_list_button') }}</a>
    <a href="{{ route('contact') }}" class="btn ghost">{{ $text('button2', 'site.pages.events_contact_button') }}</a>
  </x-slot:actions>
  <x-slot:after>
  @if ($spotlight && $spotlight->starts_at && $spotlight->starts_at->isFuture())
    <div class="hero-countdown" data-event-deadline="{{ $spotlight->starts_at->toIso8601String() }}">
      <span class="hero-countdown-label">⏳ Prochain événement : {{ $spotlight->title }}</span>
      <div class="event-countdown">
        <div><b data-unit="days">00</b><span>Jours</span></div>
        <div><b data-unit="hours">00</b><span>Heures</span></div>
        <div><b data-unit="minutes">00</b><span>Min</span></div>
      </div>
      <p class="event-countdown-ended" hidden>📍 C'est aujourd'hui !</p>
    </div>
  @elseif ($events->count())
    <p class="hero-countdown-note"><b class="count-up">{{ $events->count() }}</b> événement{{ $events->count() > 1 ? 's' : '' }} à venir</p>
  @endif
  </x-slot:after>
</x-page-hero>

<x-custom-blocks page="evenements" placement="top" />

<section class="section after-hero" id="evenements">
  <div class="wrap">
    <div class="events-list reveal stagger">
      @forelse ($events as $event)
        <article class="event-row">
          <div class="event-row-media">
            <img loading="lazy" decoding="async" src="{{ $event->image_path ? \Illuminate\Support\Facades\Storage::url($event->image_path) : $img(null) }}" alt="{{ $event->title }}">
            <span class="event-row-badge">{{ $event->type }}</span>
          </div>
          <div class="event-row-body">
            @if ($event->date_label || $event->starts_at)
              <p class="event-row-date">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                <span>{{ $event->date_label ?: $fullDate($event->starts_at) }}</span>
                @if ($event->starts_at && $event->starts_at->isFuture())
                  <span class="rel">· {{ $relativeDays($event->starts_at) }}</span>
                @endif
              </p>
            @endif
            <h3>{{ $event->title }}</h3>
            @if ($event->description)
              <p class="event-row-desc">{{ \Illuminate\Support\Str::limit($event->description, 160) }}</p>
            @endif
            <div class="event-row-foot">
              <div class="event-row-org">
                <img src="{{ asset('img/logo.png') }}" alt="">
                <div><b>Le Roi du Manioc</b><span>{{ $event->type }}</span></div>
              </div>
              <a href="{{ $event->link ?: route('contact') }}" @if ($event->link) target="_blank" rel="noopener" @endif class="btn gold">
                Plus d'infos
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
              </a>
            </div>
          </div>
        </article>
      @empty
        <div class="empty-state">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
          <p>Aucun événement à venir pour le moment.</p>
          <span>De nouvelles activités seront bientôt annoncées — revenez faire un tour.</span>
        </div>
      @endforelse
    </div>
  </div>
</section>

<x-custom-blocks page="evenements" />

</main>

</x-public-layout>
