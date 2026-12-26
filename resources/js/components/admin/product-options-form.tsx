import { router } from '@inertiajs/react';
import { useId, useRef, useState } from 'react';
import type { SubmitEvent } from 'react';
import { toOptionsPayload } from '@/components/admin/product-options-draft';
import type {
    OptionDraft,
    ValueDraft,
} from '@/components/admin/product-options-draft';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { update } from '@/routes/admin/products/options';
import type { ProductDetail } from '@/types';

const MAX_OPTIONS = 3;
const MAX_VALUES = 20;

/** Move the item at `index` one place up (-1) or down (1). */
function move<T>(items: T[], index: number, offset: -1 | 1): T[] {
    const moved = [...items];
    const [item] = moved.splice(index, 1);
    moved.splice(index + offset, 0, item);

    return moved;
}

function MoveButtons({
    label,
    isFirst,
    isLast,
    disabled,
    onMove,
}: {
    label: string;
    isFirst: boolean;
    isLast: boolean;
    disabled: boolean;
    onMove: (offset: -1 | 1) => void;
}) {
    return (
        <>
            <Button
                variant="ghost"
                size="icon"
                aria-label={`Move ${label} up`}
                disabled={disabled || isFirst}
                onClick={() => onMove(-1)}
            >
                <span aria-hidden="true">&uarr;</span>
            </Button>
            <Button
                variant="ghost"
                size="icon"
                aria-label={`Move ${label} down`}
                disabled={disabled || isLast}
                onClick={() => onMove(1)}
            >
                <span aria-hidden="true">&darr;</span>
            </Button>
        </>
    );
}

