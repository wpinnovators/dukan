import type { Product } from './catalog';

export type StockMovement = {
    id: number;
    product_id: number;
    type: string;
    type_label: string;
    quantity_pieces: number;
    unit_cost: string | null;
    note: string | null;
    occurred_at: string;
    user?: { id: number; name: string } | null;
    product?: Product;
};
