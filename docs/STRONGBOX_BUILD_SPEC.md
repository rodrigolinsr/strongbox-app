# StrongBox — Implementation Specification and Coding-Agent Prompt

## Instructions to the coding agent

Build **StrongBox**, a lightweight, self-hosted secrets manager. Treat this document as the authoritative product and technical specification. Implement the application in small, reviewable phases; keep the application runnable and tested after every phase. Do not introduce features, services, abstractions, or infrastructure that are not required here.

When a detail is ambiguous, choose the smallest secure implementation consistent with this specification. Security requirements are not optional simplifications. Record significant architectural decisions in `docs/decisions/`.

## 1. Product goal

StrongBox gives small teams a secure place to manage application secrets using this hierarchy:

```text
Organisation
└── Project
    └── Environment
        └── Secret
```

Users manage secrets through a browser. Humans and automated systems retrieve them through a REST API and a standalone CLI. StrongBox is intentionally much smaller than Infisical and must remain easy to self-host.

## 2. Fixed technology stack

- Current stable Laravel release supported by the official Laravel Svelte starter kit
- PHP version supported by that Laravel release and by Server Side Up
- Official Laravel Svelte starter kit
- Svelte 5 with TypeScript
- Inertia
- Tailwind CSS and shadcn-svelte as supplied by the starter kit
- Vite for frontend compilation
- MariaDB as the only persistent service
- Eloquent ORM and Laravel migrations
- Laravel's built-in session authentication/Fortify scaffold for the web UI
- Laravel Sanctum for human CLI/API tokens where appropriate
- Pest for PHP feature and unit tests
- Vitest for frontend unit tests only where component behaviour warrants it
- Playwright for a small number of critical browser flows
- Standalone CLI written in Go
- Docker Compose
- `serversideup/php` as the production PHP image

Do not replace any part of this stack without explicit approval.

## 3. Deployment architecture

Production must require only two containers:

```text
app      Laravel + compiled Svelte assets + PHP-FPM + Nginx
mariadb  MariaDB with a persistent volume
```

Use the Server Side Up `fpm-nginx` image variant compatible with the selected PHP version. Create a multi-stage Dockerfile:

1. A Node builder installs locked frontend dependencies and compiles Vite assets.
2. A Composer builder installs locked production PHP dependencies and optimises autoloading.
3. The final Server Side Up image receives the application, vendor directory, and compiled assets.

Run the final container as the image's unprivileged user. Use the image's native health check and point `HEALTHCHECK_PATH` to Laravel's `/up` route. Do not run Node in production.

Do not add Redis, Horizon, queues, workers, a scheduler, WebSockets, ClickHouse, MongoDB, a separate Nginx container, Kubernetes manifests, or an agent service. Email invitations may be sent synchronously. The app must also display a copyable invitation URL so SMTP is not required.

## 4. MVP scope

### Included

- Invite-only user accounts
- Multiple organisations per user
- Organisation ownership and membership
- Multiple projects per organisation
- Explicit project membership
- Owner, member, and viewer project roles
- User-defined environments
- Secret creation, reading, editing, deletion, search, reveal, and copy
- Bulk `.env` import and export
- Immutable secret version history
- Human API tokens for CLI access
- Project/environment-scoped service tokens
- REST API
- Go CLI with `login`, `projects`, `environments`, `get`, `set`, `export`, and `run`
- Security-focused audit log
- Docker Compose self-hosting
- Automated tests and CI

### Deferred

- Restoring an old secret version
- Nested folders
- Webhooks
- MFA
- One-time secret sharing
- Secret-expiration reminders

The schema may retain minimal forward-compatible fields for deferred features only when doing so is essentially free. Do not implement their behaviour or UI.

### Explicitly excluded

- Public registration
- Custom roles or permissions
- Organisation groups or nested organisations
- SSO, SAML, LDAP, or SCIM
- Approval workflows and access requests
- Personal secret overrides
- Dynamic secrets
- Automatic secret rotation
- Secret scanning
- Honey tokens
- External secret synchronisation
- PKI, certificate management, KMS, KMIP, or PAM
- Gateways, proxies, agents, or Kubernetes operators
- Billing, plans, licences, or usage metering
- High-availability and multi-region systems

