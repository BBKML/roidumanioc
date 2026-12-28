@props(['status'])
@php
    $value = $status instanceof \BackedEnum ? $status->value : $status;
    $label = ($status instanceof \BackedEnum && method_exists($status, 'label')) ? $status->label() : \Illuminate\Support\Str::headline((string) $value);
    // Couleurs partagées avec le back-office Filament (une seule table : App\Support\StatusColor).
    $cls = \App\Support\StatusColor::tone($status);
@endphp
<span {{ $attributes->merge(['class' => "pill $cls"]) }}><span class="dot"></span>{{ $label }}</span>
