<?php

namespace App\Filament\Support;

/**
 * Le vert de la marque pour les deux panneaux Filament (back-office et « Mon espace »).
 *
 * `Color::hex('#2f7a41')` laissait Filament recalculer toute la gamme : le vert des boutons
 * (nuance 600) sortait plus clair et plus « fluo » que celui du site public. Ici la nuance
 * 600 EST le vert du site (--leaf), 500 son vert clair (--leaf-600) et 900/950 ses verts
 * sombres (--soil-800/--soil) — mêmes couleurs que resources/css/vitrine.css.
 */
final class BrandColors
{
    /** @return array<int, string> */
    public static function primary(): array
    {
        return [
            50 => 'oklch(0.976 0.009 150.7)',   // #f3f9f4
            100 => 'oklch(0.947 0.022 149.7)',  // #e4f2e6
            200 => 'oklch(0.892 0.043 150.5)',  // #c8e4cd
            300 => 'oklch(0.812 0.076 150.0)',  // #9fd0a8
            400 => 'oklch(0.710 0.111 149.1)',  // #6db57b
            500 => 'oklch(0.612 0.142 147.8)',  // #3b9a4f
            600 => 'oklch(0.518 0.115 148.7)',  // #2f7a41
            700 => 'oklch(0.463 0.099 150.1)',  // #28683a
            800 => 'oklch(0.392 0.078 150.8)',  // #21512f
            900 => 'oklch(0.321 0.046 156.0)',  // #1e3a29
            950 => 'oklch(0.254 0.031 155.2)',  // #16271c
        ];
    }
}