## 5. Tenancy and authorization

Every tenant-owned record must be reachable through an organisation. Never trust an organisation, project, environment, or secret identifier without verifying its parent relationship and the authenticated actor's access.

### Organisation roles

- **Owner:** manage the organisation, members, projects, and all resources in every project.
- **Member:** belong to the organisation but access only projects where explicitly assigned.

Rules:

- A user may belong to multiple organisations.
- The creator becomes an organisation owner.
- An organisation must always retain at least one owner.
- Organisation owners implicitly have project-owner access to every project.
- Regular organisation members require an entry in `project_members`.
- Only organisation owners may create/delete projects or manage organisation membership.

### Project roles

- **Owner:** manage settings, project members, environments, service tokens, and secrets.
- **Member:** reveal, read, create, modify, delete, import, and export secrets.
- **Viewer:** reveal, read, copy, and export secrets but cannot modify anything.

All authorization must use Laravel policies or gates. Controllers must not contain ad hoc role comparisons. Add tests specifically attempting horizontal and vertical privilege escalation.

## 6. Authentication and onboarding

- Disable public registration routes and UI.
- Provide an idempotent `php artisan strongbox:install` command that creates the first user and first organisation interactively or from explicitly named command options suitable for automation.
- Do not accept passwords as ordinary command-line arguments. Prompt without echo or accept a password through a documented secure input mechanism.
- Organisation owners invite users by email address and organisation role.
- Invitation tokens must be cryptographically random, stored only as hashes, single-use, and expire after 72 hours.
- When SMTP is configured, send the invitation synchronously. Always allow the owner to copy the invitation URL.
- An invited new user chooses a password; an existing user accepts after authentication.
- Use Laravel password hashing configured for Argon2id.
- Use secure, HTTP-only, SameSite cookies and CSRF protection for browser sessions.
- Rate-limit login, password reset, invitation acceptance, token authentication failures, secret reveal, and export endpoints.

## 7. Encryption and sensitive-data rules

This section is mandatory.

### Keys

- Laravel `APP_KEY` protects framework-level encrypted state and is not the secret-storage key.
- Require a separate `STRONGBOX_MASTER_KEY` environment variable containing exactly 32 random bytes encoded as base64.
- Never generate the master key silently at application startup.
- Never store it in MariaDB, source control, logs, container images, cached configuration artifacts committed to the repository, or backups.
- Fail closed at boot with a clear non-sensitive error if the key is missing or invalid.
- Document key generation and backup. State prominently that loss of this key makes secret values unrecoverable.

### Secret encryption

- Implement a dedicated, small `SecretCipher` service using PHP's sodium extension.
- Use XChaCha20-Poly1305 authenticated encryption.
- Generate a fresh cryptographically random nonce for every encryption, including every version.
- Store ciphertext, nonce, algorithm identifier, and key version separately.
- Authenticate immutable context as additional authenticated data, including organisation ID, project ID, environment ID, secret ID, and version number.
- Decryption failure must return a generic application error, create a safe audit/security event, and never expose cryptographic internals or partial plaintext.
- Plaintext may exist only for the duration necessary to fulfil the request. Do not cache decrypted values.
- Do not use deterministic encryption and do not add searchable encryption. Search only secret keys and descriptions.

### Redaction and serialization

- Models must never expose ciphertext, nonce, token hashes, or decrypted values through default array/JSON serialization.
- Secret list endpoints return metadata only. Values require an explicit reveal/get action.
- Use dedicated response resources and DTOs; never return raw Eloquent secret models.
- Add a global exception/logging redaction strategy for fields such as `value`, `secret`, `password`, `token`, `authorization`, and environment-variable payloads.
- Never include plaintext values in validation errors, audit metadata, exception messages, traces, request logs, debug tooling, telemetry, database query bindings, notifications, tests snapshots, or CLI error output.
- Production must use `APP_DEBUG=false`.

