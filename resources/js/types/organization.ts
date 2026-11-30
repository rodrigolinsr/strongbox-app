export type Organization = {
    id: string;
    name: string;
    slug?: string;
    created_at?: string;
    role?: string;
};

export type OrganizationMember = {
    id: number | string;
    name: string;
    email: string;
    role: string;
    joined_at?: string;
    is_current_user?: boolean;
};

export type OrganizationInvitation = {
    id: number | string;
    email: string;
    role: string;
    created_at?: string;
    expires_at?: string;
};

export type Project = {
    id: number | string;
    name: string;
    description?: string | null;
    organization_id?: number | string;
    environment_count?: number;
    member_count?: number;
    can?: {
        update?: boolean;
    };
};

export type ProjectMember = OrganizationMember;

export type ProjectInvitation = OrganizationInvitation;

export type Environment = {
    id: number | string;
    name: string;
    description?: string | null;
    created_at?: string;
    secret_count?: number;
};

export type ProjectSecret = {
    id: number | string;
    key: string;
    description?: string | null;
    current_version?: number;
    created_at?: string;
    created_by?: string | null;
    updated_at?: string;
    updated_by?: string | null;
};

export type SecretHistoryEntry = {
    id: number | string;
    action: string;
    actor?: string | null;
    created_at?: string;
};

export type ApiToken = {
    id: number | string;
    name: string;
    abilities?: string[];
    last_used_at?: string | null;
    expires_at?: string | null;
    created_at?: string;
    revoked_at?: string | null;
};

export type ServiceToken = ApiToken & {
    project_id?: number | string;
    environment_id?: number | string | null;
    ability?: 'read' | 'write' | 'read-write';
};

export type AuditLogEntry = {
    id: number | string;
    action: string;
    actor?: string | null;
    subject?: string | null;
    metadata?: Record<string, string | number | boolean | null>;
    created_at?: string;
};
