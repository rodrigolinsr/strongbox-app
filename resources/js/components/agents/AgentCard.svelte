<script lang="ts">
    import { Form, Link, router, useHttp } from '@inertiajs/svelte';
    import ArrowUpRight from 'lucide-svelte/icons/arrow-up-right';
    import Copy from 'lucide-svelte/icons/copy';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import { tick } from 'svelte';
    import AgentDialog from '@/components/agents/AgentDialog.svelte';
    import AgentFormPanel from '@/components/agents/AgentFormPanel.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import {
        index,
        update as updateAgent,
    } from '@/routes/organisations/agents';
    import { update as updateGrant } from '@/routes/organisations/agents/grants';
    import { destroy, store } from '@/routes/organisations/agents/tokens';
    import type { Organization } from '@/types';
    import type { Agent, AgentService } from '@/types/agents';
    import { agentSelectClass, formatAgentDate } from '@/types/agents';

    let {
        agent,
        organisation,
        services,
        canManage,
    }: {
        agent: Agent;
        organisation: Organization['id'];
        services: AgentService[];
        canManage: boolean;
    } = $props();

    const issue = useHttp<{ name: string; days: number }, { token: string }>({
        name: '',
        days: 30,
    });
    let issuedToken = $state('');
    let issueError = $state(false);
    let copied = $state(false);
    let chosenService = $state('');
    let tokenNotice: HTMLElement | undefined = $state();
    let confirmation = $state<{
        title: string;
        description: string;
        button: string;
        action: () => void;
    } | null>(null);

    const grantedIds = $derived(new Set(agent.services.map(({ id }) => id)));
    const available = $derived(
        services.filter(({ id }) => !grantedIds.has(id)),
    );

    function close() {
        confirmation = null;
    }

    async function issueToken(event: SubmitEvent): Promise<void> {
        event.preventDefault();
        issueError = false;

        try {
            const { token } = await issue.post(
                store.url({ organisation, agent: agent.id }),
            );
            issuedToken = token;
            copied = false;
            issue.reset();
            await tick();
            tokenNotice?.focus();
            router.reload({ only: ['agents'] });
        } catch {
            issueError = !issue.hasErrors;
        }
    }

    async function copyToken(): Promise<void> {
        await navigator.clipboard.writeText(issuedToken);
        copied = true;
    }

    function changeStatus() {
        const disabled = !agent.disabled_at;
        const action = () =>
            router.patch(
                updateAgent.url({ organisation, agent: agent.id }),
                { disabled },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        if (disabled) {
                            issuedToken = '';
                        }

                        close();
                    },
                },
            );

        if (disabled) {
            confirmation = {
                title: 'Disable agent?',
                description:
                    'All tokens for this agent will be revoked. You can enable the agent again and issue new tokens.',
                button: 'Disable agent',
                action,
            };
        } else {
            action();
        }
    }

    function confirmRevoke(token: string, name: string) {
        confirmation = {
            title: 'Revoke token?',
            description: `${name} will stop authenticating gateway requests immediately.`,
            button: 'Revoke token',
            action: () =>
                router.delete(
                    destroy.url({ organisation, agent: agent.id, token }),
                    { preserveScroll: true, onSuccess: close },
                ),
        };
    }
</script>

