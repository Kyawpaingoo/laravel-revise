const bahtFormatter = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'THB',
    currencyDisplay: 'narrowSymbol',
});

/** Format integer satang for display, e.g. 39050 → "฿390.50". */
export function formatMoney(cents: number): string {
    return bahtFormatter.format(cents / 100);
}

const compactBahtFormatter = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'THB',
    currencyDisplay: 'narrowSymbol',
    notation: 'compact',
    maximumFractionDigits: 1,
});

/** Format integer satang for tight spaces, e.g. 139050000 → "฿1.4M". */
export function formatMoneyCompact(cents: number): string {
    return compactBahtFormatter.format(cents / 100);
}

/** Format integer satang for a text input, e.g. 39050 → "390.50". */
export function centsToInput(cents: number | null): string {
    if (cents === null) {
        return '';
    }

    const baht = Math.trunc(cents / 100);
    const satang = String(cents % 100).padStart(2, '0');

    return `${baht}.${satang}`;
}

/**
 * Parse a typed baht amount to integer satang without float arithmetic, e.g.
 * "1,390.5" → 139050. Returns null when it is empty or not a valid amount.
 */
export function inputToCents(input: string): number | null {
    const match = /^(\d+)(?:\.(\d{1,2}))?$/.exec(
        input.trim().replaceAll(',', ''),
    );

    if (match === null) {
        return null;
    }

    return Number(match[1] + (match[2] ?? '').padEnd(2, '0'));
}
