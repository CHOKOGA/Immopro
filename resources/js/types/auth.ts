export type User = {
    id: string;
    first_name: string;
    last_name: string;
    email: string;
    role: 'client' | 'owner';
    avatar?: string | null;
    email_verified_at?: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    // Propriétés additionnelles du modèle ImmoPro
    phone_number?: string | null;
    phone_verified_at?: string | null;
    kyc_status?: string;
    country_code?: string;
    city?: string | null;
    preferred_language?: string;
    is_active?: boolean;
    // Propriété calculée pour compatibilité
    name?: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
