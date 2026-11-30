<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import Trash2 from 'lucide-svelte/icons/trash-2';
    import TriangleAlert from 'lucide-svelte/icons/triangle-alert';
    import X from 'lucide-svelte/icons/x';
    import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { Label } from '@/components/ui/label';

    let deleteDialogOpen = $state(false);
</script>

<section
    class="overflow-hidden rounded-2xl border border-destructive/25 bg-card shadow-sm"
    aria-labelledby="delete-account-heading"
>
    <div
        class="flex flex-col gap-4 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6"
    >
        <div class="flex items-start gap-3">
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-destructive/10 text-destructive"
            >
                <TriangleAlert class="size-5" aria-hidden="true" />
            </span>
            <div>
                <h2 id="delete-account-heading" class="font-semibold">
                    Delete account
                </h2>
                <p class="mt-1 max-w-xl text-sm text-muted-foreground">
                    Permanently remove your StrongBox identity and personal
                    access.
                </p>
            </div>
        </div>
        <Button
            variant="destructive"
            class="w-full shrink-0 sm:w-auto"
            onclick={() => (deleteDialogOpen = true)}
            data-test="delete-user-button"
        >
            <Trash2 class="size-4" aria-hidden="true" />
            Delete account
        </Button>
    </div>
</section>

<Dialog bind:open={deleteDialogOpen}>
    <DialogContent class="max-w-md p-0">
        <div class="flex items-start justify-between border-b px-6 py-5">
            <div>
                <DialogTitle>Delete your account?</DialogTitle>
                <DialogDescription class="mt-1">
                    This action is permanent and cannot be undone.
                </DialogDescription>
            </div>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                class="-mt-2 -mr-2"
                onclick={() => (deleteDialogOpen = false)}
                aria-label="Close"
            >
                <X class="size-4" aria-hidden="true" />
            </Button>
        </div>

        <Form {...ProfileController.destroy.form()} class="space-y-5 px-6 py-5">
            {#snippet children({ errors, processing })}
                <div
                    class="rounded-xl border border-destructive/20 bg-destructive/5 p-4 text-sm"
                >
                    <p class="font-medium text-destructive">
                        Your personal access will be removed
                    </p>
                    <p class="mt-1 leading-relaxed text-muted-foreground">
                        Personal API tokens will be revoked. Organizations need
                        another owner before your account can be deleted.
                    </p>
                </div>

                <InputError message={errors.account} />

                <div class="grid gap-2">
                    <Label for="delete-account-password"
                        >Confirm with your password</Label
                    >
                    <PasswordInput
                        id="delete-account-password"
                        name="password"
                        autocomplete="current-password"
                        placeholder="Current password"
                        aria-invalid={Boolean(errors.password)}
                    />
                    <InputError message={errors.password} />
                </div>

                <DialogFooter class="gap-2 border-t pt-5">
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (deleteDialogOpen = false)}
                    >
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        variant="destructive"
                        disabled={processing}
                        data-test="confirm-delete-user-button"
                    >
                        <Trash2 class="size-4" aria-hidden="true" />
                        {processing ? 'Deleting…' : 'Delete permanently'}
                    </Button>
                </DialogFooter>
            {/snippet}
        </Form>
    </DialogContent>
</Dialog>
