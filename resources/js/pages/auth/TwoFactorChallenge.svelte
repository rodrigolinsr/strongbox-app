<script module lang="ts">
    export const layout = {
        title: 'Two-factor verification',
        description: 'Enter the code from your authenticator app to continue.',
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import Smartphone from 'lucide-svelte/icons/smartphone';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { store } from '@/routes/two-factor/login';

    let usingRecoveryCode = $state(false);
</script>

<AppHead title="Two-factor verification" />

<Form
    {...store.form()}
    resetOnError={['code', 'recovery_code']}
    class="flex flex-col gap-6"
>
    {#snippet children({ errors, processing, reset })}
        <div class="flex items-center gap-3 rounded-xl border bg-muted/30 p-4">
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
            >
                {#if usingRecoveryCode}
                    <KeyRound class="size-5" aria-hidden="true" />
                {:else}
                    <Smartphone class="size-5" aria-hidden="true" />
                {/if}
            </span>
            <p class="text-sm text-muted-foreground">
                {usingRecoveryCode
                    ? 'Use one of the single-use recovery codes you saved during setup.'
                    : 'Open your authenticator app and enter the current six-digit code.'}
            </p>
        </div>

        {#if usingRecoveryCode}
            <div class="grid gap-2">
                <Label for="recovery_code">Recovery code</Label>
                <Input
                    id="recovery_code"
                    name="recovery_code"
                    required
                    autofocus
                    autocomplete="one-time-code"
                    placeholder="xxxx-xxxx-xxxx"
                    class="font-mono"
                    aria-invalid={Boolean(errors.recovery_code)}
                />
                <InputError message={errors.recovery_code} />
            </div>
        {:else}
            <div class="grid gap-2">
                <Label for="code">Authentication code</Label>
                <Input
                    id="code"
                    name="code"
                    required
                    autofocus
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    pattern="[0-9]*"
                    maxlength={6}
                    placeholder="000000"
                    class="text-center font-mono text-lg tracking-[0.35em]"
                    aria-invalid={Boolean(errors.code)}
                />
                <InputError message={errors.code} />
            </div>
        {/if}

        <Button type="submit" class="w-full" disabled={processing}>
            {#if processing}<Spinner />{/if}
            Verify and continue
        </Button>

        <Button
            type="button"
            variant="ghost"
            class="w-full"
            onclick={() => {
                reset();
                usingRecoveryCode = !usingRecoveryCode;
            }}
        >
            {usingRecoveryCode
                ? 'Use an authenticator code'
                : 'Use a recovery code'}
        </Button>
    {/snippet}
</Form>
