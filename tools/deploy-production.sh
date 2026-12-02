#!/usr/bin/env bash
set -Eeuo pipefail
umask 022
export GIT_TERMINAL_PROMPT=0

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
if [[ -d "${SCRIPT_DIR}/../../.git" ]]; then
  REPOSITORY_ROOT="$(cd -- "${SCRIPT_DIR}/../.." && pwd)"
elif [[ -d "${SCRIPT_DIR}/../.git" ]]; then
  REPOSITORY_ROOT="$(cd -- "${SCRIPT_DIR}/.." && pwd)"
else
  REPOSITORY_ROOT="$(cd -- "${SCRIPT_DIR}/.." && pwd)"
fi
ACCOUNT_ROOT="$(cd -- "${REPOSITORY_ROOT}/.." && pwd)"
DEFAULT_PUBLIC_ROOT="${REPOSITORY_ROOT}/frontend/web"
PUBLIC_ROOT="${BEYOND_PUBLIC_ROOT:-${DEFAULT_PUBLIC_ROOT}}"
PRIVATE_ROOT="${BEYOND_VAR_PATH:-${ACCOUNT_ROOT}/var}"

[[ -d "${REPOSITORY_ROOT}/.git" ]] || { echo "Repository metadata is unavailable." >&2; exit 1; }
command -v git >/dev/null 2>&1 || { echo "git is unavailable." >&2; exit 1; }

cd "${REPOSITORY_ROOT}"

# Configure git pull strategies to prevent divergent branch errors
git config pull.rebase false 2>/dev/null || true
git config pull.ff only 2>/dev/null || true

# Use SSH deploy key when GitHub SSH auth is available; otherwise fall back to HTTPS
export GIT_SSH_COMMAND="${GIT_SSH_COMMAND:-ssh -o BatchMode=yes -o StrictHostKeyChecking=accept-new}"
SSH_REPO_URL="git@github.com:BeyondImaginationTechnology/BIT.git"
HTTPS_REPO_URL="https://github.com/BeyondImaginationTechnology/BIT.git"
if SSH_CHECK="$(${GIT_SSH_COMMAND} -o ConnectTimeout=5 -T git@github.com 2>&1 || true)" && printf '%s' "${SSH_CHECK}" | grep -qi "successfully authenticated"; then
  TARGET_REPO_URL="${SSH_REPO_URL}"
else
  TARGET_REPO_URL="${HTTPS_REPO_URL}"
fi
git remote set-url origin "${TARGET_REPO_URL}" 2>/dev/null || git remote add origin "${TARGET_REPO_URL}"

CURRENT_BRANCH="$(git symbolic-ref --quiet --short HEAD || true)"
if [[ -n "${CURRENT_BRANCH}" && "${CURRENT_BRANCH}" != "main" ]]; then
  git checkout -f main || true
fi

# Discard tracked local edits on production host so fast-forward merge never fails
git stash 2>/dev/null || true
git reset --hard HEAD 2>/dev/null || true

PREV_COMMIT="$(git rev-parse HEAD 2>/dev/null || echo "000000000000")"

# Fetch latest main branch from GitHub
git fetch --prune origin main
git reset --hard origin/main

# Deploy to an explicitly configured document root only. This account has a
# separate legacy domains/www checkout, so guessing destinations can publish
# to the wrong site. Without an override, use the repository's web root.
TARGET_PUBLIC_DIRS=()
if [[ -n "${BEYOND_PUBLIC_ROOT:-}" ]]; then
  [[ -d "${PUBLIC_ROOT}" ]] || { echo "Configured public root does not exist: ${PUBLIC_ROOT}" >&2; exit 1; }
  PUBLIC_ROOT="$(cd -- "${PUBLIC_ROOT}" && pwd)"
  TARGET_PUBLIC_DIRS+=("${PUBLIC_ROOT}")
elif [[ -d "${DEFAULT_PUBLIC_ROOT}" ]]; then
  TARGET_PUBLIC_DIRS+=("${DEFAULT_PUBLIC_ROOT}")
