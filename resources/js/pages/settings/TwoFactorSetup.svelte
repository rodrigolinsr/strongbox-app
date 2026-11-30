<script module lang="ts">
    import { setup } from '@/routes/security/two-factor';

    export const layout = {
        breadcrumbs: [{ title: 'Two-factor authentication', href: setup() }],
    };
</script>

<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import ArrowLeft from 'lucide-svelte/icons/arrow-left';
    import Check from 'lucide-svelte/icons/check';
    import Clipboard from 'lucide-svelte/icons/clipboard';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import RefreshCw from 'lucide-svelte/icons/refresh-cw';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import Smartphone from 'lucide-svelte/icons/smartphone';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { edit as security } from '@/routes/security';
    import { reset } from '@/routes/security/two-factor';
    import { confirm, enable } from '@/routes/two-factor';

    let {
        twoFactorEnabled,
        twoFactorRequired,
        setupInProgress,
        qrCodeSvg = null,
        setupKey = null,
        recoveryCodes = [],
    }: {
        twoFactorEnabled: boolean;
        twoFactorRequired: boolean;
        setupInProgress: boolean;
        qrCodeSvg?: string | null;
        setupKey?: string | null;
        recoveryCodes?: string[];
    } = $props();

    let copied = $state(false);
    const qrCodeImage = $derived(
        qrCodeSvg === null
            ? null
            : `data:image/svg+xml,${encodeURIComponent(qrCodeSvg)}`,
    );

    async function copyText(value: string): Promise<void> {
        await navigator.clipboard.writeText(value);
        copied = true;
        window.setTimeout(() => (copied = false), 1800);
    }
</script>

<AppHead title="Two-factor authentication" />

<header class="border-b pb-5">
    <Link
        href={security()}
        class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
    >
        <ArrowLeft class="size-4" aria-hidden="true" />
        Security settings
    </Link>
    <h2 class="mt-3 text-xl font-semibold tracking-tight">
        Two-factor authentication
    </h2>
    <p class="mt-1 text-sm text-muted-foreground">
        Protect your StrongBox account with a time-based code from your phone.
    </p>
</header>

