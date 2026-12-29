#!/usr/bin/env bash
# Preflight for Serra agent 016 (weekly security police, report-only).
# Emits G016_* lines and a short digest of recent autoagents commits + Laravel hot paths.
#
# Usage: security-police-preflight.sh [digest_file]
# Env:
#   SERRA_REPO_ROOT, AGENT_GH_REPO (default Luipy56/laravel-ecommerce)
#   SECURITY_POLICE_PREFLIGHT_READONLY=1
#   AGENT_016_SKIP_IF_OPEN=1  (legacy: skip the scan while any security-police issue is open)
#   AGENT_016_LOOKBACK_DAYS (default 7)
#   AGENT_016_SLICE (optional hunt slice: client-idor|admin-authz|payments|tokens-uploads-mail)
#   AGENT_SECURITY_POLICE_ALWAYS=1  (does not change digest; loop uses it)

set -euo pipefail

ROOT="${SERRA_REPO_ROOT:-$(cd "$(dirname "$0")/.." && pwd)}"
STATE_DIR="${ROOT}/autoagents/016-security-police"
STAMP_FILE="${STATE_DIR}/time-of-last-review.txt"
SEEN_FILE="${STATE_DIR}/seen-fingerprints.txt"
CTX="${1:-}"
GH_REPO="${AGENT_GH_REPO:-Luipy56/laravel-ecommerce}"
READONLY="${SECURITY_POLICE_PREFLIGHT_READONLY:-1}"
LOOKBACK_DAYS="${AGENT_016_LOOKBACK_DAYS:-7}"
BRANCH="${AGENT_GIT_BRANCH:-autoagents}"

mkdir -p "$STATE_DIR"
if [[ -n "$CTX" ]]; then
  mkdir -p "$(dirname "$CTX")"
  : >"$CTX"
fi

emit() {
  if [[ -n "$CTX" ]]; then
    echo "$*" >>"$CTX"
  else
    echo "$*"
  fi
}

LAST_ISO=""
if [[ -f "$STAMP_FILE" ]]; then
  LAST_ISO=$(grep -oE '[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z' "$STAMP_FILE" 2>/dev/null | tail -1 || true)
fi

age_days=999
if [[ -n "$LAST_ISO" ]]; then
  last_epoch=$(date -u -d "$LAST_ISO" +%s 2>/dev/null || echo 0)
  now_epoch=$(date -u +%s)
  if (( last_epoch > 0 && now_epoch >= last_epoch )); then
    age_days=$(( (now_epoch - last_epoch) / 86400 ))
  fi
fi

G016_OK=1
G016_GH_OK=0
G016_GH_AUTH_FAILED=0
G016_WEEKLY_DUE=0
G016_SKIP_OPEN=0
G016_OPEN_COUNT=0
G016_DAYS_SINCE_LAST_REVIEW="$age_days"

if (( age_days >= 7 )); then
  G016_WEEKLY_DUE=1
fi

emit "serra-stage 016 security police preflight — $(date -u +%Y-%m-%dT%H:%M:%SZ) (UTC)"
emit "repo: ${GH_REPO}  branch: ${BRANCH}  stack: Laravel API + React (not POS/FastAPI)"
emit "lookback_days: ${LOOKBACK_DAYS}"
emit "last_stamp: ${LAST_ISO:-never} age_days=${age_days}"
emit "mode: report-only (no code fixes, no FEAT intake)"
emit "slice: ${AGENT_016_SLICE:-full}"
emit "already_filed: do not re-file payments-checkout-demo-skip (#59) or uploads-personalized-solution-public (#60); hunt NEW fingerprints only"

if command -v gh >/dev/null 2>&1 && gh auth status --hostname github.com >/dev/null 2>&1; then
  G016_GH_OK=1
  open_json=$(NO_COLOR=1 GH_PAGER=cat gh issue list --repo "$GH_REPO" --label security-police --state open --limit 40 --json number,title 2>/dev/null || echo "[]")
  G016_OPEN_COUNT=$(printf '%s' "$open_json" | python3 -c 'import json,sys; print(len(json.load(sys.stdin)))' 2>/dev/null || echo 0)
  emit "open_security_police_issues: ${G016_OPEN_COUNT}"
  printf '%s' "$open_json" | python3 -c 'import json,sys