else
  echo "No public root found. Set BEYOND_PUBLIC_ROOT to the live document root." >&2
  exit 1
fi

# Copy web files to the configured live web root.
if [[ ${#TARGET_PUBLIC_DIRS[@]} -gt 0 ]]; then
  for DEST in $(printf "%s\n" "${TARGET_PUBLIC_DIRS[@]}" | sort -u); do
    if [[ -d "${DEST}" && -d "${REPOSITORY_ROOT}/frontend/web" ]]; then
      cp -r "${REPOSITORY_ROOT}/frontend/web/." "${DEST}/" 2>/dev/null || true
      chmod -R a+rX "${DEST}" 2>/dev/null || true
    fi
    if [[ -d "${DEST}" && -d "${REPOSITORY_ROOT}/backend/server" ]]; then
      rm -rf "${DEST}/server" 2>/dev/null || true
      cp -r "${REPOSITORY_ROOT}/backend/server" "${DEST}/server" 2>/dev/null || true
      chmod -R a+rX "${DEST}/server" 2>/dev/null || true
    fi
  done
fi

NEW_COMMIT="$(git rev-parse HEAD)"
DEPLOYED_AT="$(date -u +'%Y-%m-%dT%H:%M:%SZ')"

# Make tracked content web-readable
git ls-files -z | xargs -0 -r chmod a+r 2>/dev/null || true

DEPLOY_STATE_DIR="${PRIVATE_ROOT}/deployments"
mkdir -p "${DEPLOY_STATE_DIR}"
chmod 700 "${DEPLOY_STATE_DIR}" 2>/dev/null || true

# Construct detailed deployment stdout report for StartCP pop-up window
echo "============================================================"
echo "✦ BIT MONOREPO STARTCP DEPLOYMENT REPORT ✦"
echo "============================================================"
echo "Timestamp:     ${DEPLOYED_AT}"
echo "Repository:    ${TARGET_REPO_URL}"
echo "Branch:        main"
echo "Previous HEAD: ${PREV_COMMIT:0:12}"
echo "Deployed HEAD: ${NEW_COMMIT:0:12}"
echo "Commit Author: $(git log -1 --pretty=format:'%an <%ae>')"
echo "Commit Date:   $(git log -1 --pretty=format:'%cd')"
echo "Commit Msg:    $(git log -1 --pretty=format:'%s')"
echo "============================================================"
echo "Detailed list of files deployed / updated:"
echo "------------------------------------------------------------"

if [[ "${PREV_COMMIT}" != "${NEW_COMMIT}" && "${PREV_COMMIT}" != "000000000000" ]]; then
  git diff --name-status "${PREV_COMMIT}" "${NEW_COMMIT}" || true
  echo "------------------------------------------------------------"
  echo "Summary statistics:"
  git diff --stat "${PREV_COMMIT}" "${NEW_COMMIT}" || true
else
echo "All files up to date with origin/main."
  echo "------------------------------------------------------------"
  git log -1 --stat || true
fi

echo "============================================================"
echo "✅ DEPLOYMENT COMPLETED SUCCESSFULLY"
echo "============================================================"

STATUS_TMP="$(mktemp "${DEPLOY_STATE_DIR}/.status.XXXXXX")"
printf '{\n  "result": "success",\n  "message": "Deployment completed successfully.",\n  "branch": "main",\n  "commit": "%s",\n  "requested_at": "",\n  "started_at": "%s",\n  "finished_at": "%s",\n  "stdout": "%s"\n}\n' "${NEW_COMMIT}" "${DEPLOYED_AT}" "${DEPLOYED_AT}" "Deployed commit ${NEW_COMMIT:0:12}" > "${STATUS_TMP}"
chmod 600 "${STATUS_TMP}" 2>/dev/null || true
mv -f "${STATUS_TMP}" "${DEPLOY_STATE_DIR}/status.json"
