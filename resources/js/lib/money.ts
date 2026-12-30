const wholeFormatter = new Intl.NumberFormat('en-US', {
    maximumFractionDigits: 0,
});

const fractionFormatter = new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

/**
 * Format integer pyas for display, e.g. 139000 → "1,390 Ks". Pyas are hardly
 * used, so they show only when there are any.
 */
export function formatMoney(cents: number): string {
    const formatter = cents % 100 === 0 ? wholeFormatter : fractionFormatter;

    return `${formatter.format(cents / 100)} Ks`;
}

const compactFormatter = new Intl.NumberFormat('en-US', {
    notation: 'compact',
    maximumFractionDigits: 1,
});

/** Format integer pyas for tight spaces, e.g. 139050000 → "1.4M Ks". */
export function formatMoneyCompact(cents: number): string {
    return `${compactFormatter.format(cents / 100)} Ks`;
}

/** Format integer pyas for a text input, e.g. 39050 → "390.50". */
export function centsToInput(cents: number | null): string {
    if (cents === null) {
        return '';
    }

    const kyat = Math.trunc(cents / 100);
    const pyas = String(cents % 100).padStart(2, '0');

    return `${kyat}.${pyas}`;
}

/**
 * Parse a typed kyat amount to integer pyas without float arithmetic, e.g.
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
