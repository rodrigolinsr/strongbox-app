<script lang="ts">
    import { Dialog } from 'bits-ui';
    import X from 'lucide-svelte/icons/x';
    import type { Snippet } from 'svelte';
    import { Button } from '@/components/ui/button';

    let {
        title,
        description,
        close,
        children,
    }: {
        title: string;
        description?: string;
        close: () => void;
        children: Snippet;
    } = $props();
</script>

<Dialog.Root
    open={true}
    onOpenChange={(open) => {
        if (!open) {
            close();
        }
    }}
>
    <Dialog.Portal>
        <Dialog.Overlay
            class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm"
        />
        <Dialog.Content
            class="fixed top-1/2 left-1/2 z-50 flex max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg -translate-x-1/2 -translate-y-1/2 flex-col overflow-y-auto overscroll-contain rounded-2xl border bg-background shadow-2xl focus:outline-none"
        >
            <header
                class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b bg-muted/35 px-5 py-4 sm:px-6"
            >
                <div>
                    <Dialog.Title class="text-base font-semibold"
                        >{title}</Dialog.Title
                    >
                    {#if description}
                        <Dialog.Description
                            class="mt-1 text-sm text-muted-foreground"
                            >{description}</Dialog.Description
                        >
                    {/if}
                </div>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-10 shrink-0"
                    onclick={close}
                    aria-label="Close"
                >
                    <X class="size-5" aria-hidden="true" />
                </Button>
            </header>
            <div class="p-5 sm:p-6">
                {@render children()}
            </div>
        </Dialog.Content>
    </Dialog.Portal>
</Dialog.Root>
