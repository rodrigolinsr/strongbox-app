export type AgentSection = 'agents' | 'services' | 'credentials' | 'logs';

export type NamedRecord = { id: string; name: string };

export type Agent = NamedRecord & {
    disabled_at: string | null;
    services: NamedRecord[];
    tokens?: Array<
        NamedRecord & {
            token_prefix: string;
            expires_at: string;
            revoked_at: string | null;
        }
    >;
};

export const gatewayMethods = ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE'];

export function allowsEveryRequest(rules: AgentService['rules']): boolean {
    return gatewayMethods.every((method) =>
        rules.some((rule) => rule.method === method && rule.path === '/*'),
    );
}

export type AgentService = NamedRecord & {
    slug: string;
    origin: string;
    auth_type: 'bearer' | 'header';
    auth_header: string | null;
    agent_credential_id: string | null;
    request_headers: string[];
    rules: Array<{ method: string; path: string }>;
    gateway_url: string;
    agents?: NamedRecord[];
};

export type AgentCredential = NamedRecord & {
    available: boolean;
    source?: 'dedicated' | 'project';
    secret_id?: string | null;
};

export type ProjectSecret = { id: string; label: string };

export type AgentLogs = {
    agents: NamedRecord[];
    services: NamedRecord[];
    entries: {
        data: Array<{
            id: string;
            created_at: string;
            agent_name: string;
            service_name: string | null;
            method: string;
            matched_rule: string | null;
            outcome: string;
            status: number | null;
            latency_ms: number | null;
        }>;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
};

export const agentSelectClass =
    'h-10 w-full rounded-md border border-input bg-background px-2 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

export function formatAgentDate(value: string): string {
    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}
