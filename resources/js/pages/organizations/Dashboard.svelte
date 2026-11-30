<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowUpRight from 'lucide-svelte/icons/arrow-up-right';
    import FolderKey from 'lucide-svelte/icons/folder-key';
    import Plus from 'lucide-svelte/icons/plus';
    import UserPlus from 'lucide-svelte/icons/user-plus';
    import Users from 'lucide-svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Card,
        CardContent,
        CardDescription,
        CardHeader,
        CardTitle,
    } from '@/components/ui/card';
    import type { Organization } from '@/types';

    let {
        organization,
        memberCount = 0,
        pendingInvitationCount = 0,
        projectCount = 0,
        canCreateProjects = false,
    }: {
        organization: Organization;
        memberCount?: number;
        pendingInvitationCount?: number;
        projectCount?: number;
        canCreateProjects?: boolean;
    } = $props();
</script>

<AppHead title={`${organization.name} dashboard`} />

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    <header
        class="flex flex-col gap-5 border-b pb-6 sm:flex-row sm:items-end sm:justify-between"
    >
        <div class="min-w-0">
            <p class="text-sm font-medium text-primary">
                Organization workspace
            </p>
            <h1 class="mt-1 truncate text-2xl font-semibold tracking-tight">
                {organization.name}
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                Manage projects, team access, and the credentials your
                organization depends on.
            </p>
        </div>

        <div class="flex shrink-0 flex-col gap-2 sm:flex-row">
            <Button asChild variant="outline" class="w-full sm:w-auto">
                {#snippet children(props)}
                    <Link
                        href={`/organisations/${organization.id}/projects`}
                        class={props.class}
                    >
                        Browse projects
                        <ArrowUpRight class="size-4" aria-hidden="true" />
                    </Link>
                {/snippet}
            </Button>
            {#if canCreateProjects}
                <Button asChild class="w-full sm:w-auto">
                    {#snippet children(props)}
                        <Link
                            href={`/organisations/${organization.id}/projects/create`}
                            class={props.class}
                        >
                            <Plus class="size-4" aria-hidden="true" />
                            Create project
                        </Link>
                    {/snippet}
                </Button>
            {/if}
        </div>
    </header>

    <div class="grid gap-4 sm:grid-cols-3">
        <Link
            href={`/organisations/${organization.id}/projects`}
            class="group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            aria-label={`View ${projectCount} accessible projects`}
        >
            <Card
                class="h-full border-border/70 shadow-sm transition duration-200 group-hover:-translate-y-0.5 group-hover:border-primary/30 group-hover:shadow-md motion-reduce:transform-none"
            >
                <CardHeader
                    ><div class="flex items-center justify-between">
                        <FolderKey class="size-5 text-primary" /><ArrowUpRight
                            class="size-4 text-muted-foreground transition group-hover:text-primary"
                        />
                    </div>
                    <CardDescription>Projects</CardDescription><CardTitle
                        class="text-3xl">{projectCount}</CardTitle
                    ></CardHeader
                >
                <CardContent class="text-sm text-muted-foreground"
                    >Your accessible project workspaces.</CardContent
                >
            </Card>
        </Link>
        <Link
            href={`/organisations/${organization.id}/members`}
            class="group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            aria-label={`View ${memberCount} organization members`}
        >
            <Card
                class="h-full border-border/70 shadow-sm transition duration-200 group-hover:-translate-y-0.5 group-hover:border-cyan-500/30 group-hover:shadow-md motion-reduce:transform-none"
            >
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <Users class="size-5 text-cyan-600" /><ArrowUpRight
                            class="size-4 text-muted-foreground transition group-hover:text-cyan-600"
                        />
                    </div>
                    <CardDescription>Members</CardDescription>
                    <CardTitle class="text-3xl">{memberCount}</CardTitle>
                </CardHeader>
                <CardContent class="text-sm text-muted-foreground"
                    >People with access to this organization.</CardContent
                >
            </Card>
        </Link>
        <Link
            href={`/organisations/${organization.id}/members`}
            class="group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            aria-label={`View ${pendingInvitationCount} pending invitations`}
        >
            <Card
                class="h-full border-border/70 shadow-sm transition duration-200 group-hover:-translate-y-0.5 group-hover:border-amber-500/30 group-hover:shadow-md motion-reduce:transform-none"
            >
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <UserPlus class="size-5 text-amber-600" /><ArrowUpRight
                            class="size-4 text-muted-foreground transition group-hover:text-amber-600"
                        />
                    </div>
                    <CardDescription>Pending invitations</CardDescription>
                    <CardTitle class="text-3xl"
                        >{pendingInvitationCount}</CardTitle
                    >
                </CardHeader>
                <CardContent class="text-sm text-muted-foreground"
                    >Invitations awaiting acceptance.</CardContent
                >
            </Card>
        </Link>
    </div>
</main>
