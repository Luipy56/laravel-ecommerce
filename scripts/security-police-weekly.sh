#!/usr/bin/env bash
# Weekly 016 runner for Serra stage. Report-only. Does not start the full coding loop.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"
export PATH="/root/.local/bin:/usr/local/bin:${PATH}"
export AGENT_GH_REPO="${AGENT_GH_REPO:-Luipy56/laravel-ecommerce}"
export AGENT_GIT_BRANCH="${AGENT_GIT_BRANCH:-autoagents}"
exec ./autoagents/autoagents-loop.sh security-police
