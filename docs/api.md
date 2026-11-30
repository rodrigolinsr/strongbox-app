# API v1

Base path: `/api/v1`. IDs are ULIDs. Send JSON with `Accept: application/json`; bearer tokens use `Authorization: Bearer sbx_…`.

## Authentication and limits

The top-level API routes accept an authenticated browser session or a non-revoked, unexpired bearer token. Personal tokens act as their user. Service tokens are limited to their project, optional environment, and `read` or `write` ability; a `write` token also has read access. They cannot delete secrets or manage tokens.

All routes are limited to 60 requests/minute. Token creation, service-token creation, secret reads/reveals, and export are additionally limited to 10 requests/minute. Token issuance returns the plaintext token once:

```http
POST /api/v1/auth/tokens
Content-Type: application/json

{"name":"cli","expires_at":"2026-12-31T00:00:00Z"}
```

```json
{"data":{"plain_text_token":"sbx_…","token_prefix":"sbx_…"}}
```

Every bearer-token API response has `Cache-Control: no-store, private` and `X-Request-Id`.

## Errors

Errors use this envelope. Validation errors additionally include `error.details` by field.

```json
{"error":{"code":"validation_failed","message":"The request could not be completed.","request_id":"01…"}}
```

Common statuses are `401` unauthenticated, `403` forbidden, `404` not found, and `422` validation failed.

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
| `POST` | `/projects/{project}/service-tokens` | `name`, `ability` (`read` or `write`) required; optional `environment_id` and future `expires_at`. Returns plaintext token once. |
| `DELETE` | `/projects/{project}/service-tokens/{token}` | Revokes a token in that project. |

## Secret routes

`{key}` must match `[A-Za-z_][A-Za-z0-9_]*`. Values are required strings with a maximum length of 65,536 characters. Metadata lists never include values.

| Method | Path | Request / result |
| --- | --- | --- |
| `GET` | `/environments/{environment}/secrets` | Lists secret metadata. |
| `POST` | `/environments/{environment}/secrets` | `key`, `value`; creates a secret and returns metadata (`201`). |
| `GET` | `/environments/{environment}/secrets/{key}` | Returns `{key, value}`. |
| `PUT` | `/environments/{environment}/secrets/{key}` | `value`; creates a new immutable version. |
| `DELETE` | `/environments/{environment}/secrets/{key}` | Deletes the secret (`204`); service tokens cannot use this route. |
| `POST` | `/environments/{environment}/secrets/{key}/reveal` | Returns `{key, value}`; equivalent to the `GET` read route. |
| `POST` | `/environments/{environment}/secrets/{key}/copy-event` | Records a copy event and returns `{"recorded":true}`. |
| `GET` | `/environments/{environment}/secrets/{key}/versions` | Lists version metadata. |
| `POST` | `/environments/{environment}/import/preview` | `contents`; returns create/update counts and keys, never values. |
| `POST` | `/environments/{environment}/import` | `contents`; atomically imports dotenv content. |
| `GET` | `/environments/{environment}/export?format=dotenv\|json` | Downloads plaintext dotenv or JSON. `format` is required. |

Example:

```bash
curl --fail-with-body \
  -H "Authorization: Bearer $STRONGBOX_TOKEN" \
  -H 'Accept: application/json' \
  'https://strongbox.example.com/api/v1/environments/ENVIRONMENT_ULID/secrets/DATABASE_URL'
```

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