for i in json.load(sys.stdin):
    print("OPEN #%s %s" % (i.get("number"), i.get("title","")))' 2>/dev/null | while IFS= read -r line; do emit "$line"; done
  # Open issues stay visible for humans. They must not stop the next hunt:
  # fingerprint dedupe prevents re-filing the same defect. Legacy hard-skip:
  # AGENT_016_SKIP_IF_OPEN=1
  if (( G016_OPEN_COUNT > 0 )) && [[ "${AGENT_016_SKIP_IF_OPEN:-0}" == "1" ]]; then
    G016_SKIP_OPEN=1
  fi
  emit ""
  emit "=== Known fingerprints (open+closed, last 50 security-police issues) ==="
  NO_COLOR=1 GH_PAGER=cat gh issue list --repo "$GH_REPO" --label security-police --state all --limit 50 --json number,title,body,state 2>/dev/null \
    | python3 -c '
import json,sys,re
try:
    rows=json.load(sys.stdin)
except Exception:
    rows=[]
fps=[]
for i in rows:
    body=i.get("body") or ""
    m=re.search(r"security-police:\s*([a-z0-9][a-z0-9-]{2,80})", body)
    fp=m.group(1) if m else ""
    print("#%s %s fp=%s %s" % (i.get("number"), i.get("state"), fp or "-", (i.get("title") or "")[:80]))
    if fp:
        fps.append(fp)
print("FINGERPRINTS " + " ".join(fps) if fps else "FINGERPRINTS (none)")
' | while IFS= read -r line; do emit "$line"; done
else
  G016_OK=0
  if command -v gh >/dev/null 2>&1; then
    G016_GH_AUTH_FAILED=1
  fi
  emit "gh unavailable or not authenticated"
fi

if [[ -f "$SEEN_FILE" ]]; then
  emit ""
  emit "=== seen-fingerprints.txt ==="
  while IFS= read -r line; do emit "$line"; done <"$SEEN_FILE"
fi

emit ""
emit "=== Recent ${BRANCH} commits (security-relevant paths preferred) ==="
if git -C "$ROOT" rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  git -C "$ROOT" log "${BRANCH}" --since="${LOOKBACK_DAYS} days ago" --pretty=format:'%h %ad %s' --date=short -- \
    app routes resources/js database 2>/dev/null | head -n 40 | while IFS= read -r line; do emit "$line"; done
  emit ""
else
  emit "(not a git checkout)"
fi

