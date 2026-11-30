<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import ArrowRight from 'lucide-svelte/icons/arrow-right';
    import Check from 'lucide-svelte/icons/check';
    import Fingerprint from 'lucide-svelte/icons/fingerprint';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import Layers3 from 'lucide-svelte/icons/layers-3';
    import LockKeyhole from 'lucide-svelte/icons/lock-keyhole';
    import ScrollText from 'lucide-svelte/icons/scroll-text';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import Terminal from 'lucide-svelte/icons/terminal';
    import AppHead from '@/components/AppHead.svelte';
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';
    import { toUrl } from '@/lib/utils';
    import { dashboard, login } from '@/routes';

    const auth = $derived(page.props.auth);
    const appName = $derived(page.props.name || 'Strongbox');
    const appRoute = $derived(auth.user ? toUrl(dashboard()) : toUrl(login()));
    const appAction = $derived(auth.user ? 'Open dashboard' : 'Log in');
</script>

<AppHead title="Secure secrets for modern teams">
    <meta
        name="description"
        content="Strongbox keeps application secrets encrypted, organized by environment, and ready for your team and automation."
    />
</AppHead>

<svelte:head>
    <meta name="theme-color" content="#0b1023" />
</svelte:head>

<div
    class="min-h-svh overflow-hidden bg-[#080b16] text-white selection:bg-indigo-400/30"
