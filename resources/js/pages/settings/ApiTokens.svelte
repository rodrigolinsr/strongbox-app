<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import Check from 'lucide-svelte/icons/check';
    import Clock3 from 'lucide-svelte/icons/clock-3';
    import Copy from 'lucide-svelte/icons/copy';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import Plus from 'lucide-svelte/icons/plus';
    import Trash2 from 'lucide-svelte/icons/trash-2';
    import TriangleAlert from 'lucide-svelte/icons/triangle-alert';
    import X from 'lucide-svelte/icons/x';
    import ApiTokenController from '@/actions/App/Http/Controllers/Settings/ApiTokenController';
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
    import type { ApiToken } from '@/types';

    let {
        tokens = [],
        issuedToken,
    }: { tokens?: ApiToken[]; issuedToken?: string } = $props();
    let copied = $state(false);
    let tokenToRevoke = $state<ApiToken | null>(null);

    async function copyToken(): Promise<void> {
        if (!issuedToken) {
            return;
        }

        await navigator.clipboard.writeText(issuedToken);
        copied = true;
        window.setTimeout(() => (copied = false), 2_000);
    }

    function formatDate(value?: string | null): string {
        if (!value) {
            return 'Never';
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
</script>

<AppHead title="API tokens" />

<header class="border-b pb-5">
    <p class="text-sm font-medium text-primary">Developer access</p>
    <h2 class="mt-1 text-xl font-semibold tracking-tight">
        Personal API tokens
    </h2>
    <p class="mt-1 text-sm text-muted-foreground">
        Personal tokens use your account’s permissions. For automation scoped to
        a project or environment, create a service token under Project → Tokens.
    </p>
    <a
        class="mt-2 inline-flex text-sm font-medium text-primary hover:underline"
        href="https://github.com/rodrigolinsr/strongbox-app/blob/main/docs/api.md#find-ids-with-a-personal-token"
    >
        Find project and environment IDs via API
    </a>
</header>

{#if issuedToken}
    <section
        class="overflow-hidden rounded-2xl border border-amber-500/30 bg-card shadow-sm"
        aria-labelledby="new-token-heading"
    >
        <div
            class="flex items-start gap-3 border-b border-amber-500/20 bg-amber-500/5 px-5 py-4 sm:px-6"
        >
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/10 text-amber-700 dark:text-amber-300"
            >
                <TriangleAlert class="size-5" aria-hidden="true" />
            </span>
            <div>
                <h2 id="new-token-heading" class="font-semibold">
                    Copy this token now
                </h2>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    For your security, the full value is only shown once.
                </p>
            </div>
        </div>
        <div class="flex flex-col gap-3 p-5 sm:flex-row sm:p-6">
            <code
                class="min-w-0 flex-1 break-all rounded-xl border bg-muted/40 px-3 py-2.5 text-sm"
                >{issuedToken}</code
            >
            <Button variant="outline" onclick={copyToken}>
                {#if copied}<Check
                        class="size-4"
                        aria-hidden="true"
                    />Copied{:else}<Copy
                        class="size-4"
                        aria-hidden="true"
                    />Copy token{/if}
            </Button>
        </div>
    </section>
{/if}

<section
    class="overflow-hidden rounded-2xl border bg-card shadow-sm"
    aria-labelledby="create-token-heading"
>
    <div class="flex items-center gap-3 border-b px-5 py-4 sm:px-6">
        <span
            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
        >
            <KeyRound class="size-5" aria-hidden="true" />
        </span>
        <div>
            <h2 id="create-token-heading" class="font-semibold">
                Create a token
            </h2>
            <p class="mt-0.5 text-sm text-muted-foreground">
                Give it a name that identifies where it will be stored.
            </p>
        </div>
    </div>
    <Form {...ApiTokenController.store.form()} resetOnSuccess>
        {#snippet children({ errors, processing })}
            <div
                class="grid gap-4 p-5 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end sm:p-6"
            >
                <div class="grid gap-2">
                    <Label for="token-name">Token name</Label>
                    <Input
                        id="token-name"
                        name="name"
                        required
                        autocomplete="off"
                        placeholder="e.g. Work laptop CLI"
                        aria-invalid={Boolean(errors.name)}
                    />
                    <InputError message={errors.name} />
                </div>
                <Button type="submit" disabled={processing}>
                    <Plus class="size-4" aria-hidden="true" />
                    {processing ? 'Creating…' : 'Create token'}
                </Button>
            </div>
        {/snippet}
    </Form>
</section>

<section
    class="overflow-hidden rounded-2xl border bg-card shadow-sm"
    aria-labelledby="tokens-heading"
>
    <div class="border-b px-5 py-4 sm:px-6">
        <h2 id="tokens-heading" class="font-semibold">Active tokens</h2>
        <p class="mt-0.5 text-sm text-muted-foreground">
            {tokens.length} active personal {tokens.length === 1
                ? 'token'
                : 'tokens'}.
        </p>
    </div>
    <ul class="divide-y">
        {#each tokens as token (token.id)}
            <li
                class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <div class="flex min-w-0 items-start gap-3">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground"
                    >
                        <KeyRound class="size-4" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <p class="truncate font-medium">{token.name}</p>
                        <p
                            class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-muted-foreground"
                        >
                            <span class="flex items-center gap-1"
                                ><Clock3
                                    class="size-3"
                                    aria-hidden="true"
                                />Created {formatDate(token.created_at)}</span
                            >
                            <span
                                >Last used {formatDate(
                                    token.last_used_at,
                                )}</span
                            >
                            <span>Expires {formatDate(token.expires_at)}</span>
                        </p>
                    </div>
                </div>
                <Button
                    variant="ghost"
                    size="sm"
                    class="text-destructive hover:text-destructive"
                    onclick={() => (tokenToRevoke = token)}
                >
                    <Trash2 class="size-4" aria-hidden="true" />Revoke
                </Button>
            </li>
        {:else}
            <li class="px-6 py-10 text-center">
                <KeyRound
                    class="mx-auto size-7 text-muted-foreground/60"
                    aria-hidden="true"
                />
                <p class="mt-2 text-sm font-medium">No personal API tokens</p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Create one above when you need programmatic access.
                </p>
            </li>
        {/each}
    </ul>
</section>

<Dialog
    open={tokenToRevoke !== null}
    onOpenChange={(open) => !open && (tokenToRevoke = null)}
>
    <DialogContent class="max-w-md p-0">
        <div class="flex items-start justify-between border-b px-6 py-5">
            <div>
                <DialogTitle>Revoke {tokenToRevoke?.name}?</DialogTitle>
                <DialogDescription class="mt-1"
                    >Any integration using it will immediately lose access.</DialogDescription
                >
            </div>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                class="-mt-2 -mr-2"
                onclick={() => (tokenToRevoke = null)}
                aria-label="Close"
            >
                <X class="size-4" aria-hidden="true" />
            </Button>
        </div>
        {#if tokenToRevoke}
            <Form
                {...ApiTokenController.destroy.form(String(tokenToRevoke.id))}
                class="px-6 py-5"
                onSuccess={() => (tokenToRevoke = null)}
            >
                {#snippet children({ processing })}
                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (tokenToRevoke = null)}
                            >Cancel</Button
                        >
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={processing}
                        >
                            <Trash2
                                class="size-4"
                                aria-hidden="true"
                            />{processing ? 'Revoking…' : 'Revoke token'}
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
