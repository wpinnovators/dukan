export type CashClosing = {
    id: number;
    closing_date: string;
    status: 'submitted' | 'finalized';
    status_label: string;
    counts?: Record<string, number>;
    coins_amount: string;
    counted_total: string;
    opening_float: string;
    khata_cash_received: string;
    gross_sales: string;
    kept_in_shop: string;
    taken_home: string;
    note: string | null;
    submitted_by?: { id: number; name: string } | null;
    finalized_by?: { id: number; name: string } | null;
    finalized_at: string | null;
};

export type CashSummary = {
    from: string;
    to: string;
    days: number;
    total_sales: number;
    average_daily_sales: number;
    total_taken_home: number;
    savings_to_date: number;
    khata_cash_received: number;
};

export type ShopSettings = {
    cash_denominations: number[];
    opening_savings: number;
    monthly_home_allowance: number;
};
