#!/usr/bin/env bash
# Deterministic notify after a 016 run. No LLM.
# Mail: Automail → AGENT_016_MAIL_TO (default yoelberjaga@gmail.com)
# Discord: Maestro bot → channel 1564636718051762236 (project-serra)
# Never prints tokens. Never includes secrets in the message body.

set -euo pipefail

ROOT="${SERRA_REPO_ROOT:-$(cd "$(dirname "$0")/.." && pwd)}"
STATE_DIR="${ROOT}/autoagents/016-security-police"
REPORT="${STATE_DIR}/last-run.json"
STAMP="${STATE_DIR}/time-of-last-review.txt"
MAIL_TO="${AGENT_016_MAIL_TO:-yoelberjaga@gmail.com}"
DISCORD_CHANNEL_ID="${AGENT_016_DISCORD_CHANNEL_ID:-1564636718051762236}"
MAESTRO_ENV="${MAESTRO_ENV_FILE:-/root/bots/maestro/.env}"
AUTOMAIL_URL="${AUTOMAIL_URL:-https://automail.lu-zero.ldeluipy.es/api/send.php}"
AUTOMAIL_CONFIG="${AUTOMAIL_CONFIG:-/var/www/automail.lu-zero.ldeluipy.es/private/config.php}"

utc=$(date -u +%Y-%m-%dT%H:%M:%SZ)
stamp_line="(no stamp)"
if [[ -f "$STAMP" ]]; then
  stamp_line=$(grep -E '^[0-9]{4}-' "$STAMP" | tail -1 || echo "(no stamp)")
fi

summary=$(python3 - "$REPORT" "$stamp_line" "$utc" <<'PY'
import json, sys, os
report, stamp, utc = sys.argv[1], sys.argv[2], sys.argv[3]
data = {}
if os.path.isfile(report):
    try:
        data = json.load(open(report, encoding="utf-8"))
    except Exception:
        data = {}
outcome = str(data.get("outcome") or "UNKNOWN")
note = str(data.get("note") or "")
issues = data.get("issues") or []
if outcome == "SKIP":
    raise SystemExit(0)
if outcome == "CLEAN" and __import__("os").environ.get("AGENT_016_NOTIFY_CLEAN", "1") != "1":
    raise SystemExit(0)
lines = [
    "Serra stage · 016 security police (report-only)",
    "UTC: %s" % utc,
    "Outcome: %s" % outcome,
    "Stamp: %s" % stamp,
]
if note:
    lines.append("Note: %s" % note[:300])
if issues:
    lines.append("Issues:")
    for it in issues[:5]:
        num = it.get("number") or "?"
        title = str(it.get("title") or "")[:80]
        sev = it.get("severity") or ""
        fp = it.get("fingerprint") or ""
        lines.append("- #%s %s %s fp=%s" % (num, sev, title, fp))
        if num and str(num).isdigit():
            lines.append("  https://github.com/Luipy56/laravel-ecommerce/issues/%s" % num)
else:
    lines.append("Issues: none")
lines.append("Public GitHub text stays vague. No secrets in this notice.")
print("\n".join(lines))
PY
)
if [[ -z "$summary" ]]; then
  echo "----- 016 notify skip: no operator notice for this outcome"
  exit 0
fi

# Discord (plain text, automatic)
if [[ -f "$MAESTRO_ENV" ]]; then
  DISCORD_TOKEN=$(grep -E '^DISCORD_TOKEN=' "$MAESTRO_ENV" | head -1 | cut -d= -f2-)
else
  DISCORD_TOKEN=""
fi
if [[ -n "${DISCORD_TOKEN}" ]]; then
  payload=$(python3 -c 'import json,sys; print(json.dumps({"content": sys.stdin.read()[:1800]}))' <<<"$summary")
  http=$(curl -sS -o /tmp/serra-016-discord.out -w "%{http_code}" \
    -X POST "https://discord.com/api/v10/channels/${DISCORD_CHANNEL_ID}/messages" \
    -H "Authorization: Bot ${DISCORD_TOKEN}" \
    -H "Content-Type: application/json" \
    -H "User-Agent: SerraSecurityPolice/1.0" \
    --data "$payload" || echo "000")
  rm -f /tmp/serra-016-discord.out
  echo "----- 016 notify discord http=${http}"
else
  echo "----- 016 notify discord skip: DISCORD_TOKEN missing" >&2
fi

# Mail via Automail (token read locally, never echoed)
token=""
if [[ -f "$AUTOMAIL_CONFIG" ]]; then
  token=$(php -r '$c=include $argv[1]; echo is_array($c)?($c["api_token"]??""):"";' "$AUTOMAIL_CONFIG" 2>/dev/null || true)
fi
if [[ -n "$token" ]]; then
  mail_json=$(python3 -c 'import json,sys; print(json.dumps({"to":sys.argv[1],"subject":sys.argv[2],"text":sys.argv[3]}))' \
    "$MAIL_TO" "[Serra stage] 016 security police" "$summary")
  http=$(curl -sS -o /tmp/serra-016-mail.out -w "%{http_code}" \
    -X POST "$AUTOMAIL_URL" \
    -H "Authorization: Bearer ${token}" \
    -H "Content-Type: application/json" \
    --data "$mail_json" || echo "000")
  rm -f /tmp/serra-016-mail.out
  echo "----- 016 notify mail http=${http} to=${MAIL_TO}"
else
  echo "----- 016 notify mail skip: automail token unavailable" >&2
fi
