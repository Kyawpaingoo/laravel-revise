import type {
    OrderItem,
    OrderListItem,
    OrderStatus,
    PaymentStatus,
    ShippingAddress,
} from './shop';

export type CustomerOrderListItem = OrderListItem & {
    created_at: string | null;
};

export type AdminOrderListItem = CustomerOrderListItem & {
    /** Null when the account no longer exists. */
    customer_name: string | null;
};

export type AdminOrderDetail = {
    number: string;
    status: OrderStatus;
    next_statuses: OrderStatus[];
    subtotal_cents: number;
    shipping_cents: number;
    total_cents: number;
    shipping_address: ShippingAddress;
    placed_at: string;
    customer: {
        id: number;
        name: string;
        email: string;
        /** False for an admin, who has no customer page. */
        is_customer: boolean;
    } | null;
    payment: {
        status: PaymentStatus;
        invoice_no: string;
        tran_ref: string | null;
        resp_code: string | null;
        channel_code: string | null;
        paid_at: string | null;
    } | null;
    items: OrderItem[];
};

export type CustomerListItem = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    /** Orders that were paid and not cancelled. */
    sales_count: number;
    spent_cents: number;
    registered_at: string | null;
};

export type CustomerDetail = CustomerListItem & { is_verified: boolean };

export type SalesTotals = { orders_count: number; revenue_cents: number };

/** `date` is a day in store time, e.g. "2026-12-30". */
export type SalesDay = SalesTotals & { date: string };

export type SalesReport = SalesTotals & {
    average_order_cents: number;
    days: SalesDay[];
};

export type TopProduct = {
    product_name: string;
    quantity: number;
    revenue_cents: number;
};

export type TopSku = TopProduct & { sku_code: string };

export type LowStockSku = {
    id: number;
    code: string;
    stock: number;
    product_id: number;
    product_name: string;
};
