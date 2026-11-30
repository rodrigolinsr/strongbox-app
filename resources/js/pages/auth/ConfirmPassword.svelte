<script module lang="ts">
    export const layout = {
        title: 'Confirm your password',
        description: 'This sensitive action needs one more identity check.',
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import { Button } from '@/components/ui/button';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { store } from '@/routes/password/confirm';
</script>

<AppHead title="Confirm password" />

<Form {...store.form()} resetOnError={['password']} class="flex flex-col gap-6">
    {#snippet children({ errors, processing })}
        <div
            class="rounded-xl border bg-muted/30 p-4 text-sm text-muted-foreground"
        >
            Confirm your current password before changing authentication or
            viewing recovery codes.
        </div>
        <div class="grid gap-2">
            <Label for="password">Password</Label>
            <PasswordInput
                id="password"
                name="password"
                required
                autofocus
                autocomplete="current-password"
                placeholder="Your password"
                aria-invalid={Boolean(errors.password)}
            />
            <InputError message={errors.password} />
        </div>
        <Button type="submit" class="w-full" disabled={processing}>
            {#if processing}<Spinner />{/if}
            Continue
        </Button>
    {/snippet}
</Form>
