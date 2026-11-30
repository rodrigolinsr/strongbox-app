<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import Check from 'lucide-svelte/icons/check';
    import Clock3 from 'lucide-svelte/icons/clock-3';
    import Copy from 'lucide-svelte/icons/copy';
    import Download from 'lucide-svelte/icons/download';
    import Eye from 'lucide-svelte/icons/eye';
    import EyeOff from 'lucide-svelte/icons/eye-off';
    import FileUp from 'lucide-svelte/icons/file-up';
    import History from 'lucide-svelte/icons/history';
    import KeyRound from 'lucide-svelte/icons/key-round';
    import LockKeyhole from 'lucide-svelte/icons/lock-keyhole';
    import Pencil from 'lucide-svelte/icons/pencil';
    import Plus from 'lucide-svelte/icons/plus';
    import Search from 'lucide-svelte/icons/search';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import Trash2 from 'lucide-svelte/icons/trash-2';
    import X from 'lucide-svelte/icons/x';
    import { onMount } from 'svelte';
    import { toast } from 'svelte-sonner';
    import {
        destroy as destroySecret,
        destroyMany,
    } from '@/actions/App/Http/Controllers/SecretController';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import ProjectNav from '@/components/ProjectNav.svelte';
    import SecretApiGuide from '@/components/SecretApiGuide.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { index as serviceTokens } from '@/routes/organisations/projects/service-tokens';
    import type {
        Environment,
        Organization,
        Project,
        ProjectSecret,
    } from '@/types';

    let {
        organization,
        project,
        environment,
        secrets = [],
        canManageSecrets = false,
    }: {
        organization: Organization;
        project: Project;
        environment: Environment;
        secrets?: ProjectSecret[];
        canManageSecrets?: boolean;
    } = $props();

    const baseUrl = $derived(
        `/organisations/${organization.id}/projects/${project.id}/environments/${environment.id}/secrets`,
    );
    const routeParameters = $derived({
        organisation: String(organization.id),
        project: String(project.id),
        environment: String(environment.id),
    });
    let query = $state('');
    let editingSecret = $state<ProjectSecret | null>(null);
    let editor = $state<HTMLDialogElement>();
    let copiedSecretId = $state<string | number | null>(null);
    let importer = $state<HTMLDialogElement>();
    let historyDialog = $state<HTMLDialogElement>();
    let deleteDialog = $state<HTMLDialogElement>();
    let history = $state<
        Array<{
            id: string;
            action: string;
            actor: string;
            change_note?: string;
            created_at: string;
        }>
    >([]);
    let historyKey = $state('');
    let showEditorValue = $state(false);
    let exporting = $state(false);
    let exposedSecrets = $state<Record<string, string>>({});
    let selectedSecretIds = $state<string[]>([]);
    let pendingDeletion = $state<ProjectSecret[]>([]);

    const visibleSecrets = $derived(
        secrets.filter((secret) =>
            `${secret.key} ${secret.description ?? ''}`
                .toLocaleLowerCase()
                .includes(query.toLocaleLowerCase()),
        ),
    );
    const allVisibleSecretsSelected = $derived(
        visibleSecrets.length > 0 &&
            visibleSecrets.every((secret) =>
                selectedSecretIds.includes(String(secret.id)),
            ),
    );
    const deleteForm = $derived(
        pendingDeletion.length === 1
            ? destroySecret.form({
                  ...routeParameters,
                  secret: String(pendingDeletion[0].id),
              })
            : destroyMany.form(routeParameters),
    );

    $effect(() => {
        if (editingSecret !== null) {
            editor?.showModal();
        } else if (editor?.open) {
            editor.close();
        }
    });

    function closeEditor(): void {
        editingSecret = null;
        showEditorValue = false;
    }

    function savedSecret(): void {
        closeEditor();
        toast.success('Secret saved', {
            description: 'Your encrypted configuration has been updated.',
        });
    }

    function importedSecrets(): void {
        importer?.close();
        toast.success('Secrets imported', {
            description: `The ${environment.name} environment is now up to date.`,
        });
    }

    function isSecretSelected(secret: ProjectSecret): boolean {
        return selectedSecretIds.includes(String(secret.id));
    }

    function toggleSecretSelection(secret: ProjectSecret): void {
        const secretId = String(secret.id);

        selectedSecretIds = selectedSecretIds.includes(secretId)
            ? selectedSecretIds.filter((id) => id !== secretId)
            : [...selectedSecretIds, secretId];
    }

    function toggleVisibleSecrets(): void {
        const visibleSecretIds = visibleSecrets.map((secret) =>
            String(secret.id),
        );

        if (allVisibleSecretsSelected) {
            selectedSecretIds = selectedSecretIds.filter(
                (id) => !visibleSecretIds.includes(id),
            );

            return;
        }

        selectedSecretIds = [
            ...new Set([...selectedSecretIds, ...visibleSecretIds]),
        ];
    }

    function confirmDeletion(targets: ProjectSecret[]): void {
        pendingDeletion = targets;
        maskSecrets();
        deleteDialog?.showModal();
    }

    function confirmSelectedDeletion(): void {
        confirmDeletion(
            secrets.filter((secret) =>
                selectedSecretIds.includes(String(secret.id)),
            ),
        );
    }

    function closeDeleteDialog(): void {
        deleteDialog?.close();
        pendingDeletion = [];
    }

    function deletedSecrets(): void {
        const deletedCount = pendingDeletion.length;

        closeDeleteDialog();
        selectedSecretIds = [];
        toast.success(
            deletedCount === 1 ? 'Secret deleted' : 'Secrets deleted',
            {
                description:
                    deletedCount === 1
                        ? 'The secret and its version history were removed.'
                        : `${deletedCount} secrets and their version histories were removed.`,
            },
        );
    }

    async function requestJson<T>(url: string, method = 'GET'): Promise<T> {
        const csrfToken = decodeURIComponent(
            document.cookie
                .split('; ')
                .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
                ?.split('=')[1] ?? '',
        );
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(csrfToken ? { 'X-XSRF-TOKEN': csrfToken } : {}),
            },
        });

        if (!response.ok) {
            throw new Error('Request failed.');
        }

        return response.json() as Promise<T>;
    }

    async function loadImportFile(event: Event): Promise<void> {
        const input = event.currentTarget as HTMLInputElement;
        const contents = await input.files?.[0]?.text();
        const target =
            importer?.querySelector<HTMLInputElement>('[name="contents"]');

        if (contents && target) {
            target.value = contents;
        }
    }

    function maskSecrets(): void {
        exposedSecrets = {};
    }

    function formatDateTime(value: string): string {
        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? value
            : new Intl.DateTimeFormat(undefined, {
                  dateStyle: 'medium',
                  timeStyle: 'short',
              }).format(date);
    }

    function formatAction(value: string): string {
        const action = value.replaceAll('_', ' ');

        return action.charAt(0).toLocaleUpperCase() + action.slice(1);
    }

    async function reveal(secret: ProjectSecret): Promise<void> {
        const response = await requestJson<{ data: { value: string } }>(
            `${baseUrl}/${secret.id}/reveal`,
            'POST',
        );

        exposedSecrets = {
            ...exposedSecrets,
            [String(secret.id)]: response.data.value,
        };
    }

    async function copy(secret: ProjectSecret): Promise<void> {
        let value = exposedSecrets[String(secret.id)];

        if (!value) {
            const response = await requestJson<{ data: { value: string } }>(
                `${baseUrl}/${secret.id}/reveal`,
                'POST',
            );
            value = response.data.value;
            exposedSecrets = { ...exposedSecrets, [String(secret.id)]: value };
        }

        await navigator.clipboard.writeText(value);
        maskSecrets();
        void requestJson(`${baseUrl}/${secret.id}/copy-event`, 'POST');
        copiedSecretId = secret.id;
        window.setTimeout(() => (copiedSecretId = null), 2_000);
    }

    async function showHistory(secret: ProjectSecret): Promise<void> {
        const response = await requestJson<{ data: typeof history }>(
            `${baseUrl}/${secret.id}/history`,
        );

        history = response.data;
        historyKey = secret.key;
        historyDialog?.showModal();
    }

    async function exportSecrets(): Promise<void> {
        exporting = true;

        try {
            const response = await fetch(`${baseUrl}/export?format=dotenv`, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'text/plain',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error('Export failed.');
            }

            const disposition = response.headers.get('Content-Disposition');
            const filename =
                disposition?.match(/filename="?([^";]+)"?/i)?.[1] ??
                `${environment.name.toLocaleLowerCase().replaceAll(' ', '-')}.env`;
            const downloadUrl = URL.createObjectURL(await response.blob());
            const download = document.createElement('a');

            download.href = downloadUrl;
            download.download = filename;
            document.body.append(download);
            download.click();
            download.remove();
            URL.revokeObjectURL(downloadUrl);

            toast.success('Secrets exported', {
                description: `${filename} has been downloaded securely.`,
            });
        } catch {
            toast.error('Export failed', {
                description: 'The secrets file could not be downloaded.',
            });
        } finally {
            exporting = false;
        }
    }

    onMount(() => {
        const interval = window.setInterval(maskSecrets, 30_000);
        const onVisibilityChange = () => {
            if (document.hidden) {
                maskSecrets();
            }
        };

        document.addEventListener('visibilitychange', onVisibilityChange);

        return () => {
            window.clearInterval(interval);
            document.removeEventListener(
                'visibilitychange',
                onVisibilityChange,
            );
        };
    });
