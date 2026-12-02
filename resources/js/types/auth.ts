export type User = {
    id: number;
    name: string;
    email: string;
    phone?: string | null;
    is_active?: boolean;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    role: string | null;
    permissions: string[];
};

/** A staff account as returned by UserResource. */
export type StaffUser = {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    avatar_url: string | null;
    is_active: boolean;
    role: string | null;
    permissions: string[];
    created_at: string | null;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