### Passwords and tokens

- Passwords use Laravel's Argon2id hashing; they are never encrypted.
- API/service tokens use at least 32 random bytes and a recognisable `sbx_` prefix.
- Display a newly issued token exactly once.
- Store only a SHA-256 or stronger cryptographic digest suitable for exact token lookup; comparisons must be timing-safe.
- Record a short non-secret token identifier/prefix for display.
- Support expiration and immediate revocation.

## 8. Data model

Use ULIDs consistently for public primary identifiers unless a framework dependency requires otherwise. Use foreign keys and indexes. Use MariaDB-compatible column types and constraints; do not rely on PostgreSQL features.

### Core tables

#### `users`

- `id`
- `name`
- `email` unique, case-normalised
- `email_verified_at`
- `password`
- `remember_token`
- timestamps

#### `organisations`

- `id`
- `name`
- `slug` unique
- `created_by` foreign key to users
- timestamps

#### `organisation_members`

- `organisation_id`
- `user_id`
- `role`: `owner|member`
- timestamps
- unique `(organisation_id, user_id)`

#### `organisation_invitations`

- `id`
- `organisation_id`
- normalised `email`
- `role`
- `token_hash` unique
- `invited_by`
- `expires_at`
- `accepted_at` nullable
- timestamps

#### `projects`

- `id`
- `organisation_id`
- `name`
- `slug`
- `description` nullable
- `created_by`
- timestamps
- unique `(organisation_id, slug)`

#### `project_members`

- `project_id`
- `user_id`
- `role`: `owner|member|viewer`
- timestamps
- unique `(project_id, user_id)`

#### `environments`

- `id`
- `project_id`
- `name`
- `slug`
- `position` integer
- timestamps
- unique `(project_id, slug)`

#### `secrets`

- `id`
- `environment_id`
- `key`
- `description` nullable
- `current_version` unsigned integer
- `created_by`
- `updated_by`
- timestamps
- unique `(environment_id, key)` using a documented case-sensitivity policy

Do not store the current plaintext value on this table.

#### `secret_versions`

- `id`
- `secret_id`
- `version` unsigned integer
- `ciphertext` binary/long binary
- `nonce` binary
- `algorithm`
- `key_version` unsigned integer default 1
- `created_by` nullable for service actors
- `actor_type`: `user|service_token|system`
- `actor_id` nullable
- `change_note` nullable
- `created_at`
- unique `(secret_id, version)`

Create the secret/version and increment `current_version` in one database transaction with locking sufficient to prevent duplicate versions.

#### `service_tokens`

- `id`
- `project_id`
- `environment_id` nullable; null means all environments in that project
- `name`
- `token_prefix`
- `token_hash` unique
- `ability`: `read|write`
- `expires_at` nullable
- `last_used_at` nullable
- `revoked_at` nullable
- `created_by`
- timestamps

#### `audit_logs`

- `id`
- `organisation_id`
- `project_id` nullable
- `actor_type`: `user|service_token|system|unknown`
- `actor_id` nullable
- `event`
- `resource_type` nullable
- `resource_id` nullable
- `ip_address` nullable
- `user_agent` nullable and length-limited
- `metadata` JSON nullable, sanitised through a whitelist
- `created_at`

Audit logs are append-only at the application level. No ordinary user-facing update/delete endpoint is allowed.

Laravel/Sanctum framework tables may be added for sessions, password reset, and personal access tokens.

## 9. Secret semantics

- Keys must match `[A-Za-z_][A-Za-z0-9_]*` in the MVP.
- Values support empty strings and multiline UTF-8 text.
- Maximum value size: 64 KiB after UTF-8 encoding.
- Descriptions are optional and must not contain secret values by convention.
- Secret keys are unique within an environment.
- List and search operate only on key and description.
- Values are masked by default and fetched only on reveal.
- Copy is a UI action following a reveal and creates a separate audit event through an explicit endpoint.
- Updating a secret creates an immutable version; it never overwrites ciphertext.
- Deleting a secret removes the secret and its encrypted versions in a transaction but retains the non-sensitive audit history.
- The history screen shows version number, actor, time, and change note, but not old values by default. A permitted user may explicitly reveal a historical value, which is audited.

