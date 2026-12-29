<?php

namespace App\Support;

class Money
{
    /**
     * Format integer satang for display, e.g. 139050 → "฿1,390.50".
     */
    public static function format(int $cents): string
    {
        return '฿'.number_format($cents / 100, 2);
    }
}
