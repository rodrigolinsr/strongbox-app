<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Building2 from 'lucide-svelte/icons/building-2';
    import ChevronsUpDown from 'lucide-svelte/icons/chevrons-up-down';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from '@/components/ui/dropdown-menu';
    import {
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
    } from '@/components/ui/sidebar';
    import type { Organization } from '@/types';

    let {
        currentOrganization,
        organizations = [],
    }: {
        currentOrganization?: Organization;
        organizations?: Organization[];
    } = $props();
</script>

{#if currentOrganization}
    <SidebarMenu>
        <SidebarMenuItem>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    {#snippet children(props)}
                        <SidebarMenuButton
                            size="lg"
                            aria-label="Switch organization. Current organization: {currentOrganization.name}"
                            onclick={props.onclick}
                            aria-expanded={props['aria-expanded']}
                            data-state={props['data-state']}
                        >
                            <Building2 class="size-4" aria-hidden="true" />
                            <span class="min-w-0 flex-1 truncate text-left"
                                >{currentOrganization.name}</span
                            >
                            <ChevronsUpDown class="size-4" aria-hidden="true" />
                        </SidebarMenuButton>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    class="min-w-56"
                    align="start"
                    side="bottom"
                >
                    <DropdownMenuLabel>Organizations</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    {#each organizations as organization (organization.id)}
                        <DropdownMenuItem asChild>
                            {#snippet children(props)}
                                <Link
                                    href={`/organisations/${organization.id}/switch`}
                                    method="post"
                                    class={props.class}
                                    onclick={props.onClick}
                                >
                                    <span class="min-w-0 flex-1 truncate"
                                        >{organization.name}</span
                                    >
                                    {#if organization.id === currentOrganization.id}
                                        <span
                                            class="text-xs text-muted-foreground"
                                            >Current</span
                                        >
                                    {/if}
                                </Link>
                            {/snippet}
                        </DropdownMenuItem>
                    {/each}
                </DropdownMenuContent>
            </DropdownMenu>
        </SidebarMenuItem>
    </SidebarMenu>
{/if}
