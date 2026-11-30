<script module lang="ts">
    import { recoveryCodes as recoveryCodesPage } from '@/routes/security/two-factor';

    export const layout = {
        breadcrumbs: [{ title: 'Recovery codes', href: recoveryCodesPage() }],
    };
</script>

<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import ArrowLeft from 'lucide-svelte/icons/arrow-left';
    import Check from 'lucide-svelte/icons/check';
    import Clipboard from 'lucide-svelte/icons/clipboard';
    import RefreshCw from 'lucide-svelte/icons/refresh-cw';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import AppHead from '@/components/AppHead.svelte';
    import { Button } from '@/components/ui/button';
    import { Spinner } from '@/components/ui/spinner';
    import { edit as security } from '@/routes/security';
    import { regenerateRecoveryCodes } from '@/routes/two-factor';

    let { recoveryCodes }: { recoveryCodes: string[] } = $props();
    let copied = $state(false);

    async function copyAll(): Promise<void> {
        await navigator.clipboard.writeText(recoveryCodes.join('\n'));
        copied = true;
        window.setTimeout(() => (copied = false), 1800);
    }
</script>

<AppHead title="Recovery codes" />

<header class="border-b pb-5">
    <Link
        href={security()}
        class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
    >
        <ArrowLeft class="size-4" aria-hidden="true" />
        Security settings
    </Link>
    <h2 class="mt-3 text-xl font-semibold tracking-tight">Recovery codes</h2>
    <p class="mt-1 text-sm text-muted-foreground">
        Single-use backup codes for when your authenticator is unavailable.
    </p>
</header>

<section class="overflow-hidden rounded-2xl border bg-card shadow-sm">
    <div class="flex items-center gap-3 border-b px-5 py-4 sm:px-6">
        <span
            class="flex size-10 items-center justify-center rounded-xl bg-primary/10 text-primary"
        >
            <ShieldCheck class="size-5" aria-hidden="true" />
        </span>
        <div>
            <h2 class="font-semibold">Your recovery codes</h2>
            <p class="mt-0.5 text-sm text-muted-foreground">
                Keep these private and stored away from your authenticator
                device.
            </p>
        </div>
    </div>
    <div class="space-y-5 p-5 sm:p-6">
        <div
            class="grid gap-2 rounded-xl border bg-muted/30 p-4 sm:grid-cols-2"
        >
            {#each recoveryCodes as recoveryCode (recoveryCode)}
                <code
                    class="select-all rounded-md bg-background px-3 py-2 text-sm"
                    >{recoveryCode}</code
                >
            {/each}
        </div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
            <Form
                {...regenerateRecoveryCodes.form()}
                options={{ preserveScroll: true }}
            >
                {#snippet children({ processing })}
                    <Button
                        type="submit"
                        variant="outline"
                        disabled={processing}
                    >
                        {#if processing}<Spinner />{:else}<RefreshCw
                                class="size-4"
                                aria-hidden="true"
                            />{/if}
                        Generate new codes
                    </Button>
                {/snippet}
            </Form>
            <Button type="button" onclick={copyAll}>
                {#if copied}<Check
                        class="size-4"
                        aria-hidden="true"
                    />Copied{:else}<Clipboard
                        class="size-4"
                        aria-hidden="true"
                    />Copy all{/if}
            </Button>
        </div>
        <p class="text-xs text-muted-foreground">
            Generating new codes immediately invalidates every code shown
            before.
        </p>
    </div>
</section>
