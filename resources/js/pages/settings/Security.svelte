<script module lang="ts">
    import { edit } from '@/routes/security';

    export const layout = {
        breadcrumbs: [{ title: 'Security settings', href: edit() }],
    };
</script>

<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import Clock3 from 'lucide-svelte/icons/clock-3';
    import Laptop from 'lucide-svelte/icons/laptop';
    import LockKeyhole from 'lucide-svelte/icons/lock-keyhole';
    import LogOut from 'lucide-svelte/icons/log-out';
    import MapPin from 'lucide-svelte/icons/map-pin';
    import Save from 'lucide-svelte/icons/save';
    import ShieldAlert from 'lucide-svelte/icons/shield-alert';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import X from 'lucide-svelte/icons/x';
    import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { Label } from '@/components/ui/label';
    import {
        recoveryCodes as recoveryCodesPage,
        setup as twoFactorSetup,
    } from '@/routes/security/two-factor';

    type AccountSession = {
        id: string;
        ip_address: string | null;
        user_agent: string | null;
        last_active_at: string;
        is_current: boolean;
    };

    let {
        passwordRules,
        sessions = [],
        canManageSessions = false,
        canManageTwoFactor = false,
        twoFactorEnabled = false,
        twoFactorRequired = false,
        twoFactorSetupInProgress = false,
    }: {
        passwordRules: string;
        sessions?: AccountSession[];
        canManageSessions?: boolean;
        canManageTwoFactor?: boolean;
        twoFactorEnabled?: boolean;
        twoFactorRequired?: boolean;
        twoFactorSetupInProgress?: boolean;
    } = $props();

    let sessionsDialogOpen = $state(false);
    const otherSessionCount = $derived(
        sessions.filter((session) => !session.is_current).length,
    );

    function deviceName(userAgent: string | null): string {
        if (!userAgent) {
            return 'Unknown browser';
        }

        const browser = userAgent.includes('Edg/')
            ? 'Edge'
            : userAgent.includes('Firefox/')
              ? 'Firefox'
              : userAgent.includes('Chrome/')
                ? 'Chrome'
                : userAgent.includes('Safari/')
                  ? 'Safari'
                  : 'Browser';
        const system = userAgent.includes('Windows')
            ? 'Windows'
            : userAgent.includes('Mac OS')
              ? 'macOS'
              : userAgent.includes('Android')
                ? 'Android'
                : userAgent.includes('Linux')
                  ? 'Linux'
                  : userAgent.includes('iPhone') || userAgent.includes('iPad')
                    ? 'iOS'
                    : 'unknown device';

        return `${browser} on ${system}`;
    }

    function formatActivity(value: string): string {
        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? value
            : new Intl.DateTimeFormat(undefined, {
                  day: 'numeric',
                  month: 'short',
                  hour: 'numeric',
                  minute: '2-digit',
              }).format(date);
    }
</script>

<AppHead title="Security settings" />

<header class="border-b pb-5">
    <p class="text-sm font-medium text-primary">Security</p>
    <h2 class="mt-1 text-xl font-semibold tracking-tight">
        Protect your account
    </h2>
    <p class="mt-1 text-sm text-muted-foreground">
        Manage two-factor authentication, your password, and signed-in browsers.
    </p>
</header>

