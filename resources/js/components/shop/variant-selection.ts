import type { StoreProductDetail, StoreSku } from '@/types';

/** The chosen value ID by option ID. */
export type VariantSelection = Record<number, number>;

/** Find the SKU made of exactly the selected values, if there is one. */
export function findSku(
    skus: StoreSku[],
    selection: VariantSelection,
): StoreSku | undefined {
    const valueIds = Object.values(selection);

    return skus.find(
        (sku) =>
            sku.option_value_ids.length === valueIds.length &&
            valueIds.every((id) => sku.option_value_ids.includes(id)),
    );
}

/** Start on the first SKU that can be bought, or the first one otherwise. */
export function initialSelection({
    options,
    skus,
}: Pick<StoreProductDetail, 'options' | 'skus'>): VariantSelection {
    const sku = skus.find(({ stock }) => stock > 0) ?? skus[0];
    const selection: VariantSelection = {};

    for (const option of options) {
        const value = option.values.find(({ id }) =>
            sku?.option_value_ids.includes(id),
        );

        if (value !== undefined) {
            selection[option.id] = value.id;
        }
    }

    return selection;
}
