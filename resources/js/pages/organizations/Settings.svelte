<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import Building2 from 'lucide-svelte/icons/building-2';
    import CalendarDays from 'lucide-svelte/icons/calendar-days';
    import FolderKey from 'lucide-svelte/icons/folder-key';
    import Save from 'lucide-svelte/icons/save';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import Trash2 from 'lucide-svelte/icons/trash-2';
    import TriangleAlert from 'lucide-svelte/icons/triangle-alert';
    import Users from 'lucide-svelte/icons/users';
    import X from 'lucide-svelte/icons/x';
    import { toast } from 'svelte-sonner';
    import {
        destroy,
        update,
    } from '@/actions/App/Http/Controllers/OrganisationController';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import type { Organization } from '@/types';

    let {
        organization,
        stats = { members: 0, projects: 0 },
        can = {},
    }: {
        organization: Organization;
        stats?: { members: number; projects: number };
        can?: { update?: boolean; delete?: boolean };
    } = $props();

    let deleteDialogOpen = $state(false);
    let confirmationName = $state('');

    const routeParameters = $derived({
        organisation: organization.id.toString(),
    });
    const deleteConfirmed = $derived(confirmationName === organization.name);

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

    function organizationSaved(): void {
        toast.success('Organization settings saved', {
            description: 'The workspace details have been updated.',
        });
    }

    function openDeleteDialog(): void {
        confirmationName = '';
        deleteDialogOpen = true;
    }
</script>

