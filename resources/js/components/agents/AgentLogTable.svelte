<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import { Button } from '@/components/ui/button';
    import { index } from '@/routes/organisations/agents';
    import type { Organization } from '@/types';
    import type { AgentLogs } from '@/types/agents';
    import { agentSelectClass, formatAgentDate } from '@/types/agents';

    let {
        organisation,
        logs,
        logFilters,
    }: {
        organisation: Organization['id'];
        logs: AgentLogs;
        logFilters: { agent?: string; service?: string; outcome?: string };
    } = $props();

    const outcomes = [
        'success',
        'pending',
        'forbidden',
        'invalid_path',
        'invalid_request',
        'request_too_large',
        'rate_limited',
        'concurrency_limited',
        'destination_unavailable',
        'credential_unavailable',
        'credential_echo_blocked',
        'upstream_error',
        'upstream_unavailable',
        'upstream_timeout',
        'invalid_upstream_response',
        'response_too_large',
        'client_disconnected',
        'gateway_error',
    ];
    const current = $derived({ organisation, section: 'logs' });
</script>

<Form
    action={index(current)}
    class="grid items-end gap-3 rounded-2xl border bg-card p-4 shadow-sm sm:grid-cols-[1fr_1fr_1fr_auto]"
>
    <label class="grid gap-1.5 text-sm font-medium">
        Agent
        <select
            name="agent"
            class={agentSelectClass}
            value={logFilters.agent ?? ''}
        >
            <option value="">All agents</option>
            {#each logs.agents as agent (agent.id)}
                <option value={agent.id}>{agent.name}</option>
            {/each}
        </select>
    </label>
    <label class="grid gap-1.5 text-sm font-medium">
        Service
        <select
            name="service"
            class={agentSelectClass}
            value={logFilters.service ?? ''}
        >
            <option value="">All services</option>
            {#each logs.services as service (service.id)}
                <option value={service.id}>{service.name}</option>
            {/each}
        </select>
    </label>
    <label class="grid gap-1.5 text-sm font-medium">
        Outcome
        <select
            name="outcome"
            class={agentSelectClass}
            value={logFilters.outcome ?? ''}
        >
            <option value="">All outcomes</option>
            {#each outcomes as outcome (outcome)}
                <option value={outcome}>{outcome.replaceAll('_', ' ')}</option>
            {/each}
        </select>
    </label>
    <Button type="submit">Filter logs</Button>
</Form>
{#if logs.entries.data.length}
    <div class="overflow-x-auto rounded-2xl border bg-card shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b bg-muted/50 text-muted-foreground">
                <tr>
                    <th scope="col" class="px-3 py-2 font-medium">Time</th>
                    <th scope="col" class="px-3 py-2 font-medium">Agent</th>
                    <th scope="col" class="px-3 py-2 font-medium">Service</th>
                    <th scope="col" class="px-3 py-2 font-medium"
                        >Method and rule</th
                    >
                    <th scope="col" class="px-3 py-2 font-medium">Outcome</th>
                    <th scope="col" class="px-3 py-2 font-medium">Status</th>
                    <th scope="col" class="px-3 py-2 font-medium">Latency</th>
                    <th scope="col" class="px-3 py-2 font-medium">Request ID</th
                    >
                </tr>
            </thead>
            <tbody class="divide-y">
                {#each logs.entries.data as log (log.id)}
                    <tr>
                        <td class="px-3 py-2 whitespace-nowrap"
                            >{formatAgentDate(log.created_at)}</td
                        >
                        <td class="px-3 py-2">{log.agent_name}</td>
                        <td class="px-3 py-2">{log.service_name ?? '—'}</td>
                        <td class="px-3 py-2 font-mono text-xs"
                            >{log.method}
                            {log.matched_rule ?? ''}</td
                        >
                        <td class="px-3 py-2 whitespace-nowrap"
                            >{log.outcome.replaceAll('_', ' ')}</td
                        >
                        <td class="px-3 py-2">{log.status ?? '—'}</td>
                        <td class="px-3 py-2 whitespace-nowrap"
                            >{log.latency_ms === null
                                ? '—'
                                : `${log.latency_ms} ms`}</td
                        >
                        <td class="px-3 py-2"
                            ><code class="text-xs">{log.id}</code></td
                        >
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
    <div class="flex gap-4 text-sm">
        {#if logs.entries.prev_page_url}
            <Link
                class="text-primary underline"
                href={logs.entries.prev_page_url}>Newer requests</Link
            >
        {/if}
        {#if logs.entries.next_page_url}
            <Link
                class="text-primary underline"
                href={logs.entries.next_page_url}>Older requests</Link
            >
        {/if}
    </div>
{:else}
    <p
        class="rounded-xl border border-dashed p-6 text-sm text-muted-foreground"
    >
        No requests match these filters.
    </p>
{/if}
