<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import { Button } from '@/components/ui/button';
    import type {
        Environment,
        Organization,
        Project,
        ProjectSecret,
        SecretHistoryEntry,
    } from '@/types';

    let {
        organization,
        project,
        environment,
        secret,
        history = [],
    }: {
        organization: Organization;
        project: Project;
        environment: Environment;
        secret: ProjectSecret;
        history?: SecretHistoryEntry[];
    } = $props();
    const secretsUrl = $derived(
        `/organisations/${organization.id}/projects/${project.id}/environments/${environment.id}/secrets`,
    );
</script>

<AppHead title={`${secret.key} history`} />

<main class="mx-auto w-full max-w-3xl space-y-6 p-4 sm:p-6">
    <div class="space-y-2">
        <Button asChild variant="ghost" size="sm"
            >{#snippet children(props)}<Link
                    href={secretsUrl}
                    class={props.class}>← Back to secrets</Link
                >{/snippet}</Button
        >
        <p class="text-sm text-muted-foreground">
            {project.name} / {environment.name}
        </p>
        <h1 class="font-mono text-2xl font-semibold tracking-tight">
            {secret.key}
        </h1>
        <p class="text-sm text-muted-foreground">
            Secret activity history. Values are never recorded here.
        </p>
    </div>
    {#if history.length}<ol class="divide-y rounded-xl border">
            {#each history as entry (entry.id)}<li class="p-4">
                    <p class="font-medium">{entry.action}</p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {entry.actor ?? 'System'} · {entry.created_at ?? '—'}
                    </p>
                </li>{/each}
        </ol>{:else}<p
            class="rounded-xl border border-dashed p-6 text-sm text-muted-foreground"
        >
            No activity has been recorded for this secret.
        </p>{/if}
</main>
