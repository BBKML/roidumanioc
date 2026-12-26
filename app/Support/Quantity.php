<?php

namespace App\Support;

use App\Enums\CropUnit;

/** Affichage d'une quantité + unité (« 1 250,5 sacs ») sans zéros décimaux inutiles. */
final class Quantity
{
    public static function format(int|float|string|null $quantity, CropUnit|string|null $unit = null): string
    {
        if ($quantity === null || $quantity === '') {
            return '—';
        }

        $number = rtrim(rtrim(number_format((float) $quantity, 2, ',', ' '), '0'), ',');
        $label = $unit instanceof CropUnit ? $unit->label() : (CropUnit::tryFrom((string) $unit)?->label() ?? (string) $unit);

        return trim($number.' '.$label);
    }
}
