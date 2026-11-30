<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowRight from 'lucide-svelte/icons/arrow-right';
    import FolderKey from 'lucide-svelte/icons/folder-key';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import Plus from 'lucide-svelte/icons/plus';
    import Settings from 'lucide-svelte/icons/settings';
    import Users from 'lucide-svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import type { Organization, Project } from '@/types';

    let {
        organization,
        projects = [],
        canCreateProjects = false,
    }: {
        organization: Organization;
        projects?: Project[];
        canCreateProjects?: boolean;
    } = $props();

    const baseUrl = $derived(`/organisations/${organization.id}/projects`);
</script>

<AppHead title="Projects" />

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    <header
        class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
    >
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-semibold tracking-tight">Projects</h1>
                <Badge variant="secondary"
                    >{projects.length}
                    {projects.length === 1 ? 'project' : 'projects'}</Badge
                >
            </div>
            <p class="mt-1 text-sm text-muted-foreground">
                Project workspaces you can access in {organization.name}.
            </p>
        </div>
        {#if canCreateProjects}
            <Button asChild class="w-full sm:w-auto">
                {#snippet children(props)}
                    <Link href={`${baseUrl}/create`} class={props.class}>
                        <Plus class="size-4" />
                        Create project
                    </Link>
                {/snippet}
            </Button>
        {/if}
    </header>

    {#if projects.length}
        <section
            class="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
            aria-label="Accessible projects"
        >
            {#each projects as project (project.id)}
                <article
                    class="group flex min-h-70 flex-col overflow-hidden rounded-2xl border bg-card shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-primary/25 hover:shadow-md motion-reduce:transform-none"
                >
                    <div
                        class="h-1 bg-linear-to-r from-indigo-500 via-violet-500 to-cyan-500"
                    ></div>
                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div
                                class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                            >
                                <FolderKey class="size-5" />
                            </div>
                            <Badge
                                variant="outline"
                                class={project.can?.update
                                    ? 'border-emerald-500/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                    : 'border-cyan-500/20 bg-cyan-500/10 text-cyan-700 dark:text-cyan-300'}
                            >
                                {project.can?.update
                                    ? 'Full access'
                                    : 'Shared with you'}
                            </Badge>
                        </div>

                        <div class="mt-5">
                            <h2 class="truncate text-lg font-semibold">
                                {project.name}
                            </h2>
                            <p
                                class="mt-1.5 line-clamp-2 min-h-10 text-sm leading-5 text-muted-foreground"
                            >
                                {project.description ||
                                    'No project description has been added yet.'}
                            </p>
                        </div>

                        <dl class="mt-5 grid grid-cols-2 gap-3">
                            <div class="rounded-xl bg-muted/60 p-3">
                                <dt
                                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <KeyRound class="size-3.5" /> Environments
                                </dt>
                                <dd class="mt-1 text-lg font-semibold">
                                    {project.environment_count ?? 0}
                                </dd>
                            </div>
                            <div class="rounded-xl bg-muted/60 p-3">
                                <dt
                                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <Users class="size-3.5" /> Project members
                                </dt>
                                <dd class="mt-1 text-lg font-semibold">
                                    {project.member_count ?? 0}
                                </dd>
                            </div>
                        </dl>

                        <div
                            class="mt-auto flex items-center justify-between gap-3 border-t pt-4"
                        >
                            <Link
                                href={`${baseUrl}/${project.id}`}
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-md text-sm font-semibold text-primary hover:underline hover:underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                Open workspace
                                <ArrowRight
                                    class="size-4 transition-transform group-hover:translate-x-0.5 motion-reduce:transform-none"
                                />
                            </Link>
                            {#if project.can?.update}
                                <Link
                                    href={`${baseUrl}/${project.id}/settings`}
                                    class="inline-flex size-9 items-center justify-center rounded-md text-muted-foreground transition hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    aria-label={`Manage ${project.name}`}
                                >
                                    <Settings class="size-4" />
                                </Link>
                            {/if}
                        </div>
                    </div>
                </article>
            {/each}
        </section>
    {:else}
        <section
            class="rounded-2xl border border-dashed bg-muted/20 p-8 text-center sm:p-12"
            aria-labelledby="empty-projects-heading"
        >
            <div
                class="mx-auto flex size-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
            >
                <FolderKey class="size-6" />
            </div>
            <h2 id="empty-projects-heading" class="mt-4 font-semibold">
                No projects yet
            </h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-muted-foreground">
                Create a project to organize its environments, secrets, and team
                access in one workspace.
            </p>
            {#if canCreateProjects}
                <Button asChild class="mt-5">
                    {#snippet children(props)}
                        <Link href={`${baseUrl}/create`} class={props.class}>
                            <Plus class="size-4" />
                            Create your first project
                        </Link>
                    {/snippet}
                </Button>
            {/if}
        </section>
    {/if}
</main>