### `.env` import/export

- Support conventional dotenv keys, quoted/unquoted values, comments, blank lines, escaped characters, and multiline quoted values.
- Show a preview before import with create/update/conflict counts.
- Import applies atomically: all validated changes succeed or none do.
- Never include preview values in logs or validation messages.
- Export supports `dotenv` and JSON in the MVP.
- Export responses use `Cache-Control: no-store` and attachment headers where appropriate.
- The browser must not retain exported content in application state longer than needed.

## 10. Web application

Use standard Laravel controllers, form requests, actions/services, policies, Inertia pages, and Svelte components. Avoid a client-side global state framework unless a demonstrated need emerges.

### Required screens

1. Login, forgot password, reset password, and invitation acceptance
2. First-install guidance when no user exists
3. Organisation switcher
4. Organisation settings and member/invitation management
5. Project list and create/edit settings
6. Project member management
7. Project secrets screen with environment tabs
8. Secret create/edit dialog or page
9. Secret version-history view
10. Service-token management
11. Organisation/project audit-log view
12. User profile and personal API-token management

### Secrets screen behaviour

- Environment tabs and a searchable secret table
- Columns: key, description, last changed, actor, actions
- Values are not loaded with the table
- Reveal is explicit and temporary
- Copy uses the Clipboard API and reports success without echoing the value
- Automatically remask after 30 seconds and when the tab becomes hidden
- Provide bulk selection only where it has a clear MVP operation
- Confirm destructive actions
- Use accessible labels, focus management, keyboard operation, and non-colour-only status cues
- Responsive enough for normal mobile administration, although desktop is primary

## 11. REST API

Version the API under `/api/v1`. Return JSON error envelopes with a stable machine code, human-safe message, and request ID. Never expose stack traces.

Representative endpoints:

```text
POST   /api/v1/auth/tokens
DELETE /api/v1/auth/tokens/{token}

GET    /api/v1/organisations
GET    /api/v1/organisations/{organisation}/projects
GET    /api/v1/projects/{project}
GET    /api/v1/projects/{project}/environments

GET    /api/v1/environments/{environment}/secrets
POST   /api/v1/environments/{environment}/secrets
GET    /api/v1/environments/{environment}/secrets/{key}
PUT    /api/v1/environments/{environment}/secrets/{key}
DELETE /api/v1/environments/{environment}/secrets/{key}
POST   /api/v1/environments/{environment}/secrets/{key}/reveal
POST   /api/v1/environments/{environment}/secrets/{key}/copy-event
GET    /api/v1/environments/{environment}/secrets/{key}/versions
POST   /api/v1/environments/{environment}/import/preview
POST   /api/v1/environments/{environment}/import
GET    /api/v1/environments/{environment}/export

GET    /api/v1/projects/{project}/service-tokens
POST   /api/v1/projects/{project}/service-tokens
DELETE /api/v1/projects/{project}/service-tokens/{token}
```

Refine route nesting if it improves Laravel binding, but preserve explicit tenant validation. Use scoped bindings where possible and policies everywhere.

Service-token rules:

- Read tokens may list metadata, get/reveal individual values, and export within scope.
- Write tokens additionally create and update secrets.
- Service tokens may not delete secrets, manage members/environments/tokens, or access browser routes.
- Environment-scoped tokens cannot access another environment even within the same project.

Add `Cache-Control: no-store, private` to every response that can contain plaintext. Add appropriate `Referrer-Policy`, CSP, clickjacking, MIME-sniffing, and permissions-policy headers globally.

## 12. Go CLI

Create the CLI in a top-level `cli/` directory with its own Go module. Build static binaries for Linux, macOS, and Windows on amd64 and arm64.

