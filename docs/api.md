# Secrets API

The secrets API is available under `/api/v1`. Send `Accept: application/json` and `Authorization: Bearer <token>`. Resource IDs are ULIDs. The machine-readable reference is served at `/api/openapi.json` on your StrongBox instance.

## Fetch a secret

1. Open **Project → Secrets**, choose an environment, and add a secret if needed. Note its exact key, such as `DATABASE_URL`.
2. Open **Project → Tokens** and create a **Read only** service token for that environment. Set an expiry appropriate for the workload. Copy the token when issued and store it in your app or CI secret store as `STRONGBOX_TOKEN`.
3. Open **Fetch via API** on the Secrets or Tokens page for an example containing the environment ULID. Set `STRONGBOX_URL` to your StrongBox origin without a trailing slash, `STRONGBOX_ENVIRONMENT_ID` to that ULID, and `STRONGBOX_SECRET_KEY` to the key name.
4. Run the request and read `data.value` in your application. Treat the response as plaintext and keep it out of logs.

```bash
curl --fail --silent --show-error \
  -H "Authorization: Bearer $STRONGBOX_TOKEN" \
  -H 'Accept: application/json' \
  "$STRONGBOX_URL/api/v1/environments/$STRONGBOX_ENVIRONMENT_ID/secrets/$STRONGBOX_SECRET_KEY"
```

```json
{"data":{"key":"DATABASE_URL","value":"example-value"}}
```

In Bash, add `| jq -er '.data.value | strings'` to extract the value. Use `set -o pipefail` so a failed HTTP request propagates through the pipeline. Capture the value directly in your application or script.

## Find IDs with a personal token

Create a personal token under **Settings → API tokens**. It uses your account’s access to organisations, projects, and environments. In Bash, set `STRONGBOX_URL` and load the personal token as `STRONGBOX_PERSONAL_TOKEN` from your secret store.

```bash
set -o pipefail

strongbox_get() {
  curl --fail --silent --show-error \
    -H "Authorization: Bearer $STRONGBOX_PERSONAL_TOKEN" \
    -H 'Accept: application/json' \
    "$STRONGBOX_URL/api/v1$1"
}

strongbox_get /organisations | jq -r '.data[] | [.id, .name] | @tsv'
# Set ORGANISATION_ID to the chosen organisation ID.
strongbox_get "/organisations/$ORGANISATION_ID/projects" | jq -r '.data[] | [.id, .name] | @tsv'
# Set PROJECT_ID to the chosen project ID.
strongbox_get "/projects/$PROJECT_ID/environments" | jq -r '.data[] | [.id, .name] | @tsv'
```

Use the scoped service token for the workload’s secret reads once you have the environment ID.

## List keys or export an environment

`GET /environments/{environment}/secrets` lists metadata, including key names. Append `/{key}` to read one value. Use the export endpoint with the same read token when a workload needs every value in the environment. The response is plaintext, so write it to a private file.

```bash
dotenv_file="$(mktemp)" || exit 1
if ! curl --fail --silent --show-error \
  -H "Authorization: Bearer $STRONGBOX_TOKEN" \
  "$STRONGBOX_URL/api/v1/environments/$STRONGBOX_ENVIRONMENT_ID/export?format=dotenv" \
  --output "$dotenv_file"; then
  rm -- "$dotenv_file"
  exit 1
fi
# Pass "$dotenv_file" to your app's dotenv loader, then remove it when finished.
```

Use `format=json` for a JSON object keyed by secret name.

## Authentication and limits

| Token | Access |
| --- | --- |
| Personal API token | Acts with the permissions of its user. Use it for resource discovery or your own API tools. |
| Service token | Scoped to a project and optionally one environment. `read` lists and retrieves values, `write` creates and updates values, and `read-write` grants both. Deleting secrets and managing tokens require a personal token with the relevant permissions. |
| Agent token | Authenticates [gateway requests](agents.md) for services explicitly granted to the agent. |

Token issuance returns the plaintext token once. Use a separate token per workload and revoke it when you retire the integration.

