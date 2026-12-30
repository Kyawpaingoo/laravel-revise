import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import AddressLines from '@/components/address-lines';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import OrderItems from '@/components/order-items';
import OrderStatusBadge from '@/components/order-status-badge';
import OrderTotals from '@/components/order-totals';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AdminLayout from '@/layouts/admin-layout';
import { formatDateTime } from '@/lib/date';
import { show as showCustomer } from '@/routes/admin/customers';
import { index, update } from '@/routes/admin/orders';
import type { AdminOrderDetail, OrderStatus, PaymentStatus } from '@/types';

const stepLabels: Partial<Record<OrderStatus, string>> = {
    processing: 'Start processing',
    shipped: 'Mark as shipped',
    delivered: 'Mark as delivered',
};

const paymentLabels: Record<PaymentStatus, string> = {
    pending: 'Pending',
    paid: 'Paid',
    failed: 'Failed',
    expired: 'Expired',
};

export default function OrderShow({ order }: { order: AdminOrderDetail }) {
    const isClosed = order.status === 'cancelled' || order.status === 'expired';

    return (
        <>
            <Head title={`Order ${order.number}`} />

            <Link
                href={index()}
                className="mb-4 inline-block text-sm text-muted-foreground hover:text-foreground"
            >
                ← Orders
            </Link>

            <div className="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div className="grid gap-1">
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
                <StatusActions key={order.status} order={order} />
            </div>

            {isClosed && order.payment?.status === 'paid' && (
                <Alert variant="destructive" className="mb-6">
                    <AlertTitle>This order needs a refund</AlertTitle>
                    <AlertDescription>
                        The customer paid, but the order is closed. Refund the
                        payment in 2C2P, using the reference below.
                    </AlertDescription>
                </Alert>
            )}

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <Card>
                    <CardHeader>
                        <CardTitle>Items</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-6">
                        <OrderItems items={order.items} showSkuCodes />
                        <OrderTotals
                            subtotalCents={order.subtotal_cents}
                            shippingCents={order.shipping_cents}
                            totalCents={order.total_cents}
                        />
                    </CardContent>
                </Card>

                <div className="grid gap-6">
                    <CustomerCard customer={order.customer} />
                    <Card>
                        <CardHeader>
                            <CardTitle>Shipping address</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <AddressLines address={order.shipping_address} />
                        </CardContent>
                    </Card>
                    {order.payment && <PaymentCard payment={order.payment} />}
                </div>
            </div>
        </>
    );
}

OrderShow.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function StatusActions({ order }: { order: AdminOrderDetail }) {
    const [isSaving, setIsSaving] = useState(false);
    const [isCancelling, setIsCancelling] = useState(false);
    const [error, setError] = useState<string>();

    function moveTo(status: OrderStatus) {
        router.patch(
            update.url(order.number),
            { status },
            {
                preserveScroll: true,
                onStart: () => setIsSaving(true),
                onError: (errors) => setError(errors.status),
                onFinish: () => {
                    setIsSaving(false);
                    setIsCancelling(false);
                },
            },
        );
    }

    if (order.next_statuses.length === 0) {
        return null;
    }

    return (
        <div className="grid justify-items-end gap-2">
            <div className="flex flex-wrap gap-2">
                {order.next_statuses.map((status) =>
                    status === 'cancelled' ? (
                        <Button
                            key={status}
                            variant="outline"
                            disabled={isSaving}
                            onClick={() => setIsCancelling(true)}
                        >
                            Cancel order
                        </Button>
                    ) : (
                        <Button
                            key={status}
                            disabled={isSaving}
                            onClick={() => moveTo(status)}
                        >
                            {stepLabels[status]}
                        </Button>
                    ),
                )}
            </div>
            <InputError message={error} />

            <ConfirmDialog
                open={isCancelling}
                onOpenChange={setIsCancelling}
                onConfirm={() => moveTo('cancelled')}
                processing={isSaving}
                title="Cancel this order?"
                description={
                    order.payment?.status === 'paid'
                        ? 'Its products go back in stock and the customer gets an email. The payment is not refunded automatically: do that in 2C2P.'
                        : 'Its products go back in stock and the customer gets an email.'
                }
                confirmLabel="Cancel order"
                cancelLabel="Keep order"
            />
        </div>
    );
}

function CustomerCard({
    customer,
}: {
    customer: AdminOrderDetail['customer'];
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Customer</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-1 text-sm">
                {customer === null ? (
                    <p className="text-muted-foreground">Deleted customer</p>
                ) : (
                    <>
                        {customer.is_customer ? (
                            <Link
                                href={showCustomer(customer.id)}
                                className="font-medium break-words hover:underline"
                            >
                                {customer.name}
                            </Link>
                        ) : (
                            <p className="font-medium break-words">
                                {customer.name}
                            </p>
                        )}
                        <p className="break-all text-muted-foreground">
                            {customer.email}
                        </p>
                    </>
                )}
            </CardContent>
        </Card>
    );
}

function PaymentCard({
    payment,
}: {
    payment: NonNullable<AdminOrderDetail['payment']>;
}) {
    const details = [
        ['Invoice', payment.invoice_no],
        ['2C2P reference', payment.tran_ref],
        ['Response code', payment.resp_code],
        ['Channel', payment.channel_code],
        ['Paid at', payment.paid_at && formatDateTime(payment.paid_at)],
    ].filter(([, value]) => value);

    return (
        <Card>
            <CardHeader>
                <div className="flex items-center justify-between gap-2">
                    <CardTitle>Payment</CardTitle>
                    <Badge
                        variant={
                            payment.status === 'paid' ? 'success' : 'secondary'
                        }
                    >
                        {paymentLabels[payment.status]}
                    </Badge>
                </div>
            </CardHeader>
            <CardContent>
                <dl className="grid gap-3 text-sm">
                    {details.map(([label, value]) => (
                        <div key={label} className="grid gap-0.5">
                            <dt className="text-muted-foreground">{label}</dt>
                            <dd className="break-all">{value}</dd>
                        </div>
                    ))}
                </dl>
            </CardContent>
        </Card>
    );
}
