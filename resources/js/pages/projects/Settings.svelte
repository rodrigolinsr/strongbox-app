<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import FolderCog from 'lucide-svelte/icons/folder-cog';
    import Save from 'lucide-svelte/icons/save';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import Trash2 from 'lucide-svelte/icons/trash-2';
    import TriangleAlert from 'lucide-svelte/icons/triangle-alert';
    import X from 'lucide-svelte/icons/x';
    import { toast } from 'svelte-sonner';
    import {
        destroy,
        update,
    } from '@/actions/App/Http/Controllers/ProjectController';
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
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import type { Organization, Project } from '@/types';

    let {
        organization,
        project,
        can = {},
    }: {
        organization: Organization;
        project: Project;
        can?: { update?: boolean; delete?: boolean };
    } = $props();

    let deleteDialogOpen = $state(false);
    let confirmationName = $state('');

    const routeParameters = $derived({
        organisation: organization.id.toString(),
        project: project.id.toString(),
    });
    const deleteConfirmed = $derived(confirmationName === project.name);

    function projectSaved(): void {
        toast.success('Project settings saved', {
            description: 'The project details have been updated.',
        });
    }

    function openDeleteDialog(): void {
        confirmationName = '';
        deleteDialogOpen = true;
    }
</script>

<AppHead title="Project settings" />

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    <ProjectNav {organization} {project} />

    <header class="border-b pb-6">
        <p class="text-sm font-medium text-primary">Configuration</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">
            Project settings
        </h1>
        <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
            Manage how {project.name} is identified within {organization.name}.
        </p>
    </header>

    <section
        class="overflow-hidden rounded-2xl border bg-card shadow-sm"
        aria-labelledby="project-details-heading"
    >
        <div class="flex items-center gap-3 border-b px-5 py-4 sm:px-6">
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
            >
                <FolderCog class="size-5" aria-hidden="true" />
            </span>
            <div>
                <h2 id="project-details-heading" class="font-semibold">
                    Project details
                </h2>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    The name and context shown throughout the workspace.
                </p>
            </div>
        </div>

        <Form
            {...update.form(routeParameters)}
            onSuccess={projectSaved}
            options={{ preserveScroll: true }}
        >
            {#snippet children({ errors, processing, isDirty })}
                <div
                    class="grid gap-6 p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:gap-10"
                >
                    <div class="space-y-5">
                        <div class="grid gap-2">
                            <Label for="project-name">Project name</Label>
                            <Input
                                id="project-name"
                                name="name"
                                value={project.name}
                                required
                                disabled={!can.update}
                                aria-invalid={Boolean(errors.name)}
                                aria-describedby="project-name-hint"
                            />
                            <p
                                id="project-name-hint"
                                class="text-xs text-muted-foreground"
                            >
                                Use a short name your team will recognize.
                            </p>
                            <InputError
                                id="project-name-error"
                                message={errors.name}
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label for="project-description">
                                Description
                                <span class="font-normal text-muted-foreground"
                                    >(optional)</span
                                >
                            </Label>
                            <textarea
                                id="project-description"
                                name="description"
                                rows="4"
                                maxlength="1000"
                                disabled={!can.update}
                                class="border-input bg-background placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-28 w-full resize-y rounded-md border px-3 py-2 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                                placeholder="What is this project used for?"
                                aria-invalid={Boolean(errors.description)}
                                aria-describedby="project-description-hint"
                                >{project.description ?? ''}</textarea
                            >
                            <p
                                id="project-description-hint"
                                class="text-xs text-muted-foreground"
                            >
                                Add context that helps people identify the
                                project and its purpose.
                            </p>
                            <InputError
                                id="project-description-error"
                                message={errors.description}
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
                            Project ownership
                        </div>
                        <p
                            class="mt-2 text-xs leading-relaxed text-muted-foreground"
                        >
                            {#if can.update}
                                You can update project details, manage access,
                                environments, and service tokens.
                            {:else}
                                Only project or organization owners can change
                                these settings.
                            {/if}
                        </p>
                        <dl class="mt-4 space-y-3 border-t pt-4 text-xs">
                            <div>
                                <dt class="text-muted-foreground">
                                    Organization
                                </dt>
                                <dd class="mt-0.5 font-medium">
                                    {organization.name}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">
                                    Project ID
                                </dt>
                                <dd
                                    class="mt-0.5 truncate font-mono font-medium"
                                    title={project.id.toString()}
                                >
                                    {project.id}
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
                            Changes are recorded in the project activity log.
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
                            Delete project
                        </h2>
                        <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                            Permanently remove this project and everything
                            stored inside it.
                        </p>
                    </div>
                </div>
                <Button
                    variant="destructive"
                    class="w-full shrink-0 sm:w-auto"
                    onclick={openDeleteDialog}
                >
                    <Trash2 class="size-4" aria-hidden="true" />
                    Delete project
                </Button>
            </div>
        </section>
    {/if}
</main>

<Dialog bind:open={deleteDialogOpen}>
    <DialogContent class="max-w-md p-0">
        <div class="flex items-start justify-between border-b px-6 py-5">
            <div>
                <DialogTitle>Delete {project.name}?</DialogTitle>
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
                        All project data will be deleted
                    </p>
                    <p class="mt-1 leading-relaxed text-muted-foreground">
                        This includes every environment, secret, secret version,
                        service token, and project access assignment.
                    </p>
                </div>

                <div class="grid gap-2">
                    <Label for="delete-project-confirmation">
                        Type <strong>{project.name}</strong> to confirm
                    </Label>
                    <Input
                        id="delete-project-confirmation"
                        bind:value={confirmationName}
                        autocomplete="off"
                        placeholder={project.name}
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
