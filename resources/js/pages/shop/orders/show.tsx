import { Form, Head, Link, usePoll } from '@inertiajs/react';
import type { ReactNode } from 'react';
import OrderStatusBadge from '@/components/shop/order-status-badge';
import OrderTotals from '@/components/shop/order-totals';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import ShopLayout from '@/layouts/shop-layout';
import { formatOptions } from '@/lib/cart';
import { formatDateTime, formatTime } from '@/lib/date';
import { formatMoney } from '@/lib/money';
import { index, payment } from '@/routes/orders';
import type { OrderDetail, ShippingAddress } from '@/types';

const POLL_INTERVAL_MS = 5000;

export default function OrderShow({
    order,
    returnedFromPayment,
}: {
    order: OrderDetail;
    returnedFromPayment: boolean;
}) {
    return (
        <>
            <Head title={`Order ${order.number}`} />

            {order.status === 'pending_payment' && <OrderPoller />}

            <Link
                href={index()}
                className="mb-4 inline-block text-sm text-muted-foreground hover:text-foreground"
            >
                ← My orders
            </Link>

            <div className="mb-6 grid gap-1">
                <div className="flex flex-wrap items-center gap-3">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Order {order.number}
                    </h1>
                    <OrderStatusBadge status={order.status} />
                </div>
                <p className="text-sm text-muted-foreground">
                    Placed {formatDateTime(order.placed_at)}
                </p>
            </div>

            <div aria-live="polite" className="mb-8">
                <StatusNotice
                    order={order}
                    returnedFromPayment={returnedFromPayment}
                />
            </div>

            <div className="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <Card>
                    <CardHeader>
                        <CardTitle>Items</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-6">
                        <OrderItems order={order} />
                        <OrderTotals
                            subtotalCents={order.subtotal_cents}
                            shippingCents={order.shipping_cents}
                            totalCents={order.total_cents}
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Shipping address</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <AddressLines address={order.shipping_address} />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

OrderShow.layout = (page: ReactNode) => <ShopLayout>{page}</ShopLayout>;

/** Refreshes the order while its payment can still be confirmed. */
function OrderPoller() {
    usePoll(POLL_INTERVAL_MS, { only: ['order'] });

    return null;
}

function StatusNotice({
    order,
    returnedFromPayment,
}: {
    order: OrderDetail;
    returnedFromPayment: boolean;
}) {
    const isClosed = order.status === 'cancelled' || order.status === 'expired';

    if (isClosed && order.payment_status === 'paid') {
        return (
            <Alert variant="destructive">
                <AlertTitle>Your payment arrived too late</AlertTitle>
                <AlertDescription>
                    We received your payment after this order was closed. We
                    will review it and contact you.
                </AlertDescription>
            </Alert>
        );
    }

    if (isClosed) {
        return (
            <Alert variant="destructive">
                <AlertTitle>
                    {order.payment_status === 'failed'
                        ? 'Your payment failed'
                        : `This order was ${order.status === 'expired' ? 'not paid in time' : 'cancelled'}`}
                </AlertTitle>
                <AlertDescription>
                    The products are no longer reserved. Please place a new
                    order if you still want them.
                </AlertDescription>
            </Alert>
        );
    }

    if (order.status !== 'pending_payment') {
        return (
            <Alert variant="success">
                <AlertTitle>Thank you for your order</AlertTitle>
                <AlertDescription>
                    We received your payment and sent a confirmation to your
                    email address.
                </AlertDescription>
            </Alert>
        );
    }

    return (
        <Alert>
            <AlertTitle>
                {returnedFromPayment
                    ? 'We are confirming your payment'
                    : 'This order is awaiting payment'}
            </AlertTitle>
            <AlertDescription>
                {returnedFromPayment
                    ? 'This usually takes a few seconds. This page updates by itself.'
                    : `Pay before ${formatTime(order.expires_at)}, or the order expires and its products are released.`}
            </AlertDescription>
            {order.is_payable && (
                <PayForm
                    orderNumber={order.number}
                    returned={returnedFromPayment}
                />
            )}
        </Alert>
    );
}

function PayForm({
    orderNumber,
    returned,
}: {
    orderNumber: string;
    returned: boolean;
}) {
    return (
        <Form {...payment.form(orderNumber)} className="mt-3">
            {({ processing }) => (
                <Button
                    type="submit"
                    variant={returned ? 'outline' : 'default'}
                    disabled={processing}
                >
                    {processing && <Spinner />}
                    {returned ? 'Return to the payment page' : 'Pay now'}
                </Button>
            )}
        </Form>
    );
}

function OrderItems({ order }: { order: OrderDetail }) {
    return (
        <ul className="divide-y text-sm">
            {order.items.map((item) => (
                <li
                    key={item.id}
                    className="flex justify-between gap-4 py-3 first:pt-0"
                >
                    <div className="grid min-w-0 gap-1">
                        <p className="font-medium break-words">
                            {item.product_name}
                        </p>
                        {item.option_labels.length > 0 && (
                            <p className="text-muted-foreground">
                                {formatOptions(item.option_labels)}
                            </p>
                        )}
                        <p className="text-muted-foreground tabular-nums">
                            {formatMoney(item.unit_price_cents)} ×{' '}
                            {item.quantity}
                        </p>
                    </div>
                    <p className="tabular-nums">
                        {formatMoney(item.line_total_cents)}
                    </p>
                </li>
            ))}
        </ul>
    );
}

function AddressLines({ address }: { address: ShippingAddress }) {
    return (
        <address className="grid gap-1 text-sm break-words not-italic">
            <span className="font-medium">{address.name}</span>
            <span>{address.line1}</span>
            {address.line2 && <span>{address.line2}</span>}
            <span>
                {address.city}, {address.state} {address.postal_code}
            </span>
            <span>{address.country}</span>
            <span className="text-muted-foreground">{address.phone}</span>
        </address>
    );
}
