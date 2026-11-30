<script module lang="ts">
    import { edit as editAppearance } from '@/routes/appearance';

    export const layout = {
        breadcrumbs: [{ title: 'Appearance settings', href: editAppearance() }],
    };
</script>

<script lang="ts">
    import Palette from 'lucide-svelte/icons/palette';
    import AppearanceTabs from '@/components/AppearanceTabs.svelte';
    import AppHead from '@/components/AppHead.svelte';
</script>

<AppHead title="Appearance settings" />

<header class="border-b pb-5">
    <p class="text-sm font-medium text-primary">Appearance</p>
    <h2 class="mt-1 text-xl font-semibold tracking-tight">Choose your theme</h2>
    <p class="mt-1 text-sm text-muted-foreground">
        Set how StrongBox looks in this browser.
    </p>
</header>

<section
    class="overflow-hidden rounded-2xl border bg-card shadow-sm"
    aria-labelledby="theme-heading"
>
    <div class="flex items-center gap-3 border-b px-5 py-4 sm:px-6">
        <span
            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
        >
            <Palette class="size-5" aria-hidden="true" />
        </span>
        <div>
            <h2 id="theme-heading" class="font-semibold">Interface theme</h2>
            <p class="mt-0.5 text-sm text-muted-foreground">
                Use a light theme, dark theme, or follow your device.
            </p>
        </div>
    </div>
    <div class="p-5 sm:p-6">
        <AppearanceTabs />
        <p class="mt-3 text-xs text-muted-foreground">
            This preference is saved on this device and takes effect
            immediately.
        </p>
    </div>
</section>
