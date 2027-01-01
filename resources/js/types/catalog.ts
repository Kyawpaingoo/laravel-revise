export type ProductStatus = 'draft' | 'active';

/** A category in tree order; `depth` is 0 for top-level categories. */
export type CategoryOption = {
    id: number;
    name: string;
    depth: number;
};

export type CategoryListItem = CategoryOption & {
    slug: string;
    is_active: boolean;
    position: number;
    products_count: number;
    children_count: number;
    /** Null for a top-level category. */
    parent_name: string | null;
    created_at: string | null;
};

export type CategoryFormData = {
    id: number;
    parent_id: number | null;
    name: string;
    slug: string;
    is_active: boolean;
    position: number;
};

export type ProductListItem = {
    id: number;
    name: string;
    slug: string;
    status: ProductStatus;
    category_name: string | null;
    image_url: string | null;
    skus_count: number;
    /** Sum of stock over all of the product's SKUs. */
    total_stock: number;
    created_at: string | null;
};

export type ProductImage = {
    id: number;
    url: string;
};

export type ProductOptionValue = {
    id: number;
    value: string;
    /** Values used by a SKU cannot be removed. */
    is_used: boolean;
};

export type ProductOption = {
    id: number;
    name: string;
    values: ProductOptionValue[];
};

export type ProductSku = {
    id: number;
    code: string;
    price_cents: number;
    compare_at_price_cents: number | null;
    stock: number;
    is_active: boolean;
    created_at: string | null;
    /** Value labels in option order, e.g. ["M", "Black"]; empty without options. */
    option_labels: string[];
};

/** The product as sent to the admin edit page. */
export type ProductDetail = {
    id: number;
    category_id: number | null;
    name: string;
    slug: string;
    description: string | null;
    status: ProductStatus;
    images: ProductImage[];
    options: ProductOption[];
    skus: ProductSku[];
};
