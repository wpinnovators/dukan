import type { Booker, Product, Supplier } from './catalog';

export type ProductOption = {
    id: number;
    name: string;
    brand_id: number;
    unit: string | null;
    pieces_per_unit: number;
    cost_price: string;
    sale_price: string;
    stock_units: number;
};

export type LineItem = {
    product_id: number | '';
    quantity_units: number | '';
    unit_cost: string;
};

export type PurchaseOrderItem = {
    id: number;
    product_id: number;
    product: Product | null;
    quantity_units: number;
    received_units: number;
    outstanding_units: number;
    unit_cost: string;
    line_total: number;
};

export type PurchaseOrder = {
    id: number;
    status: 'ordered' | 'partially_received' | 'received' | 'cancelled';
    status_label: string;
    order_date: string;
    expected_date: string | null;
    note: string | null;
    booker?: Booker;
    total?: number;
    items?: PurchaseOrderItem[];
};

export type DeliveryItem = {
    id: number;
    product_id: number;
    product: Product | null;
    quantity_units: number;
    unit_cost: string;
    line_total: string;
};

export type Delivery = {
    id: number;
    purchase_order_id: number | null;
    invoice_no: string | null;
    received_on: string;
    total: string;
    note: string | null;
    supplier?: Supplier | null;
    received_by?: { id: number; name: string } | null;
    items?: DeliveryItem[];
};

export type LedgerEntry = {
    id: number;
    brand_id: number;
    type: 'bill' | 'payment' | 'adjustment';
    type_label: string;
    amount: string;
    signed_amount: number;
    method: string | null;
    entry_date: string;
    note: string | null;
    reference_type: string | null;
    reference_id: number | null;
    user?: { id: number; name: string } | null;
};

export type ReorderItem = {
    product: Product;
    stock_units: number;
    loose_pieces: number;
    daily_usage_units: number;
    pending_units: number;
    target_units: number;
    suggested_units: number;
    unit_cost: number;
    estimated_cost: number;
};

export type ReorderGroup = {
    booker: Booker;
    next_visit_in_days: number;
    estimated_total: number;
    items: ReorderItem[];
};
