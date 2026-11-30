<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { NavItem } from '@/types';

    let {
        context,
        title,
        label,
        items,
        back,
    }: {
        context: string;
        title: string;
        label: string;
        items: NavItem[];
        back?: { title: string; href: string };
    } = $props();
</script>

<section class="overflow-hidden rounded-2xl border bg-card shadow-sm">
    <header
        class="flex flex-col gap-3 border-b bg-linear-to-r from-primary/8 via-transparent to-transparent px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
    >
        <div class="min-w-0">
            <p
                class="text-xs font-semibold tracking-[0.16em] text-primary uppercase"
            >
                {context}
            </p>
            <h1 class="text-xl font-semibold tracking-tight break-words">
                {title}
            </h1>
        </div>
        {#if back}
            <Link
                href={back.href}
                class="text-sm font-medium text-muted-foreground hover:text-primary"
                >{back.title}</Link
            >
        {/if}
    </header>
    <nav class="flex overflow-x-auto px-2" aria-label={label}>
        {#each items as item (item.title)}
            <Link
                href={item.href}
                aria-current={item.isActive ? 'page' : undefined}
                class={`flex min-h-11 shrink-0 items-center gap-2 border-b-2 px-3 py-3 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset focus-visible:outline-none ${item.isActive ? 'border-primary text-primary' : 'border-transparent text-muted-foreground hover:text-foreground'}`}
            >
                {#if item.icon}<item.icon class="size-4" />{/if}
                {item.title}
            </Link>
        {/each}
    </nav>
</section>
