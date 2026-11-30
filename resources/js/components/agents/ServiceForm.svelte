<script lang="ts">
    import { Link, router, useForm, useHttp } from '@inertiajs/svelte';
    import FlaskConical from 'lucide-svelte/icons/flask-conical';
    import Plus from 'lucide-svelte/icons/plus';
    import Trash2 from 'lucide-svelte/icons/trash-2';
    import { tick } from 'svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Spinner } from '@/components/ui/spinner';
    import {
        store,
        test as testService,
        update,
    } from '@/routes/organisations/agents/services';
    import type { Organization } from '@/types';
    import type { AgentCredential, AgentService } from '@/types/agents';
    import {
        agentSelectClass,
        allowsEveryRequest,
        gatewayMethods,
    } from '@/types/agents';

    type DraftRule = {
        method: string;
        match: 'exact' | 'prefix';
        path: string;
    };

    let {
        organisation,
        service,
        credentials,
        cancelUrl,
    }: {
        organisation: Organization['id'];
        service?: AgentService;
        credentials: AgentCredential[];
        cancelUrl: string;
    } = $props();

    function initialData() {
        return {
            name: service?.name ?? '',
            slug: service?.slug ?? '',
            origin: service?.origin ?? '',
            auth_type: service?.auth_type ?? 'bearer',
            auth_header: service?.auth_header ?? '',
            agent_credential_id: service?.agent_credential_id ?? '',
            request_headers: service?.request_headers.join(', ') ?? '',
            rules: (service && !allowsEveryRequest(service.rules)
                ? service.rules
                : undefined
            )?.map<DraftRule>(({ method, path }) =>
                path.endsWith('/*')
                    ? {
                          method,
                          match: 'prefix',
                          path: path.slice(0, -2) || '/',
                      }
                    : { method, match: 'exact', path },
            ) ?? [{ method: 'GET', match: 'exact' as const, path: '' }],
        };
    }

    const form = useForm(initialData);
    let accessMode = $derived<'rules' | 'all'>(
        service && allowsEveryRequest(service.rules) ? 'all' : 'rules',
    );
    type ProbeResult = {
        outcome: string;
        status: number | null;
        latency_ms: number;
    };
    let testPath = $state('');
    const probe = useHttp<ReturnType<typeof probeInput>, ProbeResult>(
        probeInput,
    );
    let lastProbe = $state<{
        fingerprint: string;
        result?: ProbeResult;
        error?: string;
    } | null>(null);
    const currentProbe = $derived(
        lastProbe?.fingerprint === JSON.stringify(probeInput())
            ? lastProbe
            : null,
    );

    const outcomeMessages: Record<string, string> = {
        success: 'The upstream accepted the request.',
        path_not_allowed:
            'Add a GET rule that allows this path, or choose a different test path.',
        upstream_denied:
            'The upstream denied the request. Check the credential and its permissions.',
        upstream_not_found:
            'The upstream could not find this path. Check the base URL and path.',
        upstream_redirect:
            'The upstream redirected the request. Enter the final base URL and path.',
        upstream_error:
            'The upstream returned an error. Check its status and endpoint requirements.',
        credential_unavailable:
            'StrongBox could not use the selected credential. Choose or update a credential.',
        destination_unavailable:
            'The origin did not resolve to an available public HTTPS destination.',
        upstream_unavailable:
            'StrongBox could not connect. Check the origin and its TLS configuration.',
        upstream_timeout:
            'The upstream timed out. Check its availability and try again.',
        unsupported_content:
            'The origin responded, but this endpoint returned a format the gateway cannot relay. Try a JSON endpoint.',
        invalid_upstream_response:
            'The upstream response was incomplete or invalid.',
        response_too_large: 'The upstream response exceeded the gateway limit.',
        credential_echo_blocked:
            'The upstream returned the credential in its response. StrongBox blocked that response.',
    };
    const editorId = $props.id();
    let nextKey = 0;
    let rowKeys = $state(makeRowKeys());

    function makeRowKeys() {
        return initialData().rules.map(() => nextKey++);
    }

    function ruleError(index: number, field: keyof DraftRule) {
        return (form.errors as Record<string, string | undefined>)[
            `rules.${index}.${field}`
        ];
    }

    async function addRule() {
        const key = nextKey++;
        rowKeys = [...rowKeys, key];
        form.rules = [
            ...form.rules,
            { method: 'GET', match: 'exact', path: '' },
        ];
        await tick();
        document.getElementById(`${editorId}-rule-${key}-method`)?.focus();
    }

    async function removeRule(index: number) {
        form.clearErrors();
        rowKeys = rowKeys.filter((_, position) => position !== index);
        form.rules = form.rules.filter((_, position) => position !== index);
        await tick();
        const next = rowKeys[Math.min(index, rowKeys.length - 1)];
        document.getElementById(`${editorId}-rule-${next}-method`)?.focus();
    }

    function updateName(value: string) {
        if (!service && form.slug === slugify(form.name)) {
            form.slug = slugify(value);
        }

        form.name = value;
    }

    function slugify(value: string) {
        return value
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .slice(0, 64)
            .replace(/^-+|-+$/g, '');
    }

    function requestRules(): DraftRule[] {
        return accessMode === 'all'
            ? gatewayMethods.map((method) => ({
                  method,
                  match: 'prefix',
                  path: '/',
              }))
            : form.rules;
    }

    function probeInput() {
        return {
            origin: form.origin,
            auth_type: form.auth_type,
            auth_header: form.auth_header,
            agent_credential_id: form.agent_credential_id,
            request_headers: form.request_headers,
            rules: requestRules(),
            probe_path: testPath,
        };
    }

    async function testConnection() {
        if (probe.processing || form.processing || !testPath.trim()) {
            return;
        }

        const payload = probeInput();
        const fingerprint = JSON.stringify(payload);
        lastProbe = null;
        probe.setStore(payload);

        try {
            const result = await probe.post(testService.url({ organisation }));
            lastProbe = { fingerprint, result };
        } catch {
            const validation = Object.values(probe.errors).flat()[0];
            lastProbe = {
                fingerprint,
                error:
                    validation ??
                    'StrongBox could not run the test. Try again shortly.',
            };
        }
    }

    function submit(event: SubmitEvent) {
        event.preventDefault();
        const editing = Boolean(service);
        const returnUrl = cancelUrl;

        form.transform(({ slug, ...data }) => ({
            ...data,
            ...(!editing ? { slug } : {}),
            rules: requestRules(),
        }));
        form.submit(
            service
                ? update({ organisation, agentService: service.id })
                : store({ organisation }),
            {
                preserveScroll: true,
                onSuccess: () => {
                    if (editing) {
                        router.visit(returnUrl, { replace: true });
                    }
                },
            },
        );
    }
