<script module lang="ts">
    import { edit } from '@/routes/profile';

    export const layout = {
        breadcrumbs: [{ title: 'Profile settings', href: edit() }],
    };
</script>

<script lang="ts">
    import { Form, page } from '@inertiajs/svelte';
    import Building2 from 'lucide-svelte/icons/building-2';
    import CalendarDays from 'lucide-svelte/icons/calendar-days';
    import FolderKey from 'lucide-svelte/icons/folder-key';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import Mail from 'lucide-svelte/icons/mail';
    import Save from 'lucide-svelte/icons/save';
    import UserRound from 'lucide-svelte/icons/user-round';
    import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
    import AppHead from '@/components/AppHead.svelte';
    import DeleteUser from '@/components/DeleteUser.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { getInitials } from '@/lib/initials';

    let {
        stats = { organizations: 0, projects: 0, apiTokens: 0 },
    }: {
        stats?: { organizations: number; projects: number; apiTokens: number };
    } = $props();

    const user = $derived(page.props.auth.user);

    function formatDate(value: string): string {
        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? 'Date unavailable'
            : new Intl.DateTimeFormat(undefined, {
                  month: 'long',
                  year: 'numeric',
              }).format(date);
    }
</script>

<AppHead title="Profile settings" />

<header class="border-b pb-5">
    <p class="text-sm font-medium text-primary">Profile</p>
    <h2 class="mt-1 text-xl font-semibold tracking-tight">Your identity</h2>
    <p class="mt-1 text-sm text-muted-foreground">
        Keep the details shown to your organizations and project teams up to
        date.
    </p>
</header>

<section
    class="overflow-hidden rounded-2xl border bg-card shadow-sm"
    aria-labelledby="profile-details-heading"
>
    <div class="flex items-center gap-4 border-b px-5 py-5 sm:px-6">
        <span
            class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-primary text-lg font-semibold text-primary-foreground shadow-sm"
            aria-hidden="true"
        >
            {getInitials(user.name)}
        </span>
        <div class="min-w-0">
            <h2 id="profile-details-heading" class="truncate font-semibold">
                {user.name}
            </h2>
            <p
                class="flex items-center gap-1.5 truncate text-sm text-muted-foreground"
            >
                <Mail class="size-3.5 shrink-0" aria-hidden="true" />
                {user.email}
            </p>
        </div>
    </div>

    <Form
        {...ProfileController.update.form()}
        options={{ preserveScroll: true }}
        setDefaultsOnSuccess
    >
        {#snippet children({ errors, processing, isDirty })}
            <div
                class="grid gap-6 p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_17rem] lg:gap-10"
            >
                <div class="space-y-5">
                    <div class="grid gap-2">
                        <Label for="name">Full name</Label>
                        <Input
                            id="name"
                            name="name"
                            value={user.name}
                            required
                            autocomplete="name"
                            placeholder="Full name"
                            aria-invalid={Boolean(errors.name)}
                            aria-describedby="name-hint"
                        />
                        <p id="name-hint" class="text-xs text-muted-foreground">
                            Used in member lists and activity history.
                        </p>
                        <InputError message={errors.name} />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email">Email address</Label>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            value={user.email}
                            required
                            autocomplete="username"
                            placeholder="Email address"
                            aria-invalid={Boolean(errors.email)}
                            aria-describedby="email-hint"
                        />
                        <p
                            id="email-hint"
                            class="text-xs text-muted-foreground"
                        >
                            Used to sign in and receive account notifications.
                        </p>
                        <InputError message={errors.email} />
                    </div>
                </div>

                <aside class="h-fit rounded-xl border bg-muted/30 p-4 text-sm">
                    <div class="flex items-center gap-2 font-medium">
                        <UserRound
                            class="size-4 text-primary"
                            aria-hidden="true"
                        />
                        Account overview
                    </div>
                    <dl class="mt-4 space-y-3 border-t pt-4 text-xs">
                        <div class="flex items-center justify-between gap-3">
                            <dt
                                class="flex items-center gap-1.5 text-muted-foreground"
                            >
                                <Building2 class="size-3" aria-hidden="true" />
                                Organizations
                            </dt>
                            <dd class="font-medium">{stats.organizations}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt
                                class="flex items-center gap-1.5 text-muted-foreground"
                            >
                                <FolderKey class="size-3" aria-hidden="true" />
                                Projects
                            </dt>
                            <dd class="font-medium">{stats.projects}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt
                                class="flex items-center gap-1.5 text-muted-foreground"
                            >
                                <KeyRound class="size-3" aria-hidden="true" />
                                API tokens
                            </dt>
                            <dd class="font-medium">{stats.apiTokens}</dd>
                        </div>
                        <div class="border-t pt-3">
                            <dt
                                class="flex items-center gap-1.5 text-muted-foreground"
                            >
                                <CalendarDays
                                    class="size-3"
                                    aria-hidden="true"
                                />
                                Member since
                            </dt>
                            <dd class="mt-1 font-medium">
                                {formatDate(user.created_at)}
                            </dd>
                        </div>
                    </dl>
                </aside>
            </div>

            <div
                class="flex flex-col gap-3 border-t bg-muted/20 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <p class="text-xs text-muted-foreground">
                    Changes are visible anywhere your account appears.
                </p>
                <Button
                    type="submit"
                    disabled={processing || !isDirty}
                    data-test="update-profile-button"
                >
                    <Save class="size-4" aria-hidden="true" />
                    {processing ? 'Saving…' : 'Save changes'}
                </Button>
            </div>
        {/snippet}
    </Form>
</section>

<DeleteUser />
