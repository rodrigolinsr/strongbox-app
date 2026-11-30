# Agent gateway

Use the gateway when an agent needs to call an upstream API. The workload receives a StrongBox agent token. StrongBox stores the upstream credential and adds it to authorized requests.

## Set up your first service

An organisation owner can complete these steps under **Agents**.

1. **Credentials → Add credential.** Choose **Enter a credential** to store the upstream key in StrongBox, or **Link a project secret** to use its current value.
2. **Services → Add service.** Enter a name, a service slug, and a public HTTPS upstream base URL on port 443. The base may include a path such as `https://api.example.com/v1`. Choose **Bearer token** for `Authorization: Bearer` or **API key header** for the header your provider expects, such as `X-API-Key`. Select the credential from step 1.
3. **Allowed requests.** Start with the methods and paths the agent needs. With the example base URL above, `GET` + **Exact path** + `/models` allows `GET https://api.example.com/v1/models`. **Path prefix** with `/models` allows paths below `/models/`. Add an exact rule as well if you need `/models` itself. **All methods and paths** enables every gateway-supported method under the configured base. Each agent still needs a service grant.
4. **Test connection.** Enter an allowed GET path that requires the credential, such as `/models` in this example. StrongBox runs an upstream request using the draft configuration and shows the result. Save the service after the test passes.
5. **Agents → Register agent.** Open the new agent, select the service under **Grant service access**, and select **Grant access**. Under **Issue agent token**, give the token a name and expiry. Copy it immediately and store it as `STRONGBOX_AGENT_TOKEN` in the workload’s secret store.

## Call the gateway

Open the service under **Agents → Services** and copy its **Gateway base URL**. Set `STRONGBOX_GATEWAY_URL` to that URL. It has the form `/api/v1/agent-gateway/{organisation}/{service-slug}` on your StrongBox instance.

```bash
curl --fail-with-body --silent --show-error \
  -H "Authorization: Bearer $STRONGBOX_AGENT_TOKEN" \
  -H 'Accept: application/json' \
  "$STRONGBOX_GATEWAY_URL/models"
```

The gateway appends `/models` to the configured upstream base path and attaches the stored credential. For clients that require an API key header, send `X-API-Key: <agent-token>` in place of `Authorization`. Send one authentication header.

Use JSON and `Content-Type: application/json` for requests with a body. The gateway supports `GET`, `HEAD`, `POST`, `PUT`, `PATCH`, and `DELETE`. Successful responses can be JSON, server-sent events, or an empty `HEAD`, `204`, or `205` response. For streaming responses with `curl`, add `--no-buffer`.

## Troubleshoot requests

Open **Agents → Logs** to filter by agent, service, or outcome. Request logs include metadata such as the method, matched rule, status, latency, and request ID. Use `X-Request-Id` from the response to match it to the log.

| Result | Check |
| --- | --- |
| `401` with `unauthenticated` | Verify you used an active, unexpired agent token from this organisation. |
| `403` with `forbidden` | Verify the agent is enabled, has the service grant, and the request matches an allowed method and relative path. Re-grant access if the upstream base URL changed or the request rules expanded. |
| `upstream_error` | Run **Test connection** to check the upstream credential, authentication header, and relative path. Upstream `401` and `403` responses also use this code. |
| `destination_unavailable` | Verify the upstream base URL has public DNS and resolves to a public address. |
| `429` | Back off and reduce concurrent requests. |

To replace an upstream key, update the dedicated credential or the linked project secret. To rotate an agent token, issue a replacement, update the workload, and revoke the old token.

To retrieve project secret values directly, use the [Secrets API](api.md#fetch-a-secret).
