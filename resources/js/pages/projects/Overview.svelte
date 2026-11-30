<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Activity from 'lucide-svelte/icons/activity';
    import ArrowRight from 'lucide-svelte/icons/arrow-right';
    import ArrowUpRight from 'lucide-svelte/icons/arrow-up-right';
    import Clock3 from 'lucide-svelte/icons/clock-3';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import Layers3 from 'lucide-svelte/icons/layers-3';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import UserRound from 'lucide-svelte/icons/user-round';
    import Users from 'lucide-svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import ProjectNav from '@/components/ProjectNav.svelte';
    import { Badge } from '@/components/ui/badge';
    import type {
        AuditLogEntry,
        Environment,
        Organization,
        Project,
    } from '@/types';

    let {
        organization,
        project,
        environments = [],
        memberCount = 0,
        tokenCount = 0,
        activity = [],
    }: {
        organization: Organization;
        project: Project;
        environments?: Environment[];
        memberCount?: number;
        tokenCount?: number;
        activity?: AuditLogEntry[];
    } = $props();

    const baseUrl = $derived(
        `/organisations/${organization.id}/projects/${project.id}`,
    );

    const actionLabels: Record<string, string> = {
        'environment.created': 'Created an environment',
        'environment.deleted': 'Deleted an environment',
        'project.member.added': 'Added a project member',
        'project.member.removed': 'Removed a project member',
        'project.member.updated': 'Updated project access',
        'project.updated': 'Updated project settings',
        'secret.copied': 'Copied a secret',
        'secret.created': 'Created a secret',
        'secret.deleted': 'Deleted a secret',
        'secret.exported': 'Exported secrets',
        'secret.imported': 'Imported secrets',
        'secret.revealed': 'Revealed a secret',
        'secret.updated': 'Updated a secret',
        'service_token.created': 'Created a service token',
        'service_token.revoked': 'Revoked a service token',
    };

    function actionLabel(action: string): string {
        if (actionLabels[action]) {
            return actionLabels[action];
        }

        const label = action.replaceAll('.', ' ').replaceAll('_', ' ');

        return label.charAt(0).toUpperCase() + label.slice(1);
    }

    function formatDateTime(value: string | undefined): string {
        if (!value) {
            return 'Unknown date';
        }

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? 'Unknown date'
            : new Intl.DateTimeFormat(undefined, {
                  dateStyle: 'medium',
                  timeStyle: 'short',
              }).format(date);
    }
</script>

