<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import Activity from 'lucide-svelte/icons/activity';
    import Bot from 'lucide-svelte/icons/bot';
    import FolderKey from 'lucide-svelte/icons/folder-key';
    import LayoutGrid from 'lucide-svelte/icons/layout-grid';
    import Settings from 'lucide-svelte/icons/settings';
    import Users from 'lucide-svelte/icons/users';
    import type { Snippet } from 'svelte';
    import AppLogo from '@/components/AppLogo.svelte';
    import NavMain from '@/components/NavMain.svelte';
    import NavUser from '@/components/NavUser.svelte';
    import OrganizationSwitcher from '@/components/OrganizationSwitcher.svelte';
    import {
        Sidebar,
        SidebarContent,
        SidebarFooter,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
    } from '@/components/ui/sidebar';
    import { toUrl } from '@/lib/utils';
    import { dashboard } from '@/routes';
    import { index as agents } from '@/routes/organisations/agents';
    import type { NavItem } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const currentOrganization = $derived(page.props.currentOrganization);
    const organizations = $derived(page.props.organizations ?? []);

    const mainNavItems = $derived<NavItem[]>([
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
        ...(currentOrganization
            ? [
                  {
                      title: 'Projects',
                      href: `/organisations/${currentOrganization.id}/projects`,
                      icon: FolderKey,
                  },
                  {
                      title: 'Agents',
                      href: agents({ organisation: currentOrganization.id }),
                      icon: Bot,
                  },
              ]
            : []),
        ...(currentOrganization
            ? [
                  {
                      title: 'Activity',
                      href: `/organisations/${currentOrganization.id}/audit-log`,
                      icon: Activity,
                  },
                  {
                      title: 'Members',
                      href: `/organisations/${currentOrganization.id}/members`,
                      icon: Users,
                  },
                  {
                      title: 'Organization settings',
                      href: `/organisations/${currentOrganization.id}/settings`,
                      icon: Settings,
                  },
              ]
            : []),
    ]);
</script>

<Sidebar collapsible="icon" variant="inset">
    <SidebarHeader>
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg" asChild>
                    {#snippet children(props)}
                        <Link
                            {...props}
                            href={toUrl(dashboard())}
                            class={props.class}
                        >
                            <AppLogo />
                        </Link>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarHeader>

    <SidebarContent>
        <OrganizationSwitcher {currentOrganization} {organizations} />
        <NavMain items={mainNavItems} />
    </SidebarContent>

    <SidebarFooter>
        <NavUser />
    </SidebarFooter>
</Sidebar>
{@render children?.()}
