export type Brand = {
    id: number;
    name: string;
    company: string | null;
    phone: string | null;
    logo_url: string | null;
    notes: string | null;
    is_active: boolean;
    products_count?: number;
    bookers?: Booker[];
    suppliers?: Supplier[];
};

export type Booker = {
    id: number;
    name: string;
    phone: string | null;
    avatar_url: string | null;
    company: string | null;
    visit_days: number[];
    visit_day_names: string[];
    notes: string | null;
    is_active: boolean;
    brands?: Brand[];
};

export type Supplier = {
    id: number;
    name: string;
    phone: string | null;
    avatar_url: string | null;
    company: string | null;
    notes: string | null;
    is_active: boolean;
    brands?: Brand[];
};

export type Lookup = {
    id: number;
    name: string;
    products_count?: number;
};

export type Product = {
    id: number;
    name: string;
    name_ur: string | null;
    barcode: string | null;
    unit_barcode: string | null;
    image_url: string | null;
    brand_id: number;
    category_id: number | null;
    unit_id: number;
    pieces_per_unit: number;
    cost_price: string;
    sale_price: string;
    stock_pieces: number;
    stock_units: number;
    loose_pieces: number;
    reorder_level_units: number;
    is_low_stock: boolean;
    is_active: boolean;
    brand?: Brand;
    category?: Lookup | null;
    unit?: Lookup;
};
