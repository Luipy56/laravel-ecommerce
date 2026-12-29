#!/usr/bin/env bash
# autoagents loop orchestrator for laravel-ecommerce. Run from repo root:
#   ./autoagents/autoagents-loop.sh [COMMAND]
#
# Requires: cursor-agent on PATH, gh authenticated (see scripts/setup-autoagents-gh.sh).

set -euo pipefail

SCRIPTDIR="$(cd "$(dirname "$0")" && pwd)"
TASKDIR="${SCRIPTDIR}/tasks"
REPO_ROOT="$(cd "${SCRIPTDIR}/.." && pwd)"
sleepminutes="${AGENT_LOOP_SLEEP_MINUTES:-5}"
sleepseconds=$((sleepminutes * 60))
AGENT_LOOP_TMP="${AGENT_LOOP_TMP:-${SCRIPTDIR}/var/loop}"
GH_REPO="${AGENT_GH_REPO:-Luipy56/laravel-ecommerce}"
GIT_BRANCH="${AGENT_GIT_BRANCH:-autoagents}"
LAST_REVIEW_FILE="${SCRIPTDIR}/001-gh-reviewer/time-of-last-review.txt"
SECURITY_POLICE_PREFLIGHT="${REPO_ROOT}/scripts/security-police-preflight.sh"
SECURITY_POLICE_NOTIFY="${REPO_ROOT}/scripts/security-police-notify.sh"
SECURITY_STAMP_FILE="${SCRIPTDIR}/016-security-police/time-of-last-review.txt"
ENV_FILE="${SCRIPTDIR}/.env"
LARAVEL_LOG="${REPO_ROOT}/storage/logs/laravel.log"

if [[ -f "$ENV_FILE" ]]; then
  # shellcheck disable=SC1090
  set -a && source "$ENV_FILE" && set +a
fi

# Force Luipy identity for all agent commits (cursor-agent otherwise invents autoagents-committer).
export GIT_AUTHOR_NAME="${AGENT_GIT_AUTHOR_NAME:-Luipy56}"
export GIT_AUTHOR_EMAIL="${AGENT_GIT_AUTHOR_EMAIL:-yoelberjaga@gmail.com}"
export GIT_COMMITTER_NAME="${AGENT_GIT_COMMITTER_NAME:-$GIT_AUTHOR_NAME}"
export GIT_COMMITTER_EMAIL="${AGENT_GIT_COMMITTER_EMAIL:-$GIT_AUTHOR_EMAIL}"

ensure_gh_auth() {
  if command -v gh >/dev/null 2>&1 && gh auth status --hostname github.com >/dev/null 2>&1; then
    return 0
  fi
  if [[ -n "${GH_TOKEN:-}" ]] && command -v gh >/dev/null 2>&1; then
    printf '%s\n' "$GH_TOKEN" | gh auth login --hostname github.com --with-token >/dev/null 2>&1 || true
    gh auth status --hostname github.com >/dev/null 2>&1
    return $?
  fi
  return 1
}

cd "$SCRIPTDIR" || exit 1

[[ " $* " == *" --dashboard "* ]] && "$SCRIPTDIR/autoagents-dashboard.sh" &
_a=(); for _x in "$@"; do [[ "$_x" != "--dashboard" ]] && _a+=("$_x"); done; set -- "${_a[@]}"

have_cursor_agent() {
  command -v cursor-agent >/dev/null 2>&1
}

issue_labels_skip_001() {
  local labels="$1"
  [[ "$labels" == *"waiting for human validation"* ]] && return 0
  [[ "$labels" == *"agent:planned"* ]] && return 0
  [[ "$labels" == *"security-police"* ]] && return 0
  [[ ",${labels}," == *",security,"* ]] && return 0
  return 1
}