Commands:

```text
strongbox login --server <url>
strongbox logout
strongbox projects list
strongbox environments list --project <slug>
strongbox get <KEY> --project <slug> --env <slug>
strongbox set <KEY> [VALUE] --project <slug> --env <slug>
strongbox export --project <slug> --env <slug> --format dotenv|json
strongbox run --project <slug> --env <slug> -- <command> [args...]
```

CLI requirements:

- `login` prompts for credentials without echo, exchanges them for a personal API token, and stores that token using the operating system credential store when available.
- Allow `STRONGBOX_TOKEN` for CI/service-token use and `STRONGBOX_URL` for the server URL.
- Environment variables override stored configuration.
- `set` prompts without echo when `VALUE` is omitted. Warn that passing it as an argument may expose it in shell history/process listings.
- `get` prints only the value to stdout by default so it is scriptable; diagnostics go to stderr.
- `export` writes secret content only to stdout. Never log it.
- `run` fetches the environment once, merges secrets into the child environment, rejects duplicate/invalid keys safely, launches the child directly, forwards signals, and exits with the child's exit code.
- `run` never writes secrets to disk and never prints them.
- Support `--json` for metadata/list commands, not as a way to weaken redaction.
- Set sensible HTTP timeouts, verify TLS by default, and do not add an insecure TLS flag.
- Redact authorization headers and sensitive bodies from debug output.

## 13. Audit events

At minimum record:

- Authentication succeeded/failed (without storing submitted identifiers excessively)
- Invitation created, accepted, revoked, or expired
- Organisation member added, removed, or role changed
- Project created, updated, or deleted
- Project member added, removed, or role changed
- Environment created, updated, reordered, or deleted
- Secret created, updated, deleted, revealed, historical version revealed, copied, imported, or exported
- Personal API token created/revoked
- Service token created/revoked/used
- Decryption failure

Audit metadata must use event-specific allowlists. It may include resource names, counts, version numbers, formats, or status, but never secret values, ciphertext, nonces, token digests, invitation tokens, passwords, or request bodies.

## 14. Security requirements

- Follow OWASP application and API security guidance.
- Enforce authorization server-side regardless of hidden UI controls.
- Prevent mass assignment with explicit DTO/form-request mapping.
- Validate and normalise identifiers.
- Escape user content through Svelte's normal safe rendering; prohibit raw HTML for names and descriptions.
- Use prepared statements through Eloquent/query builder.
- Apply CSRF protection to session-authenticated mutations.
- Rotate the session ID after login and invalidate it on logout/password change.
- Restrict CORS to explicitly configured origins; default to same-origin only.
- Do not include third-party analytics, error tracking, fonts, CDN scripts, or telemetry by default.
- Add dependency vulnerability scanning and secret scanning to CI for StrongBox's own repository; this does not create a product secret-scanning feature.
- Ensure database dumps contain only ciphertext, never plaintext secrets.
- Document reverse-proxy TLS requirements; do not pretend HTTP is safe for production.
- Never expose `phpinfo`, debug bars, Telescope, Ignition details, or development endpoints in production.

## 15. Testing and quality gates

### Backend tests

- Organisation and project authorization matrix
- Cross-organisation/project/environment ID substitution attacks
- Last-owner protection
- Invitation expiry, reuse, and email matching
- Secret encryption round trips and tamper detection
- Fresh nonce for identical plaintext
- AAD prevents ciphertext relocation between records
- Version concurrency and transaction rollback
- Secret CRUD and history
- Service-token scope, ability, expiry, and revocation
- Import atomicity and dotenv edge cases
- Export permissions and security headers
- Audit-event generation and metadata redaction
- Rate limiting
- Sensitive model serialization

### Frontend/browser tests

- Invite acceptance and login
- Organisation switching
- Project/environment navigation
- Create, reveal, copy, remask, update, and delete a secret
- Import preview and commit
- Create and revoke a service token, including one-time display
- Viewer cannot modify
- Member cannot access an unassigned project

