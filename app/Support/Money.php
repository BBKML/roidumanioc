<?php

namespace App\Support;

/** Format monétaire FCFA unique pour tout le back-office (« 12 500 FCFA »). */
final class Money
{
    public static function fcfa(int|float|null $amount): string
    {
        return number_format((int) $amount, 0, ',', ' ').' FCFA';
    }
}