</script>

<form
    onsubmit={submit}
    class="divide-y overflow-hidden rounded-2xl border bg-card shadow-sm"
>
    <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-2 lg:gap-8">
        <fieldset
            class="min-w-0 space-y-4"
            aria-labelledby={`${editorId}-destination`}
            disabled={form.processing}
        >
            <h3 id={`${editorId}-destination`} class="text-base font-semibold">
                Destination
            </h3>
            <div class="grid gap-4">
                <label class="grid content-start gap-1.5 text-sm font-medium">
                    Service name
                    <Input
                        value={form.name}
                        oninput={(event) =>
                            updateName(event.currentTarget.value)}
                        placeholder="GitHub API"
                        maxlength={100}
                        required
                    />
                    <InputError message={form.errors.name} />
                </label>
                <label class="grid content-start gap-1.5 text-sm font-medium">
                    Upstream base URL
                    <Input
                        bind:value={form.origin}
                        type="url"
                        placeholder="https://api.example.com/api/v1"
                        aria-describedby={`${editorId}-base-help`}
                        required
                    />
                    <span
                        id={`${editorId}-base-help`}
                        class="text-xs font-normal text-muted-foreground"
                    >
                        Include a common prefix if needed. With <code
                            >/api/v1</code
                        >
                        in the base URL, requests to <code>/servers</code> go to
                        <code>/api/v1/servers</code>.
                    </span>
                    <InputError message={form.errors.origin} />
                </label>
                {#if !service}
                    <label
                        class="grid content-start gap-1.5 text-sm font-medium"
                    >
                        Gateway slug
                        <Input
                            bind:value={form.slug}
                            placeholder="github-api"
                            maxlength={64}
                            required
                            aria-describedby={`${editorId}-slug-help`}
                        />
                        <span
                            id={`${editorId}-slug-help`}
                            class="text-xs font-normal text-muted-foreground"
                            >Part of the permanent gateway URL.</span
                        >
                        <InputError message={form.errors.slug} />
                    </label>
                {/if}
            </div>
        </fieldset>

        <fieldset
            class="min-w-0 space-y-4"
            aria-labelledby={`${editorId}-authentication`}
            disabled={form.processing}
        >
            <h3
                id={`${editorId}-authentication`}
                class="text-base font-semibold"
            >
                Authentication
            </h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="grid content-start gap-1.5 text-sm font-medium">
                    Auth method
                    <select
                        class={agentSelectClass}
                        bind:value={form.auth_type}
                    >
                        <option value="bearer">Bearer token</option>
                        <option value="header">API key header</option>
                    </select>
                    <InputError message={form.errors.auth_type} />
                </label>
                <label class="grid content-start gap-1.5 text-sm font-medium">
                    Credential
                    <select
                        class={agentSelectClass}
                        bind:value={form.agent_credential_id}
                        required
                    >
                        <option value="" disabled>Choose a credential</option>
                        {#each credentials as credential (credential.id)}
                            <option value={credential.id}
                                >{credential.name}{credential.available
                                    ? ''
                                    : ' (unavailable)'}</option
                            >
                        {/each}
                    </select>
                    <InputError message={form.errors.agent_credential_id} />
                </label>
                {#if form.auth_type === 'header'}
                    <label
                        class="grid content-start gap-1.5 text-sm font-medium sm:col-span-2"
                    >
                        Credential header
                        <Input
                            bind:value={form.auth_header}
                            placeholder="x-api-key"
                            required
                        />
                        <InputError message={form.errors.auth_header} />
                    </label>
                {/if}
            </div>
            <label class="grid content-start gap-1.5 text-sm font-medium">
                Additional request headers <span class="sr-only"
                    >(optional)</span
                >
                <Input
                    bind:value={form.request_headers}
                    placeholder="anthropic-version"
                />
                <span class="text-xs font-normal text-muted-foreground"
                    >Separate header names with commas.</span
                >
                <InputError message={form.errors.request_headers} />
            </label>
        </fieldset>
    </div>

    <fieldset
        class="min-w-0 space-y-4 p-5 sm:p-6"
        aria-labelledby={`${editorId}-requests`}
        disabled={form.processing}
    >
        <h3 id={`${editorId}-requests`} class="text-base font-semibold">
            Allowed requests
        </h3>
        <div class="grid gap-2 sm:grid-cols-2">
            <label
                class="flex cursor-pointer gap-3 rounded-lg border p-3 has-checked:border-primary has-checked:bg-primary/5"
            >
                <input
                    type="radio"
                    class="mt-1 size-4 accent-primary"
                    name="access-mode"
                    value="rules"
                    bind:group={accessMode}
                />
                <span
                    ><span class="block text-sm font-medium"
                        >Specific requests</span
                    ><span class="mt-0.5 block text-xs text-muted-foreground"
                        >Choose methods and paths relative to the base URL.</span
                    ></span
                >
            </label>
            <label
                class="flex cursor-pointer gap-3 rounded-lg border p-3 has-checked:border-primary has-checked:bg-primary/5"
            >
                <input
                    type="radio"
                    class="mt-1 size-4 accent-primary"
                    name="access-mode"
                    value="all"
                    bind:group={accessMode}
                />
                <span
                    ><span class="block text-sm font-medium"
                        >All methods and paths</span
                    ><span class="mt-0.5 block text-xs text-muted-foreground"
                        >Allow every gateway method under the base URL.</span
                    ></span
                >
            </label>
        </div>
        <InputError message={form.errors.rules} />
        {#if accessMode === 'all'}
            <p
                class="rounded-md border bg-muted/45 p-3 text-sm text-muted-foreground"
            >
                Agents with access to this service can call any path under the
                configured base URL using {gatewayMethods.join(', ')}. Use a
                credential scoped to the operations you want to permit.
            </p>
        {:else}
            <p class="text-sm text-muted-foreground">
                Choose Path prefix to allow requests below a path.
            </p>
            <ol class="space-y-2">
                {#each form.rules as rule, index (rowKeys[index])}
                    {@const key = rowKeys[index]}
                    <li
                        class="grid grid-cols-[1fr_1fr_auto] gap-3 rounded-lg border bg-muted/35 p-3 sm:grid-cols-[5.25rem_7.75rem_minmax(0,1fr)_auto]"
                    >
                        <label
                            class="grid content-start gap-1.5 text-sm font-medium"
                        >
                            Method
                            <select
                                id={`${editorId}-rule-${key}-method`}
                                aria-label={`Method for rule ${index + 1}`}
                                class={agentSelectClass}
                                bind:value={rule.method}
                            >
                                {#each gatewayMethods as method (method)}<option
                                        value={method}>{method}</option
                                    >{/each}
                            </select>
                            <InputError message={ruleError(index, 'method')} />
                        </label>
                        <label
                            class="grid content-start gap-1.5 text-sm font-medium"
                        >
                            Match
                            <select
                                aria-label={`Match for rule ${index + 1}`}
                                class={agentSelectClass}
                                bind:value={rule.match}
                            >
                                <option value="exact">Exact path</option>
                                <option value="prefix">Path prefix</option>
                            </select>
                            <InputError message={ruleError(index, 'match')} />
                        </label>
                        <label
                            class="col-span-3 row-start-2 grid min-w-0 content-start gap-1.5 text-sm font-medium sm:col-span-1 sm:col-start-3 sm:row-start-1"
                        >
                            Path
                            <Input
                                aria-label={`Path for rule ${index + 1}`}
                                aria-invalid={Boolean(ruleError(index, 'path'))}
                                aria-describedby={ruleError(index, 'path')
                                    ? `${editorId}-rule-${key}-error`
                                    : undefined}
                                bind:value={rule.path}
                                placeholder="/v1/models"
                                maxlength={255}
                                required
                            />
                            {#if ruleError(index, 'path')}
                                <div id={`${editorId}-rule-${key}-error`}>
                                    <InputError
                                        message={ruleError(index, 'path')}
                                    />
                                </div>
                            {/if}
                        </label>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="row-start-1 mt-6 size-9 sm:col-start-4"
                            aria-label={`Remove rule ${index + 1}`}
                            onclick={() => removeRule(index)}
                            disabled={form.rules.length === 1}
                        >
                            <Trash2 class="size-4" aria-hidden="true" />
                        </Button>
                    </li>
                {/each}
            </ol>
            <Button
                variant="outline"
                onclick={addRule}
                disabled={form.rules.length >= 50}
            >
                <Plus class="size-4" aria-hidden="true" /> Add request rule
            </Button>
        {/if}
    </fieldset>

    <fieldset
        class="min-w-0 space-y-4 p-5 sm:p-6"
        aria-labelledby={`${editorId}-test`}
        disabled={form.processing}
    >
        <h3 id={`${editorId}-test`} class="text-base font-semibold">
            Test connection
        </h3>
        <p class="text-sm text-muted-foreground">
            Send a GET request before saving. Enter a path relative to the
            upstream base URL. To verify the credential, use a path that
            requires authentication.
        </p>
        <div class="flex flex-wrap items-end gap-2">
            <label class="grid min-w-44 flex-1 gap-1.5 text-sm font-medium">
                Test path
                <Input
                    bind:value={testPath}
                    placeholder="/api/health"
                    maxlength={2048}
                    onkeydown={(event) => {
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            void testConnection();
                        }
                    }}
                />
            </label>
            <Button
                variant="outline"
                class="min-h-9"
                onclick={testConnection}
                disabled={probe.processing || !testPath.trim()}
            >
                {#if probe.processing}<Spinner />{:else}<FlaskConical
                        class="size-4"
                        aria-hidden="true"
                    />{/if}
                {probe.processing ? 'Testing…' : 'Test connection'}
            </Button>
        </div>
        <div role="status" aria-live="polite">
            {#if currentProbe?.result}
                {@const result = currentProbe.result}
                <div
                    class="space-y-1 rounded-md border bg-muted/40 px-3 py-2 text-sm"
                >
                    <p class="flex flex-wrap items-center gap-x-2 font-medium">
                        {result.outcome === 'success'
                            ? 'Test passed'
                            : 'Test failed'}
                        <span class="text-xs font-normal text-muted-foreground">
                            {result.status === null
                                ? ''
                                : `HTTP ${result.status} · `}{result.latency_ms} ms
                        </span>
                    </p>
                    <p class="text-muted-foreground">
                        {outcomeMessages[result.outcome] ??
                            'StrongBox could not complete this request.'}
                    </p>
                </div>
            {:else if currentProbe?.error}
                <InputError message={currentProbe.error} />
            {/if}
        </div>
    </fieldset>

    <footer
        class="flex flex-wrap items-center justify-end gap-2 bg-muted/25 p-4 sm:px-6"
    >
        {#if service}
            <p class="mr-auto max-w-xl text-sm text-muted-foreground">
                Changing the base URL or expanding allowed requests clears the
                service’s existing agent grants.
            </p>
        {/if}
        <Button variant="outline" asChild
            >{#snippet children(props)}<Link {...props} href={cancelUrl}
                    >Cancel</Link
                >{/snippet}</Button
        >
        <Button type="submit" disabled={form.processing || probe.processing}
            >{service ? 'Save service' : 'Add service'}</Button
        >
    </footer>
</form>
