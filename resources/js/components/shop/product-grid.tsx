import ProductCard from '@/components/shop/product-card';
import type { StoreProductListItem } from '@/types';

export default function ProductGrid({
    products,
}: {
    products: StoreProductListItem[];
}) {
    return (
        <ul className="grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:grid-cols-4 lg:gap-x-6">
            {products.map((product) => (
                <li key={product.id}>
                    <ProductCard product={product} />
                </li>
            ))}
        </ul>
    );
}
