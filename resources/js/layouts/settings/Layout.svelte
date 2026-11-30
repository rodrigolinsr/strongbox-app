<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import Palette from 'lucide-svelte/icons/palette';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import UserRound from 'lucide-svelte/icons/user-round';
    import type { Snippet } from 'svelte';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { toUrl } from '@/lib/utils';
    import { index as apiTokens } from '@/routes/api-tokens';
    import { edit as editAppearance } from '@/routes/appearance';
    import { edit as editProfile } from '@/routes/profile';
    import { edit as editSecurity } from '@/routes/security';

    let { children }: { children?: Snippet } = $props();

    const navigation = [
        {
            title: 'Profile',
            description: 'Identity and account',
            href: editProfile(),
            Icon: UserRound,
        },
        {
            title: 'Security',
            description: '2FA, password, sessions',
            href: editSecurity(),
            Icon: ShieldCheck,
        },
        {
            title: 'API tokens',
            description: 'Personal integrations',
            href: apiTokens(),
            Icon: KeyRound,
        },
        {
            title: 'Appearance',
            description: 'Theme preferences',
            href: editAppearance(),
            Icon: Palette,
        },
    ];

    const url = currentUrlState();
</script>

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    <header class="border-b pb-6">
        <p class="text-sm font-medium text-primary">Your account</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">
            Account settings
        </h1>
        <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
            Manage your identity, security, personal access, and preferences.
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-8">
        <aside>
            <nav
                class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-1"
                aria-label="Account settings"
            >
                {#each navigation as { title, description, href, Icon } (toUrl(href))}
                    {@const active = url.isCurrentUrl(href, url.currentUrl)}
                    <Link
                        href={toUrl(href)}
                        aria-current={active ? 'page' : undefined}
                        class="group flex min-w-0 items-center gap-3 rounded-xl border px-3 py-3 transition-colors {active
                            ? 'border-primary/25 bg-primary/5 text-foreground'
                            : 'border-transparent text-muted-foreground hover:border-border hover:bg-muted/40 hover:text-foreground'}"
                    >
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg {active
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-muted text-muted-foreground group-hover:text-foreground'}"
                        >
                            <Icon class="size-4" aria-hidden="true" />
                        </span>
                        <span class="hidden min-w-0 sm:block">
                            <span class="block truncate text-sm font-medium">
                                {title}
                            </span>
                            <span class="hidden truncate text-xs lg:block">
                                {description}
                            </span>
                        </span>
                    </Link>
                {/each}
            </nav>
        </aside>

        <section class="min-w-0 space-y-6">
            {@render children?.()}
        </section>
    </div>
</main>
