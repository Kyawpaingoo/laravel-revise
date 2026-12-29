import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import CartLineRow from '@/components/shop/cart-line-row';
import OrderTotals from '@/components/shop/order-totals';
import { Button, buttonVariants } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import ShopLayout from '@/layouts/shop-layout';
import { create as checkout } from '@/routes/checkout';
import { index as productsIndex } from '@/routes/products';
import type { CartContents } from '@/types';

export default function Cart({ contents }: { contents: CartContents }) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Cart" />

            <h1 className="mb-6 text-2xl font-semibold tracking-tight">Cart</h1>

            {contents.lines.length === 0 ? (
                <EmptyCart />
            ) : (
                <div className="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <ul className="divide-y border-y">
                        {contents.lines.map((line) => (
                            <CartLineRow key={line.sku_id} line={line} />
                        ))}
                    </ul>

                    <Card>
                        <CardHeader>
                            <CardTitle>Summary</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <OrderTotals
                                subtotalCents={contents.subtotal_cents}
                                shippingCents={contents.shipping_cents}
                                totalCents={contents.total_cents}
                            />
                        </CardContent>
                        <CardFooter>
                            {contents.can_checkout ? (
                                <Link
                                    href={checkout()}
                                    className={buttonVariants({
                                        size: 'lg',
                                        className: 'w-full',
                                    })}
                                >
                                    {auth.user
                                        ? 'Check out'
                                        : 'Log in to check out'}
                                </Link>
                            ) : (
                                <Button size="lg" className="w-full" disabled>
                                    Check out
                                </Button>
                            )}
                        </CardFooter>
                    </Card>
                </div>
            )}
        </>
    );
}

Cart.layout = (page: ReactNode) => <ShopLayout>{page}</ShopLayout>;

function EmptyCart() {
    return (
        <div className="flex flex-col items-center gap-4 rounded-lg border border-dashed px-4 py-12 text-center">
            <div className="grid gap-1">
                <h2 className="font-medium">Your cart is empty</h2>
                <p className="text-sm text-muted-foreground">
                    Products you add will show up here.
                </p>
            </div>
            <Link
                href={productsIndex()}
                className={buttonVariants({ variant: 'outline' })}
            >
                Browse products
            </Link>
        </div>
    );
}
