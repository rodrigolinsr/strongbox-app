<script lang="ts">
    import { Dialog } from 'bits-ui';
    import BookOpen from 'lucide-svelte/icons/book-open';
    import X from 'lucide-svelte/icons/x';
    import type { Snippet } from 'svelte';
    import { Button } from '@/components/ui/button';

    let {
        label,
        title,
        description,
        children,
    }: {
        label: string;
        title: string;
        description: string;
        children: Snippet;
    } = $props();
</script>

<Dialog.Root>
    <Button asChild variant="outline">
        {#snippet children(props)}
            <Dialog.Trigger class={props.class}>
                <BookOpen class="size-4" aria-hidden="true" />
                {label}
            </Dialog.Trigger>
        {/snippet}
    </Button>

    <Dialog.Portal>
        <Dialog.Overlay class="fixed inset-0 z-50 bg-slate-950/60" />
        <Dialog.Content
            class="fixed top-1/2 left-1/2 z-50 max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-xl -translate-x-1/2 -translate-y-1/2 overflow-y-auto overscroll-contain rounded-2xl border bg-background p-5 shadow-2xl focus:outline-none sm:p-6"
        >
            <div class="flex items-start justify-between gap-3">
                <div>
                    <Dialog.Title class="text-lg font-semibold"
                        >{title}</Dialog.Title
                    >
                    <Dialog.Description
                        class="mt-1 text-sm text-muted-foreground"
                    >
                        {description}
                    </Dialog.Description>
                </div>
                <Button asChild variant="ghost" size="icon" class="shrink-0">
                    {#snippet children(props)}
                        <Dialog.Close
                            class={props.class}
                            aria-label="Close guide"
                        >
                            <X class="size-5" aria-hidden="true" />
                        </Dialog.Close>
                    {/snippet}
                </Button>
            </div>
            <div class="mt-5 space-y-4">
                {@render children()}
            </div>
        </Dialog.Content>
    </Dialog.Portal>
</Dialog.Root>
