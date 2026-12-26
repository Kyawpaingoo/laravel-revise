import { findSku } from '@/components/shop/variant-selection';
import type { VariantSelection } from '@/components/shop/variant-selection';
import { cn } from '@/lib/utils';
import type { StoreProductOption, StoreSku } from '@/types';

/**
 * One radio group per option. Values that cannot be bought together with the
 * rest of the selection are crossed out but stay selectable, so customers can
 * still reach every combination.
 */
export default function VariantPicker({
    options,
    skus,
    selection,
    onSelectionChange,
}: {
    options: StoreProductOption[];
    skus: StoreSku[];
    selection: VariantSelection;
    onSelectionChange: (selection: VariantSelection) => void;
}) {
    return options.map((option) => (
        <fieldset key={option.id}>
            <legend className="mb-2 text-sm font-medium">{option.name}</legend>
            <div className="flex flex-wrap gap-2">
                {option.values.map((value) => {
                    const next = { ...selection, [option.id]: value.id };
                    const sku = findSku(skus, next);
                    const isBuyable = sku !== undefined && sku.stock > 0;

                    return (
                        <label
                            key={value.id}
                            className={cn(
                                'relative inline-flex h-9 min-w-9 cursor-pointer items-center justify-center rounded-md border border-input px-3 text-sm font-medium shadow-xs transition-colors hover:bg-accent has-checked:border-primary has-checked:bg-primary has-checked:text-primary-foreground has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50',
                                !isBuyable &&
                                    'border-dashed text-muted-foreground line-through',
                            )}
                        >
                            <input
                                type="radio"
                                name={`option-${option.id}`}
                                value={value.id}
                                checked={selection[option.id] === value.id}
                                onChange={() => onSelectionChange(next)}
                                className="sr-only"
                            />
                            {value.value}
                            {!isBuyable && (
                                <span className="sr-only">
                                    {sku ? ' (out of stock)' : ' (unavailable)'}
                                </span>
                            )}
                        </label>
                    );
                })}
            </div>
        </fieldset>
    ));
}
