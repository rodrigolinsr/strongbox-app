<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import {
        CalendarClock,
        CalendarDays,
        Check,
        ChevronDown,
        Crown,
        Mail,
        ShieldCheck,
        Trash2,
        UserPlus,
        Users,
        X,
    } from 'lucide-svelte';
    import { toast } from 'svelte-sonner';
    import {
        destroy as revokeInvitation,
        store as sendInvitation,
    } from '@/actions/App/Http/Controllers/OrganisationInvitationController';
    import {
        destroy as removeMember,
        update as updateMember,
    } from '@/actions/App/Http/Controllers/OrganisationMemberController';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import type {
        Organization,
        OrganizationInvitation,
        OrganizationMember,
    } from '@/types';

    type OrganizationRole = 'owner' | 'member';

    let {
        organization,
        members = [],
        invitations = [],
        canManageMembers = false,
    }: {
        organization: Organization;
        members?: OrganizationMember[];
        invitations?: OrganizationInvitation[];
        canManageMembers?: boolean;
    } = $props();

    let manageDialogOpen = $state(false);
    let removeDialogOpen = $state(false);
    let revokeDialogOpen = $state(false);
    let activeMember = $state<OrganizationMember | null>(null);
    let activeInvitation = $state<OrganizationInvitation | null>(null);
    let selectedRole = $state<OrganizationRole>('member');

    const roleDetails: Record<
        OrganizationRole,
        { label: string; description: string; badge: string }
    > = {
        owner: {
            label: 'Owner',
            description:
                'Can manage the organization, members, and every project.',
            badge: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300',
        },
        member: {
            label: 'Member',
            description: 'Can access projects they have been added to.',
            badge: 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-500/20 dark:bg-blue-500/10 dark:text-blue-300',
        },
    };

    const ownerCount = $derived(
        members.filter((member) => member.role === 'owner').length,
    );
    const routeParameters = $derived({
        organisation: organization.id.toString(),
    });
    const activeMemberIsLastOwner = $derived(
        activeMember?.role === 'owner' && ownerCount === 1,
    );

    function initials(name: string): string {
        return name
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((part) => part[0])
            .join('')
            .toUpperCase();
    }

    function formatDate(value: string | undefined): string {
        if (!value) {
            return 'Date unavailable';
        }

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? value
            : new Intl.DateTimeFormat(undefined, {
                  day: 'numeric',
                  month: 'short',
                  year: 'numeric',
              }).format(date);
    }

    function openManageDialog(member: OrganizationMember): void {
        activeMember = member;
        selectedRole = member.role as OrganizationRole;
        manageDialogOpen = true;
    }

    function openRemoveDialog(): void {
        manageDialogOpen = false;
        removeDialogOpen = true;
    }

    function openRevokeDialog(invitation: OrganizationInvitation): void {
        activeInvitation = invitation;
        revokeDialogOpen = true;
    }

    function invitationSent(): void {
        toast.success('Invitation sent', {
            description: 'The invitation is valid for 72 hours.',
        });
    }

    function memberUpdated(): void {
        manageDialogOpen = false;
        toast.success('Organization role updated', {
            description: `${activeMember?.name ?? 'The member'} is now ${roleDetails[selectedRole].label.toLowerCase()}.`,
        });
    }

    function memberRemoved(): void {
        removeDialogOpen = false;
        toast.success('Member removed', {
            description: `${activeMember?.name ?? 'The member'} no longer has access to ${organization.name}.`,
        });
        activeMember = null;
    }

    function invitationRevoked(): void {
        revokeDialogOpen = false;
        toast.success('Invitation revoked', {
            description: `${activeInvitation?.email ?? 'The recipient'} can no longer use that invitation.`,
        });
        activeInvitation = null;
    }
</script>

