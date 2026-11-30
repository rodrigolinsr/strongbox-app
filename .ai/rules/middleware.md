---
paths:
  - 'app/Http/Middleware/**'
---

# Middleware

## Mandatory two-factor enrollment
When Fortify two-factor authentication is enabled, only sessions created by a password login without confirmed TOTP are limited to Security, password-confirmation, and logout routes. This preserves direct authenticated contexts while requiring enrollment after a user's next real login; authenticator replacement must re-enable the session gate until reconfirmed.

## Two-factor enrollment is production-only
Require two-factor enrollment after password login or authenticator replacement only in the production environment. Fortify continues to challenge users with confirmed authenticators in every environment.
