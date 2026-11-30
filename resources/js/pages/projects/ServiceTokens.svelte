<script lang="ts">
    import { Form, router } from '@inertiajs/svelte';
    import CalendarDays from 'lucide-svelte/icons/calendar-days';
    import Check from 'lucide-svelte/icons/check';
    import ChevronDown from 'lucide-svelte/icons/chevron-down';
    import Clock3 from 'lucide-svelte/icons/clock-3';
    import Copy from 'lucide-svelte/icons/copy';
    import Eye from 'lucide-svelte/icons/eye';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import Layers3 from 'lucide-svelte/icons/layers-3';
    import LockKeyhole from 'lucide-svelte/icons/lock-keyhole';
    import PencilLine from 'lucide-svelte/icons/pencil-line';
    import Plus from 'lucide-svelte/icons/plus';
    import RefreshCw from 'lucide-svelte/icons/refresh-cw';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import Trash2 from 'lucide-svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import ProjectNav from '@/components/ProjectNav.svelte';
    import SecretApiGuide from '@/components/SecretApiGuide.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import type {
        Environment,
        Organization,
        Project,
        ServiceToken,
    } from '@/types';

    let {
        organization,
        project,
        environments = [],
        tokens = [],
        issuedToken,
        canManageTokens = false,
    }: {
        organization: Organization;
        project: Project;
        environments?: Environment[];
        tokens?: ServiceToken[];
        issuedToken?: string;
        canManageTokens?: boolean;
    } = $props();
    let selectedAbility = $state<'read' | 'write' | 'read-write'>('read');
    let selectedEnvironment = $state('');
    const baseUrl = $derived(
        `/organisations/${organization.id}/projects/${project.id}/service-tokens`,
    );
    let copied = $state(false);
    const environmentNames = $derived(
        new Map(
            environments.map((environment) => [
                environment.id,
                environment.name,
            ]),
        ),
    );

    function tokenScope(token: ServiceToken): string {
        if (
            token.environment_id === null ||
            token.environment_id === undefined
        ) {
            return 'All environments';
        }

        return (
            environmentNames.get(token.environment_id) ?? 'Unknown environment'
        );
    }

    function abilityLabel(ability: ServiceToken['ability']): string {
        switch (ability) {
            case 'write':
                return 'Write only';
            case 'read-write':
                return 'Read and write';
            default:
                return 'Read only';
        }
    }

    function formatDateTime(
        value: string | null | undefined,
        fallback: string,
    ): string {
        if (!value) {
            return fallback;
        }

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? fallback
            : new Intl.DateTimeFormat(undefined, {
                  dateStyle: 'medium',
                  timeStyle: 'short',
              }).format(date);
    }

    async function copyToken(): Promise<void> {
        if (issuedToken) {
            await navigator.clipboard.writeText(issuedToken);
            copied = true;
            window.setTimeout(() => (copied = false), 2_000);
        }
    }
    function revoke(token: ServiceToken): void {
        if (window.confirm(`Revoke ${token.name}? This cannot be undone.`)) {
            router.delete(`${baseUrl}/${token.id}`, { preserveScroll: true });
        }
    }
</script>