{#if canManageTwoFactor}
    <section
        class="overflow-hidden rounded-2xl border bg-card shadow-sm"
        aria-labelledby="two-factor-heading"
    >
        <div
            class="flex flex-col gap-4 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6"
        >
            <div class="flex items-start gap-3">
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl {twoFactorEnabled
                        ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                        : 'bg-amber-500/10 text-amber-700 dark:text-amber-300'}"
                >
                    {#if twoFactorEnabled}
                        <ShieldCheck class="size-5" aria-hidden="true" />
                    {:else}
                        <ShieldAlert class="size-5" aria-hidden="true" />
                    {/if}
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="two-factor-heading" class="font-semibold">
                            Two-factor authentication
                        </h2>
                        <span
                            class="rounded-full px-2 py-0.5 text-xs font-medium {twoFactorEnabled
                                ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                : twoFactorRequired
                                  ? 'bg-amber-500/10 text-amber-700 dark:text-amber-300'
                                  : 'bg-muted text-muted-foreground'}"
                        >
                            {twoFactorEnabled
                                ? 'Enabled'
                                : twoFactorRequired
                                  ? 'Required'
                                  : 'Optional'}
                        </span>
                    </div>
                    <p class="mt-1 max-w-xl text-sm text-muted-foreground">
                        {#if twoFactorEnabled}
                            Your authenticator adds a second identity check when
                            you sign in.
                        {:else if twoFactorSetupInProgress && twoFactorRequired}
                            Finish connecting your authenticator to unlock the
                            rest of StrongBox.
                        {:else if twoFactorSetupInProgress}
                            Finish connecting your authenticator to add a second
                            identity check when you sign in.
                        {:else if twoFactorRequired}
                            Connect an authenticator app to unlock the rest of
                            StrongBox.
                        {:else}
                            Connect an authenticator app to add a second
                            identity check when you sign in.
                        {/if}
                    </p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2 sm:justify-end">
                {#if twoFactorEnabled}
                    <Button asChild variant="outline" size="sm">
                        {#snippet children(props)}
                            <Link href={recoveryCodesPage()} class={props.class}
                                >Recovery codes</Link
                            >
                        {/snippet}
                    </Button>
                {/if}
                <Button asChild size="sm">
                    {#snippet children(props)}
                        <Link href={twoFactorSetup()} class={props.class}>
                            {twoFactorEnabled
                                ? 'Manage'
                                : twoFactorSetupInProgress
                                  ? 'Continue setup'
                                  : 'Set up 2FA'}
                        </Link>
                    {/snippet}
                </Button>
            </div>
        </div>
    </section>
{/if}

<section
    class="overflow-hidden rounded-2xl border bg-card shadow-sm"
    aria-labelledby="password-heading"
>
    <div class="flex items-center gap-3 border-b px-5 py-4 sm:px-6">
        <span
            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
        >
            <LockKeyhole class="size-5" aria-hidden="true" />
        </span>
        <div>
            <h2 id="password-heading" class="font-semibold">Password</h2>
            <p class="mt-0.5 text-sm text-muted-foreground">
                Use a long, unique password you do not reuse elsewhere.
            </p>
        </div>
    </div>

    <Form
        {...SecurityController.update.form()}
        options={{ preserveScroll: true }}
        resetOnSuccess
        resetOnError={['password', 'password_confirmation', 'current_password']}
    >
        {#snippet children({ errors, processing })}
            <div class="grid gap-5 p-5 sm:p-6 lg:grid-cols-2">
                <div class="grid gap-2 lg:col-span-2">
                    <Label for="current_password">Current password</Label>
                    <PasswordInput
                        id="current_password"
                        name="current_password"
                        autocomplete="current-password"
                        placeholder="Current password"
                        aria-invalid={Boolean(errors.current_password)}
                    />
                    <InputError message={errors.current_password} />
                </div>
                <div class="grid gap-2">
                    <Label for="password">New password</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        autocomplete="new-password"
                        placeholder="New password"
                        passwordrules={passwordRules}
                        aria-invalid={Boolean(errors.password)}
                    />
                    <InputError message={errors.password} />
                </div>
                <div class="grid gap-2">
                    <Label for="password_confirmation"
                        >Confirm new password</Label
                    >
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        autocomplete="new-password"
                        placeholder="Repeat new password"
                        passwordrules={passwordRules}
                        aria-invalid={Boolean(errors.password_confirmation)}
                    />
                    <InputError message={errors.password_confirmation} />
                </div>
            </div>
            <div
                class="flex justify-end border-t bg-muted/20 px-5 py-4 sm:px-6"
            >
                <Button
                    type="submit"
                    disabled={processing}
                    data-test="update-password-button"
                >
                    <Save class="size-4" aria-hidden="true" />
                    {processing ? 'Updating…' : 'Update password'}
                </Button>
            </div>
        {/snippet}
    </Form>
</section>

{#if canManageSessions}
    <section
        class="overflow-hidden rounded-2xl border bg-card shadow-sm"
        aria-labelledby="sessions-heading"
    >
        <div
            class="flex flex-col gap-3 border-b px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
        >
            <div class="flex items-center gap-3">
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                >
                    <ShieldCheck class="size-5" aria-hidden="true" />
                </span>
                <div>
                    <h2 id="sessions-heading" class="font-semibold">
                        Active sessions
                    </h2>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        Browsers active within the session lifetime.
                    </p>
                </div>
            </div>
            {#if otherSessionCount > 0}
                <Button
                    variant="outline"
                    size="sm"
                    onclick={() => (sessionsDialogOpen = true)}
                >
                    <LogOut class="size-4" aria-hidden="true" />
                    Sign out others
                </Button>
            {/if}
        </div>

        <ul class="divide-y">
            {#each sessions as session (session.id)}
                <li
                    class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground"
                        >
                            <Laptop class="size-4" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium">
                                    {deviceName(session.user_agent)}
                                </p>
                                {#if session.is_current}
                                    <span
                                        class="rounded-full bg-emerald-500/10 px-2 py-0.5 text-xs font-medium text-emerald-700 dark:text-emerald-300"
                                        >This device</span
                                    >
                                {/if}
                            </div>
                            <p
                                class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-muted-foreground"
                            >
                                <span class="flex items-center gap-1"
                                    ><MapPin
                                        class="size-3"
                                        aria-hidden="true"
                                    />{session.ip_address ??
                                        'IP unavailable'}</span
                                >
                                <span class="flex items-center gap-1"
                                    ><Clock3
                                        class="size-3"
                                        aria-hidden="true"
                                    />Active {formatActivity(
                                        session.last_active_at,
                                    )}</span
                                >
                            </p>
                        </div>
                    </div>
                    {#if !session.is_current}
                        <Form
                            {...SecurityController.destroySession.form(
                                session.id,
                            )}
                            options={{ preserveScroll: true }}
                        >
                            {#snippet children({ processing })}
                                <Button
                                    type="submit"
                                    variant="ghost"
                                    size="sm"
                                    class="text-destructive hover:text-destructive"
                                    disabled={processing}
                                >
                                    <LogOut class="size-4" aria-hidden="true" />
                                    {processing ? 'Signing out…' : 'Sign out'}
                                </Button>
                            {/snippet}
                        </Form>
                    {/if}
                </li>
            {:else}
                <li class="px-6 py-8 text-center text-sm text-muted-foreground">
                    No active database sessions were found.
                </li>
            {/each}
        </ul>
    </section>
{/if}

<Dialog bind:open={sessionsDialogOpen}>
    <DialogContent class="max-w-md p-0">
        <div class="flex items-start justify-between border-b px-6 py-5">
            <div>
                <DialogTitle>Sign out other sessions?</DialogTitle>
                <DialogDescription class="mt-1"
                    >Confirm your password to sign out every other browser.</DialogDescription
                >
            </div>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                class="-mt-2 -mr-2"
                onclick={() => (sessionsDialogOpen = false)}
                aria-label="Close"
            >
                <X class="size-4" aria-hidden="true" />
            </Button>
        </div>
        <Form
            {...SecurityController.destroyOtherSessions.form()}
            class="space-y-5 px-6 py-5"
            onSuccess={() => (sessionsDialogOpen = false)}
            resetOnSuccess
            resetOnError={['password']}
        >
            {#snippet children({ errors, processing })}
                <div class="grid gap-2">
                    <Label for="sessions-password">Current password</Label>
                    <PasswordInput
                        id="sessions-password"
                        name="password"
                        autocomplete="current-password"
                        placeholder="Current password"
                        aria-invalid={Boolean(errors.password)}
                    />
                    <InputError message={errors.password} />
                </div>
                <DialogFooter class="gap-2 border-t pt-5">
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (sessionsDialogOpen = false)}
                        >Cancel</Button
                    >
                    <Button
                        type="submit"
                        variant="destructive"
                        disabled={processing}
                    >
                        <LogOut class="size-4" aria-hidden="true" />
                        {processing
                            ? 'Signing out…'
                            : `Sign out ${otherSessionCount}`}
                    </Button>
                </DialogFooter>
            {/snippet}
        </Form>
    </DialogContent>
</Dialog>
