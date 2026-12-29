import { Form, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { MAX_QUANTITY } from '@/lib/cart';
import { show as cartShow } from '@/routes/cart';
import { store } from '@/routes/cart/items';
import type { StoreSku } from '@/types';

export default function AddToCartForm({ sku }: { sku: StoreSku }) {
    return (
        <Form
            {...store.form()}
            options={{ preserveScroll: true }}
            className="grid gap-2"
        >
            {({ processing, errors, wasSuccessful }) => (
                <>
                    <input type="hidden" name="sku_id" value={sku.id} />
                    <Label htmlFor="quantity">Quantity</Label>
                    <div className="flex gap-3">
                        <Input
                            id="quantity"
                            type="number"
                            name="quantity"
                            defaultValue={1}
                            min={1}
                            max={Math.min(sku.stock, MAX_QUANTITY)}
                            required
                            className="h-10 w-20"
                            aria-invalid={Boolean(errors.quantity)}
                        />
                        <Button
                            type="submit"
                            size="lg"
                            className="flex-1 sm:flex-none"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Add to cart
                        </Button>
                    </div>
                    <InputError message={errors.quantity ?? errors.sku_id} />
                    <p role="status" className="text-sm text-success">
                        {wasSuccessful && (
                            <>
                                Added to your cart.{' '}
                                <Link
                                    href={cartShow()}
                                    className="font-medium underline underline-offset-4"
                                >
                                    View cart
                                </Link>
                            </>
                        )}
                    </p>
                </>
            )}
        </Form>
    );
}
