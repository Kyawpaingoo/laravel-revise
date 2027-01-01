import { router } from '@inertiajs/react';
import { useId, useState } from 'react';
import type { ComponentProps, SubmitEvent } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { TableCell, TableRow } from '@/components/ui/table';
import { formatDateTime } from '@/lib/date';
import { centsToInput, inputToCents } from '@/lib/money';
import { cn } from '@/lib/utils';
import { destroy, update } from '@/routes/admin/products/skus';
import type { ProductSku } from '@/types';

const MAX_STOCK = 1_000_000;

type SkuFields = {
    code: string;
    price: string;
    compareAtPrice: string;
    stock: string;
    isActive: boolean;
};

/** Only the fields the admin touched, so the others follow the server. */
type SkuEdits = Partial<SkuFields> & {
    /** The stock on screen when the admin started changing it. */
    expectedStock?: number;
};

/** Errors by the name the server uses for the field. */
type SkuErrors = Record<string, string>;

function toFields(sku: ProductSku): SkuFields {
    return {
        code: sku.code,
        price: centsToInput(sku.price_cents),
        compareAtPrice: centsToInput(sku.compare_at_price_cents),
        stock: String(sku.stock),
        isActive: sku.is_active,
    };
}

/** Catch what cannot be sent as a number; the server checks the rest. */
function findInputErrors(fields: SkuFields): SkuErrors {
    const errors: SkuErrors = {};
    const amountError = 'Enter an amount in kyat, such as 5000 or 5000.50.';

    if (inputToCents(fields.price) === null) {
        errors.price_cents = amountError;
    }

    if (
        fields.compareAtPrice.trim() !== '' &&
        inputToCents(fields.compareAtPrice) === null
    ) {
        errors.compare_at_price_cents = amountError;
    }

    if (
        !/^\d+$/.test(fields.stock.trim()) ||
        Number(fields.stock) > MAX_STOCK
    ) {
        errors.stock = `Enter a whole number from 0 to ${MAX_STOCK.toLocaleString('en-US')}.`;
    }

    return errors;
}

