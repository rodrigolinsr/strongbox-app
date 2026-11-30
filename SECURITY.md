# Security Policy

## Reporting a vulnerability

Do not report suspected vulnerabilities in a public issue or include secrets, tokens, database dumps, or exploit data in public channels. Use the repository's private GitHub security advisory feature when available. If it is unavailable, contact the repository maintainer through an existing private channel.

Include affected version or commit, reproduction steps, impact, and any suggested mitigation. Allow maintainers time to investigate and release a fix before public disclosure. No response or remediation SLA is currently published.

## Security model

StrongBox is intended to protect secret values at rest and enforce organisation/project authorization:

- Secret versions use XChaCha20-Poly1305 encryption with a separate, base64-encoded 32-byte `STRONGBOX_MASTER_KEY`.
- `APP_KEY` and the master key have different purposes and must be backed up separately from MariaDB.
- Browser sessions use Fortify authentication, HTTP-only cookies, and CSRF protection. Public registration is disabled.
- API tokens use an `sbx_` prefix, are stored as SHA-256 digests, may expire, and can be revoked.
- Service tokens are constrained to a project, optionally one environment, and `read` or `write` access.
- Responses use restrictive security headers; API responses are marked `no-store, private`.

## Operator responsibilities

Use TLS at the reverse proxy, set `APP_DEBUG=false`, restrict access to the host and MariaDB volume, protect backups, and keep application and container dependencies updated. Never commit `.env`, keys, tokens, or dumps.

StrongBox cannot protect against an attacker who controls the application host, runtime environment, master keys, a privileged database backup together with its keys, or an authorised account. Loss of the master key makes encrypted secret values unrecoverable.