>
    <div class="relative isolate">
        <div
            class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-180 bg-[radial-gradient(circle_at_22%_18%,rgba(99,102,241,0.22),transparent_34%),radial-gradient(circle_at_82%_28%,rgba(8,145,178,0.18),transparent_30%)]"
        ></div>
        <div
            class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-180 opacity-30 [background-image:linear-gradient(rgba(255,255,255,.045)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,.045)_1px,transparent_1px)] [background-size:48px_48px] [mask-image:linear-gradient(to_bottom,black,transparent_85%)]"
        ></div>

        <header
            class="mx-auto flex max-w-7xl items-center justify-between px-5 py-5 sm:px-8 lg:px-10"
        >
            <Link
                href="/"
                class="group inline-flex items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-400"
                aria-label={`${appName} home`}
            >
                <AppLogoIcon
                    class="size-9 transition-transform duration-300 group-hover:-rotate-3 group-hover:scale-105"
                />
                <span class="text-lg font-semibold tracking-tight"
                    >{appName}</span
                >
            </Link>

            <Link
                href={appRoute}
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-white/12 bg-white/6 px-4 text-sm font-medium text-white shadow-sm backdrop-blur transition hover:border-white/20 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-400"
            >
                {appAction}
                <ArrowRight class="size-4" />
            </Link>
        </header>

        <main>
            <section
                class="mx-auto grid max-w-7xl items-center gap-16 px-5 pt-18 pb-24 sm:px-8 sm:pt-24 lg:grid-cols-[1.03fr_.97fr] lg:px-10 lg:pt-28 lg:pb-32"
                aria-labelledby="hero-heading"
            >
                <div class="max-w-3xl">
                    <div
                        class="mb-7 inline-flex items-center gap-2 rounded-full border border-cyan-300/15 bg-cyan-300/8 px-3 py-1.5 text-xs font-medium tracking-wide text-cyan-200"
                    >
                        <ShieldCheck class="size-3.5" />
                        Secrets management without the sprawl
                    </div>

                    <h1
                        id="hero-heading"
                        class="max-w-3xl text-5xl leading-[1.02] font-semibold tracking-[-0.045em] text-balance sm:text-6xl lg:text-7xl"
                    >
                        Your secrets, locked down.
                        <span
                            class="bg-gradient-to-r from-indigo-300 via-violet-300 to-cyan-300 bg-clip-text text-transparent"
                            >Your team, moving.</span
                        >
                    </h1>
                    <p
                        class="mt-7 max-w-2xl text-lg leading-8 text-slate-300 sm:text-xl"
                    >
                        Keep credentials encrypted, organized by project and
                        environment, and safely available to the people and
                        services that need them.
                    </p>

                    <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                        <Link
                            href={appRoute}
                            class="group inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-500 to-indigo-600 px-6 text-sm font-semibold text-white shadow-[0_12px_40px_rgba(79,70,229,.28)] transition hover:-translate-y-0.5 hover:from-indigo-400 hover:to-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-400 motion-reduce:transform-none"
                        >
                            {appAction}
                            <ArrowRight
                                class="size-4 transition-transform group-hover:translate-x-0.5 motion-reduce:transform-none"
                            />
                        </Link>
                        <a
                            href="#security"
                            class="inline-flex min-h-12 items-center justify-center rounded-xl border border-white/12 bg-white/5 px-6 text-sm font-semibold text-slate-200 transition hover:border-white/20 hover:bg-white/9 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-400"
                        >
                            See how it protects you
                        </a>
                    </div>

                    <ul
                        class="mt-9 flex flex-wrap gap-x-6 gap-y-3 text-sm text-slate-400"
                        aria-label="Security highlights"
                    >
                        <li class="flex items-center gap-2">
                            <Check class="size-4 text-cyan-300" /> Encrypted at rest
                        </li>
                        <li class="flex items-center gap-2">
                            <Check class="size-4 text-cyan-300" /> Environment-scoped
                            access
                        </li>
                        <li class="flex items-center gap-2">
                            <Check class="size-4 text-cyan-300" /> Complete audit
                            trail
                        </li>
                    </ul>
                </div>

                <div
                    class="relative mx-auto w-full max-w-145 lg:mx-0 lg:justify-self-end"
                >
                    <div
                        class="absolute -inset-10 -z-10 rounded-full bg-indigo-500/20 blur-3xl"
                    ></div>
                    <div
                        class="relative overflow-hidden rounded-[1.75rem] border border-white/12 bg-[#101528]/92 p-2 shadow-[0_35px_100px_rgba(0,0,0,.48)] backdrop-blur-xl"
                    >
                        <div
                            class="rounded-[1.35rem] border border-white/8 bg-[#0c1121] p-5 sm:p-6"
                        >
                            <div
                                class="flex items-center justify-between border-b border-white/8 pb-5"
                            >
                                <div class="flex items-center gap-3">
                                    <AppLogoIcon class="size-10" />
                                    <div>
                                        <p class="text-sm font-semibold">
                                            Payments API
                                        </p>
                                        <p
                                            class="mt-0.5 text-xs text-slate-500"
                                        >
                                            Production environment
                                        </p>
                                    </div>
                                </div>
                                <div
                                    class="flex items-center gap-1.5 rounded-full bg-emerald-400/10 px-2.5 py-1 text-[0.68rem] font-medium text-emerald-300"
                                >
                                    <span
                                        class="size-1.5 rounded-full bg-emerald-300 shadow-[0_0_10px_rgba(110,231,183,.8)]"
                                    ></span>
                                    Secured
                                </div>
                            </div>

                            <div
                                class="mt-5 flex items-center justify-between gap-4"
                            >
                                <p
                                    class="text-xs font-medium tracking-widest text-slate-500 uppercase"
                                >
                                    Secrets
                                </p>
                                <div
                                    class="flex rounded-lg border border-white/8 bg-white/4 p-1 text-[0.68rem]"
                                >
                                    <span
                                        class="rounded-md px-2 py-1 text-slate-500"
                                        >Staging</span
                                    >
                                    <span
                                        class="rounded-md bg-indigo-400/15 px-2 py-1 font-medium text-indigo-200"
                                        >Production</span
                                    >
                                </div>
                            </div>

                            <div class="mt-4 space-y-2.5">
                                {#each [['DATABASE_URL', 'Updated 3m ago'], ['STRIPE_SECRET_KEY', 'Updated yesterday'], ['WEBHOOK_SIGNING_SECRET', 'Updated 4d ago']] as secret (secret[0])}
                                    <div
                                        class="group flex items-center gap-3 rounded-xl border border-white/7 bg-white/[.035] p-3.5 transition hover:border-indigo-300/20 hover:bg-indigo-300/[.055]"
                                    >
                                        <div
                                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-indigo-400/10 text-indigo-300"
                                        >
                                            <KeyRound class="size-4" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p
                                                class="truncate font-mono text-xs font-medium text-slate-200"
                                            >
                                                {secret[0]}
                                            </p>
                                            <p
                                                class="mt-1 text-[0.68rem] text-slate-500"
                                            >
                                                {secret[1]}
                                            </p>
                                        </div>
                                        <p
                                            class="font-mono text-xs tracking-[.2em] text-slate-600"
                                        >
                                            ••••••••
                                        </p>
                                    </div>
                                {/each}
                            </div>

                            <div
                                class="mt-5 flex items-center justify-between rounded-xl border border-cyan-300/10 bg-cyan-300/[.045] px-4 py-3"
                            >
                                <div
                                    class="flex items-center gap-2.5 text-xs text-cyan-100"
                                >
                                    <Terminal class="size-4 text-cyan-300" />
                                    Service token authenticated
                                </div>
                                <span
                                    class="font-mono text-[0.65rem] text-cyan-300/70"
                                    >just now</span
                                >
                            </div>
                        </div>
                    </div>

                    <div
                        class="absolute -right-4 -bottom-8 hidden items-center gap-3 rounded-2xl border border-white/12 bg-[#141a2f]/95 p-3.5 shadow-2xl backdrop-blur sm:flex"
                    >
                        <div
                            class="flex size-10 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300"
                        >
                            <Fingerprint class="size-5" />
                        </div>
                        <div>
                            <p class="text-xs font-semibold">Access verified</p>
                            <p class="mt-1 text-[0.68rem] text-slate-500">
                                Scoped to production
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section
                id="security"
                class="border-y border-white/7 bg-white/[.025]"
                aria-labelledby="security-heading"
            >
                <div
                    class="mx-auto max-w-7xl px-5 py-24 sm:px-8 lg:px-10 lg:py-30"
                >
                    <div class="max-w-2xl">
                        <p
                            class="text-sm font-semibold tracking-wide text-indigo-300"
                        >
                            Built for careful teams
                        </p>
                        <h2
                            id="security-heading"
                            class="mt-3 text-3xl font-semibold tracking-tight text-balance sm:text-4xl"
                        >
                            Security boundaries that match how you ship.
                        </h2>
                        <p class="mt-4 text-base leading-7 text-slate-400">
                            Separate what matters, grant only what is needed,
                            and keep a clear record of every sensitive action.
                        </p>
                    </div>

                    <div class="mt-12 grid gap-4 md:grid-cols-3">
                        <article
                            class="rounded-2xl border border-white/9 bg-[#0d1222] p-6 transition duration-300 hover:-translate-y-1 hover:border-indigo-300/20 motion-reduce:transform-none"
                        >
                            <div
                                class="flex size-11 items-center justify-center rounded-xl bg-indigo-400/10 text-indigo-300"
                            >
                                <Layers3 class="size-5" />
                            </div>
                            <h3 class="mt-6 text-lg font-semibold">
                                Natural boundaries
                            </h3>
                            <p class="mt-3 text-sm leading-6 text-slate-400">
                                Organize secrets by organization, project, and
                                environment so production stays separate from
                                everywhere else.
                            </p>
                        </article>

                        <article
                            class="rounded-2xl border border-white/9 bg-[#0d1222] p-6 transition duration-300 hover:-translate-y-1 hover:border-cyan-300/20 motion-reduce:transform-none"
                        >
                            <div
                                class="flex size-11 items-center justify-center rounded-xl bg-cyan-400/10 text-cyan-300"
                            >
                                <LockKeyhole class="size-5" />
                            </div>
                            <h3 class="mt-6 text-lg font-semibold">
                                Least-privilege access
                            </h3>
                            <p class="mt-3 text-sm leading-6 text-slate-400">
                                Give people and service tokens the exact scope
                                they need—down to a single environment and
                                access level.
                            </p>
                        </article>

                        <article
                            class="rounded-2xl border border-white/9 bg-[#0d1222] p-6 transition duration-300 hover:-translate-y-1 hover:border-violet-300/20 motion-reduce:transform-none"
                        >
                            <div
                                class="flex size-11 items-center justify-center rounded-xl bg-violet-400/10 text-violet-300"
                            >
                                <ScrollText class="size-5" />
                            </div>
                            <h3 class="mt-6 text-lg font-semibold">
                                Accountable by default
                            </h3>
                            <p class="mt-3 text-sm leading-6 text-slate-400">
                                Follow secret changes, reveals, exports, and
                                access events through an immutable audit
                                history.
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <section
                class="mx-auto max-w-7xl px-5 py-24 sm:px-8 lg:px-10 lg:py-30"
            >
                <div
                    class="relative overflow-hidden rounded-3xl border border-indigo-300/15 bg-gradient-to-br from-indigo-500/18 via-[#11172a] to-cyan-500/12 px-6 py-14 text-center sm:px-12 sm:py-18"
                >
                    <div
                        class="pointer-events-none absolute top-0 left-1/2 -z-10 size-90 -translate-x-1/2 -translate-y-1/2 rounded-full bg-indigo-400/20 blur-3xl"
                    ></div>
                    <ShieldCheck class="mx-auto size-10 text-indigo-300" />
                    <h2
                        class="mx-auto mt-5 max-w-2xl text-3xl font-semibold tracking-tight text-balance sm:text-4xl"
                    >
                        Put every secret in its proper place.
                    </h2>
                    <p
                        class="mx-auto mt-4 max-w-xl text-base leading-7 text-slate-400"
                    >
                        One secure home for credentials, configuration, and the
                        automation that keeps your applications running.
                    </p>
                    <Link
                        href={appRoute}
                        class="group mt-8 inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-6 text-sm font-semibold text-[#0b1023] shadow-xl transition hover:-translate-y-0.5 hover:bg-indigo-50 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white motion-reduce:transform-none"
                    >
                        {appAction}
                        <ArrowRight
                            class="size-4 transition-transform group-hover:translate-x-0.5 motion-reduce:transform-none"
                        />
                    </Link>
                </div>
            </section>
        </main>

        <footer class="border-t border-white/7">
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-5 py-7 text-sm text-slate-500 sm:flex-row sm:px-8 lg:px-10"
            >
                <div class="flex items-center gap-2.5">
                    <AppLogoIcon class="size-6" />
                    <span class="font-medium text-slate-300">{appName}</span>
                </div>
                <p>Secrets belong in a strongbox, not in chat.</p>
            </div>
        </footer>
    </div>
</div>
