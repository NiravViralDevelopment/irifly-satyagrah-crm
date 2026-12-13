export type User = {
    id: number;
    name: string;
    email: string;
    /** The profile photo's URL, or null. */
    avatar?: string | null;
    email_verified_at: string | null;
    /** Mobile in +91 form, or null. */
    phone?: string | null;
    /* @chisel-2fa */
    two_factor_enabled?: boolean;
    /* @end-chisel-2fa */
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

/* @chisel-2fa */
export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
/* @end-chisel-2fa */