The secrets API has a general limit of 60 requests per minute. Token creation, single-secret reads and reveals, and export are additionally limited to 10 requests per minute. Responses include `Cache-Control: no-store, private` and `X-Request-Id`.

## Errors

Errors use this envelope. Validation errors additionally include `error.details` by field.

```json
{"error":{"code":"validation_failed","message":"The request could not be completed.","request_id":"01…"}}
```

| Status | Check |
| --- | --- |
| `401` | Verify the bearer token is present, active, and unexpired. |
| `403` | Check the token’s project, environment, and ability. Reads need `read` or `read-write`. |
| `404` | Check the environment ULID and exact secret key in the URL. |
| `422` | Inspect `error.details` for invalid inputs. |
| `429` | Back off and retry after the rate-limit window. |

## Token and resource routes

| Method | Path | Request / result |
| --- | --- | --- |
| `POST` | `/auth/tokens` | `name` required; optional future `expires_at`. Creates a personal token. |
| `DELETE` | `/auth/tokens/{token}` | Revokes the caller's personal token. |
| `GET` | `/organisations` | Lists the caller's organisations. |
| `GET` | `/organisations/{organisation}/projects` | Lists projects visible in the organisation. |
| `GET` | `/projects/{project}` | Gets a visible project. |
| `GET` | `/projects/{project}/environments` | Lists a visible project's environments. |
| `GET` | `/projects/{project}/service-tokens` | Lists service tokens; project update permission required. |
| `POST` | `/projects/{project}/service-tokens` | `name`, `ability` (`read`, `write`, or `read-write`) required; optional `environment_id` and future `expires_at`. Returns plaintext token once. |
| `DELETE` | `/projects/{project}/service-tokens/{token}` | Revokes a token in that project. |

## Secret routes

`{key}` must match `[A-Za-z_][A-Za-z0-9_]*`. Values are required strings with a maximum length of 65,536 characters. Metadata lists never include values.

| Method | Path | Request / result |
| --- | --- | --- |
| `GET` | `/environments/{environment}/secrets` | Lists secret metadata. |
| `POST` | `/environments/{environment}/secrets` | `key`, `value`; creates a secret and returns metadata (`201`). |
| `GET` | `/environments/{environment}/secrets/{key}` | Returns `data.key` and `data.value`. |
| `PUT` | `/environments/{environment}/secrets/{key}` | `value`; creates a new immutable version. |
| `DELETE` | `/environments/{environment}/secrets/{key}` | Deletes the secret (`204`); service tokens cannot use this route. |
| `POST` | `/environments/{environment}/secrets/{key}/reveal` | Returns `data.key` and `data.value`, equivalent to the `GET` read route. |
| `POST` | `/environments/{environment}/secrets/{key}/copy-event` | Records a copy event and returns `{"recorded":true}`. |
| `GET` | `/environments/{environment}/secrets/{key}/versions` | Lists version metadata. |
| `POST` | `/environments/{environment}/import/preview` | `contents`; returns create/update counts and keys, never values. |
| `POST` | `/environments/{environment}/import` | `contents`; atomically imports dotenv content. |
| `GET` | `/environments/{environment}/export?format=dotenv\|json` | Downloads plaintext dotenv or JSON. `format` is required. |

## Session-only nested routes

These routes require a browser-authenticated session, not a bearer token. Parent bindings are scoped.

`/organisations/{organisation}/projects/{project}/environments/{environment}`:

| Method | Suffix | Request / result |
| --- | --- | --- |
| `GET` | `/secrets` | Lists metadata. |
| `POST` | `/secrets` | `key`, `value`; creates metadata (`201`). |
| `PATCH` | `/secrets/{secret}` | `value`; updates the secret. |
| `DELETE` | `/secrets/{secret}` | Deletes the secret (`204`). |
| `POST` | `/secrets/{secret}/reveal` | Returns `{"value":"…"}`. |
| `GET` | `/secrets/{secret}/versions` | Lists version metadata, including encryption algorithm and key version. |