<AppHead title={`${project.name} service tokens`} />

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    <ProjectNav {organization} {project} />

    <header
        class="flex flex-col gap-4 rounded-2xl border bg-gradient-to-br from-primary/8 via-card to-cyan-500/5 p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6"
        aria-labelledby="service-tokens-title"
    >
        <div class="flex items-start gap-4">
            <div
                class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary text-primary-foreground shadow-sm"
            >
                <KeyRound class="size-5" aria-hidden="true" />
            </div>
            <div>
                <h1
                    id="service-tokens-title"
                    class="text-2xl font-semibold tracking-tight"
                >
                    Service tokens
                </h1>
                <p
                    class="mt-1 max-w-2xl text-sm leading-relaxed text-muted-foreground"
                >
                    Credentials for services and automation that access
                    {project.name}.
                </p>
            </div>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <SecretApiGuide {environments} />
            <Badge variant="secondary" class="w-fit bg-background/80 shadow-xs">
                <ShieldCheck
                    class="size-3.5 text-emerald-600"
                    aria-hidden="true"
                />
                {tokens.length} active {tokens.length === 1
                    ? 'token'
                    : 'tokens'}
            </Badge>
        </div>
    </header>
    {#if issuedToken}<section
            class="space-y-3 rounded-xl border border-amber-500/50 bg-amber-50 p-4 dark:bg-amber-950/20"
            aria-labelledby="issued-service-token-heading"
        >
            <div>
                <h2 id="issued-service-token-heading" class="font-medium">
                    Copy your new service token now
                </h2>
                <p class="text-sm text-muted-foreground">
                    It will not be shown again.
                </p>
            </div>
            <div class="flex gap-2">
                <code
                    class="min-w-0 flex-1 truncate rounded bg-background px-3 py-2 text-sm"
                    >{issuedToken}</code
                ><Button variant="outline" onclick={copyToken}
                    ><Copy class="size-4" />
                    {copied ? 'Copied' : 'Copy'}</Button
                >
            </div>
        </section>{/if}
    {#if canManageTokens}<section
            class="overflow-hidden rounded-2xl border bg-card shadow-sm"
            aria-labelledby="create-service-token-heading"
        >
            <div class="flex items-center gap-3 border-b px-5 py-4 sm:px-6">
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                >
                    <Plus class="size-5" aria-hidden="true" />
                </div>
                <div>
                    <h2 id="create-service-token-heading" class="font-semibold">
                        Create service token
                    </h2>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        Configure the smallest scope your integration needs.
                    </p>
                </div>
            </div>
            <Form action={baseUrl} method="post" class="divide-y">
                {#snippet children({ errors, processing })}
                    <div
                        class="grid gap-6 p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(19rem,.8fr)] lg:gap-8"
                    >
                        <div class="space-y-5">
                            <div>
                                <h3 class="text-sm font-semibold">
                                    Token details
                                </h3>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    Give the credential a recognizable identity
                                    and boundary.
                                </p>
                            </div>

                            <div class="grid gap-2">
                                <Label for="service-token-name">
                                    Token name
                                </Label>
                                <Input
                                    id="service-token-name"
                                    name="name"
                                    required
                                    autocomplete="off"
                                    placeholder="e.g. Production deployment"
                                    aria-invalid={Boolean(errors.name)}
                                    aria-describedby="service-token-name-hint"
                                />
                                <p
                                    id="service-token-name-hint"
                                    class="text-xs text-muted-foreground"
                                >
                                    Use the service or workflow name so it is
                                    easy to identify later.
                                </p>
                                <InputError message={errors.name} />
                            </div>

                            <div class="grid gap-5 sm:grid-cols-2">
                                <div class="grid content-start gap-2">
                                    <Label for="service-token-environment">
                                        Environment scope
                                    </Label>
                                    <div class="relative">
                                        <select
                                            id="service-token-environment"
                                            name="environment_id"
                                            bind:value={selectedEnvironment}
                                            class="h-10 w-full appearance-none rounded-md border border-input bg-background px-3 pr-9 text-sm shadow-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                            aria-invalid={Boolean(
                                                errors.environment_id,
                                            )}
                                        >
                                            <option value="">
                                                All environments
                                            </option>
                                            {#each environments as environment (environment.id)}
                                                <option value={environment.id}>
                                                    {environment.name}
                                                </option>
                                            {/each}
                                        </select>
                                        <ChevronDown
                                            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                                            aria-hidden="true"
                                        />
                                    </div>
                                    <p class="text-xs text-muted-foreground">
                                        {selectedEnvironment
                                            ? 'Access is isolated to one environment.'
                                            : 'Access includes current and future environments.'}
                                    </p>
                                    <InputError
                                        message={errors.environment_id}
                                    />
                                </div>

                                <div class="grid content-start gap-2">
                                    <Label for="service-token-expires">
                                        Expiration
                                        <span
                                            class="font-normal text-muted-foreground"
                                            >(optional)</span
                                        >
                                    </Label>
                                    <Input
                                        id="service-token-expires"
                                        name="expires_at"
                                        type="date"
                                    />
                                    <p class="text-xs text-muted-foreground">
                                        Leave blank for no automatic expiry.
                                    </p>
                                    <InputError message={errors.expires_at} />
                                </div>
                            </div>
                        </div>

                        <fieldset>
                            <legend class="text-sm font-semibold">
                                Permissions
                            </legend>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                Select what this token is allowed to do.
                            </p>

                            <div class="mt-3 space-y-3">
                                <label
                                    class={`flex cursor-pointer gap-3 rounded-xl border p-3.5 transition-colors focus-within:ring-2 focus-within:ring-ring ${selectedAbility === 'read' ? 'border-primary/40 bg-primary/5' : 'hover:bg-muted/40'}`}
                                >
                                    <input
                                        type="radio"
                                        name="ability"
                                        value="read"
                                        bind:group={selectedAbility}
                                        class="sr-only"
                                    />
                                    <span
                                        class={`flex size-9 shrink-0 items-center justify-center rounded-lg ${selectedAbility === 'read' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'}`}
                                    >
                                        <Eye
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="flex items-center justify-between gap-2 text-sm font-medium"
                                        >
                                            Read only
                                            {#if selectedAbility === 'read'}
                                                <Check
                                                    class="size-4 text-primary"
                                                    aria-hidden="true"
                                                />
                                            {/if}
                                        </span>
                                        <span
                                            class="mt-0.5 block text-xs leading-relaxed text-muted-foreground"
                                        >
                                            Retrieve secrets without changing
                                            them.
                                        </span>
                                    </span>
                                </label>

                                <label
                                    class={`flex cursor-pointer gap-3 rounded-xl border p-3.5 transition-colors focus-within:ring-2 focus-within:ring-ring ${selectedAbility === 'write' ? 'border-primary/40 bg-primary/5' : 'hover:bg-muted/40'}`}
                                >
                                    <input
                                        type="radio"
                                        name="ability"
                                        value="write"
                                        bind:group={selectedAbility}
                                        class="sr-only"
                                    />
                                    <span
                                        class={`flex size-9 shrink-0 items-center justify-center rounded-lg ${selectedAbility === 'write' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'}`}
                                    >
                                        <PencilLine
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="flex items-center justify-between gap-2 text-sm font-medium"
                                        >
                                            Write only
                                            {#if selectedAbility === 'write'}
                                                <Check
                                                    class="size-4 text-primary"
                                                    aria-hidden="true"
                                                />
                                            {/if}
                                        </span>
                                        <span
                                            class="mt-0.5 block text-xs leading-relaxed text-muted-foreground"
                                        >
                                            Create and update secrets without
                                            reading them.
                                        </span>
                                    </span>
                                </label>

                                <label
                                    class={`flex cursor-pointer gap-3 rounded-xl border p-3.5 transition-colors focus-within:ring-2 focus-within:ring-ring ${selectedAbility === 'read-write' ? 'border-primary/40 bg-primary/5' : 'hover:bg-muted/40'}`}
                                >
                                    <input
                                        type="radio"
                                        name="ability"
                                        value="read-write"
                                        bind:group={selectedAbility}
                                        class="sr-only"
                                    />
                                    <span
                                        class={`flex size-9 shrink-0 items-center justify-center rounded-lg ${selectedAbility === 'read-write' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'}`}
                                    >
                                        <RefreshCw
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="flex items-center justify-between gap-2 text-sm font-medium"
                                        >
                                            Read and write
                                            {#if selectedAbility === 'read-write'}
                                                <Check
                                                    class="size-4 text-primary"
                                                    aria-hidden="true"
                                                />
                                            {/if}
                                        </span>
                                        <span
                                            class="mt-0.5 block text-xs leading-relaxed text-muted-foreground"
                                        >
                                            Full secret access within the
                                            selected scope.
                                        </span>
                                    </span>
                                </label>
                            </div>
                            <InputError message={errors.ability} />
                        </fieldset>
                    </div>

                    <div
                        class="flex flex-col gap-4 bg-muted/20 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                    >
                        <div class="flex items-start gap-2.5">
                            <LockKeyhole
                                class="mt-0.5 size-4 shrink-0 text-primary"
                                aria-hidden="true"
                            />
                            <p
                                class="max-w-xl text-xs leading-relaxed text-muted-foreground"
                            >
                                The token value is displayed once after
                                creation. Store it securely—you will not be able
                                to reveal it again.
                            </p>
                        </div>
                        <Button
                            type="submit"
                            class="w-full shrink-0 sm:w-auto"
                            disabled={processing}
                        >
                            <Plus class="size-4" aria-hidden="true" />
                            {processing ? 'Creating…' : 'Create token'}
                        </Button>
                    </div>
                {/snippet}
            </Form>
        </section>{/if}
    <section
        class="overflow-hidden rounded-2xl border bg-muted/20"
        aria-labelledby="service-tokens-heading"
    >
        <div
            class="flex items-center justify-between gap-4 border-b bg-card px-4 py-4 sm:px-5"
        >
            <div>
                <h2 id="service-tokens-heading" class="font-medium">
                    Active service tokens
                </h2>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    Credentials currently authorized for this project.
                </p>
            </div>
            <Badge variant="secondary"
                >{tokens.length}
                {tokens.length === 1 ? 'token' : 'tokens'}</Badge
            >
        </div>
        <ul class="space-y-3 p-3 sm:p-4">
            {#each tokens as token (token.id)}<li
                    class="rounded-xl border bg-card p-4 shadow-xs transition-shadow hover:shadow-sm sm:p-5"
                >
                    <div
                        class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div class="flex min-w-0 items-start gap-3">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                            >
                                <KeyRound class="size-5" />
                            </div>
                            <div class="min-w-0">
                                <p class="truncate font-semibold">
                                    {token.name}
                                </p>
                                <p
                                    class="mt-1 font-mono text-xs text-muted-foreground"
                                >
                                    ID {token.id}
                                </p>
                            </div>
                        </div>
                        {#if canManageTokens}<Button
                                variant="ghost"
                                size="sm"
                                class="self-start text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                onclick={() => revoke(token)}
                                aria-label={`Revoke ${token.name}`}
                                ><Trash2 class="size-4" /> Revoke</Button
                            >{/if}
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <Badge
                            variant="outline"
                            class={token.environment_id === null ||
                            token.environment_id === undefined
                                ? 'border-violet-500/20 bg-violet-500/10 text-violet-700 dark:text-violet-300'
                                : 'border-cyan-500/20 bg-cyan-500/10 text-cyan-700 dark:text-cyan-300'}
                        >
                            <Layers3 />
                            {token.environment_id === null ||
                            token.environment_id === undefined
                                ? 'All environments'
                                : `${tokenScope(token)} environment`}
                        </Badge>
                        <Badge variant="secondary">
                            <ShieldCheck />
                            {abilityLabel(token.ability)}
                        </Badge>
                    </div>

                    <dl
                        class="mt-4 grid gap-3 border-t pt-4 text-sm sm:grid-cols-3"
                    >
                        <div class="flex items-start gap-2.5">
                            <CalendarDays
                                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                            />
                            <div>
                                <dt class="text-xs text-muted-foreground">
                                    Created
                                </dt>
                                <dd class="mt-0.5 font-medium">
                                    {formatDateTime(
                                        token.created_at,
                                        'Unknown',
                                    )}
                                </dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <Clock3
                                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                            />
                            <div>
                                <dt class="text-xs text-muted-foreground">
                                    Last used
                                </dt>
                                <dd class="mt-0.5 font-medium">
                                    {formatDateTime(
                                        token.last_used_at,
                                        'Never',
                                    )}
                                </dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <CalendarDays
                                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                            />
                            <div>
                                <dt class="text-xs text-muted-foreground">
                                    Expires
                                </dt>
                                <dd class="mt-0.5 font-medium">
                                    {formatDateTime(
                                        token.expires_at,
                                        'No expiry',
                                    )}
                                </dd>
                            </div>
                        </div>
                    </dl>
                </li>{:else}<li
                    class="rounded-xl border border-dashed bg-card p-8 text-center"
                >
                    <div
                        class="mx-auto flex size-11 items-center justify-center rounded-xl bg-muted text-muted-foreground"
                    >
                        <KeyRound class="size-5" />
                    </div>
                    <p class="mt-3 font-medium">No active service tokens</p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Create one above when an application needs API access.
                    </p>
                </li>{/each}
        </ul>
    </section>
</main>
