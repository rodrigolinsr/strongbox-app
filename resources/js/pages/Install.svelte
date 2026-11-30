<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Check from 'lucide-svelte/icons/check';
    import AppHead from '@/components/AppHead.svelte';
    import { Button } from '@/components/ui/button';

    let { dashboardUrl = '/dashboard' }: { dashboardUrl?: string } = $props();
</script>

<AppHead title="Welcome to Strongbox" />

<main
    class="mx-auto flex min-h-screen w-full max-w-3xl items-center p-4 sm:p-6"
>
    <section
        class="w-full space-y-8 rounded-xl border p-6 shadow-sm sm:p-10"
        aria-labelledby="install-heading"
    >
        <header class="space-y-2">
            <p class="text-sm font-medium text-primary">Strongbox is ready</p>
            <h1
                id="install-heading"
                class="text-3xl font-semibold tracking-tight"
            >
                Set up your first secure secret workflow
            </h1>
            <p class="text-muted-foreground">
                Create a project, add an environment, then store the values your
                application needs.
            </p>
        </header>
        <ol class="space-y-4">
            <li class="flex gap-3">
                <Check
                    class="mt-0.5 size-5 shrink-0 text-primary"
                    aria-hidden="true"
                />
                <div>
                    <h2 class="font-medium">Create a project</h2>
                    <p class="text-sm text-muted-foreground">
                        Use one project for each application or service.
                    </p>
                </div>
            </li>
            <li class="flex gap-3">
                <Check
                    class="mt-0.5 size-5 shrink-0 text-primary"
                    aria-hidden="true"
                />
                <div>
                    <h2 class="font-medium">Add an environment</h2>
                    <p class="text-sm text-muted-foreground">
                        Separate development, staging, and production
                        credentials.
                    </p>
                </div>
            </li>
            <li class="flex gap-3">
                <Check
                    class="mt-0.5 size-5 shrink-0 text-primary"
                    aria-hidden="true"
                />
                <div>
                    <h2 class="font-medium">Store and share secrets safely</h2>
                    <p class="text-sm text-muted-foreground">
                        Values remain masked until explicitly revealed and are
                        never shown in activity history.
                    </p>
                </div>
            </li>
        </ol>
        <Button asChild
            >{#snippet children(props)}<Link
                    href={dashboardUrl}
                    class={props.class}>Open dashboard</Link
                >{/snippet}</Button
        >
    </section>
</main>
