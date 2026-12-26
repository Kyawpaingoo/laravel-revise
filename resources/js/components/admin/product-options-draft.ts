import type { ProductDetail } from '@/types';

export type ValueDraft = {
    /** Stable React key; new rows have no id yet. */
    key: string;
    id: number | null;
    value: string;
};

export type OptionDraft = {
    key: string;
    id: number | null;
    name: string;
    values: ValueDraft[];
};

/** Start editing from the options as saved on the server. */
export function toOptionDrafts(
    options: ProductDetail['options'],
): OptionDraft[] {
    return options.map((option) => ({
        key: `option-${option.id}`,
        id: option.id,
        name: option.name,
        values: option.values.map((value) => ({
            key: `value-${value.id}`,
            id: value.id,
            value: value.value,
        })),
    }));
}

/** The request payload: the drafts without their React keys. */
export function toOptionsPayload(drafts: OptionDraft[]) {
    return drafts.map(({ id, name, values }) => ({
        id,
        name: name.trim(),
        values: values.map((value) => ({
            id: value.id,
            value: value.value.trim(),
        })),
    }));
}

export function hasOptionChanges(
    drafts: OptionDraft[],
    options: ProductDetail['options'],
): boolean {
    return (
        JSON.stringify(toOptionsPayload(drafts)) !==
        JSON.stringify(toOptionsPayload(toOptionDrafts(options)))
    );
}

/** How many SKUs the saved options allow: one per combination of values. */
export function countCombinations(options: ProductDetail['options']): number {
    return options.reduce((count, option) => count * option.values.length, 1);
}
