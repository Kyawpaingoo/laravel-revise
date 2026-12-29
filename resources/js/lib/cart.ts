import type { OptionLabel } from '@/types';

/** Mirrors SetCartQuantity::MAX_QUANTITY on the server. */
export const MAX_QUANTITY = 99;

/** Describe the chosen options, e.g. "Size: M, Color: Black". */
export function formatOptions(labels: OptionLabel[]): string {
    return labels.map(({ name, value }) => `${name}: ${value}`).join(', ');
}
