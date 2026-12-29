#!/usr/bin/env bash
# Multi-pass 016 hunt on Serra stage. Report-only. Does not start the coding loop.
# Continues after a CLEAN slice so later slices still run. Fingerprint dedupe prevents re-filing.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"
export PATH="/root/.local/bin:/usr/local/bin:${PATH}"
export AGENT_GH_REPO="${AGENT_GH_REPO:-Luipy56/laravel-ecommerce}"
export AGENT_GIT_BRANCH="${AGENT_GIT_BRANCH:-autoagents}"
export AGENT_SECURITY_POLICE_ALWAYS=1
export AGENT_016_NOTIFY_CLEAN="${AGENT_016_NOTIFY_CLEAN:-0}"

STAMP="${ROOT}/autoagents/016-security-police/time-of-last-review.txt"
REPORT="${ROOT}/autoagents/016-security-police/last-run.json"
SLICES=(${AGENT_016_CAMPAIGN_SLICES:-client-idor admin-authz payments tokens-uploads-mail})
MAX="${AGENT_016_CAMPAIGN_MAX:-4}"

echo "----- 016 campaign start $(date -u +%Y-%m-%dT%H:%M:%SZ) slices=${SLICES[*]} max=${MAX}"

n=0
for slice in "${SLICES[@]}"; do
  n=$((n + 1))
  if (( n > MAX )); then
    break
  fi
  before=""
  if [[ -f "$STAMP" ]]; then
    before=$(grep -E '^[0-9]{4}-' "$STAMP" | tail -1 || true)
  fi
  echo "----- 016 campaign pass ${n}/${MAX} slice=${slice}"
  export AGENT_016_SLICE="$slice"
  ./autoagents/autoagents-loop.sh security-police
  after=""
  if [[ -f "$STAMP" ]]; then
    after=$(grep -E '^[0-9]{4}-' "$STAMP" | tail -1 || true)
  fi
  outcome=""
  if [[ -f "$REPORT" ]]; then
    outcome=$(python3 -c 'import json,sys; print((json.load(open(sys.argv[1])).get("outcome") or "").upper())' "$REPORT" 2>/dev/null || true)
  fi
  echo "----- 016 campaign pass ${n} stamp_changed=$([[ "$after" != "$before" ]] && echo 1 || echo 0) outcome=${outcome:-unknown}"
  if [[ "$after" == "$before" ]]; then
    echo "----- 016 campaign stop: stamp did not change (agent may have failed)" >&2
    break
  fi
  if [[ "$outcome" == "CLEAN" ]]; then
    echo "----- 016 campaign slice ${slice} CLEAN; continue"
  fi
done

echo "----- 016 campaign end $(date -u +%Y-%m-%dT%H:%M:%SZ)"