/** A labelled input; the label shows only where the column headings do not. */
function SkuField({
    label,
    error,
    className,
    ...props
}: ComponentProps<typeof Input> & { label: string; error?: string }) {
    const id = useId();

    return (
        <div className="grid gap-2">
            <Label htmlFor={id} className="xl:sr-only">
                {label}
            </Label>
            <Input
                id={id}
                aria-invalid={Boolean(error)}
                aria-describedby={`${id}-error`}
                className={className}
                {...props}
            />
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}

export default function SkuRow({
    productId,
    sku,
    isBusy,
    onBusyChange,
}: {
    productId: number;
    sku: ProductSku;
    isBusy: boolean;
    onBusyChange: (isBusy: boolean) => void;
}) {
    const id = useId();
    const [edits, setEdits] = useState<SkuEdits>({});
    const [errors, setErrors] = useState<SkuErrors>({});
    const [pending, setPending] = useState<'save' | 'delete' | null>(null);
    const [isConfirmingDelete, setIsConfirmingDelete] = useState(false);

    const saved = toFields(sku);
    const fields: SkuFields = { ...saved, ...edits };
    const hasChanges =
        fields.code !== saved.code ||
        fields.price !== saved.price ||
        fields.compareAtPrice !== saved.compareAtPrice ||
        fields.stock !== saved.stock ||
        fields.isActive !== saved.isActive;

    const variant = sku.option_labels.join(' / ') || 'Default';
    const formId = `${id}-form`;
    const cellClassName = 'max-xl:p-0 xl:px-1.5 xl:align-top';

    function edit(changes: SkuEdits, field: string) {
        setEdits((current) => ({ ...current, ...changes }));
        setErrors((current) => {
            const { [field]: _cleared, ...remaining } = current;

            return remaining;
        });
    }

    function save(event: SubmitEvent) {
        event.preventDefault();

        if (isBusy || !hasChanges) {
            return;
        }

        const inputErrors = findInputErrors(fields);
        setErrors(inputErrors);

        if (Object.keys(inputErrors).length > 0) {
            return;
        }

        router.put(
            update.url({ product: productId, sku: sku.id }),
            {
                code: fields.code.trim(),
                price_cents: inputToCents(fields.price),
                compare_at_price_cents: inputToCents(fields.compareAtPrice),
                stock: Number(fields.stock),
                expected_stock: edits.expectedStock ?? sku.stock,
                is_active: fields.isActive,
            },
            {
                preserveScroll: true,
                onStart: () => {
                    onBusyChange(true);
                    setPending('save');
                },
                onSuccess: () => setEdits({}),
                onError: (serverErrors) => {
                    setErrors(serverErrors);

                    // The amount itself was checked above, so this is a stock
                    // conflict: show the current stock and start over from it.
                    if (serverErrors.stock) {
                        setEdits(
                            ({
                                stock: _stock,
                                expectedStock: _expectedStock,
                                ...others
                            }) => others,
                        );
                    }
                },
                onFinish: () => {
                    onBusyChange(false);
                    setPending(null);
                },
            },
        );
    }

    function deleteSku() {
        router.delete(destroy.url({ product: productId, sku: sku.id }), {
            preserveScroll: true,
            onStart: () => {
                onBusyChange(true);
                setPending('delete');
            },
            onFinish: () => {
                onBusyChange(false);
                setPending(null);
                setIsConfirmingDelete(false);
            },
        });
    }

    return (
        <TableRow className="max-xl:grid max-xl:gap-4 max-xl:rounded-lg max-xl:border max-xl:p-4 max-xl:last:border! sm:max-xl:grid-cols-2">
            <TableCell
                className={cn(
                    cellClassName,
                    'font-medium sm:max-xl:col-span-2 xl:pt-5',
                )}
            >
                {variant}
            </TableCell>
            <TableCell className={cn(cellClassName, 'xl:min-w-36')}>
                <SkuField
                    label="Code"
                    form={formId}
                    value={fields.code}
                    maxLength={255}
                    autoComplete="off"
                    className="uppercase"
                    disabled={pending !== null}
                    error={errors.code}
                    onChange={(event) =>
                        edit({ code: event.target.value }, 'code')
                    }
                />
            </TableCell>
            <TableCell className={cn(cellClassName, 'xl:min-w-28')}>
                <SkuField
                    label="Price (Ks)"
                    form={formId}
                    value={fields.price}
                    inputMode="decimal"
                    autoComplete="off"
                    disabled={pending !== null}
                    error={errors.price_cents}
                    onChange={(event) =>
                        edit({ price: event.target.value }, 'price_cents')
                    }
                />
            </TableCell>
            <TableCell className={cn(cellClassName, 'xl:min-w-28')}>
                <SkuField
                    label="Compare-at price (Ks)"
                    form={formId}
                    value={fields.compareAtPrice}
                    inputMode="decimal"
                    autoComplete="off"
                    placeholder="None"
                    disabled={pending !== null}
                    error={errors.compare_at_price_cents}
                    onChange={(event) =>
                        edit(
                            { compareAtPrice: event.target.value },
                            'compare_at_price_cents',
                        )
                    }
                />
            </TableCell>
            <TableCell className={cn(cellClassName, 'xl:min-w-24')}>
                <SkuField
                    label="Stock"
                    form={formId}
                    value={fields.stock}
                    inputMode="numeric"
                    autoComplete="off"
                    disabled={pending !== null}
                    error={errors.stock}
                    onChange={(event) =>
                        edit(
                            {
                                stock: event.target.value,
                                expectedStock: edits.expectedStock ?? sku.stock,
                            },
                            'stock',
                        )
                    }
                />
            </TableCell>
            <TableCell className={cn(cellClassName, 'xl:pt-5')}>
                <Label>
                    <Checkbox
                        form={formId}
                        checked={fields.isActive}
                        disabled={pending !== null}
                        onChange={(event) =>
                            edit(
                                { isActive: event.target.checked },
                                'is_active',
                            )
                        }
                    />
                    <span className="xl:sr-only">Active</span>
                </Label>
                <InputError message={errors.is_active} />
            </TableCell>
            <TableCell
                className={cn(cellClassName, 'text-sm xl:min-w-24 xl:pt-3')}
            >
                <span className="text-muted-foreground xl:sr-only">
                    Created at{' '}
                </span>
                {sku.created_at && formatDateTime(sku.created_at)}
            </TableCell>
            <TableCell className={cn(cellClassName, 'sm:max-xl:col-span-2')}>
                <form
                    id={formId}
                    onSubmit={save}
                    noValidate
                    className="flex gap-2 xl:justify-end"
                >
                    <Button
                        type="submit"
                        aria-label={`Save ${variant}`}
                        disabled={isBusy || !hasChanges}
                    >
                        {pending === 'save' && <Spinner />}
                        Save
                    </Button>
                    <Button
                        variant="outline"
                        aria-label={`Delete ${variant}`}
                        disabled={isBusy}
                        onClick={() => setIsConfirmingDelete(true)}
                    >
                        Delete
                    </Button>
                </form>
                <ConfirmDialog
                    open={isConfirmingDelete}
                    onOpenChange={setIsConfirmingDelete}
                    onConfirm={deleteSku}
                    title={`Delete ${sku.code}?`}
                    description="Its price and stock are lost. You can generate the combination again later."
                    processing={pending === 'delete'}
                />
            </TableCell>
        </TableRow>
    );
}
