<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { get as readSecret } from '@/actions/App/Http/Controllers/Api/V1/ApiController';
    import CommandExample from '@/components/CommandExample.svelte';
    import GuideDialog from '@/components/GuideDialog.svelte';
    import { Label } from '@/components/ui/label';
    import { openapi } from '@/routes/api';
    import type { Environment } from '@/types';

    let {
        environments,
        tokensUrl,
    }: {
        environments: Environment[];
        tokensUrl?: string;
    } = $props();

    const secretRoute =
        readSecret['/api/v1/environments/{environment}/secrets/{key}'];
    let selectedEnvironment = $state('');
    const environment = $derived(
        environments.find(({ id }) => String(id) === selectedEnvironment) ??
            environments[0],
    );
    const command = $derived(
        environment
            ? [
                  'curl --fail --silent --show-error \\',
                  '  -H "Authorization: Bearer $STRONGBOX_TOKEN" \\',
                  '  -H "Accept: application/json" \\',
                  `  "$STRONGBOX_URL${secretRoute.url({ environment: String(environment.id), key: '$STRONGBOX_SECRET_KEY' })}"`,
              ].join('\n')
            : '',
    );
</script>

<GuideDialog
    label="Fetch via API"
    title="Fetch a secret via API"
    description="Use a service token scoped to the environment your app needs."
>
    <ol class="list-decimal space-y-2 pl-5 text-sm text-muted-foreground">
        <li>
            In {#if tokensUrl}<Link
                    href={tokensUrl}
                    class="font-medium text-primary hover:underline"
                    >Project → Tokens</Link
                >{:else}<strong class="font-medium text-foreground"
                    >Project → Tokens</strong
                >{/if}, create a
            <strong class="font-medium text-foreground">Read only</strong>
            service token for the target environment.
        </li>
        <li>
            Copy the token when issued and store it as
            <code>STRONGBOX_TOKEN</code> in your app or CI secret store.
        </li>
        <li>
            Set <code>STRONGBOX_URL</code> to this instance’s HTTPS origin and
            <code>STRONGBOX_SECRET_KEY</code> to the key’s exact name, such as
            <code>DATABASE_URL</code>.
        </li>
    </ol>

    {#if environment}
        {#if environments.length > 1}
            <div class="grid gap-2">
                <Label for="api-example-environment">Example environment</Label>
                <select
                    id="api-example-environment"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                    value={String(environment.id)}
                    onchange={(event) =>
                        (selectedEnvironment = event.currentTarget.value)}
                >
                    {#each environments as option (option.id)}
                        <option value={String(option.id)}>{option.name}</option>
                    {/each}
                </select>
            </div>
        {/if}
        <CommandExample {command} />
        <p class="text-sm text-muted-foreground">
            The response contains the plaintext in <code>data.value</code>. Read
            it from your app and keep it out of logs.
        </p>
    {:else}
        <p class="text-sm text-muted-foreground">
            Create a project environment and add a secret to get an example for
            that environment.
        </p>
    {/if}

    <div
        class="flex flex-wrap gap-x-4 gap-y-2 text-sm font-medium text-primary"
    >
        <a
            class="hover:underline"
            href="https://github.com/rodrigolinsr/strongbox-app/blob/main/docs/api.md#fetch-a-secret"
        >
            API quickstart
        </a>
        <a class="hover:underline" href={openapi.url()}>OpenAPI JSON</a>
    </div>
</GuideDialog>
