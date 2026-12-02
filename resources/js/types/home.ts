export type HomeExpense = {
    id: number;
    type: 'items' | 'cash';
    type_label: string;
    requested_by: string;
    expense_date: string;
    total: string;
    note: string | null;
    recorded_by?: { id: number; name: string } | null;
    items?: {
        id: number;
        product_id: number;
        product_name: string | null;
        unit: string | null;
        pieces_per_unit: number | null;
        quantity_pieces: number;
        unit_price: string;
        line_total: string;
    }[];
};

export type HomeReport = {
    month: string;
    allowance: number;
    items_total: number;
    cash_total: number;
    total: number;
    remaining: number;
    is_over_allowance: boolean;
    weeks: {
        from: string;
        to: string;
        items_total: number;
        cash_total: number;
        total: number;
    }[];
    by_person: { requested_by: string; total: number }[];
    top_items: {
        product_id: number;
        name: string | null;
        pieces: number;
        total: number;
    }[];
};
