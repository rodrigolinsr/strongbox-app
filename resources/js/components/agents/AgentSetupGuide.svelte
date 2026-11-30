<script lang="ts">
    import GuideDialog from '@/components/GuideDialog.svelte';
</script>

<GuideDialog
    label="Gateway setup"
    title="Connect an agent to a service"
    description="Your agent uses a StrongBox token. StrongBox adds the upstream credential to each allowed request."
>
    <ol class="list-decimal space-y-3 pl-5 text-sm text-muted-foreground">
        <li>
            <strong class="font-medium text-foreground"
                >Add a credential.</strong
            >
            Under Credentials, enter the upstream secret or link a project secret.
        </li>
        <li>
            <strong class="font-medium text-foreground">Add a service.</strong>
            Pick the credential and Bearer token or API key header authentication.
            For an upstream base URL of <code>https://api.example.com/v1</code>,
            allow <code>GET /models</code> as an exact path to reach
            <code>/v1/models</code>.
        </li>
        <li>
            <strong class="font-medium text-foreground">Test connection.</strong
            >
            Enter an allowed GET path that requires the credential, such as
            <code>/models</code>, then save the service.
        </li>
        <li>
            <strong class="font-medium text-foreground"
                >Register an agent.</strong
            >
            Open it, grant access to the service, and issue an agent token. Save the
            token when it appears.
        </li>
        <li>
            <strong class="font-medium text-foreground"
                >Make a gateway request.</strong
            >
            Open the service for its gateway URL and curl example. Check Logs for
            the outcome of the agent’s request.
        </li>
    </ol>

    <a
        href="https://github.com/rodrigolinsr/strongbox-app/blob/main/docs/agents.md"
        class="inline-flex text-sm font-medium text-primary hover:underline"
    >
        Read the agent gateway guide
    </a>
</GuideDialog>
