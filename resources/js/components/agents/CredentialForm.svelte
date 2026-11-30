<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { store, update } from '@/routes/organisations/agents/credentials';
    import type { Organization } from '@/types';
    import type { AgentCredential, ProjectSecret } from '@/types/agents';
    import { agentSelectClass } from '@/types/agents';

    let {
        organisation,
        credential,
        projectSecrets,
        close,
    }: {
        organisation: Organization['id'];
        credential?: AgentCredential;
        projectSecrets: ProjectSecret[];
        close?: () => void;
    } = $props();

    let source: 'dedicated' | 'project' = $derived(
        credential?.source ?? 'dedicated',
    );

    const action = $derived(
        credential
            ? update({ organisation, agentCredential: credential.id })
            : store({ organisation }),
    );
</script>

<Form
    {action}
    errorBag={credential ? `credential-${credential.id}` : 'new-credential'}
    resetOnError={['password']}
    resetOnSuccess={credential ? ['password'] : true}
    options={{ preserveScroll: true }}
    onSuccess={close}
    class="space-y-4"
>
    {#snippet children({ errors, processing })}
        <label class="grid gap-1.5 text-sm font-medium">
            Name
            <Input
                name="name"
                value={credential?.name ?? ''}
                maxlength={100}
                required
            />
            <InputError message={errors.name} />
        </label>
        <label class="grid gap-1.5 text-sm font-medium">
            Source
            <select name="source" class={agentSelectClass} bind:value={source}>
                <option value="dedicated">Enter a credential</option>
                <option value="project">Link a project secret</option>
            </select>
            <InputError message={errors.source} />
        </label>
        {#if source === 'project'}
            <label class="grid gap-1.5 text-sm font-medium">
                Project secret
                <select
                    name="secret_id"
                    class={agentSelectClass}
                    value={credential?.secret_id ?? ''}
                    required
                >
                    <option value="" disabled>Select a secret</option>
                    {#each projectSecrets as secret (secret.id)}
                        <option value={secret.id}>{secret.label}</option>
                    {/each}
                </select>
                <InputError message={errors.secret_id} />
            </label>
            {#if projectSecrets.length === 0}
                <p class="text-sm text-muted-foreground">
                    There are no project secrets available to link.
                </p>
            {/if}
        {:else}
            <label class="grid gap-1.5 text-sm font-medium">
                {credential?.source === 'dedicated'
                    ? 'Replacement value'
                    : 'Credential value'}
                <Input
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    maxlength={4096}
                    required={credential?.source !== 'dedicated'}
                />
                <InputError message={errors.password} />
            </label>
            {#if credential?.source === 'dedicated'}
                <p class="text-sm text-muted-foreground">
                    Leave blank to keep the current value.
                </p>
            {/if}
        {/if}
        <footer class={close ? 'flex justify-end gap-2 border-t pt-4' : 'grid'}>
            {#if close}<Button variant="outline" onclick={close}>Cancel</Button
                >{/if}
            <Button
                type="submit"
                disabled={processing ||
                    (source === 'project' && !projectSecrets.length)}
            >
                {credential ? 'Save credential' : 'Add credential'}
            </Button>
        </footer>
    {/snippet}
</Form>
