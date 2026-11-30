# StrongBox Security Model

StrongBox treats organisation membership as its first authorization boundary. Policies must verify the authenticated user is a member before allowing access to an organisation; owner-only operations require the owner role.

Browser authentication uses Laravel Fortify session authentication, HTTP-only cookies, and Laravel CSRF protection. Public registration is disabled. Login attempts use Fortify's per-email-and-IP rate limiter.

Passwords are stored with Laravel's Argon2id driver. The installation command prompts for the initial password without accepting it as a command-line option.

Application responses include a restrictive same-origin Content Security Policy, clickjacking protection, MIME-sniffing protection, referrer protection, and disabled browser permissions. HSTS is applied only to secure requests so local HTTP development remains functional.

The logging processor redacts sensitive structured context keys, including passwords, secret values, authorization data, and tokens. Application code must still never place sensitive values in log messages.

Production secrets belong in runtime environment configuration, not the repository. `APP_KEY` and the later `STRONGBOX_MASTER_KEY` are separate keys and must be backed up separately from MariaDB. The master key is introduced with secret encryption in Phase 3; losing it will make encrypted secret values unrecoverable.
