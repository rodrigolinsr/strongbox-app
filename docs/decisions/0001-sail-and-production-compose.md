# Sail And Production Compose Separation

## Decision

`compose.yaml` remains Laravel Sail's local-development configuration. Production uses `Dockerfile.production` and `compose.production.yaml`.

## Consequences

Local commands always run through Sail, while production remains a two-container deployment without development-only services such as Mailpit.