<AppHead title="Members" />

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    <header
        class="flex flex-col gap-4 border-b pb-6 sm:flex-row sm:items-end sm:justify-between"
    >
        <div class="space-y-1.5">
            <p class="text-sm font-medium text-primary">Organization access</p>
            <h1 class="text-2xl font-semibold tracking-tight">Members</h1>
            <p class="max-w-2xl text-sm text-muted-foreground">
                Manage who belongs to {organization.name} and who can administer its
                workspace.
            </p>
        </div>
        <div class="flex flex-wrap gap-2 text-sm" aria-label="Member summary">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border bg-card px-3 py-1.5 text-muted-foreground"
            >
                <Users class="size-3.5" aria-hidden="true" />
                {members.length}
                {members.length === 1 ? 'person' : 'people'}
            </span>
            <span
                class="inline-flex items-center gap-1.5 rounded-full border bg-card px-3 py-1.5 text-muted-foreground"
            >
                <Crown class="size-3.5 text-amber-500" aria-hidden="true" />
                {ownerCount}
                {ownerCount === 1 ? 'owner' : 'owners'}
            </span>
            {#if canManageMembers && invitations.length}
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border bg-card px-3 py-1.5 text-muted-foreground"
                >
                    <Mail class="size-3.5 text-primary" aria-hidden="true" />
                    {invitations.length} pending
                </span>
            {/if}
        </div>
    </header>

    <div
        class={canManageMembers
            ? 'grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-8'
            : 'grid items-start gap-6'}
    >
        <div class="space-y-6">
            <section
                class="overflow-hidden rounded-2xl border bg-card shadow-sm"
                aria-labelledby="members-heading"
            >
                <div
                    class="flex items-center justify-between gap-4 border-b px-5 py-4 sm:px-6"
                >
                    <div>
                        <h2 id="members-heading" class="font-semibold">
                            People in this organization
                        </h2>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            Owners administer the workspace; members receive
                            project access separately.
                        </p>
                    </div>
                    <ShieldCheck
                        class="size-5 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                </div>

                {#if members.length}
                    <ul class="divide-y" aria-label="Organization members">
                        {#each members as member (member.id)}
                            {@const role =
                                roleDetails[member.role as OrganizationRole]}
                            <li
                                class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:px-6"
                            >
                                <div
                                    class="flex min-w-0 flex-1 items-center gap-3.5"
                                >
                                    <span
                                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-sm font-semibold text-primary"
                                        aria-hidden="true"
                                    >
                                        {initials(member.name)}
                                    </span>
                                    <div class="min-w-0">
                                        <div
                                            class="flex flex-wrap items-center gap-2"
                                        >
                                            <p class="truncate font-medium">
                                                {member.name}
                                            </p>
                                            {#if member.is_current_user}
                                                <span
                                                    class="rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-semibold text-primary"
                                                    >You</span
                                                >
                                            {/if}
                                        </div>
                                        <p
                                            class="truncate text-sm text-muted-foreground"
                                        >
                                            {member.email}
                                        </p>
                                        <p
                                            class="mt-1 flex items-center gap-1 text-xs text-muted-foreground"
                                        >
                                            <CalendarDays
                                                class="size-3"
                                                aria-hidden="true"
                                            />
                                            Joined {formatDate(
                                                member.joined_at,
                                            )}
                                        </p>
                                    </div>
                                </div>

                                <div
                                    class="flex items-center justify-between gap-3 sm:justify-end"
                                >
                                    <span
                                        class={`inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold ${role.badge}`}
                                    >
                                        {#if member.role === 'owner'}
                                            <Crown
                                                class="size-3"
                                                aria-hidden="true"
                                            />
                                        {:else}
                                            <ShieldCheck
                                                class="size-3"
                                                aria-hidden="true"
                                            />
                                        {/if}
                                        {role.label}
                                    </span>
                                    {#if canManageMembers}
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onclick={() =>
                                                openManageDialog(member)}
                                            aria-label={`Manage ${member.name}'s organization role`}
                                        >
                                            Manage
                                        </Button>
                                    {/if}
                                </div>
                            </li>
                        {/each}
                    </ul>
                {:else}
                    <div class="px-6 py-12 text-center">
                        <span
                            class="mx-auto flex size-11 items-center justify-center rounded-xl bg-muted"
                        >
                            <Users
                                class="size-5 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </span>
                        <p class="mt-3 font-medium">No members yet</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Invite someone to start building your team.
                        </p>
                    </div>
                {/if}
            </section>

            {#if canManageMembers}
                <section
                    class="overflow-hidden rounded-2xl border bg-card shadow-sm"
                    aria-labelledby="invitations-heading"
                >
                    <div
                        class="flex items-center justify-between gap-4 border-b px-5 py-4 sm:px-6"
                    >
                        <div>
                            <h2 id="invitations-heading" class="font-semibold">
                                Pending invitations
                            </h2>
                            <p class="mt-0.5 text-sm text-muted-foreground">
                                Invitations that have not yet been accepted.
                            </p>
                        </div>
                        <Mail
                            class="size-5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </div>

                    {#if invitations.length}
                        <ul class="divide-y" aria-label="Pending invitations">
                            {#each invitations as invitation (invitation.id)}
                                <li
                                    class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                                >
                                    <div class="min-w-0">
                                        <p class="truncate font-medium">
                                            {invitation.email}
                                        </p>
                                        <div
                                            class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground"
                                        >
                                            <span
                                                class="inline-flex items-center gap-1"
                                            >
                                                <CalendarDays
                                                    class="size-3"
                                                    aria-hidden="true"
                                                />
                                                Sent {formatDate(
                                                    invitation.created_at,
                                                )}
                                            </span>
                                            <span
                                                class="inline-flex items-center gap-1"
                                            >
                                                <CalendarClock
                                                    class="size-3"
                                                    aria-hidden="true"
                                                />
                                                Expires {formatDate(
                                                    invitation.expires_at,
                                                )}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span
                                            class={`rounded-full border px-2.5 py-1 text-xs font-semibold ${roleDetails[invitation.role as OrganizationRole].badge}`}
                                        >
                                            {roleDetails[
                                                invitation.role as OrganizationRole
                                            ].label}
                                        </span>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                            onclick={() =>
                                                openRevokeDialog(invitation)}
                                        >
                                            Revoke
                                        </Button>
                                    </div>
                                </li>
                            {/each}
                        </ul>
                    {:else}
                        <div class="px-6 py-9 text-center">
                            <p class="font-medium">No invitations waiting</p>
                            <p class="mt-1 text-sm text-muted-foreground">
                                New invitations will appear here until they are
                                accepted or expire.
                            </p>
                        </div>
                    {/if}
                </section>
            {/if}
        </div>

        {#if canManageMembers}
            <aside
                class="rounded-2xl border bg-card p-5 shadow-sm sm:p-6"
                aria-labelledby="invite-member-heading"
            >
                <div
                    class="flex size-10 items-center justify-center rounded-xl bg-primary/10"
                >
                    <UserPlus class="size-5 text-primary" aria-hidden="true" />
                </div>
                <h2 id="invite-member-heading" class="mt-4 font-semibold">
                    Invite a member
                </h2>
                <p class="mt-1 text-sm leading-relaxed text-muted-foreground">
                    Send a secure invitation that expires after 72 hours.
                </p>

                <Form
                    {...sendInvitation.form(routeParameters)}
                    resetOnSuccess
                    onSuccess={invitationSent}
                    options={{ preserveScroll: true }}
                    class="mt-5 space-y-4"
                >
                    {#snippet children({ errors, processing })}
                        <input type="hidden" name="send_mail" value="1" />
                        <div class="grid gap-2">
                            <Label for="invitation-email">Email address</Label>
                            <Input
                                id="invitation-email"
                                type="email"
                                name="email"
                                required
                                autocomplete="email"
                                placeholder="name@example.com"
                                aria-invalid={Boolean(errors.email)}
                                aria-describedby={errors.email
                                    ? 'invitation-email-error'
                                    : undefined}
                            />
                            <InputError
                                id="invitation-email-error"
                                message={errors.email}
                            />
                        </div>
                        <Button
                            type="submit"
                            disabled={processing}
                            class="w-full"
                        >
                            <Mail class="size-4" aria-hidden="true" />
                            {processing ? 'Sending…' : 'Send invitation'}
                        </Button>
                    {/snippet}
                </Form>

                <div class="mt-5 border-t pt-5">
                    <p
                        class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        Initial access
                    </p>
                    <div class="mt-3 flex gap-2.5">
                        <Check
                            class="mt-0.5 size-3.5 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            Invitations start with member access. An owner can
                            promote them after they join.
                        </p>
                    </div>
                </div>
            </aside>
        {/if}
    </div>
</main>

<Dialog bind:open={manageDialogOpen}>
    <DialogContent class="max-w-md p-0">
        {#if activeMember}
            {@const member = activeMember}
            <div class="flex items-start justify-between border-b px-6 py-5">
                <div>
                    <DialogTitle>Manage organization role</DialogTitle>
                    <DialogDescription class="mt-1">
                        Update what {member.name} can do in {organization.name}.
                    </DialogDescription>
                </div>
                <Button
                    variant="ghost"
                    size="icon"
                    class="-mt-2 -mr-2"
                    onclick={() => (manageDialogOpen = false)}
                    aria-label="Close"
                >
                    <X class="size-4" aria-hidden="true" />
                </Button>
            </div>

            <Form
                {...updateMember.form({
                    ...routeParameters,
                    user: member.id.toString(),
                })}
                onSuccess={memberUpdated}
                options={{ preserveScroll: true }}
                class="space-y-5 px-6 py-5"
            >
                {#snippet children({ errors, processing })}
                    <div
                        class="flex items-center gap-3 rounded-xl bg-muted/50 p-3"
                    >
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-background text-sm font-semibold text-primary shadow-sm"
                            aria-hidden="true"
                        >
                            {initials(member.name)}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">
                                {member.name}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                {member.email}
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="managed-organization-role">Role</Label>
                        <div class="relative">
                            <select
                                id="managed-organization-role"
                                name="role"
                                bind:value={selectedRole}
                                class="h-10 w-full appearance-none rounded-md border border-input bg-background px-3 pr-9 text-sm shadow-sm outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <option
                                    value="member"
                                    disabled={activeMemberIsLastOwner}
                                    >Member</option
                                >
                                <option value="owner">Owner</option>
                            </select>
                            <ChevronDown
                                class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </div>
                        <InputError message={errors.role} />
                        <p class="text-xs text-muted-foreground">
                            {activeMemberIsLastOwner
                                ? 'Promote another owner before changing this role.'
                                : roleDetails[selectedRole].description}
                        </p>
                    </div>

                    <DialogFooter
                        class="items-center justify-between gap-3 border-t pt-5 sm:justify-between"
                    >
                        <Button
                            type="button"
                            variant="ghost"
                            class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                            disabled={activeMemberIsLastOwner}
                            onclick={openRemoveDialog}
                        >
                            <Trash2 class="size-4" aria-hidden="true" />
                            Remove member
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Saving…' : 'Save changes'}
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>

<Dialog bind:open={removeDialogOpen}>
    <DialogContent class="max-w-md">
        {#if activeMember}
            {@const member = activeMember}
            <Form
                {...removeMember.form({
                    ...routeParameters,
                    user: member.id.toString(),
                })}
                onSuccess={memberRemoved}
                options={{ preserveScroll: true }}
                class="space-y-5"
            >
                {#snippet children({ processing })}
                    <div
                        class="flex size-11 items-center justify-center rounded-xl bg-destructive/10"
                    >
                        <Trash2
                            class="size-5 text-destructive"
                            aria-hidden="true"
                        />
                    </div>
                    <div class="space-y-2">
                        <DialogTitle>Remove organization member?</DialogTitle>
                        <DialogDescription>
                            {member.name} will lose access to {organization.name}
                            and its projects. This does not delete their account.
                        </DialogDescription>
                    </div>
                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (removeDialogOpen = false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={processing}
                        >
                            {processing ? 'Removing…' : 'Remove member'}
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>

<Dialog bind:open={revokeDialogOpen}>
    <DialogContent class="max-w-md">
        {#if activeInvitation}
            {@const invitation = activeInvitation}
            <Form
                {...revokeInvitation.form({
                    ...routeParameters,
                    invitation: invitation.id.toString(),
                })}
                onSuccess={invitationRevoked}
                options={{ preserveScroll: true }}
                class="space-y-5"
            >
                {#snippet children({ processing })}
                    <div
                        class="flex size-11 items-center justify-center rounded-xl bg-destructive/10"
                    >
                        <Mail
                            class="size-5 text-destructive"
                            aria-hidden="true"
                        />
                    </div>
                    <div class="space-y-2">
                        <DialogTitle>Revoke this invitation?</DialogTitle>
                        <DialogDescription>
                            The invitation sent to {invitation.email} will stop working
                            immediately.
                        </DialogDescription>
                    </div>
                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (revokeDialogOpen = false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={processing}
                        >
                            {processing ? 'Revoking…' : 'Revoke invitation'}
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