{#if issuedToken}
    <section
        bind:this={tokenNotice}
        tabindex="-1"
        class="mb-6 space-y-3 rounded-xl border border-amber-500/50 bg-amber-50 p-4 dark:bg-amber-950/20"
        aria-labelledby="issued-agent-token-heading"
    >
        <div>
            <h3 id="issued-agent-token-heading" class="font-medium">
                Copy your new agent token now
            </h3>
            <p class="text-sm text-muted-foreground">
                StrongBox displays this value once.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <code
                class="min-w-0 flex-1 break-all rounded-md bg-background px-3 py-2 text-sm"
                >{issuedToken}</code
            >
            <Button variant="outline" onclick={copyToken}
                ><Copy class="size-4" aria-hidden="true" />{copied
                    ? 'Copied'
                    : 'Copy token'}</Button
            >
            <Button variant="ghost" onclick={() => (issuedToken = '')}
                >Dismiss</Button
            >
        </div>
    </section>
{/if}

{#if agent.disabled_at}
    <p
        class="mb-6 rounded-xl border bg-muted/35 px-5 py-3 text-sm text-muted-foreground"
    >
        This agent is disabled. Enable it to issue tokens and accept requests.
    </p>
{/if}

<div
    class={canManage
        ? 'grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]'
        : 'grid gap-6'}
>
    <div class="min-w-0 space-y-6">
        <section class="overflow-hidden rounded-2xl border bg-card shadow-sm">
            <div class="border-b px-5 py-4">
                <h3 class="font-semibold">Services with access</h3>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    This agent can call these services through StrongBox.
                </p>
            </div>
            {#if agent.services.length}
                <ul class="divide-y">
                    {#each agent.services as service (service.id)}
                        <li
                            class="flex flex-wrap items-center justify-between gap-2 px-5 py-3"
                        >
                            <Link
                                href={index(
                                    { organisation, section: 'services' },
                                    { query: { view: service.id } },
                                )}
                                class="inline-flex min-h-9 min-w-0 items-center gap-2 text-sm font-medium break-words text-primary hover:underline"
                            >
                                {service.name}<ArrowUpRight
                                    class="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                            </Link>
                            {#if canManage}
                                <Form
                                    action={updateGrant({
                                        organisation,
                                        agent: agent.id,
                                        agentService: service.id,
                                    })}
                                    options={{ preserveScroll: true }}
                                >
                                    {#snippet children({ processing })}
                                        <input
                                            type="hidden"
                                            name="allowed"
                                            value="0"
                                        />
                                        <Button
                                            type="submit"
                                            size="sm"
                                            variant="outline"
                                            disabled={processing}
                                            aria-label={`Remove access to ${service.name}`}
                                            >Remove access</Button
                                        >
                                    {/snippet}
                                </Form>
                            {/if}
                        </li>
                    {/each}
                </ul>
            {:else}
                <p class="px-5 py-6 text-sm text-muted-foreground">
                    No services have been granted to this agent.
                </p>
            {/if}
        </section>

        {#if canManage}
            <section
                class="overflow-hidden rounded-2xl border bg-card shadow-sm"
            >
                <div class="border-b px-5 py-4">
                    <h3 class="font-semibold">Agent tokens</h3>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        Review and revoke tokens issued for this agent.
                    </p>
                </div>
                {#if agent.tokens?.length}
                    <ul class="divide-y">
                        {#each agent.tokens as token (token.id)}
                            <li
                                class="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                            >
                                <div class="min-w-0">
                                    <p class="break-words text-sm font-medium">
                                        {token.name}
                                    </p>
                                    <p
                                        class="mt-0.5 font-mono text-xs text-muted-foreground"
                                    >
                                        {token.token_prefix}…
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-3">
                                    {#if token.revoked_at}
                                        <Badge variant="outline">Revoked</Badge>
                                    {:else}
                                        <span
                                            class="text-xs text-muted-foreground"
                                            >Expires {formatAgentDate(
                                                token.expires_at,
                                            )}</span
                                        >
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            onclick={() =>
                                                confirmRevoke(
                                                    token.id,
                                                    token.name,
                                                )}
                                            aria-label={`Revoke ${token.name}`}
                                            >Revoke</Button
                                        >
                                    {/if}
                                </div>
                            </li>
                        {/each}
                    </ul>
                {:else}
                    <p class="px-5 py-6 text-sm text-muted-foreground">
                        No tokens have been issued.
                    </p>
                {/if}
            </section>
            <div class="flex justify-end">
                <Button variant="outline" onclick={changeStatus}
                    >{agent.disabled_at
                        ? 'Enable agent'
                        : 'Disable agent'}</Button
                >
            </div>
        {/if}
    </div>

    {#if canManage}
        <div class="min-w-0 space-y-6">
            <AgentFormPanel
                title="Grant service access"
                description="Choose a service this agent can call."
                icon={ShieldCheck}
            >
                {#if available.length}
                    <Form
                        action={updateGrant({
                            organisation,
                            agent: agent.id,
                            agentService: chosenService || available[0].id,
                        })}
                        onSuccess={() => (chosenService = '')}
                        options={{ preserveScroll: true }}
                        class="space-y-4"
                    >
                        {#snippet children({ processing })}
                            <input type="hidden" name="allowed" value="1" />
                            <label class="grid gap-1.5 text-sm font-medium"
                                >Service
                                <select
                                    class={agentSelectClass}
                                    bind:value={chosenService}
                                    required
                                >
                                    <option value="" disabled
                                        >Select a service</option
                                    >
                                    {#each available as service (service.id)}<option
                                            value={service.id}
                                            >{service.name}</option
                                        >{/each}
                                </select>
                            </label>
                            <Button
                                class="w-full"
                                type="submit"
                                disabled={processing || !chosenService}
                                >Grant access</Button
                            >
                        {/snippet}
                    </Form>
                {:else if services.length}
                    <p class="text-sm text-muted-foreground">
                        This agent already has access to every service in the
                        organisation.
                    </p>
                {:else}
                    <Link
                        href={index({ organisation, section: 'services' })}
                        class="text-sm font-medium text-primary hover:underline"
                        >Set up a service</Link
                    >
                {/if}
            </AgentFormPanel>
            <AgentFormPanel
                title="Issue agent token"
                description="Give this workload a token to sign in to the gateway."
                icon={KeyRound}
            >
                <form onsubmit={issueToken} class="space-y-4">
                    <label class="grid gap-1.5 text-sm font-medium"
                        >Token name<Input
                            bind:value={issue.name}
                            placeholder="Local agent"
                            required
                            maxlength={100}
                            disabled={Boolean(agent.disabled_at)}
                        /><InputError message={issue.errors.name} /></label
                    >
                    <label class="grid gap-1.5 text-sm font-medium"
                        >Expires in days<Input
                            type="number"
                            bind:value={issue.days}
                            min={1}
                            max={90}
                            required
                            disabled={Boolean(agent.disabled_at)}
                        /><InputError message={issue.errors.days} /></label
                    >
                    {#if issueError}<p
                            role="alert"
                            class="text-sm text-destructive"
                        >
                            StrongBox couldn’t issue the token. Try again.
                        </p>{/if}
                    <Button
                        class="w-full"
                        type="submit"
                        disabled={issue.processing ||
                            Boolean(agent.disabled_at)}>Issue token</Button
                    >
                </form>
            </AgentFormPanel>
        </div>
    {/if}
</div>

{#if confirmation}
    <AgentDialog
        title={confirmation.title}
        description={confirmation.description}
        {close}
    >
        <footer class="flex justify-end gap-2">
            <Button variant="outline" onclick={close}>Cancel</Button><Button
                variant="destructive"
                onclick={confirmation.action}>{confirmation.button}</Button
            >
        </footer>
    </AgentDialog>
{/if}
