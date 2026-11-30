<script lang="ts">
    import Copy from 'lucide-svelte/icons/copy';
    import { Button } from '@/components/ui/button';

    let { command }: { command: string } = $props();
    let copiedCommand = $state('');
    let failedCommand = $state('');

    async function copy(): Promise<void> {
        const example = command;

        try {
            await navigator.clipboard.writeText(example);
            copiedCommand = example;
            failedCommand = '';
        } catch {
            copiedCommand = '';
            failedCommand = example;
        }
    }
</script>

<div class="min-w-0 space-y-2">
    <pre
        class="rounded-md border bg-muted/60 p-3 text-xs whitespace-pre-wrap break-all"><code
            >{command}</code
        ></pre>
    <div class="flex flex-wrap items-center gap-2">
        <Button variant="outline" size="sm" onclick={copy}>
            <Copy class="size-3.5" aria-hidden="true" />
            Copy command
        </Button>
        <span role="status" class="text-xs text-muted-foreground">
            {#if failedCommand === command}
                Clipboard unavailable. Select the command to copy it.
            {:else if copiedCommand === command}
                Command copied.
            {/if}
        </span>
    </div>
</div>
