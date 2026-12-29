import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import AddressFields from '@/components/shop/address-fields';
import OrderTotals from '@/components/shop/order-totals';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import ShopLayout from '@/layouts/shop-layout';
import { formatOptions } from '@/lib/cart';
import { formatMoney } from '@/lib/money';
import { show as cartShow } from '@/routes/cart';
import { store } from '@/routes/checkout';
import type { CartContents, SavedAddress } from '@/types';

export default function Checkout({
    contents,
    addresses,
    expiresMinutes,
}: {
    contents: CartContents;
    addresses: SavedAddress[];
    expiresMinutes: number;
}) {
    const [addressId, setAddressId] = useState<number | null>(
        addresses[0]?.id ?? null,
    );

    return (
        <>
            <Head title="Checkout" />

            <h1 className="mb-6 text-2xl font-semibold tracking-tight">
                Checkout
            </h1>

            <Form
                {...store.form()}
                className="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]"
            >
                {({ processing, errors }) => (
                    <>
                        <Card>
                            <CardHeader>
                                <CardTitle>Shipping address</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-6">
                                {addresses.length > 0 && (
                                    <AddressPicker
                                        addresses={addresses}
                                        selectedId={addressId}
                                        onSelect={setAddressId}
                                    />
                                )}
                                <InputError message={errors.address_id} />
                                {addressId === null && (
                                    <AddressFields errors={errors} />
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Order summary</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-6">
                                <SummaryLines contents={contents} />
                                <OrderTotals
                                    subtotalCents={contents.subtotal_cents}
                                    shippingCents={contents.shipping_cents}
                                    totalCents={contents.total_cents}
                                />
                                {errors.cart && (
                                    <Alert variant="destructive">
                                        <AlertDescription>
                                            {errors.cart}{' '}
                                            <Link
                                                href={cartShow()}
                                                className="font-medium underline underline-offset-4"
                                            >
                                                View cart
                                            </Link>
                                        </AlertDescription>
                                    </Alert>
                                )}
                            </CardContent>
                            <CardFooter className="flex-col gap-3">
                                <input
                                    type="hidden"
                                    name="expected_total_cents"
                                    value={contents.total_cents}
                                />
                                <Button
                                    type="submit"
                                    size="lg"
                                    className="w-full"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    Place order and pay
                                </Button>
                                <p className="text-center text-xs text-muted-foreground">
                                    You pay on 2C2P&apos;s secure page. We hold
                                    your products for {expiresMinutes} minutes.
                                </p>
                            </CardFooter>
                        </Card>
                    </>
                )}
            </Form>
        </>
    );
}

Checkout.layout = (page: ReactNode) => <ShopLayout>{page}</ShopLayout>;

function AddressPicker({
    addresses,
    selectedId,
    onSelect,
}: {
    addresses: SavedAddress[];
    selectedId: number | null;
    onSelect: (id: number | null) => void;
}) {
    return (
        <fieldset className="grid gap-3">
            <legend className="sr-only">Choose a shipping address</legend>
            {addresses.map((address) => (
                <AddressOption
                    key={address.id}
                    value={address.id}
                    checked={selectedId === address.id}
                    onSelect={() => onSelect(address.id)}
                >
                    <span className="font-medium">{address.name}</span>
                    <span className="text-muted-foreground">
                        {[
                            address.line1,
                            address.line2,
                            address.city,
                            address.state,
                            address.postal_code,
                            address.country,
                        ]
                            .filter(Boolean)
                            .join(', ')}
                    </span>
                    <span className="text-muted-foreground">
                        {address.phone}
                    </span>
                </AddressOption>
            ))}
            <AddressOption
                value=""
                checked={selectedId === null}
                onSelect={() => onSelect(null)}
            >
                <span className="font-medium">Use a new address</span>
            </AddressOption>
        </fieldset>
    );
}

function AddressOption({
    value,
    checked,
    onSelect,
    children,
}: {
    value: number | '';
    checked: boolean;
    onSelect: () => void;
    children: ReactNode;
}) {
    return (
        <label className="flex cursor-pointer items-start gap-3 rounded-lg border p-4 text-sm hover:bg-accent has-checked:border-primary has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50">
            <input
                type="radio"
                name="address_id"
                value={value}
                checked={checked}
                onChange={onSelect}
                className="mt-0.5 accent-primary outline-none"
            />
            <span className="grid min-w-0 gap-1 break-words">{children}</span>
        </label>
    );
}

function SummaryLines({ contents }: { contents: CartContents }) {
    return (
        <ul className="grid gap-4 text-sm">
            {contents.lines.map((line) => (
                <li key={line.sku_id} className="flex justify-between gap-4">
                    <div className="min-w-0">
                        <p className="break-words">
                            {line.product_name}{' '}
                            <span className="text-muted-foreground">
                                × {line.quantity}
                            </span>
                        </p>
                        {line.option_labels.length > 0 && (
                            <p className="text-muted-foreground">
                                {formatOptions(line.option_labels)}
                            </p>
                        )}
                    </div>
                    <p className="tabular-nums">
                        {formatMoney(line.line_total_cents)}
                    </p>
                </li>
            ))}
        </ul>
    );
}
