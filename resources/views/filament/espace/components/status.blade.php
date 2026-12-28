{{-- Pastille de statut (valeur d'enum) — couleurs partagées avec le back-office (App\Support\StatusColor). --}}
@props(['status'])
@php
    $label = ($status instanceof \BackedEnum && method_exists($status, 'label'))
        ? $status->label()
        : \Illuminate\Support\Str::headline((string) ($status instanceof \BackedEnum ? $status->value : $status));
@endphp
<x-filament::badge :color="\App\Support\StatusColor::filament($status)" {{ $attributes }}>{{ $label }}</x-filament::badge>