</script>

<AppHead title={`${environment.name} secrets`} />

<main class="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
    <ProjectNav {organization} {project} />
    <header
        class="relative overflow-hidden rounded-2xl border bg-card px-5 py-6 shadow-sm sm:px-7"
    >
        <div
            class="pointer-events-none absolute -top-24 -right-20 size-56 rounded-full bg-primary/10 blur-3xl"
        ></div>
        <div
            class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between"
        >
            <div class="flex items-start gap-4">
                <div
                    class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary ring-1 ring-primary/15"
                >
                    <KeyRound class="size-5" />
                </div>
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge variant="secondary">{environment.name}</Badge>
                        <span class="text-xs font-medium text-muted-foreground"
                            >Environment</span
                        >
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1 class="text-2xl font-semibold tracking-tight">
                                Secrets
                            </h1>
                            <Badge variant="outline"
                                >{secrets.length}
                                {secrets.length === 1
                                    ? 'secret'
                                    : 'secrets'}</Badge
                            >
                        </div>
                        <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                            Secure configuration for the {environment.name}
                            environment.
                        </p>
                    </div>
                </div>
            </div>
            <div class="flex w-full flex-wrap gap-2 lg:w-auto">
                <SecretApiGuide
                    environments={[environment]}
                    tokensUrl={serviceTokens.url({
                        organisation: routeParameters.organisation,
                        project: routeParameters.project,
                    })}
                />
                {#if canManageSecrets}
                    <Button
                        variant="outline"
                        onclick={() => importer?.showModal()}
                    >
                        <FileUp class="size-4" /> Import
                    </Button>
                    <Button
                        variant="outline"
                        onclick={exportSecrets}
                        disabled={exporting}
                    >
                        <Download class="size-4" />
                        {exporting ? 'Exporting…' : 'Export'}
                    </Button>
                    <Button
                        onclick={() => (editingSecret = { id: 'new', key: '' })}
                    >
                        <Plus class="size-4" /> Add secret
                    </Button>
                {/if}
            </div>
        </div>
        <div
            class="relative mt-5 flex items-start gap-2.5 rounded-xl border border-emerald-500/15 bg-emerald-500/5 px-3.5 py-3 text-sm text-muted-foreground"
        >
            <ShieldCheck
                class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
            />
            <p>
                Revealed values are only shown temporarily. They re-mask after
                30 seconds or as soon as this tab is hidden.
            </p>
        </div>
    </header>

    <section
        class="overflow-hidden rounded-2xl border bg-card shadow-sm"
        aria-label="Secrets in {environment.name}"
    >
        <div
            class="flex flex-col gap-3 border-b bg-muted/20 p-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="relative w-full sm:max-w-sm">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    bind:value={query}
                    class="bg-background pl-9"
                    type="search"
                    placeholder="Search keys and descriptions"
                    aria-label="Search secrets"
                />
            </div>
            <div class="flex items-center justify-between gap-3 sm:justify-end">
                <p
                    class="text-xs font-medium text-muted-foreground"
                    aria-live="polite"
                >
                    Showing {visibleSecrets.length} of {secrets.length}
                </p>
                {#if canManageSecrets && visibleSecrets.length > 0}
                    <Button
                        variant="ghost"
                        size="sm"
                        class="md:hidden"
                        onclick={toggleVisibleSecrets}
                    >
                        {allVisibleSecretsSelected
                            ? 'Clear visible'
                            : 'Select visible'}
                    </Button>
                {/if}
            </div>
        </div>
        {#if canManageSecrets && selectedSecretIds.length > 0}
            <div
                class="flex flex-col gap-3 border-b border-primary/15 bg-primary/5 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                aria-live="polite"
            >
                <div class="flex items-center gap-2.5">
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <Check class="size-4" />
                    </div>
                    <p class="text-sm font-medium">
                        {selectedSecretIds.length}
                        {selectedSecretIds.length === 1
                            ? 'secret selected'
                            : 'secrets selected'}
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Button
                        variant="ghost"
                        size="sm"
                        onclick={() => (selectedSecretIds = [])}>Clear</Button
                    >
                    <Button
                        variant="destructive"
                        size="sm"
                        onclick={confirmSelectedDeletion}
                    >
                        <Trash2 class="size-4" /> Delete selected
                    </Button>
                </div>
            </div>
        {/if}

        <div class="hidden overflow-x-auto md:block">
            <table class="w-full min-w-170 text-left text-sm">
                <thead class="border-b bg-muted/40 text-muted-foreground">
                    <tr>
                        {#if canManageSecrets}
                            <th class="w-12 px-5 py-3">
                                <Checkbox
                                    checked={allVisibleSecretsSelected}
                                    onclick={toggleVisibleSecrets}
                                    aria-label="Select all visible secrets"
                                />
                            </th>
                        {/if}
                        <th
                            class="px-5 py-3 text-xs font-semibold tracking-wide uppercase"
                            >Secret</th
                        >
                        <th
                            class="px-5 py-3 text-xs font-semibold tracking-wide uppercase"
                            >Value</th
                        >
                        <th
                            class="px-5 py-3 text-xs font-semibold tracking-wide uppercase"
                            >Last updated</th
                        >
                        <th
                            class="px-5 py-3 text-right text-xs font-semibold tracking-wide uppercase"
                            ><span class="sr-only">Actions</span></th
                        >
                    </tr>
                </thead>
                <tbody class="divide-y">
                    {#each visibleSecrets as secret (secret.id)}
                        {@const value = exposedSecrets[String(secret.id)]}
                        <tr
                            class="transition-colors hover:bg-muted/25 {isSecretSelected(
                                secret,
                            )
                                ? 'bg-primary/5'
                                : ''}"
                        >
                            {#if canManageSecrets}
                                <td class="px-5 py-4 align-middle">
                                    <Checkbox
                                        checked={isSecretSelected(secret)}
                                        onclick={() =>
                                            toggleSecretSelection(secret)}
                                        aria-label="Select {secret.key}"
                                    />
                                </td>
                            {/if}
                            <td class="px-5 py-4 align-middle">
                                <div class="flex min-w-0 items-start gap-3">
                                    <div
                                        class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/8 text-primary"
                                    >
                                        <KeyRound class="size-3.5" />
                                    </div>
                                    <div class="min-w-0">
                                        <div
                                            class="flex flex-wrap items-center gap-2"
                                        >
                                            <p class="font-mono font-semibold">
                                                {secret.key}
                                            </p>
                                            {#if secret.current_version}
                                                <Badge
                                                    variant="secondary"
                                                    class="px-1.5 py-0 font-mono text-[10px]"
                                                    >v{secret.current_version}</Badge
                                                >
                                            {/if}
                                        </div>
                                        <p
                                            class="mt-1 max-w-xs truncate text-xs text-muted-foreground"
                                        >
                                            {secret.description ??
                                                'No description added'}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 align-middle">
                                <div class="flex max-w-xs items-center gap-2">
                                    <LockKeyhole
                                        class="size-3.5 shrink-0 {value
                                            ? 'text-emerald-600 dark:text-emerald-400'
                                            : 'text-muted-foreground'}"
                                    />
                                    <code
                                        class="block min-w-0 flex-1 truncate rounded-md border px-2.5 py-1.5 font-mono text-xs {value
                                            ? 'border-emerald-500/20 bg-emerald-500/8 text-foreground'
                                            : 'border-transparent bg-muted text-muted-foreground'}"
                                        >{value ?? '••••••••••••••••'}</code
                                    >
                                </div>
                            </td>
                            <td class="px-5 py-4 align-middle">
                                <div class="flex items-start gap-2">
                                    <Clock3
                                        class="mt-0.5 size-3.5 shrink-0 text-muted-foreground"
                                    />
                                    <div>
                                        {#if secret.updated_at}
                                            <time
                                                datetime={secret.updated_at}
                                                class="text-xs font-medium"
                                                >{formatDateTime(
                                                    secret.updated_at,
                                                )}</time
                                            >
                                        {:else}
                                            <span
                                                class="text-xs text-muted-foreground"
                                                >Not recorded</span
                                            >
                                        {/if}
                                        {#if secret.updated_by}
                                            <span
                                                class="block text-xs text-muted-foreground"
                                                >by {secret.updated_by}</span
                                            >
                                        {/if}
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 align-middle">
                                <div
                                    class="ml-auto flex w-fit items-center gap-0.5 rounded-lg border bg-background p-0.5 shadow-xs"
                                >
                                    {#if value}
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            onclick={() => maskSecrets()}
                                            aria-label="Mask {secret.key}"
                                            ><EyeOff class="size-4" /></Button
                                        >
                                    {:else}
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            onclick={() => reveal(secret)}
                                            aria-label="Reveal {secret.key}"
                                            ><Eye class="size-4" /></Button
                                        >
                                    {/if}
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        onclick={() => copy(secret)}
                                        aria-label="Copy {secret.key}"
                                    >
                                        {#if copiedSecretId === secret.id}<Check
                                                class="size-4"
                                            />{:else}<Copy
                                                class="size-4"
                                            />{/if}
                                    </Button>
                                    {#if canManageSecrets}<Button
                                            variant="ghost"
                                            size="icon"
                                            onclick={() =>
                                                (editingSecret = secret)}
                                            aria-label="Edit {secret.key}"
                                            ><Pencil class="size-4" /></Button
                                        >{/if}
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        onclick={() => showHistory(secret)}
                                        aria-label="View history for {secret.key}"
                                        ><History class="size-4" /></Button
                                    >
                                    {#if canManageSecrets}
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                            onclick={() =>
                                                confirmDeletion([secret])}
                                            aria-label="Delete {secret.key}"
                                            ><Trash2 class="size-4" /></Button
                                        >
                                    {/if}
                                </div>
                            </td>
                        </tr>
                    {:else}
                        <tr>
                            <td
                                colspan={canManageSecrets ? 5 : 4}
                                class="px-5 py-14 text-center"
                            >
                                <div
                                    class="mx-auto flex max-w-sm flex-col items-center"
                                >
                                    <div
                                        class="mb-3 flex size-11 items-center justify-center rounded-xl {secrets.length ===
                                        0
                                            ? 'bg-primary/10 text-primary'
                                            : 'bg-muted text-muted-foreground'}"
                                    >
                                        {#if secrets.length === 0}
                                            <KeyRound class="size-5" />
                                        {:else}
                                            <Search class="size-5" />
                                        {/if}
                                    </div>
                                    <p class="font-medium">
                                        {secrets.length === 0
                                            ? `No secrets in ${environment.name} yet`
                                            : 'No matching secrets'}
                                    </p>
                                    <p
                                        class="mt-1 text-sm text-muted-foreground"
                                    >
                                        {secrets.length === 0
                                            ? 'Add your first encrypted value or import an existing .env file.'
                                            : 'Try another key or description.'}
                                    </p>
                                    {#if secrets.length === 0 && canManageSecrets}
                                        <Button
                                            class="mt-4"
                                            onclick={() =>
                                                (editingSecret = {
                                                    id: 'new',
                                                    key: '',
                                                })}
                                        >
                                            <Plus class="size-4" /> Add first secret
                                        </Button>
                                    {:else if secrets.length > 0}
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="mt-2"
                                            onclick={() => (query = '')}
                                            >Clear search</Button
                                        >
                                    {/if}
                                </div>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        <div class="divide-y md:hidden">
            {#each visibleSecrets as secret (secret.id)}
                {@const value = exposedSecrets[String(secret.id)]}
                <article
                    class="space-y-4 p-4 {isSecretSelected(secret)
                        ? 'bg-primary/5'
                        : ''}"
                >
                    <div class="flex items-start gap-3">
                        {#if canManageSecrets}
                            <Checkbox
                                checked={isSecretSelected(secret)}
                                class="mt-2.5"
                                onclick={() => toggleSecretSelection(secret)}
                                aria-label="Select {secret.key}"
                            />
                        {/if}
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/8 text-primary"
                        >
                            <KeyRound class="size-4" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="break-all font-mono font-semibold">
                                    {secret.key}
                                </h2>
                                {#if secret.current_version}
                                    <Badge
                                        variant="secondary"
                                        class="px-1.5 py-0 font-mono text-[10px]"
                                        >v{secret.current_version}</Badge
                                    >
                                {/if}
                            </div>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {secret.description ?? 'No description added'}
                            </p>
                        </div>
                    </div>
                    <div
                        class="flex items-center gap-2 rounded-lg border px-3 py-2.5 {value
                            ? 'border-emerald-500/20 bg-emerald-500/8'
                            : 'bg-muted/60'}"
                    >
                        <LockKeyhole
                            class="size-3.5 shrink-0 {value
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : 'text-muted-foreground'}"
                        />
                        <code class="min-w-0 flex-1 truncate font-mono text-xs"
                            >{value ?? '••••••••••••••••'}</code
                        >
                    </div>
                    <div class="flex items-end justify-between gap-3">
                        <div class="min-w-0 text-xs text-muted-foreground">
                            {#if secret.updated_at}
                                <time datetime={secret.updated_at}
                                    >{formatDateTime(secret.updated_at)}</time
                                >
                            {:else}
                                <span>Not recorded</span>
                            {/if}
                            {#if secret.updated_by}
                                <span class="block truncate"
                                    >by {secret.updated_by}</span
                                >
                            {/if}
                        </div>
                        <div
                            class="flex shrink-0 items-center gap-0.5 rounded-lg border bg-background p-0.5 shadow-xs"
                        >
                            {#if value}
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    onclick={maskSecrets}
                                    aria-label="Mask {secret.key}"
                                    ><EyeOff class="size-4" /></Button
                                >
                            {:else}
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    onclick={() => reveal(secret)}
                                    aria-label="Reveal {secret.key}"
                                    ><Eye class="size-4" /></Button
                                >
                            {/if}
                            <Button
                                variant="ghost"
                                size="icon"
                                onclick={() => copy(secret)}
                                aria-label="Copy {secret.key}"
                            >
                                {#if copiedSecretId === secret.id}
                                    <Check class="size-4" />
                                {:else}
                                    <Copy class="size-4" />
                                {/if}
                            </Button>
                            {#if canManageSecrets}
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    onclick={() => (editingSecret = secret)}
                                    aria-label="Edit {secret.key}"
                                    ><Pencil class="size-4" /></Button
                                >
                            {/if}
                            <Button
                                variant="ghost"
                                size="icon"
                                onclick={() => showHistory(secret)}
                                aria-label="View history for {secret.key}"
                                ><History class="size-4" /></Button
                            >
                            {#if canManageSecrets}
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                    onclick={() => confirmDeletion([secret])}
                                    aria-label="Delete {secret.key}"
                                    ><Trash2 class="size-4" /></Button
                                >
                            {/if}
                        </div>
                    </div>
                </article>
            {:else}
                <div class="px-5 py-12 text-center">
                    {#if secrets.length === 0}
                        <KeyRound class="mx-auto size-6 text-primary" />
                        <p class="mt-3 font-medium">
                            No secrets in {environment.name} yet
                        </p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Add an encrypted value or import a .env file.
                        </p>
                        {#if canManageSecrets}
                            <Button
                                class="mt-4"
                                onclick={() =>
                                    (editingSecret = { id: 'new', key: '' })}
                            >
                                <Plus class="size-4" /> Add first secret
                            </Button>
                        {/if}
                    {:else}
                        <Search class="mx-auto size-6 text-muted-foreground" />
                        <p class="mt-3 font-medium">No matching secrets</p>
                        <Button
                            variant="ghost"
                            size="sm"
                            class="mt-2"
                            onclick={() => (query = '')}>Clear search</Button
                        >
                    {/if}
                </div>
            {/each}
        </div>
    </section>
</main>

<dialog
    bind:this={editor}
    onclose={closeEditor}
    class="m-auto w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-2xl border bg-background p-0 text-foreground shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm"
>
    {#if editingSecret}
        {@const isNew = editingSecret.id === 'new'}
        <Form
            action={isNew ? baseUrl : `${baseUrl}/${editingSecret.id}`}
            method={isNew ? 'post' : 'patch'}
            onSuccess={savedSecret}
            class="space-y-0"
        >
            {#snippet children({ errors, processing })}
                <div class="flex items-start gap-3 border-b bg-muted/30 p-5">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                    >
                        <KeyRound class="size-4" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-semibold">
                            {isNew ? 'Add a new secret' : 'Edit secret'}
                        </h2>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            Values stay encrypted and are hidden after saving.
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="icon"
                        onclick={closeEditor}
                        aria-label="Close secret editor"
                    >
                        <X class="size-4" />
                    </Button>
                </div>
                <div class="space-y-5 p-5">
                    <div class="grid gap-2">
                        <Label for="secret-key">Key</Label>
                        <Input
                            id="secret-key"
                            name="key"
                            value={editingSecret?.key ?? ''}
                            placeholder="DATABASE_URL"
                            required
                            autocomplete="off"
                            class="font-mono"
                            aria-invalid={Boolean(errors.key)}
                        />
                        <InputError message={errors.key} />
                    </div>
                    <div class="grid gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <Label for="secret-value">Value</Label>
                            {#if !isNew}
                                <span class="text-xs text-muted-foreground"
                                    >Leave empty to keep current</span
                                >
                            {/if}
                        </div>
                        <div class="relative">
                            <Input
                                id="secret-value"
                                name="value"
                                type={showEditorValue ? 'text' : 'password'}
                                required={isNew}
                                autocomplete="new-password"
                                class="pr-10 font-mono"
                                aria-invalid={Boolean(errors.value)}
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="absolute inset-y-0 right-0"
                                onclick={() =>
                                    (showEditorValue = !showEditorValue)}
                                aria-label={showEditorValue
                                    ? 'Hide secret value'
                                    : 'Show secret value'}
                            >
                                {#if showEditorValue}
                                    <EyeOff class="size-4" />
                                {:else}
                                    <Eye class="size-4" />
                                {/if}
                            </Button>
                        </div>
                        <InputError message={errors.value} />
                    </div>
                    <div class="grid gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <Label for="secret-description">Description</Label>
                            <span class="text-xs text-muted-foreground"
                                >Optional</span
                            >
                        </div>
                        <Input
                            id="secret-description"
                            name="description"
                            value={editingSecret?.description ?? ''}
                            placeholder="What uses this secret?"
                        />
                        <InputError message={errors.description} />
                    </div>
                </div>
                <div
                    class="flex flex-wrap justify-end gap-3 border-t bg-muted/20 p-4"
                >
                    <Button variant="outline" onclick={closeEditor}
                        >Cancel</Button
                    >
                    <Button type="submit" disabled={processing}>
                        {processing
                            ? 'Saving…'
                            : isNew
                              ? 'Add secret'
                              : 'Save changes'}
                    </Button>
                </div>
            {/snippet}
        </Form>
    {/if}
</dialog>

<dialog
    bind:this={deleteDialog}
    onclose={() => (pendingDeletion = [])}
    class="m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border bg-background p-0 text-foreground shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm"
>
    {#if pendingDeletion.length > 0}
        <Form
            {...deleteForm}
            onSuccess={deletedSecrets}
            onError={() =>
                toast.error('Deletion failed', {
                    description:
                        'The selected secrets could not be deleted. Nothing was changed.',
                })}
            class="space-y-0"
        >
            {#snippet children({ processing })}
                {#if pendingDeletion.length > 1}
                    {#each pendingDeletion as secret (secret.id)}
                        <input type="hidden" name="ids[]" value={secret.id} />
                    {/each}
                {/if}
                <div class="flex items-start gap-3 border-b bg-muted/30 p-5">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-destructive/10 text-destructive"
                    >
                        <Trash2 class="size-4" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-semibold">
                            {pendingDeletion.length === 1
                                ? 'Delete secret?'
                                : `Delete ${pendingDeletion.length} secrets?`}
                        </h2>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            This action cannot be undone.
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="icon"
                        onclick={closeDeleteDialog}
                        aria-label="Close deletion confirmation"
                    >
                        <X class="size-4" />
                    </Button>
                </div>
                <div class="space-y-4 p-5">
                    <div
                        class="rounded-xl border border-destructive/20 bg-destructive/5 p-3.5"
                    >
                        <p class="text-sm text-muted-foreground">
                            The encrypted values and all version history for
                            {pendingDeletion.length === 1
                                ? 'this secret'
                                : 'these secrets'}
                            will be permanently removed.
                        </p>
                    </div>
                    <ul
                        class="max-h-40 space-y-1.5 overflow-y-auto rounded-xl border bg-muted/20 p-2"
                        aria-label="Secrets to delete"
                    >
                        {#each pendingDeletion as secret (secret.id)}
                            <li
                                class="flex items-center gap-2 rounded-lg bg-background px-3 py-2 font-mono text-sm shadow-xs"
                            >
                                <KeyRound
                                    class="size-3.5 shrink-0 text-muted-foreground"
                                />
                                <span class="min-w-0 truncate"
                                    >{secret.key}</span
                                >
                            </li>
                        {/each}
                    </ul>
                </div>
                <div
                    class="flex flex-wrap justify-end gap-3 border-t bg-muted/20 p-4"
                >
                    <Button
                        variant="outline"
                        onclick={closeDeleteDialog}
                        disabled={processing}>Cancel</Button
                    >
                    <Button
                        type="submit"
                        variant="destructive"
                        disabled={processing}
                    >
                        <Trash2 class="size-4" />
                        {processing
                            ? 'Deleting…'
                            : pendingDeletion.length === 1
                              ? 'Delete secret'
                              : `Delete ${pendingDeletion.length} secrets`}
                    </Button>
                </div>
            {/snippet}
        </Form>
    {/if}
</dialog>

<dialog
    bind:this={historyDialog}
    class="m-auto w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-2xl border bg-background p-0 text-foreground shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm"
>
    <div class="flex items-start gap-3 border-b bg-muted/30 p-5">
        <div
            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
        >
            <History class="size-4" />
        </div>
        <div class="min-w-0 flex-1">
            <h2 class="truncate font-mono font-semibold">{historyKey}</h2>
            <p class="mt-0.5 text-sm text-muted-foreground">
                Change history · secret values are never shown
            </p>
        </div>
        <Button
            variant="ghost"
            size="icon"
            onclick={() => historyDialog?.close()}
            aria-label="Close secret history"
        >
            <X class="size-4" />
        </Button>
    </div>
    <div class="p-5">
        <ol class="max-h-96 space-y-0 overflow-y-auto pr-1">
            {#each history as entry (entry.id)}
                <li class="relative flex gap-3 pb-5 last:pb-0">
                    <div
                        class="absolute top-7 bottom-0 left-3 w-px bg-border last:hidden"
                    ></div>
                    <div
                        class="relative z-10 flex size-6 shrink-0 items-center justify-center rounded-full border bg-background"
                    >
                        <Clock3 class="size-3 text-muted-foreground" />
                    </div>
                    <div
                        class="min-w-0 flex-1 rounded-xl border bg-muted/20 p-3"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-2"
                        >
                            <p class="text-sm font-medium">
                                {formatAction(entry.action)}
                            </p>
                            <time
                                datetime={entry.created_at}
                                class="text-xs text-muted-foreground"
                                >{formatDateTime(entry.created_at)}</time
                            >
                        </div>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {entry.actor || 'System'}
                        </p>
                        {#if entry.change_note}
                            <p class="mt-2 text-sm">{entry.change_note}</p>
                        {/if}
                    </div>
                </li>
            {:else}
                <li
                    class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground"
                >
                    No history recorded.
                </li>
            {/each}
        </ol>
    </div>
</dialog>

<dialog
    bind:this={importer}
    class="m-auto w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-2xl border bg-background p-0 text-foreground shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm"
>
    <Form
        action={`${baseUrl}/import`}
        method="post"
        resetOnSuccess
        onSuccess={importedSecrets}
        class="space-y-0"
    >
        {#snippet children({ errors, processing })}
            <div class="flex items-start gap-3 border-b bg-muted/30 p-5">
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                >
                    <FileUp class="size-4" />
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="font-semibold">Import secrets</h2>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        Add or update keys from a dotenv file.
                    </p>
                </div>
                <Button
                    variant="ghost"
                    size="icon"
                    onclick={() => importer?.close()}
                    aria-label="Close import dialog"
                >
                    <X class="size-4" />
                </Button>
            </div>
            <div class="space-y-4 p-5">
                <div
                    class="flex items-start gap-2.5 rounded-xl border border-amber-500/20 bg-amber-500/5 p-3 text-sm text-muted-foreground"
                >
                    <ShieldCheck
                        class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400"
                    />
                    <p>
                        Existing keys are updated. Imported values remain
                        encrypted and are never displayed after import.
                    </p>
                </div>
                <div class="grid gap-2">
                    <Label for="import-file">Dotenv file</Label>
                    <div
                        class="rounded-xl border border-dashed bg-muted/20 p-4"
                    >
                        <Input
                            id="import-file"
                            type="file"
                            accept=".env,text/plain"
                            onchange={loadImportFile}
                            class="bg-background"
                        />
                        <p class="mt-2 text-xs text-muted-foreground">
                            Select a .env or plain-text file from your device.
                        </p>
                    </div>
                    <input name="contents" type="hidden" />
                    <InputError message={errors.contents} />
                </div>
            </div>
            <div
                class="flex flex-wrap justify-end gap-3 border-t bg-muted/20 p-4"
            >
                <Button variant="outline" onclick={() => importer?.close()}
                    >Cancel</Button
                ><Button type="submit" disabled={processing}
                    >{processing ? 'Importing…' : 'Import secrets'}</Button
                >
            </div>
        {/snippet}
    </Form>
</dialog>
