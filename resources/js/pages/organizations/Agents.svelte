<script lang="ts">
    import { Form, Link, page, router } from '@inertiajs/svelte';
    import Activity from 'lucide-svelte/icons/activity';
    import ArrowLeft from 'lucide-svelte/icons/arrow-left';
    import Bot from 'lucide-svelte/icons/bot';
    import Copy from 'lucide-svelte/icons/copy';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import LinkIcon from 'lucide-svelte/icons/link';
    import Plus from 'lucide-svelte/icons/plus';
    import Server from 'lucide-svelte/icons/server';
    import AgentCard from '@/components/agents/AgentCard.svelte';
    import AgentDialog from '@/components/agents/AgentDialog.svelte';
    import AgentDirectory from '@/components/agents/AgentDirectory.svelte';
    import AgentFormPanel from '@/components/agents/AgentFormPanel.svelte';
    import AgentLogTable from '@/components/agents/AgentLogTable.svelte';
    import AgentSetupGuide from '@/components/agents/AgentSetupGuide.svelte';
    import CredentialForm from '@/components/agents/CredentialForm.svelte';
    import ServiceForm from '@/components/agents/ServiceForm.svelte';
    import AppHead from '@/components/AppHead.svelte';
    import CommandExample from '@/components/CommandExample.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import WorkspaceNav from '@/components/WorkspaceNav.svelte';
    import { index, store } from '@/routes/organisations/agents';
    import { destroy as destroyCredential } from '@/routes/organisations/agents/credentials';
    import { destroy as destroyService } from '@/routes/organisations/agents/services';
    import type { Organization } from '@/types';
    import type {
        Agent,
        AgentCredential,
        AgentLogs,
        AgentSection,
        AgentService,
        ProjectSecret,
    } from '@/types/agents';
    import { allowsEveryRequest } from '@/types/agents';

    let {
        organization,
        section,
        canManage,
        agents,
        services,
        credentials,
        projectSecrets,
        logs,
        logFilters,
    }: {
        organization: Organization;
        section: AgentSection;
        canManage: boolean;
        agents: Agent[];
        services: AgentService[];
        credentials: AgentCredential[];
        projectSecrets: ProjectSecret[];
        logs: AgentLogs | null;
        logFilters: { agent?: string; service?: string; outcome?: string };
    } = $props();

    const gatewayCommand = [
        'curl --fail-with-body --silent --show-error \\',
        '  -H "Authorization: Bearer $STRONGBOX_AGENT_TOKEN" \\',
        '  -H "Accept: application/json" \\',
        '  "$STRONGBOX_GATEWAY_URL$STRONGBOX_REQUEST_PATH"',
    ].join('\n');

    const sections = {
        agents: {
            title: 'Registered agents',
            description:
                'Manage agent identities and the services they can call.',
            icon: Bot,
            empty: 'Register an agent to grant access to services and issue a gateway token.',
        },
        services: {
            title: 'Services',
            description:
                'Configure the APIs agents can call through StrongBox.',
            icon: Server,
            empty: 'Add a service to define its upstream origin, credential, and allowed requests.',
        },
        credentials: {
            title: 'Credentials',
            description:
                'Manage the credentials StrongBox attaches to upstream requests.',
            icon: KeyRound,
            empty: 'Add a credential or link an existing project secret to use with a service.',
        },
        logs: {
            title: 'Request logs',
            description:
                'See how agents use the gateway and why requests succeed or fail.',
            icon: Activity,
            empty: '',
        },
    };

    const query = $derived(new URLSearchParams(page.url.split('?')[1]));
    const view = $derived(query.get('view'));
    const current = $derived(sections[section]);
    const agentById = $derived(
        new Map(agents.map((agent) => [agent.id, agent])),
    );
    const serviceById = $derived(
        new Map(services.map((service) => [service.id, service])),
    );
    const credentialById = $derived(
        new Map(credentials.map((credential) => [credential.id, credential])),
    );
    const selectedAgent = $derived(
        section === 'agents' && view ? agentById.get(view) : undefined,
    );
    const selectedService = $derived(
        section === 'services' && view ? serviceById.get(view) : undefined,
    );
    const selectedCredential = $derived(
        section === 'credentials' && view
            ? credentialById.get(view)
            : undefined,
    );
    const selected = $derived(
        selectedAgent ?? selectedService ?? selectedCredential,
    );
    const rows = $derived(
        section === 'agents'
            ? agents
            : section === 'services'
              ? services
              : credentials,
    );
    const boundCredential = $derived(
        selectedService
            ? credentialById.get(selectedService.agent_credential_id ?? '')
            : undefined,
    );
    const needsCredential = $derived(
        section === 'services' && credentials.length === 0,
    );
    const serviceEditor = $derived(
        canManage &&
            section === 'services' &&
            ((query.get('edit') === 'new' && !selected && !needsCredential) ||
                (query.get('edit') === 'service' && selectedService)),
    );
    const showSidebarForm = $derived(
        canManage && (section === 'agents' || section === 'credentials'),
    );
    const workspaceItems = $derived(
        (Object.keys(sections) as AgentSection[]).map((tab) => ({
            title:
                tab === 'agents'
                    ? 'Agents'
                    : tab === 'logs'
                      ? 'Logs'
                      : sections[tab].title,
            href: sectionUrl(tab),
            icon: sections[tab].icon,
            isActive: section === tab,
        })),
    );
    let editor = $state<'edit' | 'delete' | null>(null);
    let lastPage = '';
    let copiedUrl = $state('');
    let copyError = $state(false);

    $effect.pre(() => {
        const currentPage = `${organization.id}:${section}:${view ?? ''}`;

        if (currentPage !== lastPage) {
            editor = null;
            lastPage = currentPage;
        }
    });

    function sectionUrl(target: AgentSection, id?: string) {
        return index.url(
            {
                organisation: organization.id,
                section: target === 'agents' ? undefined : target,
            },
            id ? { query: { view: id } } : undefined,
        );
    }

    function serviceEditorUrl(id?: string) {
        return index.url(
            { organisation: organization.id, section: 'services' },
            { query: id ? { view: id, edit: 'service' } : { edit: 'new' } },
        );
    }

    function close() {
        editor = null;
    }

    async function copyUrl(url: string) {
        try {
            await navigator.clipboard.writeText(url);
            copiedUrl = url;
            copyError = false;
        } catch {
            copyError = true;
        }
    }

    function removeRecord() {
        if (selectedService) {
            router.delete(
                destroyService.url({
                    organisation: organization.id,
                    agentService: selectedService.id,
                }),
                { onSuccess: close },
            );
        } else if (selectedCredential) {
            router.delete(
                destroyCredential.url({
                    organisation: organization.id,
                    agentCredential: selectedCredential.id,
                }),
                { onSuccess: close },
            );
        }
    }
