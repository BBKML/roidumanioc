{{--
    F08 (audit Stitch) : malgré le namespace `adm.`, ce composant émet du balisage
    `.mkt-kpi*` (marketplace.css) — dépend donc de ce que le layout appelant charge aussi
    marketplace.css (admin.blade.php et learner.blade.php le font). Nom conservé tel quel
    (pas de renommage en `x-adm.kpi`) sur décision explicite de l'audit.
--}}
@props(['label', 'value', 'hint' => null, 'tone' => 'flat'])
<div class="mkt-kpi">
  <div class="mkt-kpi-top">
    <span class="mkt-kpi-label">{{ $label }}</span>
    <span class="mkt-kpi-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{{ $slot }}</svg></span>
  </div>
  <div class="mkt-kpi-value">{{ $value }}</div>
  @if ($hint)
    <div class="mkt-kpi-hint {{ $tone === 'up' ? '' : $tone }}">{{ $hint }}</div>
  @endif
</div>
