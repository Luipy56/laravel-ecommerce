# Serra marketing site (static / classic PHP)

Former OVH apex site for `serralleriasolidaria.cat`. Runs in a **dedicated** Docker stack (`serra-static`) — separate nginx + PHP-FPM from the Laravel ecommerce image.

## Ops (lu-zero)

```bash
cd /srv/serra/prod
# SMTP secrets live in /srv/serra/prod/.env.static (mode 600, not in git)
docker compose -f docker-compose.static.yml up -d --build
# Local smoke: curl -sI http://127.0.0.1:18083/
```

Edge Apache proxies apex `/web/` to `127.0.0.1:18083` and the rest of the apex to Laravel (`18080`).

**Legal pages:** `/web/avislegal`, `/web/privacitat`, and `/web/cookies` **301** to the shop SPA (`/legal-notice`, `/privacy-policy`, `/cookies`). Do not reintroduce standalone legal HTML in this tree — shop React is the source of truth.

## Contact form

`www/php/contact.php` reads `STATIC_SMTP_*` from the environment. Copy `.env.example` → `/srv/serra/prod/.env.static`.
