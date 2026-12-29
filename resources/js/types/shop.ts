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

/** An option and the chosen value, e.g. Size: M. */
export type OptionLabel = { name: string; value: string };

export type CartLine = {
    sku_id: number;
    product_name: string;
    product_slug: string;
    image_url: string | null;
    option_labels: OptionLabel[];
    unit_price_cents: number;
    quantity: number;
    /** The most that can be bought now; 0 when out of stock or not for sale. */
    max_quantity: number;
    line_total_cents: number;
    is_available: boolean;
};

export type CartContents = {
    lines: CartLine[];
    subtotal_cents: number;
    shipping_cents: number;
    total_cents: number;
    can_checkout: boolean;
};

export type ShippingAddress = {
    name: string;
    phone: string;
    line1: string;
    line2: string | null;
    city: string;
    state: string;
    postal_code: string;
    country: string;
};

export type SavedAddress = ShippingAddress & { id: number };

export type OrderStatus =
    | 'pending_payment'
    | 'paid'
    | 'processing'
    | 'shipped'
    | 'delivered'
    | 'cancelled'
    | 'expired';

export type PaymentStatus = 'pending' | 'paid' | 'failed' | 'expired';

export type OrderListItem = {
    number: string;
    status: OrderStatus;
    total_cents: number;
    units_count: number;
    placed_at: string;
};

export type OrderItem = {
    id: number;
    product_name: string;
    sku_code: string;
    option_labels: OptionLabel[];
    unit_price_cents: number;
    quantity: number;
    line_total_cents: number;
};

export type OrderDetail = {
    number: string;
    status: OrderStatus;
    payment_status: PaymentStatus | null;
    is_payable: boolean;
    subtotal_cents: number;
    shipping_cents: number;
    total_cents: number;
    shipping_address: ShippingAddress;
    placed_at: string;
    expires_at: string;
    items: OrderItem[];
};