export default function ProductOptionsForm({
    product,
    drafts,
    onDraftsChange,
    hasChanges,
    isBusy,
    onBusyChange,
}: {
    product: ProductDetail;
    drafts: OptionDraft[];
    onDraftsChange: (drafts: OptionDraft[] | null) => void;
    hasChanges: boolean;
    isBusy: boolean;
    onBusyChange: (isBusy: boolean) => void;
}) {
    const id = useId();
    const nextKey = useRef(0);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [isSaving, setIsSaving] = useState(false);

    const hasSkus = product.skus.length > 0;
    const usedValues = new Map(
        product.options.flatMap((option) =>
            option.values
                .filter((value) => value.is_used)
                .map((value) => [value.id, value.value] as const),
        ),
    );

    function newValue(): ValueDraft {
        return { key: `new-${nextKey.current++}`, id: null, value: '' };
    }

    /** Apply a change that shifts rows: errors are keyed by row number. */
    function changeRows(changed: OptionDraft[]) {
        setErrors({});
        onDraftsChange(changed);
    }

    function changeValues(optionKey: string, values: ValueDraft[]) {
        changeRows(
            drafts.map((option) =>
                option.key === optionKey ? { ...option, values } : option,
            ),
        );
    }

    function addOption() {
        changeRows([
            ...drafts,
            {
                key: `new-${nextKey.current++}`,
                id: null,
                name: '',
                values: [newValue()],
            },
        ]);
    }

    function clearError(field: string) {
        setErrors((current) => {
            const { [field]: _cleared, ...remaining } = current;

            return remaining;
        });
    }

    function renameOption(index: number, name: string) {
        clearError(`options.${index}.name`);
        onDraftsChange(
            drafts.map((option, position) =>
                position === index ? { ...option, name } : option,
            ),
        );
    }

    function renameValue(optionIndex: number, index: number, label: string) {
        clearError(`options.${optionIndex}.values.${index}.value`);
        onDraftsChange(
            drafts.map((option, position) =>
                position === optionIndex
                    ? {
                          ...option,
                          values: option.values.map((value, valuePosition) =>
                              valuePosition === index
                                  ? { ...value, value: label }
                                  : value,
                          ),
                      }
                    : option,
            ),
        );
    }

    function save(event: SubmitEvent) {
        event.preventDefault();

        if (isBusy || !hasChanges) {
            return;
        }

        router.put(
            update.url(product.id),
            { options: toOptionsPayload(drafts) },
            {
                preserveScroll: true,
                onStart: () => {
                    onBusyChange(true);
                    setIsSaving(true);
                },
                onSuccess: () => {
                    setErrors({});
                    onDraftsChange(null);
                },
                onError: setErrors,
                onFinish: () => {
                    onBusyChange(false);
                    setIsSaving(false);
                },
            },
        );
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Options</CardTitle>
                <CardDescription>
                    What customers choose between, such as size or color. Up to{' '}
                    {MAX_OPTIONS} options with {MAX_VALUES} values each.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={save} noValidate className="grid gap-6">
                    {hasSkus && (
                        <p className="text-sm text-muted-foreground">
                            This product has SKUs, so options cannot be added or
                            removed. Delete its SKUs first. You can still
                            rename, reorder and add values.
                        </p>
                    )}

                    {drafts.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            No options. The product is sold as a single SKU.
                        </p>
                    )}

                    {drafts.map((option, optionIndex) => {
                        const field = `options.${optionIndex}`;
                        const optionLabel =
                            option.name.trim() || `option ${optionIndex + 1}`;
                        const nameId = `${id}-${option.key}`;
                        const nameError =
                            errors[`${field}.name`] ?? errors[`${field}.id`];
                        const usedLabels = option.values.flatMap(
                            (value) => usedValues.get(value.id ?? 0) ?? [],
                        );

                        return (
                            <fieldset
                                key={option.key}
                                className="grid min-w-0 gap-4 rounded-lg border p-4"
                            >
                                <legend className="sr-only">
                                    {optionLabel}
                                </legend>

                                <div className="grid gap-2">
                                    <Label htmlFor={nameId}>Option name</Label>
                                    <div className="flex items-center gap-1">
                                        <Input
                                            id={nameId}
                                            value={option.name}
                                            maxLength={255}
                                            placeholder="Size"
                                            disabled={isSaving}
                                            aria-invalid={Boolean(nameError)}
                                            aria-describedby={`${nameId}-error`}
                                            onChange={(event) =>
                                                renameOption(
                                                    optionIndex,
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <MoveButtons
                                            label={optionLabel}
                                            isFirst={optionIndex === 0}
                                            isLast={
                                                optionIndex ===
                                                drafts.length - 1
                                            }
                                            disabled={isSaving}
                                            onMove={(offset) =>
                                                changeRows(
                                                    move(
                                                        drafts,
                                                        optionIndex,
                                                        offset,
                                                    ),
                                                )
                                            }
                                        />
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            aria-label={`Remove ${optionLabel}`}
                                            disabled={
                                                isSaving ||
                                                (hasSkus && option.id !== null)
                                            }
                                            onClick={() =>
                                                changeRows(
                                                    drafts.filter(
                                                        ({ key }) =>
                                                            key !== option.key,
                                                    ),
                                                )
                                            }
                                        >
                                            <span aria-hidden="true">
                                                &times;
                                            </span>
                                        </Button>
                                    </div>
                                    <InputError
                                        id={`${nameId}-error`}
                                        message={nameError}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <p className="text-sm leading-none font-medium">
                                        Values
                                    </p>
                                    <ul className="grid gap-2 lg:grid-cols-2 lg:gap-x-6">
                                        {option.values.map((value, index) => {
                                            const valueField = `${field}.values.${index}`;
                                            const valueError =
                                                errors[`${valueField}.value`] ??
                                                errors[`${valueField}.id`];
                                            const valueLabel =
                                                value.value.trim() ||
                                                `value ${index + 1}`;
                                            const errorId = `${id}-${value.key}-error`;

                                            return (
                                                <li
                                                    key={value.key}
                                                    className="grid content-start gap-1"
                                                >
                                                    <div className="flex items-center gap-1">
                                                        <Input
                                                            value={value.value}
                                                            maxLength={255}
                                                            disabled={isSaving}
                                                            aria-label={`Value ${index + 1} of ${optionLabel}`}
                                                            aria-invalid={Boolean(
                                                                valueError,
                                                            )}
                                                            aria-describedby={
                                                                errorId
                                                            }
                                                            onChange={(event) =>
                                                                renameValue(
                                                                    optionIndex,
                                                                    index,
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                        />
                                                        <MoveButtons
                                                            label={valueLabel}
                                                            isFirst={
                                                                index === 0
                                                            }
                                                            isLast={
                                                                index ===
                                                                option.values
                                                                    .length -
                                                                    1
                                                            }
                                                            disabled={isSaving}
                                                            onMove={(offset) =>
                                                                changeValues(
                                                                    option.key,
                                                                    move(
                                                                        option.values,
                                                                        index,
                                                                        offset,
                                                                    ),
                                                                )
                                                            }
                                                        />
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Remove ${valueLabel}`}
                                                            disabled={
                                                                isSaving ||
                                                                usedValues.has(
                                                                    value.id ??
                                                                        0,
                                                                )
                                                            }
                                                            onClick={() =>
                                                                changeValues(
                                                                    option.key,
                                                                    option.values.filter(
                                                                        ({
                                                                            key,
                                                                        }) =>
                                                                            key !==
                                                                            value.key,
                                                                    ),
                                                                )
                                                            }
                                                        >
                                                            <span aria-hidden="true">
                                                                &times;
                                                            </span>
                                                        </Button>
                                                    </div>
                                                    <InputError
                                                        id={errorId}
                                                        message={valueError}
                                                    />
                                                </li>
                                            );
                                        })}
                                    </ul>
                                    <InputError
                                        message={errors[`${field}.values`]}
                                    />
                                    {usedLabels.length > 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            Used by SKUs:{' '}
                                            {usedLabels.join(', ')}. To remove
                                            one of these values, delete the SKUs
                                            that use it first.
                                        </p>
                                    )}
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        className="justify-self-start"
                                        aria-label={`Add a value to ${optionLabel}`}
                                        disabled={
                                            isSaving ||
                                            option.values.length >= MAX_VALUES
                                        }
                                        onClick={() =>
                                            changeValues(option.key, [
                                                ...option.values,
                                                newValue(),
                                            ])
                                        }
                                    >
                                        Add value
                                    </Button>
                                </div>
                            </fieldset>
                        );
                    })}

                    <InputError message={errors.options} />

                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            variant="outline"
                            disabled={
                                isSaving ||
                                hasSkus ||
                                drafts.length >= MAX_OPTIONS
                            }
                            onClick={addOption}
                        >
                            Add option
                        </Button>
                        <Button type="submit" disabled={isBusy || !hasChanges}>
                            {isSaving && <Spinner />}
                            Save options
                        </Button>
                        {hasChanges && (
                            <Button
                                variant="ghost"
                                disabled={isSaving}
                                onClick={() => {
                                    setErrors({});
                                    onDraftsChange(null);
                                }}
                            >
                                Discard changes
                            </Button>
                        )}
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}
