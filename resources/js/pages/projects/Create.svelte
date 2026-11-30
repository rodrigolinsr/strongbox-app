<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import type { Organization } from '@/types';

    let { organization }: { organization: Organization } = $props();
</script>

<AppHead title="Create project" />

<main class="mx-auto w-full max-w-2xl space-y-6 p-4 sm:p-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Create project</h1>
        <p class="text-sm text-muted-foreground">
            Add a project to {organization.name}.
        </p>
    </div>

    <Form
        action={`/organisations/${organization.id}/projects`}
        method="post"
        class="space-y-6"
    >
        {#snippet children({ errors, processing })}
            <div class="grid gap-2">
                <Label for="project-name">Project name</Label>
                <Input
                    id="project-name"
                    name="name"
                    required
                    autofocus
                    autocomplete="off"
                    placeholder="e.g. Website"
                    aria-invalid={Boolean(errors.name)}
                    aria-describedby={errors.name
                        ? 'project-name-error'
                        : undefined}
                />
                <InputError id="project-name-error" message={errors.name} />
            </div>
            <div class="grid gap-2">
                <Label for="project-description"
                    >Description <span class="text-muted-foreground"
                        >(optional)</span
                    ></Label
                >
                <textarea
                    id="project-description"
                    name="description"
                    rows="4"
                    class="border-input bg-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    placeholder="What is this project for?"
                    aria-invalid={Boolean(errors.description)}
                    aria-describedby={errors.description
                        ? 'project-description-error'
                        : undefined}
                ></textarea>
                <InputError
                    id="project-description-error"
                    message={errors.description}
                />
            </div>
            <div
                class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center"
            >
                <Button asChild variant="outline" class="w-full sm:w-auto">
                    {#snippet children(props)}
                        <Link
                            href={`/organisations/${organization.id}/projects`}
                            class={props.class}>Cancel</Link
                        >
                    {/snippet}
                </Button>
                <Button
                    type="submit"
                    disabled={processing}
                    class="w-full sm:w-auto"
                >
                    {processing ? 'Creating…' : 'Create project'}
                </Button>
            </div>
        {/snippet}
    </Form>
</main>
