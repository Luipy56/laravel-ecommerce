# Cloudflare Turnstile (client registration)

Bot check on `POST /api/v1/register`. Pairs with the register honeypot; both can ship independently.

## Env vars

```env
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET_KEY=
```

Create a widget in the [Cloudflare Turnstile dashboard](https://dash.cloudflare.com/?to=/:account/turnstile). Use the **site key** in the SPA and the **secret key** only on the server.

## Behaviour

| Environment | Secret set | Behaviour |
|-------------|------------|-----------|
| local / testing | no | Widget hidden; verification skipped (Feature tests do not call Cloudflare). |
| local / testing | yes | Widget shown when site key set; server verifies via siteverify (fake HTTP in tests). |
| production / staging | no | **Fail closed** — register returns 422; no client created. |
| production / staging | yes | Token required and verified before creating a client. |

Public config for the SPA: `GET /api/v1/auth/turnstile-config` → `{ enabled, site_key }` (never exposes the secret).

## Ops checklist

1. Set both keys on stage/prod `.env` (or secrets store).
2. Domains on the Turnstile widget must include the storefront host.
3. Confirm `/register` shows the widget when the site key is set.
4. Confirm register without a token fails with a translated error; with a valid challenge, account is created as before.
