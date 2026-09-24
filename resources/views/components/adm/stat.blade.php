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
