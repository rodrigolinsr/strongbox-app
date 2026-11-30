<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import {
        CalendarDays,
        Check,
        ChevronDown,
        Crown,
        ShieldCheck,
        Trash2,
        UserPlus,
        Users,
        X,
    } from 'lucide-svelte';
    import { toast } from 'svelte-sonner';
    import {
        destroy,
        store,
        update,
    } from '@/actions/App/Http/Controllers/ProjectMemberController';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import ProjectNav from '@/components/ProjectNav.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { Label } from '@/components/ui/label';
    import type { Organization, Project, ProjectMember } from '@/types';

    type OrganisationMemberOption = Pick<
        ProjectMember,
        'id' | 'name' | 'email'
    >;
    type ProjectRole = 'owner' | 'member' | 'viewer';

    let {
        organization,
        project,
        members = [],
        organisationMembers = [],
        canManageMembers = false,
    }: {
        organization: Organization;
        project: Project;
        members?: ProjectMember[];
        organisationMembers?: OrganisationMemberOption[];
        canManageMembers?: boolean;
    } = $props();

    let manageDialogOpen = $state(false);
    let removeDialogOpen = $state(false);
    let activeMember = $state<ProjectMember | null>(null);
    let selectedRole = $state<ProjectRole>('viewer');

    const roleDetails: Record<
        ProjectRole,
        { label: string; description: string; badge: string }
    > = {
        owner: {
            label: 'Owner',
            description: 'Full control over project settings and access.',
            badge: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300',
        },
        member: {
            label: 'Member',
            description: 'Can view and manage secrets in the project.',
            badge: 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-500/20 dark:bg-blue-500/10 dark:text-blue-300',
        },
        viewer: {
            label: 'Viewer',
            description: 'Read-only access to project secrets.',
            badge: 'border-border bg-muted/60 text-muted-foreground',
        },
    };

    const memberIds = $derived(new Set(members.map((member) => member.id)));
    const availableMembers = $derived(
        organisationMembers.filter((member) => !memberIds.has(member.id)),
    );
    const ownerCount = $derived(
        members.filter((member) => member.role === 'owner').length,
    );

    const routeParameters = $derived({
        organisation: organization.id.toString(),
        project: project.id.toString(),
    });

    function initials(name: string): string {
        return name
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((part) => part[0])
            .join('')
            .toUpperCase();
    }

    function formatDate(value: string | undefined): string {
        if (!value) {
            return 'Date unavailable';
        }

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? value
            : new Intl.DateTimeFormat(undefined, {
                  day: 'numeric',
                  month: 'short',
                  year: 'numeric',
              }).format(date);
    }

    function openManageDialog(member: ProjectMember): void {
        activeMember = member;
        selectedRole = member.role as ProjectRole;
        manageDialogOpen = true;
    }

    function openRemoveDialog(): void {
        manageDialogOpen = false;
        removeDialogOpen = true;
    }

    function memberAdded(): void {
        toast.success('Project access granted', {
            description: 'The member can now access this project.',
        });
    }

    function memberUpdated(): void {
        manageDialogOpen = false;
        toast.success('Access level updated', {
            description: `${activeMember?.name ?? 'The member'} now has ${roleDetails[selectedRole].label.toLowerCase()} access.`,
        });
    }

    function memberRemoved(): void {
        removeDialogOpen = false;
        toast.success('Project access removed', {
            description: `${activeMember?.name ?? 'The member'} no longer has access to this project.`,
        });
        activeMember = null;
    }
</script>

