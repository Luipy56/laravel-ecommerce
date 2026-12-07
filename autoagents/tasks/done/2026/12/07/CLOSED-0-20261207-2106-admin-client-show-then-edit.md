---
## Closing summary (TOP)

- **What happened:** Admin client detail opened already in edit mode; operators wanted show/edit split like orders.
- **What was done:** Read-only `AdminClientShowPage` plus new `AdminClientEditPage` at `/admin/clients/:id/edit` with Edit link, contact/address CRUD, and anonymize on edit only.
- **What was tested:** `AdminClientUpdateAnonymizeTest` (5) PASS; full suite 281 passed / 5 skipped; show/edit verified from source + routes; `npm run build` PASS.
- **Why closed:** All acceptance criteria passed.
- **Closed at (UTC):** 2026-12-07 20:11
---

# Admin clients: read-only show + separate Edit (like orders)

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Yoel / Luipy)
- **Number:** #0

## Problem / goal
`AdminClientShowPage` currently opens **already in edit mode** (inputs, save, anonymize on the same screen). Operator expects the same pattern as orders / personalized solutions:

1. **Show** = read-only ficha (details panel).
2. Button **Edit** → dedicated edit screen (or clear edit mode entered only after clicking Edit).

Preferred: match admin pattern → `/admin/clients/:id` (show) + `/admin/clients/:id/edit` (edit), with `Link`/`btn` **Edit** on the show page (see `AdminOrderShowPage`).

## High-level instructions for coder
- Restore **read-only** client detail on `AdminClientShowPage`: type, identification, email, active, contacts, addresses, send-email, back to list — **no** inline core-field inputs; **no** save/anonymize on show (or only a link into edit for dangerous actions).
- Move edit + contact/address CRUD + anonymize danger zone to **`AdminClientEditPage`** (new) at route `clients/:id/edit` in `App.jsx` under admin layout.
- Show page toolbar: Back + **Edit** (+ Send email if it already lived on show — OK to keep on show).
- Edit page: keep existing confirmations (save vs deactivate vs anonymize). After successful anonymize, redirect to show or list with toast.
- i18n if new strings; reuse `common.edit`.
- Feature/UI smoke: existing `AdminClientUpdateAnonymizeTest` still pass; add a light assertion or manual note that show is not the edit form.
- Follow project standards; `autoagents` branch; no destructive DB ops.

## Acceptance criteria
- [x] `/admin/clients/:id` is read-only detail (no primary edit form)
- [x] `/admin/clients/:id/edit` holds edit/anonymize/contact-address management
- [x] Show has visible Edit control to the edit route
- [x] Tests + `npm run build` as needed

## Testing instructions

### Automated (already run by coder)
1. `php artisan test --filter=AdminClientUpdateAnonymizeTest` — 5 tests PASS (API update/CRUD/anonymize unchanged).
2. `npm run build` — PASS.

### Manual UI
1. Log in as admin → **Clients** → open any client row → URL `/admin/clients/:id`.
2. Confirm show is **read-only**: no email/type/identification inputs, no Save, no Danger zone / Anonymise, no contact/address Add/Edit/Deactivate actions. Toolbar has Back, optional Send email, and primary **Edit**.
3. Click **Edit** → `/admin/clients/:id/edit`. Confirm core form, contact/address CRUD, Save confirm, and Anonymise danger zone are present.
4. Save a harmless field change → toast success; stay on edit (or refresh and verify).
5. (Optional / staging only) Anonymise a disposable test client → toast + redirect to show with anonymised banner; show remains read-only and Edit still opens edit (fields disabled when anonymised).


## Test report

- **Date/time (UTC):** 2026-12-07 20:09:53Z – 20:11:06Z
- **Log window:** 2026-12-07 20:09–20:11 UTC (`storage/logs/laravel.log`)
- **Environment:** PHP 8.4.28, Node v22.23.4, branch `autoagents`, `APP_ENV=local` (workspace `/srv/serra/prod/source`). Uncommitted implementation under test (not yet in stage/prod containers).
- **What was tested:** Admin client show vs edit split per Testing instructions (API filter + full suite + Vite build + static UI/route review). Manual logged-in SPA click-through deferred: changes not deployed to stage/prod images yet; show/edit verified from source + routes.

### Results
| Criterion | Result | Evidence |
|-----------|--------|----------|
| `AdminClientUpdateAnonymizeTest` (5) | **PASS** | `php artisan test --filter=AdminClientUpdateAnonymizeTest` — 5 passed (43 assertions) |
| Full `php artisan test` | **PASS** | 281 passed, 5 skipped (1257 assertions); includes `RouteSmokeTest` |
| Show read-only `/admin/clients/:id` | **PASS** | `AdminClientShowPage.jsx`: dl display only; no inputs/selects/submit; no Save/anonymize/contact-address CRUD; toolbar Back + Send email + `Link` Edit → `/admin/clients/${id}/edit` |
| Edit at `/admin/clients/:id/edit` | **PASS** | `App.jsx` route `clients/:id/edit` → `AdminClientEditPage`; form + contact/address CRUD + save confirm + anonymize danger zone; anonymize success → `navigate(/admin/clients/${id})` |
| `npm run build` | **PASS** | Vite build OK (~7.5s), exit 0 |

- **Overall:** **PASS**
- **URLs tested:** N/A (SPA not served from this uncommitted tree); code paths `/admin/clients/:id`, `/admin/clients/:id/edit`
- **Log excerpts:** Window errors were unrelated (`CSRF token mismatch` / Stripe `sk_test_x` under `/srv/serra/stage/source` during suite). No app errors attributable to client show/edit changes.