<AppHead title={`${project.name} overview`} />

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    <ProjectNav {organization} {project} />

    <section class="grid gap-4 sm:grid-cols-3" aria-label="Project summary">
        <Link
            href={`${baseUrl}/environments`}
            class="group rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            aria-label={`View ${environments.length} environments`}
        >
            <article
                class="h-full rounded-2xl border bg-card p-5 shadow-sm transition duration-200 group-hover:-translate-y-0.5 group-hover:border-primary/30 group-hover:shadow-md motion-reduce:transform-none"
            >
                <div class="flex items-center justify-between">
                    <KeyRound class="size-5 text-primary" />
                    <ArrowUpRight
                        class="size-4 text-muted-foreground transition group-hover:text-primary"
                    />
                </div>
                <p class="mt-4 text-3xl font-semibold">
                    {environments.length}
                </p>
                <p class="text-sm text-muted-foreground">Environments</p>
            </article>
        </Link>
        <Link
            href={`${baseUrl}/members`}
            class="group rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            aria-label={`View ${memberCount} people with access`}
        >
            <article
                class="h-full rounded-2xl border bg-card p-5 shadow-sm transition duration-200 group-hover:-translate-y-0.5 group-hover:border-cyan-500/30 group-hover:shadow-md motion-reduce:transform-none"
            >
                <div class="flex items-center justify-between">
                    <Users class="size-5 text-cyan-600" />
                    <ArrowUpRight
                        class="size-4 text-muted-foreground transition group-hover:text-cyan-600"
                    />
                </div>
                <p class="mt-4 text-3xl font-semibold">{memberCount}</p>
                <p class="text-sm text-muted-foreground">People with access</p>
            </article>
        </Link>
        <Link
            href={`${baseUrl}/service-tokens`}
            class="group rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            aria-label={`View ${tokenCount} active service tokens`}
        >
            <article
                class="h-full rounded-2xl border bg-card p-5 shadow-sm transition duration-200 group-hover:-translate-y-0.5 group-hover:border-emerald-500/30 group-hover:shadow-md motion-reduce:transform-none"
            >
                <div class="flex items-center justify-between">
                    <ShieldCheck class="size-5 text-emerald-600" />
                    <ArrowUpRight
                        class="size-4 text-muted-foreground transition group-hover:text-emerald-600"
                    />
                </div>
                <p class="mt-4 text-3xl font-semibold">{tokenCount}</p>
                <p class="text-sm text-muted-foreground">
                    Active service tokens
                </p>
            </article>
        </Link>
    </section>

    <section class="grid items-start gap-6 lg:grid-cols-[1.08fr_.92fr]">
        <article
            class="overflow-hidden rounded-2xl border bg-muted/20 shadow-sm"
            aria-labelledby="environments-heading"
        >
            <header
                class="flex items-center justify-between gap-4 border-b bg-card px-4 py-4 sm:px-5"
            >
                <div>
                    <h2 id="environments-heading" class="font-semibold">
                        Environments
                    </h2>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        Isolated spaces for this project's secrets.
                    </p>
                </div>
                <Link
                    href={`${baseUrl}/environments`}
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline hover:underline-offset-4 focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    Manage
                    <ArrowRight class="size-4" />
                </Link>
            </header>

            <div class="grid gap-3 p-3 sm:grid-cols-2 sm:p-4">
                {#each environments as environment (environment.id)}
                    <Link
                        href={`${baseUrl}/environments/${environment.id}/secrets`}
                        class="group rounded-xl border bg-card p-4 shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-primary/30 hover:shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 motion-reduce:transform-none"
                        aria-label={`Open ${environment.name} environment with ${environment.secret_count ?? 0} secrets`}
                    >
                        <div class="flex items-start justify-between gap-3">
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
                        <p class="mt-1 text-sm text-muted-foreground">
                            Project environment
                        </p>
                        <div
                            class="mt-4 flex items-center gap-1.5 text-sm font-medium text-primary"
                        >
                            Open secrets
                            <ArrowRight
                                class="size-4 transition-transform group-hover:translate-x-0.5 motion-reduce:transform-none"
                            />
                        </div>
                    </Link>
                {:else}
                    <div
                        class="rounded-xl border border-dashed bg-card p-8 text-center sm:col-span-2"
                    >
                        <div
                            class="mx-auto flex size-11 items-center justify-center rounded-xl bg-muted text-muted-foreground"
                        >
                            <Layers3 class="size-5" />
                        </div>
                        <h3 class="mt-3 font-medium">No environments yet</h3>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Create an environment to begin storing secrets.
                        </p>
                        <Link
                            href={`${baseUrl}/environments`}
                            class="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline hover:underline-offset-4"
                        >
                            Manage environments
                            <ArrowRight class="size-4" />
                        </Link>
                    </div>
                {/each}
            </div>
        </article>

        <article
            class="overflow-hidden rounded-2xl border bg-card shadow-sm"
            aria-labelledby="activity-heading"
        >
            <header
                class="flex items-center justify-between gap-4 border-b px-4 py-4 sm:px-5"
            >
                <div>
                    <h2 id="activity-heading" class="font-semibold">
                        Recent activity
                    </h2>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        Latest security-relevant events.
                    </p>
                </div>
                <Link
                    href={`${baseUrl}/audit-log`}
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline hover:underline-offset-4 focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    View all
                    <ArrowRight class="size-4" />
                </Link>
            </header>

            <ol class="px-4 sm:px-5">
                {#each activity as entry, index (entry.id)}
                    <li class="relative flex gap-3 py-4">
                        {#if index < activity.length - 1}
                            <span
                                class="absolute top-11 bottom-0 left-4 w-px bg-border"
                                aria-hidden="true"
                            ></span>
                        {/if}
                        <div
                            class="relative z-10 flex size-8 shrink-0 items-center justify-center rounded-full border bg-background text-primary shadow-xs"
                        >
                            <Activity class="size-3.5" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium leading-5">
                                {actionLabel(entry.action)}
                            </p>
                            <div
                                class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground"
                            >
                                <span class="inline-flex items-center gap-1.5">
                                    <UserRound class="size-3.5" />
                                    {entry.actor ?? 'System'}
                                </span>
                                <time
                                    datetime={entry.created_at}
                                    class="inline-flex items-center gap-1.5"
                                >
                                    <Clock3 class="size-3.5" />
                                    {formatDateTime(entry.created_at)}
                                </time>
                            </div>
                        </div>
                    </li>
                {:else}
                    <li class="p-8 text-center">
                        <div
                            class="mx-auto flex size-11 items-center justify-center rounded-xl bg-muted text-muted-foreground"
                        >
                            <Activity class="size-5" />
                        </div>
                        <h3 class="mt-3 font-medium">No recent activity</h3>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Security-relevant events will appear here.
                        </p>
                    </li>
                {/each}
            </ol>
        </article>
    </section>
</main>
