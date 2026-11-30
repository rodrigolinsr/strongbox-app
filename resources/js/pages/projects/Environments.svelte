<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import ArrowRight from 'lucide-svelte/icons/arrow-right';
    import CalendarDays from 'lucide-svelte/icons/calendar-days';
    import Check from 'lucide-svelte/icons/check';
    import Layers3 from 'lucide-svelte/icons/layers-3';
    import Plus from 'lucide-svelte/icons/plus';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import ProjectNav from '@/components/ProjectNav.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import type { Environment, Organization, Project } from '@/types';

    let {
        organization,
        project,
        environments = [],
        canManageEnvironments = false,
    }: {
        organization: Organization;
        project: Project;
        environments?: Environment[];
        canManageEnvironments?: boolean;
    } = $props();

    const baseUrl = $derived(
        `/organisations/${organization.id}/projects/${project.id}`,
    );
    const secretCount = $derived(
        environments.reduce(
            (total, environment) => total + (environment.secret_count ?? 0),
            0,
        ),
    );

    function formatDate(value: string | undefined): string {
        if (!value) {
            return 'Date unavailable';
        }

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? 'Date unavailable'
            : new Intl.DateTimeFormat(undefined, {
                  dateStyle: 'medium',
              }).format(date);
    }
</script>

<AppHead title="Environments" />

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    <ProjectNav {organization} {project} />

    <header
        class="rounded-2xl border bg-gradient-to-r from-muted/50 via-card to-card p-5 shadow-sm"
    >
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-start gap-3.5">
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl border bg-background text-muted-foreground shadow-xs"
                >
                    <Layers3 class="size-4.5" />
                </div>
                <div>
                    <p class="text-xs font-semibold text-primary">Secrets</p>
                    <h1 class="mt-0.5 text-xl font-semibold tracking-tight">
                        Environments
                    </h1>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        Choose an environment to view its isolated secrets.
                    </p>
                </div>
            </div>
            <div
                class="flex w-fit items-center divide-x rounded-xl border bg-background/90 px-1 py-2 shadow-xs"
                aria-label={`${environments.length} environments with ${secretCount} secrets total`}
            >
                <div class="px-3 text-center">
                    <p class="text-sm font-semibold">{environments.length}</p>
                    <p class="text-[11px] text-muted-foreground">
                        {environments.length === 1
                            ? 'Environment'
                            : 'Environments'}
                    </p>
                </div>
                <div class="px-3 text-center">
                    <p class="text-sm font-semibold">{secretCount}</p>
                    <p class="text-[11px] text-muted-foreground">
                        {secretCount === 1 ? 'Secret' : 'Secrets'}
                    </p>
                </div>
            </div>
        </div>
    </header>

    <div
        class={canManageEnvironments
            ? 'grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]'
            : 'grid items-start gap-6'}
    >
        <section
            class="order-2 rounded-2xl border bg-muted/20 p-3 shadow-sm sm:p-4 lg:order-1"
            aria-labelledby="environments-heading"
        >
            <header class="mb-4 flex items-end justify-between gap-4 px-1">
                <div>
                    <h2 id="environments-heading" class="font-semibold">
                        Project environments
                    </h2>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        Open an environment to work with its secrets.
                    </p>
                </div>
            </header>

            {#if environments.length}
                <ul
                    class="grid gap-3 sm:grid-cols-2"
                    aria-label="Project environments"
                >
                    {#each environments as environment (environment.id)}
                        <li>
                            <Link
                                href={`${baseUrl}/environments/${environment.id}/secrets`}
                                prefetch
                                class="group block h-full rounded-xl border bg-card p-4 shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-primary/30 hover:shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 motion-reduce:transform-none"
                                aria-label={`Open ${environment.name} environment with ${environment.secret_count ?? 0} secrets`}
                            >
                                <div
                                    class="flex items-start justify-between gap-3"
                                >
                                    <div
                                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                                    >
                                        <Layers3 class="size-5" />
                                    </div>
                                    <Badge variant="secondary"
                                        >{environment.secret_count ?? 0}
                                        {(environment.secret_count ?? 0) === 1
                                            ? 'secret'
                                            : 'secrets'}</Badge
                                    >
                                </div>

                                <h3 class="mt-4 truncate font-semibold">
                                    {environment.name}
                                </h3>
                                <p
                                    class="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <CalendarDays class="size-3.5" />
                                    Created {formatDate(environment.created_at)}
                                </p>
                                <div
                                    class="mt-4 flex items-center gap-1.5 border-t pt-3 text-sm font-medium text-primary"
                                >
                                    Open secrets
                                    <ArrowRight
                                        class="size-4 transition-transform group-hover:translate-x-0.5 motion-reduce:transform-none"
                                    />
                                </div>
                            </Link>
                        </li>
                    {/each}
                </ul>
            {:else}
                <div
                    class="rounded-2xl border border-dashed bg-card px-5 py-12 text-center"
                >
                    <div
                        class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-muted text-muted-foreground"
                    >
                        <Layers3 class="size-5" />
                    </div>
                    <h3 class="mt-4 font-semibold">No environments yet</h3>
                    <p
                        class="mx-auto mt-1 max-w-sm text-sm text-muted-foreground"
                    >
                        {canManageEnvironments
                            ? 'Create your first environment to begin storing isolated secrets.'
                            : 'A project owner needs to create an environment before secrets can be added.'}
                    </p>
                </div>
            {/if}
        </section>

        {#if canManageEnvironments}
            <aside
                class="order-1 overflow-hidden rounded-2xl border bg-card shadow-sm lg:order-2 lg:sticky lg:top-6"
                aria-labelledby="create-environment-heading"
            >
                <div class="border-b bg-muted/30 p-5">
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-background text-muted-foreground ring-1 ring-border"
                    >
                        <Plus class="size-4" />
                    </div>
                    <h2
                        id="create-environment-heading"
                        class="mt-3 font-semibold"
                    >
                        Add environment
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Create an isolated home for a deployment's secrets.
                    </p>
                </div>

                <Form
                    action={`${baseUrl}/environments`}
                    method="post"
                    resetOnSuccess
                    class="space-y-4 p-5"
                >
                    {#snippet children({ errors, processing, wasSuccessful })}
                        <div class="grid gap-2">
                            <Label for="environment-name"
                                >Environment name</Label
                            >
                            <Input
                                id="environment-name"
                                name="name"
                                required
                                autocomplete="off"
                                placeholder="e.g. Production"
                                aria-invalid={Boolean(errors.name)}
                                aria-describedby={errors.name
                                    ? 'environment-name-error'
                                    : 'environment-name-help'}
                            />
                            <p
                                id="environment-name-help"
                                class="text-xs text-muted-foreground"
                            >
                                Use a clear deployment name such as Production,
                                Staging, or Development.
                            </p>
                            <InputError
                                id="environment-name-error"
                                message={errors.name}
                            />
                        </div>
                        <Button
                            type="submit"
                            disabled={processing}
                            class="w-full"
                        >
                            <Plus class="size-4" />
                            {processing ? 'Adding…' : 'Add environment'}
                        </Button>
                        {#if wasSuccessful}
                            <p
                                class="flex items-center gap-2 text-sm font-medium text-emerald-600 dark:text-emerald-400"
                                role="status"
                            >
                                <Check class="size-4" /> Environment added.
                            </p>
                        {/if}
                    {/snippet}
                </Form>
            </aside>
        {/if}
    </div>
</main>