<AppHead title="Organization settings" />

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    <header class="border-b pb-6">
        <p class="text-sm font-medium text-primary">Configuration</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">
            Organization settings
        </h1>
        <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
            Manage how {organization.name} is identified across StrongBox.
        </p>
    </header>

    <section
        class="overflow-hidden rounded-2xl border bg-card shadow-sm"
        aria-labelledby="organization-details-heading"
    >
        <div class="flex items-center gap-3 border-b px-5 py-4 sm:px-6">
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
            >
                <Building2 class="size-5" aria-hidden="true" />
            </span>
            <div>
                <h2 id="organization-details-heading" class="font-semibold">
                    Organization details
                </h2>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    The identity used throughout your team workspace.
                </p>
            </div>
        </div>

        <Form
            {...update.form(routeParameters)}
            onSuccess={organizationSaved}
            setDefaultsOnSuccess
            options={{ preserveScroll: true }}
        >
            {#snippet children({ errors, processing, isDirty })}
                <div
                    class="grid gap-6 p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:gap-10"
                >
                    <div class="space-y-5">
                        <div class="grid gap-2">
                            <Label for="organization-name">
                                Organization name
                            </Label>
                            <Input
                                id="organization-name"
                                name="name"
                                value={organization.name}
                                required
                                disabled={!can.update}
                                aria-invalid={Boolean(errors.name)}
                                aria-describedby="organization-name-hint"
                            />
                            <p
                                id="organization-name-hint"
                                class="text-xs text-muted-foreground"
                            >
                                Use the name your team recognizes.
                            </p>
                            <InputError
                                id="organization-name-error"
                                message={errors.name}
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label for="organization-slug">Workspace slug</Label
                            >
                            <Input
                                id="organization-slug"
                                name="slug"
                                value={organization.slug ?? ''}
                                required
                                disabled={!can.update}
                                autocomplete="off"
                                spellcheck={false}
                                aria-invalid={Boolean(errors.slug)}
                                aria-describedby="organization-slug-hint"
                            />
                            <p
                                id="organization-slug-hint"
                                class="text-xs leading-relaxed text-muted-foreground"
                            >
                                A unique identifier used by API responses and
                                integrations. Use lowercase letters, numbers,
                                and hyphens.
                            </p>
                            <InputError
                                id="organization-slug-error"
                                message={errors.slug}
                            />
                        </div>
                    </div>

                    <aside
                        class="h-fit rounded-xl border bg-muted/30 p-4 text-sm"
                    >
                        <div class="flex items-center gap-2 font-medium">
                            <ShieldCheck
                                class="size-4 text-primary"
                                aria-hidden="true"
                            />
                            Organization ownership
                        </div>
                        <p
                            class="mt-2 text-xs leading-relaxed text-muted-foreground"
                        >
                            {#if can.update}
                                You can update workspace details, manage
                                members, and control every project.
                            {:else}
                                Only organization owners can change these
                                settings. You have read-only access.
                            {/if}
                        </p>
                        <dl class="mt-4 space-y-3 border-t pt-4 text-xs">
                            <div
                                class="flex items-center justify-between gap-3"
                            >
                                <dt
                                    class="flex items-center gap-1.5 text-muted-foreground"
                                >
                                    <Users class="size-3" aria-hidden="true" />
                                    Members
                                </dt>
                                <dd class="font-medium">{stats.members}</dd>
                            </div>
                            <div
                                class="flex items-center justify-between gap-3"
                            >
                                <dt
                                    class="flex items-center gap-1.5 text-muted-foreground"
                                >
                                    <FolderKey
                                        class="size-3"
                                        aria-hidden="true"
                                    />
                                    Projects
                                </dt>
                                <dd class="font-medium">{stats.projects}</dd>
                            </div>
                            <div>
                                <dt
                                    class="flex items-center gap-1.5 text-muted-foreground"
                                >
                                    <CalendarDays
                                        class="size-3"
                                        aria-hidden="true"
                                    />
                                    Created
                                </dt>
                                <dd class="mt-0.5 font-medium">
                                    {formatDate(organization.created_at)}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">
                                    Organization ID
                                </dt>
                                <dd
                                    class="mt-0.5 truncate font-mono font-medium"
                                    title={organization.id.toString()}
                                >
                                    {organization.id}
                                </dd>
                            </div>
                        </dl>
                    </aside>
                </div>

                {#if can.update}
                    <div
                        class="flex flex-col gap-3 border-t bg-muted/20 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                    >
                        <p class="text-xs text-muted-foreground">
                            Changes are recorded in the organization activity
                            log.
                        </p>
                        <Button type="submit" disabled={processing || !isDirty}>
                            <Save class="size-4" aria-hidden="true" />
                            {processing ? 'Saving…' : 'Save changes'}
                        </Button>
                    </div>
                {/if}
            {/snippet}
        </Form>
    </section>

    {#if can.delete}
        <section
            class="overflow-hidden rounded-2xl border border-destructive/25 bg-card shadow-sm"
            aria-labelledby="danger-zone-heading"
        >
            <div
                class="flex flex-col gap-4 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <div class="flex items-start gap-3">
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-destructive/10 text-destructive"
                    >
                        <TriangleAlert class="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <h2 id="danger-zone-heading" class="font-semibold">
                            Delete organization
                        </h2>
                        <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                            Permanently remove this workspace and everything it
                            contains.
                        </p>
                    </div>
                </div>
                <Button
                    variant="destructive"
                    class="w-full shrink-0 sm:w-auto"
                    onclick={openDeleteDialog}
                >
                    <Trash2 class="size-4" aria-hidden="true" />
                    Delete organization
                </Button>
            </div>
        </section>
    {/if}
</main>

<Dialog bind:open={deleteDialogOpen}>
    <DialogContent class="max-w-md p-0">
        <div class="flex items-start justify-between border-b px-6 py-5">
            <div>
                <DialogTitle>Delete {organization.name}?</DialogTitle>
                <DialogDescription class="mt-1">
                    This action is permanent and cannot be undone.
                </DialogDescription>
            </div>
            <Button
                variant="ghost"
                size="icon"
                class="-mt-2 -mr-2"
                onclick={() => (deleteDialogOpen = false)}
                aria-label="Close"
            >
                <X class="size-4" aria-hidden="true" />
            </Button>
        </div>

        <Form {...destroy.form(routeParameters)} class="space-y-5 px-6 py-5">
            {#snippet children({ processing })}
                <div
                    class="rounded-xl border border-destructive/20 bg-destructive/5 p-4 text-sm"
                >
                    <p class="font-medium text-destructive">
                        All organization data will be deleted
                    </p>
                    <p class="mt-1 leading-relaxed text-muted-foreground">
                        This includes {stats.projects}
                        {stats.projects === 1 ? 'project' : 'projects'}, every
                        environment, secret, service token, invitation, and
                        membership. Audit history is retained separately.
                    </p>
                </div>

                <div class="grid gap-2">
                    <Label for="delete-organization-confirmation">
                        Type <strong>{organization.name}</strong> to confirm
                    </Label>
                    <Input
                        id="delete-organization-confirmation"
                        bind:value={confirmationName}
                        autocomplete="off"
                        placeholder={organization.name}
                    />
                </div>

                <DialogFooter class="gap-2 border-t pt-5">
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (deleteDialogOpen = false)}
                    >
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        variant="destructive"
                        disabled={processing || !deleteConfirmed}
                    >
                        <Trash2 class="size-4" aria-hidden="true" />
                        {processing ? 'Deleting…' : 'Delete permanently'}
                    </Button>
                </DialogFooter>
            {/snippet}
        </Form>
    </DialogContent>
</Dialog>