issue_linked_in_root_tasks() {
  local num="$1"
  local f bn
  shopt -s nullglob
  for f in "$TASKDIR"/*.md; do
    bn=$(basename "$f")
    [[ "$bn" == "README.md" ]] && continue
    [[ "$bn" == "TEMPLATE.md" ]] && continue
    if grep -qE "#${num}([^0-9]|$)|/issues/${num}([^0-9]|$)" "$f" 2>/dev/null; then
      shopt -u nullglob
      return 0
    fi
    if [[ "$bn" == FEAT-${num}-* ]]; then
      shopt -u nullglob
      return 0
    fi
  done
  shopt -u nullglob
  return 1
}

last_review_iso_utc() {
  [[ -f "$LAST_REVIEW_FILE" ]] || return 0
  head -1 "$LAST_REVIEW_FILE" | grep -oE '^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z' | head -1 || true
}

gh_stderr_looks_like_auth_failure() {
  local f="$1"
  [[ -f "$f" ]] || return 1
  grep -qiE '401|Bad credentials|bad credentials|not authenticated|Authentication failed|HTTP 401|must be authenticated|not logged in|gh auth login|could not authenticate|invalid.*token' "$f" 2>/dev/null
}

docker_container_name() {
  local svc="$1"
  local c
  for c in "laravel-ecommerce-${svc}-1" "${svc}"; do
    if docker inspect "$c" >/dev/null 2>&1; then
      printf '%s' "$c"
      return 0
    fi
  done
  return 1
}

prepare_001_preflight_context() {
  local ctx="$1"
  mkdir -p "$(dirname "$ctx")"
  G001_GH_OK=0
  G001_GH_AUTH_FAILED=0
  G001_UNTRACKED_ISSUES=0
  G001_LOG_SIGNALS=0
  local utc
  utc=$(date -u "+%Y-%m-%dT%H:%M:%SZ")
  {
    echo "autoagents 001 preflight — $utc (UTC)"
    echo "repo: $GH_REPO  branch: $GIT_BRANCH  tasks: $TASKDIR"
    echo ""
    echo "=== GitHub (open issues, limit 40) ==="
  } >"$ctx"

  local gh_list_err gh_api_err
  gh_list_err="$(dirname "$ctx")/gh-issue-list-stderr.$$"
  gh_api_err="$(dirname "$ctx")/gh-api-stderr.$$"
  rm -f "$gh_list_err" "$gh_api_err"

  if command -v gh >/dev/null 2>&1; then
    if gh issue list --repo "$GH_REPO" --state open -L 40 --json number,title,labels,url,updatedAt >>"$ctx" 2>"$gh_list_err"; then
      rm -f "$gh_list_err"
      G001_GH_OK=1
      local num labels untracked=0
      while IFS=$'\t' read -r num labels; do
        [[ -z "${num:-}" ]] && continue
        if issue_labels_skip_001 "$labels"; then
          echo "SKIPPED_FOR_001 issue #${num} (${labels})" >>"$ctx"
          continue
        fi
        if ! issue_linked_in_root_tasks "$num"; then
          untracked=$((untracked + 1))
          echo "UNTRACKED_IN_TASKS issue #$num" >>"$ctx"
        fi
      done < <(gh issue list --repo "$GH_REPO" --state open -L 40 --json number,labels -q '.[] | "\(.number)\t\([.labels[].name] | join(","))"' 2>/dev/null || true)
      G001_UNTRACKED_ISSUES=$untracked
    else
      {
        echo "(gh issue list failed — see stderr below — trying REST fallback)"
        echo "=== gh issue list stderr ==="
        cat "$gh_list_err" 2>/dev/null || true
      } >>"$ctx"
      if gh_stderr_looks_like_auth_failure "$gh_list_err"; then
        G001_GH_AUTH_FAILED=1
      fi
      rm -f "$gh_list_err"
      {
        echo ""
        echo "=== gh api fallback: repos/${GH_REPO}/issues?state=open&per_page=40 (no PRs) ==="
      } >>"$ctx"
      if gh api "repos/${GH_REPO}/issues?state=open&per_page=40" \
        --jq '.[] | select(.pull_request == null) | {number,title,labels:[.labels[].name],updatedAt,url}' >>"$ctx" 2>"$gh_api_err"; then
        rm -f "$gh_api_err"
        G001_GH_OK=1
        G001_GH_AUTH_FAILED=0
        local num2 labels2 untracked2=0
        while IFS=$'\t' read -r num2 labels2; do
          [[ -z "${num2:-}" ]] && continue
          if issue_labels_skip_001 "$labels2"; then
            echo "SKIPPED_FOR_001 issue #${num2} (${labels2})" >>"$ctx"
            continue
          fi
          if ! issue_linked_in_root_tasks "$num2"; then
            untracked2=$((untracked2 + 1))
            echo "UNTRACKED_IN_TASKS issue #$num2" >>"$ctx"
          fi
        done < <(gh api "repos/${GH_REPO}/issues?state=open&per_page=40" --jq '.[] | select(.pull_request == null) | "\(.number)\t\([.labels[].name] | join(","))"' 2>/dev/null || true)
        G001_UNTRACKED_ISSUES=$untracked2
      else
        {
          echo "(gh api fallback also failed — stderr:"
          cat "$gh_api_err" 2>/dev/null || true
          echo ")"
          echo "Fix: ./scripts/setup-autoagents-gh.sh  or  export GH_TOKEN=<token with repo scope>"
        } >>"$ctx"
        if gh_stderr_looks_like_auth_failure "$gh_api_err"; then
          G001_GH_AUTH_FAILED=1
        fi
        rm -f "$gh_api_err"
      fi
    fi
  else
    echo "(gh not on PATH — run scripts/setup-autoagents-gh.sh)" >>"$ctx"
  fi

  {
    echo ""
    echo "=== Laravel log + Docker heuristics (app, nginx, queue) ==="
  } >>"$ctx"

  local last_iso
  last_iso=$(last_review_iso_utc)
  local log_args=()
  if [[ -n "$last_iso" ]]; then
    log_args=(--since "$last_iso")
  else
    log_args=(--tail 800)
  fi

  if [[ -f "$LARAVEL_LOG" ]]; then
    echo "" >>"$ctx"
    echo "--- storage/logs/laravel.log (tail since last review or 200 lines) ---" >>"$ctx"
    local laravel_hits
    if [[ -n "$last_iso" ]]; then
      laravel_hits=$(grep -iE 'error|exception|critical|emergency' "$LARAVEL_LOG" 2>/dev/null | tail -n 80 || true)
    else
      laravel_hits=$(tail -n 200 "$LARAVEL_LOG" | grep -iE 'error|exception|critical|emergency' 2>/dev/null | tail -n 80 || true)
    fi
    if [[ -n "$laravel_hits" ]]; then
      G001_LOG_SIGNALS=1
      printf '%s\n' "$laravel_hits" >>"$ctx"
    else
      echo "(no error-level matches in sampled window)" >>"$ctx"
    fi
  else
    echo "(laravel.log not present at $LARAVEL_LOG)" >>"$ctx"
  fi

  if docker info >/dev/null 2>&1; then
    local c raw hits svc
    for svc in app nginx queue; do
      c=$(docker_container_name "$svc" || true)
      if [[ -n "$c" ]]; then
        echo "" >>"$ctx"
        echo "--- $c (${log_args[*]}) ---" >>"$ctx"
        raw=$(docker logs "$c" "${log_args[@]}" 2>&1 || true)
        hits=$(printf '%s\n' "$raw" | grep -iE \
          'traceback|panic|fatal|FATAL|error level|level=error|"level":"error"|Internal Server|502 Bad Gateway|503 Service|connection refused|SQLSTATE|QueryException' \
          | head -n 80 || true)
        if [[ -z "$hits" ]]; then
          hits=$(printf '%s\n' "$raw" | grep -iE 'error|warn|fail' | grep -viE 'level=debug|no error' | head -n 40 || true)
        fi
        if [[ -n "$hits" ]]; then
          G001_LOG_SIGNALS=1
          printf '%s\n' "$hits" >>"$ctx"
        else
          echo "(no heuristic matches in sampled window)" >>"$ctx"
        fi
      else
        echo "" >>"$ctx"
        echo "--- docker service ${svc} (container not present) ---" >>"$ctx"
      fi
    done
  else
    echo "Docker not available — container log pass skipped." >>"$ctx"
  fi

  {
    echo ""
    echo "=== Preflight summary ==="
    echo "G001_GH_OK=$G001_GH_OK G001_GH_AUTH_FAILED=$G001_GH_AUTH_FAILED G001_UNTRACKED_ISSUES=$G001_UNTRACKED_ISSUES G001_LOG_SIGNALS=$G001_LOG_SIGNALS"
  } >>"$ctx"
}

should_run_001_cursor_agent() {
  if [[ "${AGENT_001_SKIP_PREFLIGHT:-0}" == "1" ]]; then
    return 0
  fi
  if [[ "${AGENT_LOG_REVIEWER_ALWAYS:-0}" == "1" ]]; then
    return 0
  fi
  if [[ "$G001_LOG_SIGNALS" == "1" ]]; then
    if [[ "${AGENT_001_LOCAL_LOG_REVIEWER:-1}" != "0" ]] && [[ "$G001_GH_OK" == "1" ]] && [[ "${G001_UNTRACKED_ISSUES:-0}" -eq 0 ]]; then
      return 1
    fi
    return 0
  fi
  if [[ "$G001_GH_OK" == "1" ]] && [[ "${G001_UNTRACKED_ISSUES:-0}" -gt 0 ]]; then
    return 0
  fi
  if [[ "$G001_GH_OK" == "0" ]] && [[ "${AGENT_001_RUN_WHEN_GH_UNKNOWN:-0}" == "1" ]]; then
    return 0
  fi
  return 1
}

sync_repo() {
  if [[ "${AGENT_GIT_SYNC:-1}" == "0" ]]; then
    echo "----- git sync (skip: AGENT_GIT_SYNC=0)"
    return 0
  fi
  echo "-----> git sync ${GIT_BRANCH} $(date "+%Y-%m-%d %H:%M:%S") <----"
  if ! bash "${REPO_ROOT}/scripts/git-sync-autoagents-branch.sh"; then
    echo "ERROR: git sync failed. Resolve and retry." >&2
    return 1
  fi
}

any_root_task_glob() {
  shopt -s nullglob
  local g matches
  for g in "$@"; do
    matches=("$TASKDIR"/$g)
    if (( ${#matches[@]} > 0 )); then
      shopt -u nullglob
      return 0
    fi
  done
  shopt -u nullglob
  return 1
}

has_repo_uncommitted_changes() {
  ( cd "$REPO_ROOT" && { ! git diff --quiet 2>/dev/null || ! git diff --staged --quiet 2>/dev/null; } )
}

# Paths changed vs HEAD plus untracked (excluding ignored), one per line.
changed_paths_vs_head() {
  ( cd "$REPO_ROOT" && {
    git diff --name-only HEAD 2>/dev/null || true
    git ls-files --others --exclude-standard 2>/dev/null || true
  } | sort -u )
}

# Idle-noise allowlist: 001 stamp / loop digest / accidental semver with no product work.
is_idle_noise_path() {
  case "$1" in
    autoagents/001-gh-reviewer/time-of-last-review.txt) return 0 ;;
    autoagents/016-security-police/time-of-last-review.txt) return 0 ;;
    autoagents/016-security-police/last-run.json) return 0 ;;
    autoagents/016-security-police/seen-fingerprints.txt) return 0 ;;
    autoagents/var/loop/*) return 0 ;;
    var/loop/*) return 0 ;;
    package.json|package-lock.json) return 0 ;;
    *) return 1 ;;
  esac
}

# True when every dirty path is idle noise (stamp and/or package.json bump alone).
is_idle_noise_only_worktree() {
  local f had=0
  while IFS= read -r f; do
    [[ -z "$f" ]] && continue
    had=1
    is_idle_noise_path "$f" || return 1
  done < <(changed_paths_vs_head)
  ((had == 1))
}

# True when the dirty tree is only 001 reviewer watermark / loop digest (no product work).
is_watermark_only_worktree() {
  local f had=0
  while IFS= read -r f; do
    [[ -z "$f" ]] && continue
    had=1
    case "$f" in
      autoagents/001-gh-reviewer/time-of-last-review.txt) ;;
      autoagents/016-security-police/time-of-last-review.txt) ;;
      autoagents/016-security-police/last-run.json) ;;
      autoagents/016-security-police/seen-fingerprints.txt) ;;
      autoagents/var/loop/*) ;;
      var/loop/*) ;;
      *) return 1 ;;
    esac
  done < <(changed_paths_vs_head)
  ((had == 1))
}

# Restore accidental package.json bumps from idle 001 runs. Leave stamp local (gitignored).
# Returns 0 when the tree was idle-noise-only (after discard may be clean or stamp-only).
discard_idle_001_noise() {
  if ! is_idle_noise_only_worktree; then
    return 1
  fi
  (
    cd "$REPO_ROOT" || exit 1
    if ! git diff --quiet -- package.json package-lock.json 2>/dev/null \
      || ! git diff --staged --quiet -- package.json package-lock.json 2>/dev/null; then
      git restore --staged --worktree -- package.json package-lock.json 2>/dev/null \
        || git checkout -- package.json package-lock.json 2>/dev/null \
        || true
      echo "----- discarded idle package.json bump (001 noise; no product work)"
    fi
  )
  return 0
}

run_agent() {
  local desc="$1" cond="$2" prompt="$3" msg="$4"
  local p="${SCRIPTDIR}/${prompt}"
  if [[ ! -f "$p" ]]; then
    echo "----- $desc (skip: missing prompt $prompt — see docs/agent-loop.md)"
    return 0
  fi
  if ! have_cursor_agent; then
    echo "----- $desc (skip: cursor-agent not on PATH)"
    return 0
  fi
  if eval "$cond" 2>/dev/null; then
    echo "-----> $desc $(date "+%Y-%m-%d %H:%M:%S") <----"
    echo "starting cursor-agent with prompt: $prompt"
    local prompt_body full_prompt
    prompt_body="$(cat "$p")"
    full_prompt="${prompt_body}

---

Loop message:
${msg}"
    set +e
    cursor-agent --yolo --print --trust --workspace "$REPO_ROOT" "$full_prompt"
    local _ca_rc=$?
    set -e
    if ((_ca_rc != 0)); then
      echo "----- $desc: cursor-agent exited ${_ca_rc} (continuing loop — non-fatal)" >&2
    fi
  else
    echo "----- $desc (skip: nothing to do)"
  fi
  echo "<-- end of $desc $(date "+%Y-%m-%d %H:%M:%S") -->"
  echo "--------------------------------"
  echo ""
}

append_001_local_no_cursor_stamp() {
  local ctx="$1"
  local iso line
  iso=$(date -u +%Y-%m-%dT%H:%M:%SZ)
  line="${iso} UTC | 001 local (no cursor-agent) | FEAT: 0 | NEW: 0 | G001_GH_OK=${G001_GH_OK} G001_UNTRACKED_ISSUES=${G001_UNTRACKED_ISSUES} G001_LOG_SIGNALS=${G001_LOG_SIGNALS} | digest: ${ctx}"
  mkdir -p "$(dirname "$LAST_REVIEW_FILE")"
  printf '%s\n\n' "$line" >>"$LAST_REVIEW_FILE"
  {
    echo ""
    echo "=== 001 cursor-agent skipped (local log reviewer) ==="
    echo "$line"
  } >>"$ctx"
}

warn_001_github_auth_if_needed() {
  if [[ "${G001_GH_AUTH_FAILED:-0}" == "1" ]]; then
    echo "!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!" >&2
    echo "!!! 001 / GitHub: NOT AUTHENTICATED. Run ./scripts/setup-autoagents-gh.sh     !!!" >&2
    echo "!!! Digest: ${AGENT_LOOP_TMP}/001-latest-context.txt                          !!!" >&2
    echo "!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!" >&2
  fi
}

run_issue_checker_and_gh_sync() {
  if ! command -v python3 >/dev/null 2>&1; then
    echo "----- issue checker (skip: python3 not on PATH)"
    return 0
  fi
  ensure_gh_auth || true
  echo "----- issue checker (FEAT from open issues)"
  python3 "${SCRIPTDIR}/issue_checker_agent.py" || true
  echo "----- GitHub sync (FEAT → planned)"
  python3 "${SCRIPTDIR}/sync_github_from_tasks.py" planned || true
}

run_gh_sync_closed() {
  if ! command -v python3 >/dev/null 2>&1; then
    return 0
  fi
  echo "----- GitHub sync (CLOSED → comment + close, incl. done/)"
  python3 "${SCRIPTDIR}/sync_github_from_tasks.py" closed || true
}

step_log_reviewer() {
  echo "-----> log reviewer (001) <----"
  mkdir -p "$AGENT_LOOP_TMP"
  local ctx="${AGENT_LOOP_TMP}/001-latest-context.txt"
  prepare_001_preflight_context "$ctx"
  echo "----- 001 preflight digest: $ctx"
  warn_001_github_auth_if_needed
  if [[ "$G001_GH_OK" == "1" ]] && [[ "${G001_UNTRACKED_ISSUES:-0}" -gt 0 ]]; then
    run_issue_checker_and_gh_sync
    prepare_001_preflight_context "$ctx"
  fi
  if should_run_001_cursor_agent; then
    if ! have_cursor_agent; then
      echo "----- log reviewer (001) (skip: cursor-agent not on PATH)" >&2
      return 0
    fi
    if ! sync_repo; then
      echo "----- log reviewer (001) (skip: git sync failed)" >&2
      return 0
    fi
    prepare_001_preflight_context "$ctx"
    warn_001_github_auth_if_needed
    if ! should_run_001_cursor_agent; then
      echo "----- log reviewer (001) (skip after sync: gate closed)"
      return 0
    fi
    local msg
    msg="Run 001: Read the preflight digest first: autoagents/var/loop/001-latest-context.txt
(absolute: ${ctx})
Then follow 001-gh-reviewer.md — (A) GitHub → up to 3 × FEAT-<N>-*.md (issue_checker may have already created some). (B) Laravel logs / Docker → NEW-*.md only for real standing incidents. gh comment/label for any FEAT you create manually. Task conventions: autoagents/TASKS-README.md. Hard ban: no git commit/push, no npm version, no package.json/CHANGELOG edits; stamp file is gitignored local memory. Do your job."
    run_agent "log reviewer (001)" \
      "true" \
      "001-gh-reviewer.md" \
      "$msg"
  elif [[ "$G001_LOG_SIGNALS" == "1" ]] && [[ "$G001_GH_OK" == "1" ]] && [[ "${G001_UNTRACKED_ISSUES:-0}" -eq 0 ]] && [[ "${AGENT_001_LOCAL_LOG_REVIEWER:-1}" != "0" ]]; then
    echo "----- log reviewer (001) (skip cursor-agent: log heuristics only, GitHub ok, zero untracked issues)"
    append_001_local_no_cursor_stamp "$ctx"
  else
    echo "----- log reviewer (001) (skip: nothing for 001)"
  fi
  # Safety net: 001 cursor-agent must not leave version bumps or pushable stamp noise.
  discard_idle_001_noise || true
}

step_feat() {
  if ! any_root_task_glob 'FEAT-*.md'; then
    echo "----- feature coding (FEAT) (skip: no FEAT-*.md)"
    return 0
  fi
  if ! sync_repo; then return 0; fi
  echo "-----> feature coding (FEAT) <----"
  run_agent "feature coding (FEAT)" \
    "any_root_task_glob 'FEAT-*.md'" \
    "010-feature-coder.md" \
    "Start feature coding now. Pick up a FEAT task if any. Do your job."
}

step_feature_coder_handoff() {
  if ! any_root_task_glob 'WIP-*.md'; then
    echo "----- feature coder handoff (012) (skip: no WIP-*.md)"
    return 0
  fi
  if ! sync_repo; then return 0; fi
  echo "-----> feature coder handoff (012) <----"
  run_agent "feature coder handoff (012)" \
    "any_root_task_glob 'WIP-*.md'" \
    "012-feature-coder-handoff.md" \
    "Handoff pass: review WIP-*.md; if complete per TASKS-README.md, rename to UNTESTED-*.md. Do your job."
}

step_coder() {
  if ! any_root_task_glob 'NEW-*.md' 'WIP-*.md'; then
    echo "----- coding (skip: no NEW-*.md or WIP-*.md)"
    return 0
  fi
  if ! sync_repo; then return 0; fi
  echo "-----> coding (NEW / WIP) <----"
  run_agent "coding" \
    "any_root_task_glob 'NEW-*.md' 'WIP-*.md'" \
    "002-coder/CODER.md" \
    "Start coding now. Prefer NEW → WIP; continue WIP to UNTESTED. Implement in this repo. Do your job."
}

step_tester() {
  if ! any_root_task_glob 'UNTESTED-*.md' 'TESTING-*.md'; then
    echo "----- testing (skip: no UNTESTED-*.md or TESTING-*.md)"
    return 0
  fi
  if ! sync_repo; then return 0; fi
  echo "-----> testing <----"
  run_agent "testing" \
    "any_root_task_glob 'UNTESTED-*.md' 'TESTING-*.md'" \
    "020-test.md" \
    "Start testing now. UNTESTED → TESTING → CLOSED (pass) or WIP (fail). Do your job."
}

step_closing_review() {
  if ! any_root_task_glob 'CLOSED-*.md'; then
    echo "----- closing reviewer (skip: no CLOSED-*.md)"
    return 0
  fi
  if ! sync_repo; then return 0; fi
  echo "-----> closing reviewer <----"
  run_agent "closing" \
    "any_root_task_glob 'CLOSED-*.md'" \
    "030-closing-reviewer.md" \
    "Process CLOSED-*.md; prepend summary; move to done/ with scripts/move-agent-task-to-done.sh. Do your job."
}

step_committer() {
  discard_idle_001_noise || true
  if ! has_repo_uncommitted_changes; then
    echo "----- committer (skip: no uncommitted changes)"
    return 0
  fi
  if is_watermark_only_worktree || is_idle_noise_only_worktree; then
    echo "----- committer (skip: 001 idle noise / watermark — local memory, no commit/push)"
    return 0
  fi
  if ! sync_repo; then return 0; fi
  discard_idle_001_noise || true
  if ! has_repo_uncommitted_changes; then
    echo "----- committer (skip after sync: clean tree)"
    return 0
  fi
  if is_watermark_only_worktree || is_idle_noise_only_worktree; then
    echo "----- committer (skip after sync: 001 idle noise / watermark — local memory, no commit/push)"
    return 0
  fi
  echo "-----> committer <----"

  if ! have_cursor_agent; then
    echo "----- committer (skip: cursor-agent not on PATH)"
    return 0
  fi
  run_agent "committer" \
    "has_repo_uncommitted_changes" \
    "040-committer.md" \
    "Check uncommitted changes on ${GIT_BRANCH}. If the only diffs are 001 stamp and/or package.json with no product/CHANGELOG/task work: restore package.json and stop (no commit). Otherwise update CHANGELOG.md and root package.json per .cursor/rules/commit-changelog-version.mdc; commit and push origin ${GIT_BRANCH}. Merge to master only per .cursor/rules/git-agent-branch-workflow.mdc. Do your job."
}

prepare_016_preflight_context() {
  local ctx="$1"
  G016_OK=0
  G016_GH_OK=0
  G016_WEEKLY_DUE=0
  G016_SKIP_OPEN=0
  G016_OPEN_COUNT=0
  G016_DAYS_SINCE_LAST_REVIEW=999
  if [[ ! -f "$SECURITY_POLICE_PREFLIGHT" ]]; then
    echo "G016 preflight script missing: $SECURITY_POLICE_PREFLIGHT" >"$ctx"
    return 0
  fi
  SECURITY_POLICE_PREFLIGHT_READONLY=1 SERRA_REPO_ROOT="$REPO_ROOT" AGENT_GH_REPO="$GH_REPO" \
    bash "$SECURITY_POLICE_PREFLIGHT" "$ctx" || true
  while IFS= read -r line || [[ -n "$line" ]]; do
    case "$line" in
      G016_OK=*) G016_OK="${line#G016_OK=}" ;;
      G016_GH_OK=*) G016_GH_OK="${line#G016_GH_OK=}" ;;
      G016_WEEKLY_DUE=*) G016_WEEKLY_DUE="${line#G016_WEEKLY_DUE=}" ;;
      G016_SKIP_OPEN=*) G016_SKIP_OPEN="${line#G016_SKIP_OPEN=}" ;;
      G016_OPEN_COUNT=*) G016_OPEN_COUNT="${line#G016_OPEN_COUNT=}" ;;
      G016_DAYS_SINCE_LAST_REVIEW=*) G016_DAYS_SINCE_LAST_REVIEW="${line#G016_DAYS_SINCE_LAST_REVIEW=}" ;;
    esac
  done < <(grep -E '^G016_' "$ctx" 2>/dev/null || true)
}

should_run_016_cursor_agent() {
  if [[ "${G016_SKIP_OPEN:-0}" == "1" ]]; then
    return 1
  fi
  [[ "${AGENT_SECURITY_POLICE_ALWAYS:-0}" == "1" ]] && return 0
  [[ "${AGENT_016_SKIP_PREFLIGHT:-0}" == "1" ]] && return 0
  [[ "${G016_OK:-0}" != "1" ]] && return 1
  [[ "${G016_WEEKLY_DUE:-0}" != "1" ]] && return 1
  return 0
}

step_security_police() {
  echo "-----> security police (016) <----"
  mkdir -p "$AGENT_LOOP_TMP" "${SCRIPTDIR}/016-security-police"
  local ctx="${AGENT_LOOP_TMP}/016-latest-context.txt"
  prepare_016_preflight_context "$ctx"
  echo "----- 016 preflight digest: $ctx (due=${G016_WEEKLY_DUE:-0} skip_open=${G016_SKIP_OPEN:-0} open=${G016_OPEN_COUNT:-0})"
  if [[ "${G016_SKIP_OPEN:-0}" == "1" ]]; then
    echo "----- security police (016) (skip: AGENT_016_SKIP_IF_OPEN=1 and open security-police issues)"
    return 0
  fi
  if should_run_016_cursor_agent; then
    if ! have_cursor_agent; then
      echo "----- security police (016) (skip: cursor-agent not on PATH)" >&2
      return 0
    fi
    local msg
    msg="Run 016: Read the preflight digest first (absolute path): $ctx
Then follow 016-security-police.md. Report-only: find 0-2 NEW high-confidence Laravel/React security defects. Do not edit product code. Do not create FEAT/NEW. Public issues stay vague, no secrets, no PoC. Every new issue must have labels security, security-police, and waiting for human validation. Dedupe fingerprints against open+closed issues and seen-fingerprints.txt. Do not re-file payments-checkout-demo-skip or uploads-personalized-solution-public. Open security-police issues are not a reason to skip the hunt. Stamp autoagents/016-security-police/time-of-last-review.txt and write last-run.json. Do your job."
    run_agent "security police (016)" \
      "true" \
      "016-security-police.md" \
      "$msg"
    if [[ -x "$SECURITY_POLICE_NOTIFY" ]]; then
      bash "$SECURITY_POLICE_NOTIFY" || echo "----- 016 notify failed (non-fatal)" >&2
    fi
  else
    echo "----- security police (016) (skip: weekly not due; days=${G016_DAYS_SINCE_LAST_REVIEW:-?})"
    echo "----- Override: AGENT_SECURITY_POLICE_ALWAYS=1 or AGENT_016_SKIP_PREFLIGHT=1"
  fi
}

run_full_cycle() {
  echo "$(date)"
  step_log_reviewer
  step_security_police
  local i=0
  local has_feat
  while (( i < 5 )); do
    has_feat=false
    shopt -s nullglob
    for _ in "$TASKDIR"/FEAT-*.md; do has_feat=true; break; done
    shopt -u nullglob
    if ! $has_feat; then
      (( i == 0 )) && echo "----- feature coding (FEAT): queue empty"
      break
    fi
    step_feat
    ((i++)) || true
  done
  step_coder
  step_feature_coder_handoff
  step_tester
  step_closing_review
  run_gh_sync_closed
  step_committer
}

usage() {
  cat >&2 <<EOF
Usage: $(basename "$0") [--dashboard] [COMMAND]

  --dashboard     Start ephemeral task progress web UI (background, port ${AGENT_DASHBOARD_PORT:-8765}).

  (no args)       Full agent cycle every ${AGENT_LOOP_SLEEP_MINUTES:-5} minutes.

  Single run:
    log, 001        Log / GitHub reviewer
    security-police, security, 016  Weekly security police (report-only)
    feat, feature   Feature coder (FEAT-*.md)
    coder           Coder (NEW-*.md / WIP-*.md)
    handoff, 012    WIP → UNTESTED handoff
    tester          Tester (UNTESTED-*.md / TESTING-*.md)
    closing-review  Closing reviewer (CLOSED-*.md)
    committer       Commit when repo has local changes

Environment:
  AGENT_GH_REPO              GitHub repo (default: Luipy56/laravel-ecommerce)
  AGENT_GIT_BRANCH           Git branch (default: autoagents)
  AGENT_DASHBOARD_PORT       Dashboard HTTP port (default: 8765)
  AGENT_PRIMORDIAL_CSS       Path to primordial.css for dashboard theme
  AGENT_TASKDIR              Task queue directory (default: autoagents/tasks)
  AGENT_LOOP_SLEEP_MINUTES   Loop interval (default: 5)
  AGENT_COMMITTER_USE_CURSOR Set 1 to prefer full committer (default: 1 in .env.example)
  AGENT_GIT_AUTHOR_NAME      Commit author name (default: Luipy56)
  AGENT_GIT_AUTHOR_EMAIL     Commit author email (default: yoelberjaga@gmail.com)
  001 watermarks in time-of-last-review.txt stay local (gitignored); idle package.json bumps are discarded; no stamp-only push
  GH_TOKEN                   GitHub API token (or autoagents/.env)

See docs/agent-loop.md
EOF
}

if [[ -n "${1:-}" ]]; then
  case "$1" in
    help | -h | --help) usage; exit 0 ;;
    log | log-reviewer | 001) step_log_reviewer ;;
    security-police | security | 016) step_security_police ;;
    feat | feature) step_feat ;;
    coder) step_coder ;;
    handoff | 012 | feature-handoff) step_feature_coder_handoff ;;
    tester) step_tester ;;
    closing-review | closing-closed)
      step_closing_review
      run_gh_sync_closed
      ;;
    committer) step_committer ;;
    *) usage; exit 1 ;;
  esac
  exit 0
fi

if ! have_cursor_agent; then
  echo "cursor-agent not found on PATH. Install Cursor CLI." >&2
  exit 1
fi

next_cycle_eta_local() {
  local end_epoch=$(( $(date +%s) + sleepseconds ))
  date -d "@$end_epoch" '+%Y-%m-%d %H:%M:%S %z' 2>/dev/null || echo "epoch ${end_epoch}"
}

while true; do
  run_full_cycle
  echo "----- sleeping ${sleepminutes}m; next cycle ~ $(next_cycle_eta_local)"
  sleep "$sleepseconds"
done
