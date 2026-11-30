<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { NavItem } from '@/types';

    let {
        title,
        description,
        icon: Icon,
        children,
    }: {
        title: string;
        description: string;
        icon: NonNullable<NavItem['icon']>;
        children: Snippet;
    } = $props();
    const headingId = $props.id();
</script>

<section
    class="min-w-0 overflow-hidden rounded-2xl border bg-card shadow-sm"
    aria-labelledby={headingId}
>
    <div class="flex items-start gap-3 border-b bg-muted/25 px-5 py-4">
        <div
            class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary"
        >
            <Icon class="size-5" />
        </div>
        <div>
            <h3 id={headingId} class="font-semibold">{title}</h3>
            <p class="mt-1 text-sm text-muted-foreground">{description}</p>
        </div>
    </div>
    <div class="p-5">
        {@render children()}
    </div>
</section>