<AppHead title="Project access" />

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    <ProjectNav {organization} {project} />

    <header
        class="flex flex-col gap-4 border-b pb-6 sm:flex-row sm:items-end sm:justify-between"
    >
        <div class="space-y-1.5">
            <p class="text-sm font-medium text-primary">Access control</p>
            <h1 class="text-2xl font-semibold tracking-tight">
                Project access
            </h1>
            <p class="max-w-2xl text-sm text-muted-foreground">
                Choose who from {organization.name} can access {project.name}
                and what they can do.
            </p>
        </div>
        <div class="flex gap-2 text-sm" aria-label="Access summary">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border bg-card px-3 py-1.5 text-muted-foreground"
            >
                <Users class="size-3.5" aria-hidden="true" />
                {members.length}
                {members.length === 1 ? 'person' : 'people'}
            </span>
            <span
                class="inline-flex items-center gap-1.5 rounded-full border bg-card px-3 py-1.5 text-muted-foreground"
            >
                <Crown class="size-3.5 text-amber-500" aria-hidden="true" />
                {ownerCount}
                {ownerCount === 1 ? 'owner' : 'owners'}
            </span>
        </div>
    </header>

    <div
        class={canManageMembers
            ? 'grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-8'
            : 'grid items-start gap-6'}
    >
        <section
            class="overflow-hidden rounded-2xl border bg-card shadow-sm"
            aria-labelledby="members-heading"
        >
            <div
                class="flex items-center justify-between gap-4 border-b px-5 py-4 sm:px-6"
            >
                <div>
                    <h2 id="members-heading" class="font-semibold">
                        People with access
                    </h2>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        Roles apply only to this project.
                    </p>
                </div>
                <ShieldCheck
                    class="size-5 text-muted-foreground"
                    aria-hidden="true"
                />
            </div>

            {#if members.length}
                <ul class="divide-y" aria-label="Project members">
                    {#each members as member (member.id)}
                        {@const role = roleDetails[member.role as ProjectRole]}
                        <li
                            class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:px-6"
                        >
                            <div
                                class="flex min-w-0 flex-1 items-center gap-3.5"
                            >
                                <span
                                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-sm font-semibold text-primary"
                                    aria-hidden="true"
                                >
                                    {initials(member.name)}
                                </span>
                                <div class="min-w-0">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <p class="truncate font-medium">
                                            {member.name}
                                        </p>
                                        {#if member.is_current_user}
                                            <span
                                                class="rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-semibold text-primary"
                                                >You</span
                                            >
                                        {/if}
                                    </div>
                                    <p
                                        class="truncate text-sm text-muted-foreground"
                                    >
                                        {member.email}
                                    </p>
                                    <p
                                        class="mt-1 flex items-center gap-1 text-xs text-muted-foreground"
                                    >
                                        <CalendarDays
                                            class="size-3"
                                            aria-hidden="true"
                                        />
                                        Added {formatDate(member.joined_at)}
                                    </p>
                                </div>
                            </div>

                            <div
                                class="flex items-center justify-between gap-3 sm:justify-end"
                            >
                                <span
                                    class={`inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold ${role.badge}`}
                                >
                                    {#if member.role === 'owner'}
                                        <Crown
                                            class="size-3"
                                            aria-hidden="true"
                                        />
                                    {:else}
                                        <ShieldCheck
                                            class="size-3"
                                            aria-hidden="true"
                                        />
                                    {/if}
                                    {role.label}
                                </span>
                                {#if canManageMembers}
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onclick={() => openManageDialog(member)}
                                        aria-label={`Manage ${member.name}'s access`}
                                    >
                                        Manage
                                    </Button>
                                {/if}
                            </div>
                        </li>
                    {/each}
                </ul>
            {:else}
                <div class="px-6 py-12 text-center">
                    <span
                        class="mx-auto flex size-11 items-center justify-center rounded-xl bg-muted"
                    >
                        <Users
                            class="size-5 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </span>
                    <p class="mt-3 font-medium">No direct access yet</p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Add someone from the organization to get started.
                    </p>
                </div>
            {/if}
        </section>

        {#if canManageMembers}
            <aside
                class="rounded-2xl border bg-card p-5 shadow-sm sm:p-6"
                aria-labelledby="grant-access-heading"
            >
                <div
                    class="flex size-10 items-center justify-center rounded-xl bg-primary/10"
                >
                    <UserPlus class="size-5 text-primary" aria-hidden="true" />
                </div>
                <h2 id="grant-access-heading" class="mt-4 font-semibold">
                    Grant access
                </h2>
                <p class="mt-1 text-sm leading-relaxed text-muted-foreground">
                    Add an existing {organization.name} member to this project.
                </p>

                {#if availableMembers.length}
                    <Form
                        {...store.form(routeParameters)}
                        resetOnSuccess
                        onSuccess={memberAdded}
                        options={{ preserveScroll: true }}
                        class="mt-5 space-y-4"
                    >
                        {#snippet children({ errors, processing })}
                            <div class="grid gap-2">
                                <Label for="project-member">Person</Label>
                                <div class="relative">
                                    <select
                                        id="project-member"
                                        name="user_id"
                                        required
                                        class="h-10 w-full appearance-none rounded-md border border-input bg-background px-3 pr-9 text-sm shadow-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                        aria-invalid={Boolean(errors.user_id)}
                                    >
                                        <option value="">Select a person</option
                                        >
                                        {#each availableMembers as member (member.id)}
                                            <option value={member.id}>
                                                {member.name} — {member.email}
                                            </option>
                                        {/each}
                                    </select>
                                    <ChevronDown
                                        class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                </div>
                                <InputError message={errors.user_id} />
                            </div>

                            <div class="grid gap-2">
                                <Label for="project-role">Access level</Label>
                                <div class="relative">
                                    <select
                                        id="project-role"
                                        name="role"
                                        class="h-10 w-full appearance-none rounded-md border border-input bg-background px-3 pr-9 text-sm shadow-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        <option value="viewer">Viewer</option>
                                        <option value="member">Member</option>
                                        <option value="owner">Owner</option>
                                    </select>
                                    <ChevronDown
                                        class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                </div>
                                <InputError message={errors.role} />
                            </div>

                            <Button
                                type="submit"
                                disabled={processing}
                                class="w-full"
                            >
                                <UserPlus class="size-4" aria-hidden="true" />
                                {processing ? 'Adding…' : 'Add to project'}
                            </Button>
                        {/snippet}
                    </Form>
                {:else}
                    <div
                        class="mt-5 rounded-xl border border-dashed bg-muted/30 p-4 text-sm"
                    >
                        <p class="font-medium">Everyone is already added</p>
                        <p class="mt-1 text-muted-foreground">
                            Add more people to the organization before granting
                            them project access.
                        </p>
                    </div>
                {/if}

                <div class="mt-5 border-t pt-5">
                    <p
                        class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        Access levels
                    </p>
                    <div class="mt-3 space-y-3">
                        {#each Object.values(roleDetails) as detail (detail.label)}
                            <div class="flex gap-2.5">
                                <Check
                                    class="mt-0.5 size-3.5 shrink-0 text-primary"
                                    aria-hidden="true"
                                />
                                <p class="text-xs leading-relaxed">
                                    <span class="font-semibold"
                                        >{detail.label}</span
                                    >
                                    <span class="text-muted-foreground">
                                        — {detail.description}
                                    </span>
                                </p>
                            </div>
                        {/each}
                    </div>
                </div>
            </aside>
        {/if}
    </div>
</main>

<Dialog bind:open={manageDialogOpen}>
    <DialogContent class="max-w-md p-0">
        {#if activeMember}
            {@const member = activeMember}
            <div class="flex items-start justify-between border-b px-6 py-5">
                <div>
                    <DialogTitle>Manage project access</DialogTitle>
                    <DialogDescription class="mt-1">
                        Update the access level for {member.name}.
                    </DialogDescription>
                </div>
                <Button
                    variant="ghost"
                    size="icon"
                    class="-mt-2 -mr-2"
                    onclick={() => (manageDialogOpen = false)}
                    aria-label="Close"
                >
                    <X class="size-4" aria-hidden="true" />
                </Button>
            </div>

            <Form
                {...update.form({
                    ...routeParameters,
                    member: member.id.toString(),
                })}
                onSuccess={memberUpdated}
                options={{ preserveScroll: true }}
                class="space-y-5 px-6 py-5"
            >
                {#snippet children({ errors, processing })}
                    <div
                        class="flex items-center gap-3 rounded-xl bg-muted/50 p-3"
                    >
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-background text-sm font-semibold text-primary shadow-sm"
                            aria-hidden="true"
                        >
                            {initials(member.name)}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">
                                {member.name}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                {member.email}
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="managed-project-role">Access level</Label>
                        <div class="relative">
                            <select
                                id="managed-project-role"
                                name="role"
                                bind:value={selectedRole}
                                class="h-10 w-full appearance-none rounded-md border border-input bg-background px-3 pr-9 text-sm shadow-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            >
                                <option value="viewer">Viewer</option>
                                <option value="member">Member</option>
                                <option value="owner">Owner</option>
                            </select>
                            <ChevronDown
                                class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </div>
                        <InputError message={errors.role} />
                        <p class="text-xs text-muted-foreground">
                            {roleDetails[selectedRole].description}
                        </p>
                    </div>

                    <DialogFooter
                        class="items-center justify-between gap-3 border-t pt-5 sm:justify-between"
                    >
                        <Button
                            type="button"
                            variant="ghost"
                            class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                            onclick={openRemoveDialog}
                        >
                            <Trash2 class="size-4" aria-hidden="true" />
                            Remove access
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Saving…' : 'Save changes'}
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>

<Dialog bind:open={removeDialogOpen}>
    <DialogContent class="max-w-md">
        {#if activeMember}
            {@const member = activeMember}
            <Form
                {...destroy.form({
                    ...routeParameters,
                    member: member.id.toString(),
                })}
                onSuccess={memberRemoved}
                options={{ preserveScroll: true }}
                class="space-y-5"
            >
                {#snippet children({ processing })}
                    <div
                        class="flex size-11 items-center justify-center rounded-xl bg-destructive/10"
                    >
                        <Trash2
                            class="size-5 text-destructive"
                            aria-hidden="true"
                        />
                    </div>
                    <div class="space-y-2">
                        <DialogTitle>Remove project access?</DialogTitle>
                        <DialogDescription>
                            {member.name} will no longer be able to open
                            {project.name} or access its secrets. Their organization
                            membership will not be affected.
                        </DialogDescription>
                    </div>
                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (removeDialogOpen = false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={processing}
                        >
                            {processing ? 'Removing…' : 'Remove access'}
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