emit ""
emit "=== Hot paths (Laravel / React Serra) ==="
SLICE="${AGENT_016_SLICE:-full}"
emit "active_slice: ${SLICE}"
case "$SLICE" in
  client-idor)
    emit "FOCUS client ownership / IDOR"
    emit "routes/api.php — auth + client.verified: orders, invoices, delivery notes, addresses, contacts, returns, profile export, favorites, purchases"
    emit "app/Http/Controllers/Api/OrderController.php"
    emit "app/Http/Controllers/Api/UserController.php"
    emit "app/Http/Controllers/Api/ReturnRequestController.php"
    emit "app/Http/Controllers/Api/PurchasedProductsController.php"
    emit "app/Http/Controllers/Api/FavoriteController.php"
    emit "app/Http/Controllers/Api/CartController.php"
    emit "app/Http/Controllers/Api/ReportController.php — auth.client_or_admin"
    ;;
  admin-authz)
    emit "FOCUS admin guard / privilege"
    emit "routes/api.php — auth:admin prefix, POST admin/login, apiResource admins"
    emit "app/Http/Controllers/Api/AdminAuthController.php"
    emit "app/Http/Controllers/Api/AdminAdminController.php"
    emit "app/Http/Controllers/Api/AdminOrderController.php"
    emit "app/Http/Controllers/Api/AdminClientController.php"
    emit "app/Http/Controllers/Api/AdminDataExplorerController.php"
    emit "app/Http/Controllers/Api/AdminReturnRequestController.php"
    emit "app/Http/Controllers/Api/AdminShopSettingsController.php"
    emit "app/Http/Controllers/Api/AdminChatController.php"
    ;;
  payments)
    emit "FOCUS payments / webhooks / confirm"
    emit "app/Http/Controllers/Api/PaymentWebhookController.php"
    emit "app/Http/Controllers/Api/StripeCheckoutConfirmController.php"
    emit "app/Http/Controllers/Api/RevolutCheckoutConfirmController.php"
    emit "app/Http/Controllers/Api/PayPalPaymentController.php"
    emit "app/Http/Controllers/Api/OrderController.php — pay, checkout, waive-installation"
    emit "app/Services/Payments/"
    emit "Do not re-file payments-checkout-demo-skip"
    ;;
  tokens-uploads-mail)
    emit "FOCUS public tokens, remaining uploads, mail, PII leaks"
    emit "app/Http/Controllers/Api/PublicPersonalizedSolutionController.php"
    emit "app/Http/Controllers/Api/PersonalizedSolutionController.php — already filed uploads-personalized-solution-public; look for other leaks"
    emit "app/Http/Controllers/Api/AdminChatController.php — downloads token"
    emit "app/Http/Controllers/Api/AdminSendEmailController.php"
    emit "app/Http/Controllers/Api/AdminProductController.php — image upload path"
    emit "app/Http/Controllers/Api/AdminPackController.php"
    emit "app/Http/Controllers/Api/ShopPublicSettingsController.php"
    emit "storage/logs and JSON error bodies — secrets/PII"
    ;;
  *)
    emit "FOCUS full remaining surface (skip already filed fingerprints)"
    emit "routes/api.php — auth, auth:admin, orders, payments, public personalized-solution tokens"
    emit "app/Http/Controllers/Api/OrderController.php"
    emit "app/Http/Controllers/Api/UserController.php"
    emit "app/Http/Controllers/Api/ReturnRequestController.php"
    emit "app/Http/Controllers/Api/PaymentWebhookController.php"
    emit "app/Http/Controllers/Api/StripeCheckoutConfirmController.php"
    emit "app/Http/Controllers/Api/RevolutCheckoutConfirmController.php"
    emit "app/Http/Controllers/Api/PayPalPaymentController.php"
    emit "app/Http/Controllers/Api/AdminAuthController.php"
    emit "app/Http/Controllers/Api/AdminAdminController.php"
    emit "app/Http/Controllers/Api/AdminOrderController.php"
    emit "app/Http/Controllers/Api/AdminDataExplorerController.php"
    emit "app/Http/Controllers/Api/AdminSendEmailController.php"
    emit "app/Http/Controllers/Api/AdminChatController.php"
    emit "app/Http/Controllers/Api/PublicPersonalizedSolutionController.php"
    emit "app/Http/Controllers/Api/ReportController.php"
    ;;
esac
emit "resources/js/ — do not treat UI taste as security"

emit ""
emit "=== Preflight summary ==="
emit "G016_OK=${G016_OK}"
emit "G016_GH_OK=${G016_GH_OK}"
emit "G016_GH_AUTH_FAILED=${G016_GH_AUTH_FAILED}"
emit "G016_WEEKLY_DUE=${G016_WEEKLY_DUE}"
emit "G016_SKIP_OPEN=${G016_SKIP_OPEN}"
emit "G016_OPEN_COUNT=${G016_OPEN_COUNT}"
emit "G016_DAYS_SINCE_LAST_REVIEW=${G016_DAYS_SINCE_LAST_REVIEW}"

# Stamp files stay local; never rewrite them from a readonly digest.
: "$READONLY"
exit 0
