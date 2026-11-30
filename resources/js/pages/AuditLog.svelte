<script lang="ts">
    import Activity from 'lucide-svelte/icons/activity';
    import Clock3 from 'lucide-svelte/icons/clock-3';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import Layers3 from 'lucide-svelte/icons/layers-3';
    import Search from 'lucide-svelte/icons/search';
    import Settings2 from 'lucide-svelte/icons/settings-2';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import Users from 'lucide-svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import ProjectNav from '@/components/ProjectNav.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Input } from '@/components/ui/input';
    import type { AuditLogEntry, Organization, Project } from '@/types';

    type ActivityCategory =
        'access' | 'environment' | 'project' | 'secret' | 'token' | 'other';

    type ActivityGroup = {
        key: string;
        label: string;
        entries: AuditLogEntry[];
    };

    let {
        organization,
        project,
        entries = [],
    }: {
        organization: Organization;
        project?: Project;
        entries?: AuditLogEntry[];
    } = $props();

    let query = $state('');

    const actionLabels: Record<string, string> = {
        'environment.created': 'Created an environment',
        'environment.deleted': 'Deleted an environment',
        'organisation.invitation.accepted': 'Accepted an invitation',
        'organisation.invitation.created': 'Sent an invitation',
        'organisation.invitation.revoked': 'Revoked an invitation',
        'organisation.member.removed': 'Removed an organization member',
        'organisation.member.role_updated': 'Changed an organization role',
        'organisation.deleted': 'Deleted the organization',
        'organisation.updated': 'Updated organization settings',
        'project.created': 'Created the project',
        'project.deleted': 'Deleted the project',
        'project.member.added': 'Granted project access',
        'project.member.removed': 'Removed project access',
        'project.member.role_updated': 'Changed a project role',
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

    const visibleEntries = $derived(
        entries.filter((entry) => {
            const searchable = `${actionLabel(entry.action)} ${entry.action} ${entry.actor ?? ''} ${entry.subject ?? ''}`;

            return searchable
                .toLocaleLowerCase()
                .includes(query.trim().toLocaleLowerCase());
        }),
    );

    const groupedEntries = $derived.by(() => {
        const groups: ActivityGroup[] = [];

        for (const entry of visibleEntries) {
            const key = dateKey(entry.created_at);
            const existing = groups.find((group) => group.key === key);

            if (existing) {
                existing.entries.push(entry);
            } else {
                groups.push({
                    key,
                    label: formatDateGroup(entry.created_at),
                    entries: [entry],
                });
            }
        }

        return groups;
    });

    function actionLabel(action: string): string {
        if (actionLabels[action]) {
            return actionLabels[action];
        }

        const words = action.replaceAll('.', ' ').replaceAll('_', ' ');

        return words.charAt(0).toUpperCase() + words.slice(1);
    }

    function activityCategory(action: string): ActivityCategory {
        if (
            action.startsWith('project.member') ||
            action.startsWith('organisation.member') ||
            action.startsWith('organisation.invitation')
        ) {
            return 'access';
        }

        if (action.startsWith('environment.')) {
            return 'environment';
        }

        if (action.startsWith('secret.')) {
            return 'secret';
        }

        if (action.startsWith('service_token.')) {
            return 'token';
        }

        if (action.startsWith('project.')) {
            return 'project';
        }

        return 'other';
    }

    function categoryClasses(category: ActivityCategory): string {
        switch (category) {
            case 'access':
                return 'bg-cyan-500/10 text-cyan-700 dark:text-cyan-300';
            case 'environment':
                return 'bg-violet-500/10 text-violet-700 dark:text-violet-300';
            case 'secret':
                return 'bg-primary/10 text-primary';
            case 'token':
                return 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
            case 'project':
                return 'bg-amber-500/10 text-amber-700 dark:text-amber-300';
            default:
                return 'bg-muted text-muted-foreground';
        }
    }

    function subjectLabel(subject: string | null | undefined): string | null {
        if (!subject) {
            return null;
        }

        return subject.replace(/([a-z])([A-Z])/g, '$1 $2');
    }

    function parseDate(value: string | undefined): Date | null {
        if (!value) {
            return null;
        }

        const date = new Date(value);

        return Number.isNaN(date.getTime()) ? null : date;
    }

    function dateKey(value: string | undefined): string {
        const date = parseDate(value);

        if (!date) {
            return 'unknown';
        }

        return `${date.getFullYear()}-${date.getMonth()}-${date.getDate()}`;
    }

    function formatDateGroup(value: string | undefined): string {
        const date = parseDate(value);

        if (!date) {
            return 'Unknown date';
        }

        const today = new Date();
        const todayKey = dateKey(today.toISOString());
        const yesterdayKey = dateKey(
            new Date(today.getTime() - 86_400_000).toISOString(),
        );

        if (dateKey(value) === todayKey) {
            return 'Today';
        }

        if (dateKey(value) === yesterdayKey) {
            return 'Yesterday';
        }

        return new Intl.DateTimeFormat(undefined, {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(date);
    }

    function formatDateTime(value: string | undefined): string {
        const date = parseDate(value);

        return date
            ? new Intl.DateTimeFormat(undefined, {
                  dateStyle: 'medium',
                  timeStyle: 'short',
              }).format(date)
            : 'Unknown time';
    }

    function formatTime(value: string | undefined): string {
        const date = parseDate(value);

        return date
            ? new Intl.DateTimeFormat(undefined, {
                  hour: 'numeric',
                  minute: '2-digit',
              }).format(date)
            : 'Unknown';
    }
</script>

<AppHead
    title={project
        ? `${project.name} activity`
        : `${organization.name} activity`}
/>

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    {#if project}<ProjectNav {organization} {project} />{/if}

    <header
        class="flex flex-col gap-4 border-b pb-6 sm:flex-row sm:items-end sm:justify-between"
    >
        <div class="space-y-1.5">
            <p class="text-sm font-medium text-primary">Security timeline</p>
            <h1 class="text-2xl font-semibold tracking-tight">Activity</h1>
            <p class="max-w-2xl text-sm text-muted-foreground">
                Review security-relevant events for
                {project?.name ?? organization.name}. Secret values are never
                recorded.
            </p>
        </div>
        <Badge variant="secondary" class="w-fit">
            <Activity class="size-3.5" aria-hidden="true" />
            {entries.length}
            {entries.length === 1 ? 'event' : 'events'}
        </Badge>
    </header>

    <section
        class="overflow-hidden rounded-2xl border bg-card shadow-sm"
        aria-labelledby="activity-events-heading"
    >
        <div
            class="flex flex-col gap-4 border-b px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
        >
            <div>
                <h2 id="activity-events-heading" class="font-semibold">
                    Event history
                </h2>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    The 100 most recent recorded events.
                </p>
            </div>
            <div class="relative w-full sm:max-w-sm">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <label class="sr-only" for="audit-search">
                    Search audit events
                </label>
                <Input
                    id="audit-search"
                    bind:value={query}
                    type="search"
                    class="pl-9"
                    placeholder="Search events, people, or resources"
                />
            </div>
        </div>

        {#if groupedEntries.length}
            <div class="divide-y">
                {#each groupedEntries as group (group.key)}
                    <section
                        class="grid gap-3 px-5 py-4 sm:grid-cols-[6.5rem_minmax(0,1fr)] sm:gap-5 sm:px-6"
                        aria-labelledby={`activity-group-${group.key}`}
                    >
                        <h3
                            id={`activity-group-${group.key}`}
                            class="text-xs font-semibold tracking-wide text-muted-foreground uppercase sm:pt-1"
                        >
                            {group.label}
                        </h3>

                        <ol class="divide-y">
                            {#each group.entries as entry (entry.id)}
                                {@const category = activityCategory(
                                    entry.action,
                                )}
                                {@const subject = subjectLabel(entry.subject)}
                                <li
                                    class="grid grid-cols-[2rem_minmax(0,1fr)_auto] items-center gap-3 py-3 first:pt-0 last:pb-0"
                                >
                                    <span
                                        class={`flex size-8 items-center justify-center rounded-lg ${categoryClasses(category)}`}
                                        aria-hidden="true"
                                    >
                                        {#if category === 'access'}
                                            <Users class="size-4" />
                                        {:else if category === 'environment'}
                                            <Layers3 class="size-4" />
                                        {:else if category === 'secret'}
                                            <KeyRound class="size-4" />
                                        {:else if category === 'token'}
                                            <ShieldCheck class="size-4" />
                                        {:else if category === 'project'}
                                            <Settings2 class="size-4" />
                                        {:else}
                                            <Activity class="size-4" />
                                        {/if}
                                    </span>

                                    <div
                                        class="flex min-w-0 flex-wrap items-center gap-x-1.5 gap-y-1 text-sm"
                                    >
                                        <span class="font-medium">
                                            {actionLabel(entry.action)}
                                        </span>
                                        <span class="text-muted-foreground">
                                            by
                                        </span>
                                        <span class="font-medium">
                                            {entry.actor ?? 'System'}
                                        </span>
                                        {#if subject}
                                            <span
                                                class="text-muted-foreground"
                                                aria-hidden="true">·</span
                                            >
                                            <Badge
                                                variant="outline"
                                                class="ml-0.5 font-normal"
                                            >
                                                {subject}
                                            </Badge>
                                        {/if}
                                    </div>

                                    <time
                                        datetime={entry.created_at}
                                        title={formatDateTime(entry.created_at)}
                                        class="flex shrink-0 items-center gap-1.5 text-xs text-muted-foreground"
                                    >
                                        <Clock3
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        {formatTime(entry.created_at)}
                                    </time>
                                </li>
                            {/each}
                        </ol>
                    </section>
                {/each}
            </div>
        {:else}
            <div class="px-6 py-14 text-center">
                <span
                    class="mx-auto flex size-11 items-center justify-center rounded-xl bg-muted text-muted-foreground"
                >
                    <Search class="size-5" aria-hidden="true" />
                </span>
                <p class="mt-3 font-medium">
                    {query ? 'No matching events' : 'No activity yet'}
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {query
                        ? 'Try a different action, person, or resource.'
                        : 'Security-relevant events will appear here as they happen.'}
                </p>
            </div>
        {/if}
    </section>
</main>
