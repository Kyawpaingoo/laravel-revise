import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode, SubmitEvent } from 'react';
import ProductGrid from '@/components/shop/product-grid';
import { Button, buttonVariants } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Pagination } from '@/components/ui/pagination';
import { Select } from '@/components/ui/select';
import ShopLayout from '@/layouts/shop-layout';
import { index } from '@/routes/products';
import type {
    Paginated,
    StoreCategory,
    StoreProductListItem,
    StoreProductSort,
} from '@/types';

type Filters = {
    search: string;
    category: string | null;
    sort: StoreProductSort;
};

export default function ProductsIndex({
    products,
    filters,
    categories,
}: {
    products: Paginated<StoreProductListItem>;
    filters: Filters;
    categories: StoreCategory[];
}) {
    const category = categories.find(({ slug }) => slug === filters.category);
    const title = category?.name ?? 'All products';

    return (
        <>
            <Head title={title} />

            <div className="flex flex-col gap-8">
                <div className="grid gap-1">
                    <h1 className="text-3xl font-semibold tracking-tight break-words">
                        {title}
                    </h1>
                    <p
                        aria-live="polite"
                        className="text-sm break-words text-muted-foreground"
                    >
                        {products.total}{' '}
                        {products.total === 1 ? 'product' : 'products'}
                        {filters.search !== '' && ` for “${filters.search}”`}
                    </p>
                </div>

                <ProductFilters filters={filters} categories={categories} />

                {products.data.length === 0 ? (
                    <EmptyState hasProducts={products.total > 0} />
                ) : (
                    <ProductGrid products={products.data} />
                )}

                <Pagination page={products} />
            </div>
        </>
    );
}

ProductsIndex.layout = (page: ReactNode) => <ShopLayout>{page}</ShopLayout>;

function ProductFilters({
    filters,
    categories,
}: {
    filters: Filters;
    categories: StoreCategory[];
}) {
    const [values, setValues] = useState(filters);

    function apply(next: Filters) {
        setValues(next);
        router.get(
            index.url({
                query: {
                    search: next.search.trim() || undefined,
                    category: next.category ?? undefined,
                    sort: next.sort === 'newest' ? undefined : next.sort,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function submit(event: SubmitEvent) {
        event.preventDefault();
        apply(values);
    }

    return (
        <form
            role="search"
            onSubmit={submit}
            className="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)]"
        >
            <div className="grid gap-2 sm:col-span-2 lg:col-span-1">
                <Label htmlFor="search">Search</Label>
                <div className="flex gap-2">
                    <Input
                        id="search"
                        type="search"
                        value={values.search}
                        maxLength={100}
                        placeholder="Search products"
                        onChange={(event) =>
                            setValues({ ...values, search: event.target.value })
                        }
                    />
                    <Button type="submit" variant="secondary">
                        Search
                    </Button>
                </div>
            </div>
            <div className="grid gap-2">
                <Label htmlFor="category">Category</Label>
                <Select
                    id="category"
                    value={values.category ?? ''}
                    onChange={(event) =>
                        apply({
                            ...values,
                            category: event.target.value || null,
                        })
                    }
                >
                    <option value="">All categories</option>
                    {categories.map((category) => (
                        <option key={category.id} value={category.slug}>
                            {'\u00A0'.repeat(category.depth * 4)}
                            {category.name}
                        </option>
                    ))}
                </Select>
            </div>
            <div className="grid gap-2">
                <Label htmlFor="sort">Sort by</Label>
                <Select
                    id="sort"
                    value={values.sort}
                    onChange={(event) =>
                        apply({
                            ...values,
                            sort: event.target.value as StoreProductSort,
                        })
                    }
                >
                    <option value="newest">Newest</option>
                    <option value="price_asc">Price: low to high</option>
                    <option value="price_desc">Price: high to low</option>
                </Select>
            </div>
        </form>
    );
}

function EmptyState({ hasProducts }: { hasProducts: boolean }) {
    return (
        <div className="flex flex-col items-center gap-4 rounded-lg border border-dashed px-4 py-12 text-center">
            <div className="grid gap-1">
                <h2 className="font-medium">
                    {hasProducts ? 'Nothing on this page' : 'No products found'}
                </h2>
                <p className="text-sm text-muted-foreground">
                    {hasProducts
                        ? 'The list is shorter than this page number.'
                        : 'Try a different search or category.'}
                </p>
            </div>
            <Link
                href={index()}
                className={buttonVariants({ variant: 'outline' })}
            >
                Show all products
            </Link>
        </div>
    );
}
