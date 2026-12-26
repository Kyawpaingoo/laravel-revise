import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ProductGrid from '@/components/shop/product-grid';
import { buttonVariants } from '@/components/ui/button';
import ShopLayout from '@/layouts/shop-layout';
import { index } from '@/routes/products';
import type { StoreCategory, StoreProductListItem } from '@/types';

export default function Home({
    categories,
    products,
}: {
    categories: StoreCategory[];
    products: StoreProductListItem[];
}) {
    const { name } = usePage().props;

    return (
        <>
            <Head title="Shop" />

            <div className="flex flex-col gap-12">
                <section className="flex flex-col items-start gap-6 rounded-xl border bg-muted px-6 py-16 sm:px-12">
                    <h1 className="max-w-2xl text-4xl font-semibold tracking-tight sm:text-5xl">
                        Welcome to {name}
                    </h1>
                    <p className="max-w-xl text-lg text-muted-foreground">
                        Browse the catalog and pick the variant that suits you.
                    </p>
                    <Link
                        href={index()}
                        className={buttonVariants({ size: 'lg' })}
                    >
                        Shop all products
                    </Link>
                </section>

                {categories.length > 0 && (
                    <section className="grid gap-4">
                        <h2 className="text-xl font-semibold tracking-tight">
                            Shop by category
                        </h2>
                        <ul className="flex flex-wrap gap-2">
                            {categories.map((category) => (
                                <li key={category.id}>
                                    <Link
                                        href={index({
                                            query: { category: category.slug },
                                        })}
                                        className={buttonVariants({
                                            variant: 'outline',
                                        })}
                                    >
                                        {category.name}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <section className="grid gap-4">
                    <h2 className="text-xl font-semibold tracking-tight">
                        New arrivals
                    </h2>
                    {products.length > 0 ? (
                        <ProductGrid products={products} />
                    ) : (
                        <p className="text-muted-foreground">
                            There are no products yet. Check back soon.
                        </p>
                    )}
                </section>
            </div>
        </>
    );
}

Home.layout = (page: ReactNode) => <ShopLayout>{page}</ShopLayout>;
