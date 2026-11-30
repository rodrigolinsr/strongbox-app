<script lang="ts">
    import { themeState } from '@/lib/theme.svelte';
    import { Toaster as SonnerPrimitive, type ToasterProps } from 'svelte-sonner';

    let { ...restProps }: ToasterProps = $props();

    const { appearance } = themeState();
</script>

<SonnerPrimitive
    theme={appearance.value}
    class="toaster group"
    position="top-right"
    richColors
    closeButton
    duration={4500}
    gap={10}
    offset="20px"
    toastOptions={{
        classes: {
            toast: '!rounded-xl !px-4 !py-3.5 !shadow-xl',
            title: '!font-semibold !tracking-tight',
            description: '!text-sm !opacity-80',
            closeButton:
                '!border-border !bg-background !text-muted-foreground hover:!text-foreground',
            success: '!border-emerald-500/30',
            error: '!border-destructive/30',
            info: '!border-primary/30',
            warning: '!border-amber-500/30',
        },
    }}
    style="--normal-bg: var(--popover); --normal-text: var(--popover-foreground); --normal-border: var(--border);"
    {...restProps}
/>
