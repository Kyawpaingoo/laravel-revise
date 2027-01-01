<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Reads values typed into a spreadsheet. Each returns null when the text
 * cannot be read as that kind of value.
 */
class ImportValue
{
    public static function boolean(string $text): ?bool
    {
        return match (Str::lower($text)) {
            'yes', 'y', 'true', '1', 'active' => true,
            'no', 'n', 'false', '0', 'inactive' => false,
            default => null,
        };
    }

    public static function integer(string $text): ?int
    {
        $digits = str_replace(',', '', $text);

        return preg_match('/\A\d{1,12}\z/', $digits) === 1 ? (int) $digits : null;
    }

    /**
     * Read an amount in kyat as integer pyas, e.g. "39,000.50" → 3900050.
     */
    public static function cents(string $text): ?int
    {
        if (preg_match('/\A(\d{1,12})(?:\.(\d{1,2}))?\z/', str_replace(',', '', $text), $parts) !== 1) {
            return null;
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }
}
