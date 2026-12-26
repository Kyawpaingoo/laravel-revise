/** A category customers can see, in tree order. */
export type StoreCategory = {
    id: number;
    parent_id: number | null;
    name: string;
    slug: string;
    depth: number;
};

export type StoreProductSort = 'newest' | 'price_asc' | 'price_desc';

export type StoreProductListItem = {
    id: number;
    name: string;
    slug: string;
    image_url: string | null;
    min_price_cents: number;
    max_price_cents: number;
    is_on_sale: boolean;
    is_in_stock: boolean;
};

export type StoreProductOption = {
    id: number;
    name: string;
    values: { id: number; value: string }[];
};

export type StoreSku = {
    id: number;
    price_cents: number;
    compare_at_price_cents: number | null;
    stock: number;
    option_value_ids: number[];
};

/** The product as sent to its storefront page. */
export type StoreProductDetail = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    /** The path to the product's category, top level first. */
    categories: Pick<StoreCategory, 'id' | 'name' | 'slug'>[];
    images: { id: number; url: string }[];
    options: StoreProductOption[];
    skus: StoreSku[];
};
