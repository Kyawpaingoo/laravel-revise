export type UserRole = 'customer' | 'admin';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar_url: string | null;
    role: UserRole;
    email_verified_at: string | null;
};

export type Auth = {
    user: User | null;
    can: {
        accessAdmin: boolean;
    };
};

export type Flash = {
    status: string | null;
    error: string | null;
};