### CLI tests

- Configuration precedence
- Secure login/set prompting
- stdout/stderr separation
- dotenv and JSON export
- `run` environment injection, signal forwarding, and exit-code propagation
- Token and secret redaction on all error paths
- API timeout and TLS validation

### CI gates

- PHP formatting/linting
- Larastan at the starter kit's supported strict level
- Pest test suite
- Frontend type checking and linting
- Frontend unit/browser tests
- Go formatting, vetting, and tests
- Dependency audit
- Container build
- Migration against MariaDB, not SQLite alone

Do not consider a feature complete without success-path, authorization-failure, validation-failure, and sensitive-data-leakage tests.

## 16. Developer experience and repository deliverables

The repository must contain:

- Application source
- `cli/` Go source
- Migrations, factories, and seeders containing fake values only
- Multi-stage production `Dockerfile`
- `compose.yaml`
- `.env.example` with placeholders, never functional secrets
- `README.md` with local development, production deployment, backup, restore, upgrade, and CLI instructions
- `SECURITY.md` explaining the threat model and vulnerability reporting
- `docs/architecture.md`
- `docs/security-model.md`
- `docs/api.md` or generated OpenAPI documentation
- `docs/decisions/` for ADRs
- CI workflow
- Dependabot/Renovate configuration or equivalent
- Reproducible lockfiles

Provide a safe key-generation command in the documentation, for example one that emits 32 random bytes as base64 without storing them. Explain that `APP_KEY` and `STRONGBOX_MASTER_KEY` must be backed up separately from the database.

## 17. Implementation phases

### Phase 1 — Foundation

- Scaffold Laravel using the official Svelte/Inertia starter kit.
- Configure MariaDB and Server Side Up development/production images.
- Disable registration.
- Add install command, users, organisations, membership, and switching.
- Establish policies, test conventions, security headers, CI, and architecture docs.

### Phase 2 — Projects and environments

- Implement project/environment models, policies, UI, and tests.
- Implement fixed organisation/project roles.
- Add safe audit infrastructure.

### Phase 3 — Secrets and encryption

- Implement and thoroughly test `SecretCipher`.
- Add secret/version schema and transactional domain services.
- Build metadata list, reveal, create, update, delete, and history UI/API.
- Verify logs, errors, serializers, and database contain no plaintext.

### Phase 4 — Import, export, and tokens

- Add dotenv parser, preview, atomic import, and export.
- Add personal API tokens and scoped service tokens.
- Complete rate limits and audit coverage.

### Phase 5 — CLI

- Build Go CLI and secure credential storage.
- Implement all commands and cross-platform releases.
- Add integration tests against the Laravel API.

### Phase 6 — Hardening and release

- Complete browser tests, abuse cases, accessibility pass, documentation, container health checks, clean-install test, backup/restore test, and production build.
- Produce a release checklist and identify deferred work without implementing it.

At the end of every phase, report:

1. What was implemented.
2. Files and migrations changed.
3. Tests executed and results.
4. Security-sensitive decisions.
5. Known limitations or deviations from this specification.

## 18. Definition of done

StrongBox MVP is complete when a fresh operator can:

1. Generate `APP_KEY` and `STRONGBOX_MASTER_KEY` safely.
2. Start the application and MariaDB with Docker Compose.
3. Run the installation command and create the first organisation owner.
4. Invite another user using a copied link without requiring SMTP.
5. Create an organisation, project, and custom environments.
6. Assign project roles and observe authorization boundaries.
7. Create, reveal, copy, update, search, version, import, export, and delete secrets.
8. Create a scoped service token whose plaintext is shown once.
9. Use the Go CLI to retrieve, set, export, and inject secrets into a child process.
10. Review audit events without finding sensitive values in them.
11. Back up MariaDB and restore it together with the separately retained master key.
12. Pass all automated tests and security/quality gates on MariaDB.

The delivered system must remain a two-container production architecture unless the specification is explicitly changed.