{#if recoveryCodes.length > 0}
    <section class="overflow-hidden rounded-2xl border bg-card shadow-sm">
        <div class="flex items-center gap-3 border-b px-5 py-4 sm:px-6">
            <span
                class="flex size-10 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-300"
            >
                <Check class="size-5" aria-hidden="true" />
            </span>
            <div>
                <h2 class="font-semibold">Authenticator connected</h2>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    Save these recovery codes before continuing.
                </p>
            </div>
        </div>
        <div class="space-y-5 p-5 sm:p-6">
            <p class="text-sm text-muted-foreground">
                Each code works once if you lose access to your authenticator.
                Store them somewhere separate from this device.
            </p>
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
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button
                    type="button"
                    variant="outline"
                    onclick={() => copyText(recoveryCodes.join('\n'))}
                >
                    {#if copied}<Check
                            class="size-4"
                            aria-hidden="true"
                        />Copied{:else}<Clipboard
                            class="size-4"
                            aria-hidden="true"
                        />Copy all{/if}
                </Button>
                <Button asChild>
                    {#snippet children(props)}
                        <Link href={security()} class={props.class}>Done</Link>
                    {/snippet}
                </Button>
            </div>
        </div>
    </section>
{:else if setupInProgress && qrCodeSvg && setupKey}
    <section class="overflow-hidden rounded-2xl border bg-card shadow-sm">
        <div class="flex items-center gap-3 border-b px-5 py-4 sm:px-6">
            <span
                class="flex size-10 items-center justify-center rounded-xl bg-primary/10 text-primary"
            >
                <Smartphone class="size-5" aria-hidden="true" />
            </span>
            <div>
                <h2 class="font-semibold">Connect your authenticator</h2>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    Scan the QR code, then verify the current code.
                </p>
            </div>
        </div>
        <div class="grid gap-6 p-5 sm:p-6 md:grid-cols-[auto_minmax(0,1fr)]">
            <div
                class="mx-auto flex size-52 items-center justify-center overflow-hidden rounded-2xl border bg-white p-3 md:mx-0"
            >
                <img
                    src={qrCodeImage}
                    alt="Two-factor authentication setup QR code"
                    class="size-full"
                />
            </div>
            <div class="min-w-0 space-y-5">
                <div>
                    <p class="text-sm font-medium">Can’t scan it?</p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Enter this setup key manually in your authenticator app.
                    </p>
                    <div
                        class="mt-3 flex items-center gap-2 rounded-xl border bg-muted/30 p-2 pl-3"
                    >
                        <code class="min-w-0 flex-1 break-all text-sm"
                            >{setupKey}</code
                        >
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onclick={() => copyText(setupKey)}
                            aria-label="Copy setup key"
                        >
                            {#if copied}<Check
                                    class="size-4"
                                    aria-hidden="true"
                                />{:else}<Clipboard
                                    class="size-4"
                                    aria-hidden="true"
                                />{/if}
                        </Button>
                    </div>
                </div>

                <Form {...confirm.form()} options={{ preserveScroll: true }}>
                    {#snippet children({ errors, processing })}
                        <div class="grid gap-2">
                            <Label for="code">Six-digit code</Label>
                            <Input
                                id="code"
                                name="code"
                                required
                                autofocus
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                pattern="[0-9]*"
                                maxlength={6}
                                placeholder="000000"
                                class="max-w-xs font-mono tracking-[0.3em]"
                                aria-invalid={Boolean(errors.code)}
                            />
                            <InputError message={errors.code} />
                        </div>
                        <Button
                            type="submit"
                            class="mt-4"
                            disabled={processing}
                        >
                            {#if processing}<Spinner />{/if}
                            Verify authenticator
                        </Button>
                    {/snippet}
                </Form>
            </div>
        </div>
    </section>
{:else if twoFactorEnabled}
    <section class="overflow-hidden rounded-2xl border bg-card shadow-sm">
        <div class="flex items-center gap-3 border-b px-5 py-4 sm:px-6">
            <span
                class="flex size-10 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-300"
            >
                <ShieldCheck class="size-5" aria-hidden="true" />
            </span>
            <div>
                <h2 class="font-semibold">Authenticator is active</h2>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    You will need a code whenever you sign in.
                </p>
            </div>
        </div>
        <div class="space-y-5 p-5 sm:p-6">
            <div
                class="rounded-xl border border-amber-500/25 bg-amber-500/5 p-4"
            >
                <p class="font-medium">Replace your authenticator?</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    This immediately invalidates the current setup and all
                    existing recovery codes. Complete the new setup before
                    signing out.
                </p>
            </div>
            <Form {...reset.form()}>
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
                        Replace authenticator
                    </Button>
                {/snippet}
            </Form>
        </div>
    </section>
{:else}
    <section class="overflow-hidden rounded-2xl border bg-card shadow-sm">
        <div class="flex items-center gap-3 border-b px-5 py-4 sm:px-6">
            <span
                class="flex size-10 items-center justify-center rounded-xl bg-primary/10 text-primary"
            >
                <KeyRound class="size-5" aria-hidden="true" />
            </span>
            <div>
                <h2 class="font-semibold">Set up an authenticator app</h2>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    {twoFactorRequired
                        ? 'Required before you can access your workspace.'
                        : 'Add a second identity check when you sign in.'}
                </p>
            </div>
        </div>
        <div class="space-y-5 p-5 sm:p-6">
            <ol class="grid gap-3 text-sm text-muted-foreground sm:grid-cols-3">
                <li class="rounded-xl border bg-muted/20 p-4">
                    <strong class="block text-foreground">1. Connect</strong
                    ><span class="mt-1 block"
                        >Scan a QR code with any TOTP authenticator.</span
                    >
                </li>
                <li class="rounded-xl border bg-muted/20 p-4">
                    <strong class="block text-foreground">2. Verify</strong
                    ><span class="mt-1 block"
                        >Enter the generated six-digit code.</span
                    >
                </li>
                <li class="rounded-xl border bg-muted/20 p-4">
                    <strong class="block text-foreground">3. Recover</strong
                    ><span class="mt-1 block"
                        >Store your one-time recovery codes safely.</span
                    >
                </li>
            </ol>
            <Form {...enable.form()}>
                {#snippet children({ processing })}
                    <Button type="submit" disabled={processing}>
                        {#if processing}<Spinner />{/if}
                        Start setup
                    </Button>
                {/snippet}
            </Form>
        </div>
    </section>
{/if}
