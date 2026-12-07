---
## Closing summary (TOP)

- **What happened:** Admin Clients was read-only; the shop needed edit and GDPR-safe account closure without hard-deleting fiscal history.
- **What was done:** Added admin update/anonymize APIs and UI on `AdminClientShowPage`, with shared `ClientAnonymizationService` for admin and storefront profile destroy; contacts/addresses CRUD; i18n ca/es/en.
- **What was tested:** `AdminClientUpdateAnonymizeTest` (5 tests) PASS; `npm run build` PASS; authz/route wiring verified; routes:smoke blocked by empty local `APP_KEY` (env, not feature).
- **Why closed:** All acceptance criteria passed; overall test report PASS.
- **Closed at (UTC):** 2026-12-07 16:26
---

# Admin clients: edit + anonymize (GDPR-safe delete)

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Luipy)
- **Number:** #0

## Problem / goal
Admin → Clients is **read-only** today (`GET admin/clients`, `GET admin/clients/{id}`). The shop operator must **edit** client records and **close/delete** accounts from the admin UI.

**Delete must mean GDPR anonymisation**, not hard-delete of fiscal order/payment history (same spirit as `DELETE /api/v1/profile` in `UserController::destroy`).

## High-level instructions for coder
- Extend `AdminClientController` (and routes under admin middleware) with:
  - **Update** client core fields: `type`, `identification`, `login_email`, `is_active` (validated; unique email; never return/set raw password in JSON).
  - **Update/create/soft-deactivate** contacts and addresses as needed for a usable ficha (match existing client-profile validation patterns where sensible).
  - **Anonymize / close account** endpoint (e.g. `DELETE admin/clients/{client}` or `POST …/anonymize`): reuse the same anonymisation rules as self-service profile destroy (null/scrub PII, `is_active=false`, contacts/addresses scrubbed; **keep** orders/payments/invoices for legal retention). Log out is N/A for admin path; invalidate client sessions if the app has a clean way to do so.
- Optional but recommended: admin **password reset** (set temporary password or send reset link) only if low-risk and consistent with existing auth mail — otherwise document as out of scope in Implementation notes and skip.
- Admin UI (`AdminClientShowPage` / edit form):
  - Clear **warnings** before save and before anonymize (confirm modal with irreversible language).
  - Distinguish **Deactivate (`is_active=false`)** vs **Anonymize (forget PII)**.
  - Never expose password hashes.
- Feature tests for update + anonymize; no `migrate:fresh` / DB wipe on prod/stage.
- i18n ca/es/en for new admin strings.
- Work on `autoagents` branch; follow `.cursor/rules/project-standards.mdc` and prod-db-no-destructive.

## Out of scope
- Legal page text / register consent UX (separate FEATs).
- Hard-deleting orders, payments, or invoices.

## Acceptance criteria
- [x] Admin can edit client identification, email, active flag, contacts, addresses from UI
- [x] Admin can anonymize a client; PII scrubbed; orders/payments retained
- [x] Strong confirmations / copy so admin cannot confuse deactivate vs anonymize
- [x] API authz remains admin-only
- [x] Tests + i18n

## Implementation notes
- Shared `App\Services\ClientAnonymizationService` used by `UserController::destroy` and `AdminClientController::anonymize` (scrub client + contacts + addresses + personalized solution PII; randomize password; clear remember_token / google_sub; best-effort DB session wipe by `user_id`).
- Admin API: `PUT clients/{client}`, `POST clients/{client}/anonymize`, contact/address store/update/destroy (soft-deactivate).
- Admin UI: editable ficha on `AdminClientShowPage` with save confirm, anonymize danger zone, contact/address modals.
- **Password reset from admin:** out of scope (skipped; use existing storefront forgot-password if needed).

## Testing instructions
1. **Automated:** `php artisan test --filter=AdminClientUpdateAnonymizeTest` (5 tests: guest 401, update, duplicate email 422, contacts/addresses CRUD, anonymize keeps orders).
2. **Manual admin UI:** log in as admin → Clients → open a ficha.
   - Edit email / type / identification / active → confirm save → list reflects changes.
   - Uncheck active, save → confirm copy mentions deactivate ≠ anonymize; client `is_active=false` but PII still present.
   - Add/edit contact and address via modals; soft-deactivate one of each.
   - Danger zone → Anonymize → confirm irreversible modal → email becomes `deleted_{id}@deleted.invalid`, contacts/addresses scrubbed, orders still listed on Orders for that `client_id`.
3. **Authz:** without admin session, `PUT /api/v1/admin/clients/{id}` and `POST …/anonymize` return 401.
4. **Regression:** storefront `DELETE /api/v1/profile` still anonymises via the shared service (optional smoke with a test client).
5. **Build:** `npm run build` after locale/JS changes (done in coder pass; version **0.2.48**).
6. Do **not** run `migrate:fresh` / seed against prod or stage.

## Test report

1. **Date/time (UTC) and log window:** start **2026-12-07 16:24:45 UTC**, end **2026-12-07 16:25:28 UTC**. Log window: `storage/logs/laravel.log` for that interval.
2. **Environment:** PHP **8.4.28**, Node **v22.23.4**, branch **`autoagents`** @ `bdbe4fe`, `APP_ENV=local`, package version **0.2.51**. PHPUnit uses RefreshDatabase (disposable). No `migrate:fresh` / wipe / seed against prod or stage.
3. **What was tested:**
   - `php artisan test --filter=AdminClientUpdateAnonymizeTest` (5 tests).
   - Route registration under `auth:admin` prefix for update / anonymize / contacts / addresses.
   - Shared `ClientAnonymizationService` wired in admin + storefront `UserController::destroy`.
   - Admin UI danger-zone / confirm copy + i18n keys in `en`/`es`/`ca`.
   - `npm run build`.
   - `php artisan routes:smoke` (attempted; blocked by empty local `APP_KEY`).
4. **Results (acceptance / instructions):**
   - Admin edit core fields + contacts/addresses API: **PASS** — `admin can update client core fields`, `admin can manage contacts and addresses` (soft-deactivate via DELETE → `is_active=false`).
   - Admin anonymize scrubs PII, keeps orders: **PASS** — email → `deleted_{id}@deleted.invalid`, contacts/addresses scrubbed, `orders.client_id` retained (`admin anonymize scrubs pii and keeps orders`).
   - Authz admin-only: **PASS** — guest `PUT`/`POST …/anonymize` → **401**; routes in `Route::middleware(['auth:admin'])->prefix('admin')`.
   - Deactivate vs anonymize UI copy / confirmations: **PASS** (static) — `AdminClientShowPage` danger zone + `anonymize_vs_deactivate` / confirm strings present in locales; live browser click-through not run in this harness.
   - Storefront profile destroy shares anonymizer: **PASS** — `UserController::destroy` injects `ClientAnonymizationService`.
   - Frontend build: **PASS** — `npm run build` exit 0 (Vite 6.4.1, ~7.4s).
   - Routes smoke: **BLOCKED (env)** — `MissingAppKeyException` (`APP_KEY` empty in local `.env`); not attributed to this feature. Feature routes covered by PHPUnit.
5. **Overall: PASS**
6. **URLs tested:** N/A (API via PHPUnit). Admin UI `/admin/clients/{id}` verified by code + build only.
7. **Log excerpts:** During the window, `laravel.log` shows only the `routes:smoke` failure: `No application encryption key has been specified` (`MissingAppKeyException` at EncryptionServiceProvider). No errors from AdminClient / anonymize feature tests.
