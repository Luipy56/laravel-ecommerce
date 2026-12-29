# 016 security police — Serra stage

Report-only trial. Stack is Laravel + React, not Satisfecho POS.

- Preflight: `scripts/security-police-preflight.sh`
- Notify (no LLM): `scripts/security-police-notify.sh` → mail + Discord `#project-serra`
- Weekly: `scripts/security-police-weekly.sh`
- Dedupe: fingerprints in issue bodies and `seen-fingerprints.txt`. Open `security-police` issues do not stop the next hunt. Legacy hard-skip: `AGENT_016_SKIP_IF_OPEN=1`
- Campaign slices: `scripts/security-police-campaign.sh` (client-idor, admin-authz, payments, tokens-uploads-mail)
- New 016 issues always include `waiting for human validation` plus `security` and `security-police`
- 001 / issue_checker skip only `waiting for human validation` (plus `agent:planned` after intake). `security` / `security-police` do not block pickup.
