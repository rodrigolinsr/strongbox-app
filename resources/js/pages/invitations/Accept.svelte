<script module lang="ts">
    export const layout = {
        title: 'Join organization',
        description: 'Review the invitation before continuing.',
    };
</script>

<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
    import { Button } from '@/components/ui/button';
    import { login } from '@/routes';
    import type { Organization } from '@/types';

    let {
        invitation,
        status,
    }: {
        invitation?: {
            token: string;
            email: string;
            role: string;
            organization: Organization;
        };
        status?: 'expired' | 'invalid' | 'accepted';
    } = $props();
</script>

<AppHead title="Organization invitation" />

{#if invitation && !status}
    <div class="space-y-6 text-center">
        <div class="space-y-2">
            <h1 class="text-xl font-semibold">
                Join {invitation.organization.name}
            </h1>
            <p class="text-sm text-muted-foreground">
                You were invited as a {invitation.role} using {invitation.email}.
            </p>
        </div>
        <Form action="/organisation-invitations/accept" method="post">
            {#snippet children({ errors, processing })}
                <input type="hidden" name="token" value={invitation.token} />
                <div class="grid gap-3 text-left">
                    <label
                        class="grid gap-1 text-sm font-medium"
                        for="invite-name"
                        >Name
                        <input
                            id="invite-name"
                            name="name"
                            required
                            class="rounded-md border bg-background px-3 py-2"
                        />
                    </label>
                    {#if errors.name}<p class="text-sm text-destructive">
                            {errors.name}
                        </p>{/if}
                    <label
                        class="grid gap-1 text-sm font-medium"
                        for="invite-password"
                        >Password
                        <input
                            id="invite-password"
                            type="password"
                            name="password"
                            required
                            autocomplete="new-password"
                            class="rounded-md border bg-background px-3 py-2"
                        />
                    </label>
                    <label
                        class="grid gap-1 text-sm font-medium"
                        for="invite-password-confirmation"
                        >Confirm password
                        <input
                            id="invite-password-confirmation"
                            type="password"
                            name="password_confirmation"
                            required
                            autocomplete="new-password"
                            class="rounded-md border bg-background px-3 py-2"
                        />
                    </label>
                    {#if errors.password}<p class="text-sm text-destructive">
                            {errors.password}
                        </p>{/if}
                </div>
                <Button type="submit" class="w-full" disabled={processing}
                    >{processing ? 'Joining…' : 'Accept invitation'}</Button
                >
            {/snippet}
        </Form>
    </div>
{:else}
    <div class="space-y-6">
        <Alert variant="destructive"
            ><AlertTitle>Invitation unavailable</AlertTitle><AlertDescription
                >{status === 'expired'
                    ? 'This invitation has expired. Ask an organization owner to send a new one.'
                    : 'This invitation is invalid or has already been used.'}</AlertDescription
            ></Alert
        >
        <Button variant="outline" class="w-full" asChild
            >{#snippet children(props)}<Link href={login()} class={props.class}
                    >Go to login</Link
                >{/snippet}</Button
        >
    </div>
{/if}
