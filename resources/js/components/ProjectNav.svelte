<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import Activity from 'lucide-svelte/icons/activity';
    import FolderKey from 'lucide-svelte/icons/folder-key';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import Settings from 'lucide-svelte/icons/settings';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import Users from 'lucide-svelte/icons/users';
    import WorkspaceNav from '@/components/WorkspaceNav.svelte';
    import type { Organization, Project } from '@/types';

    let {
        organization,
        project,
    }: { organization: Organization; project: Project } = $props();
    const baseUrl = $derived(
        `/organisations/${organization.id}/projects/${project.id}`,
    );
    const items = $derived([
        { title: 'Overview', href: baseUrl, icon: FolderKey },
        { title: 'Secrets', href: `${baseUrl}/environments`, icon: KeyRound },
        { title: 'Access', href: `${baseUrl}/members`, icon: Users },
        {
            title: 'Tokens',
            href: `${baseUrl}/service-tokens`,
            icon: ShieldCheck,
        },
        { title: 'Activity', href: `${baseUrl}/audit-log`, icon: Activity },
        { title: 'Settings', href: `${baseUrl}/settings`, icon: Settings },
    ]);

    const currentPath = $derived(page.url.split('?')[0]);

    function isActive(item: (typeof items)[number]): boolean {
        return item.title === 'Secrets'
            ? currentPath.startsWith(`${baseUrl}/environments`)
            : currentPath === item.href;
    }
</script>

<WorkspaceNav
    context="Project workspace"
    title={project.name}
    label="Project navigation"
    items={items.map((item) => ({ ...item, isActive: isActive(item) }))}
    back={{
        title: 'All projects',
        href: `/organisations/${organization.id}/projects`,
    }}
/>
