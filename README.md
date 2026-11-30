# StrongBox

> A self-hosted secrets manager for small teams.

StrongBox stores encrypted secret versions in MariaDB and separates Laravel's `APP_KEY` from the secret-encryption `STRONGBOX_MASTER_KEY`.

## Integration guides

- [Fetch secrets with the API](docs/api.md#fetch-a-secret) using a scoped service token.
- [Connect an agent to an upstream API](docs/agents.md) using the StrongBox gateway.

## Local development with Sail

**Prerequisites:** Docker Compose, PHP 8.4+ with Composer, and Node.js 22+ (only if you run frontend commands outside Sail).

1. Create a local environment file and restrict it to your user:

   ```bash
   cp .env.example .env
   chmod 600 .env
   ```

2. Generate each key independently. Run each command once, save its output in a password manager or other protected key store, then put the first value in `APP_KEY` and the second in `STRONGBOX_MASTER_KEY` in `.env`.

   ```bash
   php -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'
   php -r 'echo base64_encode(random_bytes(32)).PHP_EOL;'
   ```

   Do not reuse either key, commit `.env`, or run `key:generate` against an existing installation. Back up both keys separately from MariaDB. Losing `STRONGBOX_MASTER_KEY` makes encrypted secret values unrecoverable.

3. Install dependencies, start Sail, migrate, and create the first owner:

   ```bash
   composer install
   ./vendor/bin/sail up -d
   ./vendor/bin/sail npm install
   ./vendor/bin/sail npm run dev
   ./vendor/bin/sail artisan migrate
   ./vendor/bin/sail artisan strongbox:install
   ```

   The installation command prompts for the owner password without echoing it. You can provide non-secret fields for automation:

   ```bash
   ./vendor/bin/sail artisan strongbox:install --name='Owner' --email='owner@example.test' --organisation='Example'
   ```

Open `http://localhost` by default. Run all local application commands through `./vendor/bin/sail`, for example `./vendor/bin/sail artisan test`.

## Production deployment

GitHub Actions publishes the production image to GitHub Container Registry.

```bash
docker pull ghcr.io/rodrigolinsr/strongbox-app:latest
```

Use the Git commit SHA tag to pin a specific build. The Compose instructions below build the image from source.

Production uses `Dockerfile.production` and `compose.production.yaml`, not Sail. Put this deployment behind a TLS-terminating reverse proxy; HTTP is not safe for production.

1. Create a protected production environment file:

   ```bash
   cp .env.example .env.production
   chmod 600 .env.production
   ```

2. Set at least `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://strongbox.example.com`, `APP_KEY`, `STRONGBOX_MASTER_KEY`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, and `DB_ROOT_PASSWORD`. Generate the two keys as shown above. Keep all active entries in `STRONGBOX_MASTER_KEYS` if you use key versions.

3. Build, start, migrate, and initialize the owner:

   ```bash
   docker compose --env-file .env.production -f compose.production.yaml up -d --build
   docker compose --env-file .env.production -f compose.production.yaml run --rm app php artisan migrate --force
   docker compose --env-file .env.production -f compose.production.yaml run --rm app php artisan strongbox:install
   ```

The application listens on port `8080` by default. Verify `http://127.0.0.1:8080/up` from the host or through your proxy. Do not expose MariaDB publicly.

## Backup and restore

Back up MariaDB regularly and retain the `APP_KEY`, `STRONGBOX_MASTER_KEY`, and, where used, every `STRONGBOX_MASTER_KEYS` entry in a separate protected key store. A dump contains encrypted secret values, but it is still sensitive. Do not put keys in the dump or alongside it.

Create a dump:

```bash
mkdir -p backups && chmod 700 backups
docker compose --env-file .env.production -f compose.production.yaml exec -T mariadb sh -c 'MYSQL_PWD="$MARIADB_PASSWORD" mariadb-dump --single-transaction -u"$MARIADB_USER" "$MARIADB_DATABASE"' > "backups/strongbox-$(date +%F).sql"
chmod 600 backups/*.sql
```

Test restores before relying on a backup. To replace the production database with a known dump, first stop the stack and retain the matching keys in `.env.production` or your secret store:

```bash
docker compose --env-file .env.production -f compose.production.yaml down -v
docker compose --env-file .env.production -f compose.production.yaml up -d mariadb
docker compose --env-file .env.production -f compose.production.yaml exec -T mariadb sh -c 'MYSQL_PWD="$MARIADB_PASSWORD" mariadb -u"$MARIADB_USER" "$MARIADB_DATABASE"' < backups/strongbox-YYYY-MM-DD.sql
docker compose --env-file .env.production -f compose.production.yaml up -d app
```

`down -v` deletes the MariaDB volume. It is intentional in this replacement procedure; do not use it for a routine restart.

## Upgrade

Back up first. Do not rotate or regenerate either key during an ordinary upgrade.

```bash
docker compose --env-file .env.production -f compose.production.yaml exec app php artisan down
# Create and verify a backup here.
git pull --ff-only
docker compose --env-file .env.production -f compose.production.yaml build app
docker compose --env-file .env.production -f compose.production.yaml run --rm app php artisan migrate --force
docker compose --env-file .env.production -f compose.production.yaml up -d --remove-orphans
docker compose --env-file .env.production -f compose.production.yaml exec app php artisan optimize
docker compose --env-file .env.production -f compose.production.yaml exec app php artisan up
```

If a release documents a migration or key-rotation procedure, follow that procedure instead.

## CLI status

The Go CLI is **not currently usable for secret operations**. `login` saves only the server URL and discards the prompted token; you must set `STRONGBOX_TOKEN` in every shell. `projects` and `environments` explicitly report unavailable. More importantly, `get`, `set`, `export`, and `run` send bearer tokens to session-only nested API routes, so they cannot authenticate successfully with the current server routes. Do not use the CLI for production automation until this mismatch is fixed.

See [the API reference](docs/api.md) and [security policy](SECURITY.md).
