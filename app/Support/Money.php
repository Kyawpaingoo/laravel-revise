<?php

namespace App\Support;

class Money
{
    /**
     * Format integer pyas for display, e.g. 139000 → "1,390 Ks".
     *
     * Pyas are hardly used, so they show only when there are any.
     */
    public static function format(int $cents): string
    {
        return number_format($cents / 100, $cents % 100 === 0 ? 0 : 2).' Ks';
    }
}
