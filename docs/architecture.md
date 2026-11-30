# StrongBox Architecture

StrongBox is a Laravel monolith with an Inertia/Svelte web interface and MariaDB as its only persistent service.

## Local development

Laravel Sail is the local-development driver. Run application commands through `./vendor/bin/sail`, including `sail artisan`, `sail composer`, `sail php`, and `sail npm`.

`compose.yaml` is reserved for Sail. It includes the application, MariaDB, and Mailpit for local development.

## Production

Production uses `Dockerfile.production` and `compose.production.yaml`, never Sail's `compose.yaml`.

The production deployment has exactly two containers:

- `app`: Laravel, compiled Svelte assets, PHP-FPM, and Nginx.
- `mariadb`: MariaDB backed by the `mariadb-data` volume.

The application image builds frontend assets in Node, production PHP dependencies in a Composer stage, and runs as the Server Side Up image's unprivileged user. The native image health check uses Laravel's `/up` endpoint.

## Tenancy

Tenant-owned data is rooted at an organisation. An organisation has owner and member roles through `organisation_members`. Every application authorization check is expressed through Laravel policies; organisation owners manage their organisation, while members may view it.

Public IDs use ULIDs. Relationships use MariaDB foreign keys and composite keys where the relationship itself is the identifier.

## Authentication

Fortify provides browser-session authentication. Public registration is disabled. `strongbox:install` creates the initial owner and organisation and prompts for the password without echoing it.

## Security baseline

HTTP responses receive CSP, frame, MIME-sniffing, referrer, and permissions protections globally. Sensitive fields in log context are redacted. Password hashes use Argon2id.

Secret encryption, API tokens, service tokens, audit records, projects, and environments are added in later phases.
