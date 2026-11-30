<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import type { NamedRecord } from '@/types/agents';

    let {
        label,
        secondary,
        statusLabel = 'Status',
        rows,
        href,
        identity,
        metadata,
        status,
        actions,
    }: {
        label: string;
        secondary: string;
        statusLabel?: string;
        rows: NamedRecord[];
        href: (id: string) => string;
        identity: Snippet<[string]>;
        metadata: Snippet<[string]>;
        status: Snippet<[string]>;
        actions: Snippet<[string]>;
    } = $props();
</script>

<section
    class="overflow-hidden rounded-2xl border bg-card shadow-sm"
    aria-label={`${label} directory`}
>
    <table class="w-full table-fixed text-left text-sm">
        <thead class="border-b bg-muted/40 text-muted-foreground">
            <tr>
                <th
                    scope="col"
                    class="w-[46%] px-4 py-2.5 font-medium sm:w-[47%] sm:px-5"
                    >{label}</th
                >
                <th
                    scope="col"
                    class="hidden px-3 py-2.5 font-medium sm:table-cell"
                    >{secondary}</th
                >
                <th scope="col" class="px-3 py-2.5 font-medium sm:w-36"
                    >{statusLabel}</th
                >
                <th scope="col" class="w-18 sm:w-24"
                    ><span class="sr-only">Details</span></th
                >
            </tr>
        </thead>
        <tbody class="divide-y">
            {#each rows as row (row.id)}
                <tr class="hover:bg-muted/40 focus-within:bg-muted/40">
                    <th
                        scope="row"
                        class="px-4 py-3 text-left font-normal sm:px-5"
                    >
                        <span class="flex min-h-8 min-w-0 items-center gap-3">
                            {@render identity(row.id)}
                            <Link
                                href={href(row.id)}
                                class="min-w-0 break-words font-semibold text-foreground outline-offset-4 hover:text-primary hover:underline hover:underline-offset-4"
                                >{row.name}</Link
                            >
                        </span>
                    </th>
                    <td
                        class="hidden px-3 py-3 text-muted-foreground sm:table-cell"
                        >{@render metadata(row.id)}</td
                    >
                    <td class="px-1.5 py-3 sm:px-3">{@render status(row.id)}</td
                    >
                    <td class="px-2 py-3 text-muted-foreground">
                        {@render actions(row.id)}
                    </td>
                </tr>
            {/each}
        </tbody>
    </table>
</section>