</script>

<AppHead
    title={`${serviceEditor ? (selectedService ? 'Edit service' : 'Add service') : (selected?.name ?? current.title)} · ${organization.name}`}
/>

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    <WorkspaceNav
        context={organization.name}
        title="Agents"
        label="Agents sections"
        items={workspaceItems}
    />

    <header
        class="flex flex-col gap-4 rounded-2xl border bg-linear-to-br from-primary/8 via-card to-cyan-500/5 p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6"
    >
        <div class="flex min-w-0 items-start gap-4">
            <span
                class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary"
                ><current.icon class="size-5" aria-hidden="true" /></span
            >
            <div class="min-w-0">
                {#if selected || serviceEditor}
                    <Link
                        href={sectionUrl(
                            section,
                            serviceEditor ? selectedService?.id : undefined,
                        )}
                        class="mb-1 inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
                    >
                        <ArrowLeft
                            class="size-3.5"
                            aria-hidden="true"
                        />{serviceEditor && selectedService
                            ? 'Back to service'
                            : `All ${section}`}
                    </Link>
                {/if}
                <div class="flex flex-wrap items-center gap-2">
                    <h2
                        class="text-2xl font-semibold tracking-tight break-words"
                    >
                        {serviceEditor
                            ? selectedService
                                ? 'Edit service'
                                : 'Add service'
                            : (selected?.name ?? current.title)}
                    </h2>
                    {#if selectedAgent}<Badge
                            variant={selectedAgent.disabled_at
                                ? 'outline'
                                : 'secondary'}
                            >{selectedAgent.disabled_at
                                ? 'Disabled'
                                : 'Active'}</Badge
                        >{/if}
                </div>
                {#if serviceEditor}
                    <p class="mt-1 text-sm text-muted-foreground">
                        Set the upstream origin, credential, and requests agents
                        can make.
                    </p>
                {:else if !selected}
                    <p class="mt-1 text-sm text-muted-foreground">
                        {current.description}
                    </p>
                {:else if selectedService}
                    <p class="mt-1 text-sm break-all text-muted-foreground">
                        {selectedService.origin}
                    </p>
                {/if}
            </div>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <AgentSetupGuide />
            {#if canManage && !serviceEditor}
                {#if selectedService}
                    <Button asChild variant="outline">
                        {#snippet children(props)}<Link
                                {...props}
                                href={serviceEditorUrl(selectedService.id)}
                                >Edit service</Link
                            >{/snippet}
                    </Button>
                {:else if selectedCredential}
                    <Button variant="outline" onclick={() => (editor = 'edit')}
                        >Edit credential</Button
                    >
                {:else if section === 'services'}
                    <Button
                        asChild
                        variant={needsCredential ? 'outline' : 'default'}
                    >
                        {#snippet children(props)}
                            <Link
                                {...props}
                                href={needsCredential
                                    ? sectionUrl('credentials')
                                    : serviceEditorUrl()}
                            >
                                {#if !needsCredential}<Plus
                                        class="size-4"
                                        aria-hidden="true"
                                    />{/if}
                                {needsCredential
                                    ? 'Go to credentials'
                                    : 'Add service'}
                            </Link>
                        {/snippet}
                    </Button>
                {/if}
            {/if}
        </div>
    </header>

    {#if serviceEditor}
        {#key selectedService?.id ?? 'new'}
            <ServiceForm
                organisation={organization.id}
                service={selectedService}
                {credentials}
                cancelUrl={sectionUrl('services', selectedService?.id)}
            />
        {/key}
    {:else if selectedAgent}
        {#key selectedAgent.id}
            <div>
                <AgentCard
                    agent={selectedAgent}
                    organisation={organization.id}
                    {services}
                    {canManage}
                />
            </div>
        {/key}
    {:else if selectedService}
        <div class="max-w-4xl space-y-5">
            <section
                class="space-y-3 rounded-2xl border bg-card shadow-sm p-4 sm:p-5"
                aria-labelledby="gateway-heading"
            >
                <h2
                    id="gateway-heading"
                    class="flex items-center gap-2 font-semibold"
                >
                    <LinkIcon class="size-4 text-primary" aria-hidden="true" /> Gateway
                    base URL
                </h2>
                <div
                    class="grid items-center gap-2 sm:grid-cols-[minmax(0,1fr)_auto]"
                >
                    <code
                        class="min-w-0 break-all rounded-md bg-muted p-3 text-xs sm:text-sm"
                        >{selectedService.gateway_url}</code
                    >
                    <Button
                        variant="outline"
                        class="min-h-10 justify-self-end"
                        onclick={() => copyUrl(selectedService.gateway_url)}
                        ><Copy
                            class="size-4"
                            aria-hidden="true"
                        />{copiedUrl === selectedService.gateway_url
                            ? 'Copied'
                            : 'Copy URL'}</Button
                    >
                </div>
                <p class="text-sm text-muted-foreground">
                    Set <code>STRONGBOX_GATEWAY_URL</code> to the URL above,
                    <code>STRONGBOX_REQUEST_PATH</code> to an allowed GET path
                    relative to the upstream base URL, and
                    <code>STRONGBOX_AGENT_TOKEN</code> to a token for an agent with
                    access to this service.
                </p>
                <CommandExample command={gatewayCommand} />
                <span class="sr-only" role="status"
                    >{copiedUrl === selectedService.gateway_url
                        ? 'Gateway URL copied'
                        : ''}</span
                >
                {#if copyError}<p
                        role="status"
                        class="text-sm text-muted-foreground"
                    >
                        Select the URL to copy it manually.
                    </p>{/if}
            </section>

            <section
                class="overflow-hidden rounded-2xl border bg-card shadow-sm"
                aria-labelledby="requests-heading"
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-2 px-4 py-4 sm:px-5"
                >
                    <h2 id="requests-heading" class="font-semibold">
                        Allowed requests
                    </h2>
                    {#if allowsEveryRequest(selectedService.rules)}<Badge
                            variant="secondary">All methods and paths</Badge
                        >{:else}
                        <span class="text-sm text-muted-foreground"
                            >{selectedService.rules.length}
                            {selectedService.rules.length === 1
                                ? 'rule'
                                : 'rules'}</span
                        >
                    {/if}
                </div>
                {#if allowsEveryRequest(selectedService.rules)}
                    <p
                        class="border-t px-4 py-3 text-sm text-muted-foreground sm:px-5"
                    >
                        Agents with access can call every path under this base
                        URL using any supported gateway method.
                    </p>
                {:else}
                    <table class="w-full table-fixed text-left text-sm">
                        <thead
                            class="border-y bg-muted/40 text-muted-foreground"
                        >
                            <tr
                                ><th
                                    scope="col"
                                    class="w-20 px-4 py-2 font-medium sm:w-28 sm:px-5"
                                    >Method</th
                                ><th scope="col" class="px-2 py-2 font-medium"
                                    >Path</th
                                ><th
                                    scope="col"
                                    class="w-24 px-2 py-2 font-medium sm:w-32"
                                    >Match</th
                                ></tr
                            >
                        </thead>
                        <tbody class="divide-y">
                            {#each selectedService.rules as rule (`${rule.method} ${rule.path}`)}
                                <tr>
                                    <td
                                        class="px-4 py-3 font-mono text-xs font-medium sm:px-5"
                                        >{rule.method}</td
                                    >
                                    <td
                                        class="px-2 py-3 font-mono text-sm break-all"
                                        >{rule.path.endsWith('/*')
                                            ? rule.path.slice(0, -2) || '/'
                                            : rule.path}</td
                                    >
                                    <td class="px-2 py-3 text-muted-foreground"
                                        >{rule.path.endsWith('/*')
                                            ? 'Path prefix'
                                            : 'Exact path'}</td
                                    >
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                {/if}
            </section>

            <section
                class="rounded-2xl border bg-card shadow-sm p-4 sm:p-5"
                aria-labelledby="service-auth-heading"
            >
                <h2 id="service-auth-heading" class="font-semibold">
                    Upstream authentication
                </h2>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted-foreground">Method</dt>
                        <dd class="mt-1">
                            {selectedService.auth_type === 'header'
                                ? selectedService.auth_header
                                : 'Bearer token'}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Credential</dt>
                        <dd class="mt-1 flex flex-wrap items-center gap-2">
                            {#if boundCredential}
                                <Link
                                    class="break-all font-medium text-primary underline-offset-4 hover:underline"
                                    href={sectionUrl(
                                        'credentials',
                                        boundCredential.id,
                                    )}>{boundCredential.name}</Link
                                >
                                {#if !boundCredential.available}<Badge
                                        variant="outline">Unavailable</Badge
                                    >{/if}
                            {:else}
                                <Link
                                    class="font-medium text-primary underline-offset-4 hover:underline"
                                    href={sectionUrl('credentials')}
                                    >Credential required</Link
                                >
                            {/if}
                        </dd>
                    </div>
                </dl>
            </section>
            <section
                class="overflow-hidden rounded-2xl border bg-card shadow-sm"
                aria-labelledby="service-agents-heading"
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-4 sm:px-5"
                >
                    <h2 id="service-agents-heading" class="font-semibold">
                        Agents with access
                    </h2>
                    {#if canManage}
                        <Link
                            href={sectionUrl('agents')}
                            class="inline-flex min-h-9 items-center text-sm font-medium text-primary hover:underline"
                            >Go to agents</Link
                        >
                    {/if}
                </div>
                {#if selectedService.agents?.length}
                    <ul class="divide-y">
                        {#each selectedService.agents as agent (agent.id)}
                            <li>
                                <Link
                                    href={sectionUrl('agents', agent.id)}
                                    class="flex min-h-11 items-center px-4 py-2 text-sm font-medium hover:bg-muted/50 sm:px-5"
                                    >{agent.name}</Link
                                >
                            </li>
                        {/each}
                    </ul>
                {:else}
                    <p class="px-4 py-4 text-sm text-muted-foreground sm:px-5">
                        Choose an agent and grant access from its detail page.
                    </p>
                {/if}
            </section>
            {#if canManage}<div class="flex justify-end">
                    <Button
                        variant="outline"
                        onclick={() => (editor = 'delete')}
                        >Delete service</Button
                    >
                </div>{/if}
        </div>
    {:else if selectedCredential}
        <div class="max-w-3xl space-y-5">
            <section
                class="rounded-2xl border bg-card shadow-sm p-4 sm:p-5"
                aria-labelledby="credential-heading"
            >
                <h2 id="credential-heading" class="font-semibold">
                    Credential details
                </h2>
                <dl class="mt-3 grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted-foreground">Status</dt>
                        <dd class="mt-1">
                            {selectedCredential.available
                                ? 'Available'
                                : 'Unavailable'}
                        </dd>
                    </div>
                    {#if selectedCredential.source}
                        <div>
                            <dt class="text-muted-foreground">Source</dt>
                            <dd class="mt-1">
                                {selectedCredential.source === 'project'
                                    ? 'Linked project secret'
                                    : 'Dedicated credential'}
                            </dd>
                        </div>
                    {/if}
                    {#if selectedCredential.secret_id}
                        <div class="sm:col-span-2">
                            <dt class="text-muted-foreground">
                                Project secret
                            </dt>
                            <dd class="mt-1 break-words">
                                {projectSecrets.find(
                                    ({ id }) =>
                                        id === selectedCredential.secret_id,
                                )?.label ?? 'Linked secret'}
                            </dd>
                        </div>
                    {/if}
                </dl>
            </section>
            {#if canManage}<div class="flex justify-end">
                    <Button
                        variant="outline"
                        onclick={() => (editor = 'delete')}
                        >Delete credential</Button
                    >
                </div>{/if}
        </div>
    {:else if section === 'logs' && logs}
        <AgentLogTable organisation={organization.id} {logs} {logFilters} />
    {:else}
        <div
            class={showSidebarForm
                ? 'grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]'
                : 'grid gap-6'}
        >
            {#if rows.length}
                <AgentDirectory
                    label={section === 'agents'
                        ? 'Agent'
                        : section === 'services'
                          ? 'Service'
                          : 'Credential'}
                    secondary={section === 'agents'
                        ? 'Service access'
                        : section === 'services'
                          ? 'Upstream base URL'
                          : 'Source'}
                    statusLabel={section === 'services'
                        ? 'Credential'
                        : 'Status'}
                    {rows}
                    href={(id) => sectionUrl(section, id)}
                >
                    {#snippet actions(id)}
                        <Link
                            href={section === 'services' && canManage
                                ? serviceEditorUrl(id)
                                : sectionUrl(section, id)}
                            aria-label={`${section === 'services' && canManage ? 'Edit' : 'Open'} ${rows.find((row) => row.id === id)?.name ?? ''}`}
                            class="inline-flex min-h-9 items-center rounded-md px-2 text-sm font-medium text-primary hover:bg-primary/10"
                        >
                            {section === 'services' && canManage
                                ? 'Edit'
                                : 'Open'}
                        </Link>
                    {/snippet}
                    {#snippet identity(_id)}
                        <span
                            class="hidden size-9 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary sm:grid"
                            ><current.icon
                                class="size-4"
                                aria-hidden="true"
                            /></span
                        >
                    {/snippet}
                    {#snippet metadata(id)}
                        {#if section === 'agents'}
                            {@const count =
                                agentById.get(id)?.services.length ?? 0}
                            {count}
                            {count === 1 ? 'service' : 'services'}
                        {:else if section === 'services'}
                            <span class="block truncate"
                                >{serviceById.get(id)?.origin}</span
                            >
                        {:else}
                            {@const source = credentialById.get(id)?.source}
                            {source === 'project'
                                ? 'Project secret'
                                : source === 'dedicated'
                                  ? 'Dedicated'
                                  : '—'}
                        {/if}
                    {/snippet}
                    {#snippet status(id)}
                        {#if section === 'agents'}
                            {@const enabled = !agentById.get(id)?.disabled_at}
                            <Badge variant={enabled ? 'secondary' : 'outline'}
                                >{enabled ? 'Active' : 'Disabled'}</Badge
                            >
                        {:else}
                            {@const available =
                                section === 'services'
                                    ? credentialById.get(
                                          serviceById.get(id)
                                              ?.agent_credential_id ?? '',
                                      )?.available
                                    : credentialById.get(id)?.available}
                            <Badge variant={available ? 'secondary' : 'outline'}
                                >{available
                                    ? 'Available'
                                    : 'Unavailable'}</Badge
                            >
                        {/if}
                    {/snippet}
                </AgentDirectory>
            {:else}
                <section
                    class="grid min-h-48 place-content-center justify-items-center gap-3 rounded-2xl border bg-card px-5 py-10 text-center shadow-sm"
                >
                    <div
                        class="grid size-11 place-items-center rounded-xl bg-muted text-muted-foreground"
                    >
                        <current.icon class="size-5" aria-hidden="true" />
                    </div>
                    <h3 class="font-semibold">No {section} yet</h3>
                    {#if canManage}<p
                            class="max-w-sm text-sm text-muted-foreground"
                        >
                            {needsCredential
                                ? 'Add a credential first, then use it to configure a service.'
                                : current.empty}
                        </p>{/if}
                </section>
            {/if}

            {#if showSidebarForm && section === 'agents'}
                <AgentFormPanel
                    title="Register an agent"
                    description="Create an identity for a workload that calls services through StrongBox."
                    icon={Bot}
                >
                    <Form
                        action={store({ organisation: organization.id })}
                        resetOnSuccess
                        class="space-y-4"
                    >
                        {#snippet children({ errors, processing })}
                            <label class="grid gap-1.5 text-sm font-medium">
                                Agent name
                                <Input
                                    name="name"
                                    placeholder="Support agent"
                                    maxlength={100}
                                    required
                                />
                                <InputError message={errors.name} />
                            </label>
                            <Button
                                class="w-full"
                                type="submit"
                                disabled={processing}
                                ><Plus class="size-4" aria-hidden="true" /> Register
                                agent</Button
                            >
                        {/snippet}
                    </Form>
                </AgentFormPanel>
            {:else if showSidebarForm && section === 'credentials'}
                <AgentFormPanel
                    title="Add credential"
                    description="Enter an upstream key or use a secret from a project."
                    icon={KeyRound}
                >
                    <CredentialForm
                        organisation={organization.id}
                        {projectSecrets}
                    />
                </AgentFormPanel>
            {/if}
        </div>
    {/if}

    {#if canManage && editor === 'edit' && selectedCredential}
        <AgentDialog
            title={selectedCredential ? 'Edit credential' : 'Add a credential'}
            description="Set the credential StrongBox will use for upstream authentication."
            {close}
        >
            <CredentialForm
                organisation={organization.id}
                credential={selectedCredential}
                {projectSecrets}
                {close}
            />
        </AgentDialog>
    {:else if canManage && editor === 'delete' && selected}
        <AgentDialog
            title={selectedService ? 'Delete service?' : 'Delete credential?'}
            description={selectedService
                ? `Agents will lose access to ${selectedService.name}.`
                : 'Any services using this credential will need a replacement.'}
            {close}
        >
            <footer class="flex justify-end gap-2">
                <Button variant="outline" onclick={close}>Cancel</Button><Button
                    variant="destructive"
                    onclick={removeRecord}
                    >Delete {selectedService ? 'service' : 'credential'}</Button
                >
            </footer>
        </AgentDialog>
    {/if}
</main>
