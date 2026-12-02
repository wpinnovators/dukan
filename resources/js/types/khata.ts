export type KhataAccount = {
    id: number;
    first_name: string;
    last_name: string | null;
    full_name: string;
    phone: string;
    avatar_url: string | null;
    cnic_front_url: string | null;
    cnic_back_url: string | null;
    address: string | null;
    monthly_limit: string;
    payment_day: number;
    notes: string | null;
    is_active: boolean;
    balance: number;
    is_over_limit: boolean;
    next_due_date: string;
    last_payment_date: string | null;
    is_overdue: boolean;
};

export type KhataEntry = {
    id: number;
    khata_account_id: number;
    type: 'credit' | 'payment' | 'adjustment';
    type_label: string;
    amount: string;
    signed_amount: number;
    payment_method: string | null;
    note: string | null;
    entry_date: string;
    user?: { id: number; name: string } | null;
};
