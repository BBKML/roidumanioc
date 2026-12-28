@props(['path', 'type' => 'text', 'label' => '', 'options' => []])

@if (in_array($type, ['link', 'select'], true))
  {{-- Valeur unique, jamais traduite : une page du site (link) ou un choix fixe (select). --}}
  @php
    $choices = $type === 'link'
        ? \App\Models\SiteContent::LINK_TARGETS + (($options['other'] ?? false) ? [\App\Models\SiteContent::LINK_OTHER => 'Autre adresse…'] : [])
        : ($options['options'] ?? []);
  @endphp
  <div class="field">
    <label>{{ $label }}</label>
    <select wire:model="{{ $path }}">
      @if ($type === 'link')<option value="">— Choisir une page —</option>@endif
      @foreach ($choices as $value => $text)
        <option value="{{ $value }}">{{ $text }}</option>
      @endforeach
    </select>
  </div>
@elseif ($type === 'url')
  <div class="field">
    <label>{{ $label }}</label>
    <input type="text" wire:model="{{ $path }}" placeholder="/formations ou https://…">
  </div>
@elseif ($type === 'image')
  @php
    $src = data_get($__livewire, $path.'.src');
    $imgPath = \Illuminate\Support\Str::after($path, 'data.');
    $pending = data_get($__livewire, 'imageFiles.'.$imgPath);
  @endphp
  <div class="field">
    <label>{{ $label }}</label>
    <div class="img-field">
      @if ($pending)
        <img src="{{ $pending->temporaryUrl() }}" alt="">
      @else
        <img src="{{ $src ? asset($src) : '' }}" alt="" @style(['visibility:hidden' => ! $src]) onerror="this.style.visibility='hidden'">
      @endif
      <div class="grow">
        <input type="file" wire:model="imageFiles.{{ $imgPath }}" accept="image/*">
        <div wire:loading wire:target="imageFiles.{{ $imgPath }}" class="muted" style="font-size:.78rem">Téléversement…</div>
        @error('image') <span class="inline-err">{{ $message }}</span> @enderror
        <input type="text" wire:model="{{ $path }}.alt" placeholder="Texte alternatif (SEO + accessibilité)">
        @if ($src || $pending)
          <button type="button" class="mkt-btn sm secondary" style="align-self:flex-start" wire:click="removeImage('{{ $path }}')">Retirer l'image</button>
        @endif
      </div>
    </div>
  </div>
@else
  @php
    $locales = config('locales.supported');
    $localeLabels = ['fr' => 'Français', 'en' => 'English'];
  @endphp
  <div class="field">
    <label>{{ $label }}</label>
    <div class="bilingual-grid">
      @foreach ($locales as $locale)
        <div class="bilingual-cell">
          <span class="bilingual-tag">{{ $localeLabels[$locale] ?? strtoupper($locale) }}</span>
          @if ($type === 'textarea' || $type === 'list')
            <textarea wire:model="{{ $path }}.{{ $locale }}" rows="{{ $type === 'list' ? 4 : 3 }}"></textarea>
          @else
            <input type="text" wire:model="{{ $path }}.{{ $locale }}">
          @endif
        </div>
      @endforeach
    </div>
    @if ($type === 'list')
      <span class="hint">Une entrée par ligne.</span>
    @elseif ($type === 'html')
      <span class="hint">Balises autorisées : &lt;br&gt;, &lt;em&gt;, &lt;strong&gt;.</span>
    @endif
  </div>
@endif
