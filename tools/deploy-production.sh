#!/usr/bin/env bash
set -Eeuo pipefail
umask 022
export GIT_TERMINAL_PROMPT=0

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
if [[ -e "${SCRIPT_DIR}/../../.git" ]]; then
  REPOSITORY_ROOT="$(cd -- "${SCRIPT_DIR}/../.." && pwd)"
elif [[ -e "${SCRIPT_DIR}/../.git" ]]; then
  REPOSITORY_ROOT="$(cd -- "${SCRIPT_DIR}/.." && pwd)"
else
  echo "Repository metadata is unavailable." >&2
  exit 1
fi

ACCOUNT_ROOT="$(cd -- "${REPOSITORY_ROOT}/.." && pwd)"
if [[ -d "${ACCOUNT_ROOT}/www" ]]; then
  DEFAULT_PUBLIC_ROOT="${ACCOUNT_ROOT}/www"
elif [[ "$(basename -- "${REPOSITORY_ROOT}")" == "www" ]]; then
  DEFAULT_PUBLIC_ROOT="${REPOSITORY_ROOT}"
else
  DEFAULT_PUBLIC_ROOT="${ACCOUNT_ROOT}/public_html"
fi
PUBLIC_ROOT="${BEYOND_PUBLIC_ROOT:-${DEFAULT_PUBLIC_ROOT}}"
PRIVATE_ROOT="${BEYOND_VAR_PATH:-${ACCOUNT_ROOT}/var}"

command -v git >/dev/null 2>&1 || { echo "git is unavailable." >&2; exit 1; }
cd "${REPOSITORY_ROOT}"
git rev-parse --is-inside-work-tree >/dev/null

GIT_DIR="$(git rev-parse --absolute-git-dir)"
if [[ -e "${GIT_DIR}/index.lock" ]]; then
  echo "Git index.lock exists at ${GIT_DIR}/index.lock. Check for an active Git process; the lock was not removed." >&2
  exit 1
fi

CURRENT_BRANCH="$(git symbolic-ref --quiet --short HEAD || true)"
if [[ "${CURRENT_BRANCH}" != "main" ]]; then
  echo "Deployment requires the main branch; current branch is '${CURRENT_BRANCH:-detached}'." >&2
  exit 1
fi

WORKTREE_STATUS="$(git status --porcelain --untracked-files=all)"
if [[ -n "${WORKTREE_STATUS}" ]]; then
  echo "Deployment stopped because the repository has local changes. Preserve or resolve them before retrying:" >&2
  printf '%s\n' "${WORKTREE_STATUS}" >&2
  exit 1
fi

if [[ ! -d "${PUBLIC_ROOT}" ]]; then
  echo "Public web root does not exist: ${PUBLIC_ROOT}" >&2
  exit 1
fi

PREV_COMMIT="$(git rev-parse HEAD)"
git fetch --prune origin main
WORKTREE_STATUS="$(git status --porcelain --untracked-files=all)"
if [[ -n "${WORKTREE_STATUS}" ]]; then
  echo "Deployment stopped because local changes appeared during fetch. Preserve or resolve them before retrying:" >&2
  printf '%s\n' "${WORKTREE_STATUS}" >&2
  exit 1
fi
git merge --ff-only FETCH_HEAD
NEW_COMMIT="$(git rev-parse HEAD)"

if [[ "${PUBLIC_ROOT}" != "${REPOSITORY_ROOT}" ]]; then
  [[ -d "${REPOSITORY_ROOT}/frontend/web" ]] || { echo "Frontend web files are missing." >&2; exit 1; }
  cp -a "${REPOSITORY_ROOT}/frontend/web/." "${PUBLIC_ROOT}/"

  if [[ -d "${REPOSITORY_ROOT}/backend/server" ]]; then
    mkdir -p "${PUBLIC_ROOT}/server"
    cp -a "${REPOSITORY_ROOT}/backend/server/." "${PUBLIC_ROOT}/server/"
  fi
fi

DEPLOYED_AT="$(date -u +'%Y-%m-%dT%H:%M:%SZ')"
DEPLOY_STATE_DIR="${PRIVATE_ROOT}/deployments"
mkdir -p "${DEPLOY_STATE_DIR}"
chmod 700 "${DEPLOY_STATE_DIR}"

STATUS_TMP="$(mktemp "${DEPLOY_STATE_DIR}/.status.XXXXXX")"
printf '{\n  "result": "success",\n  "message": "Deployment completed successfully.",\n  "branch": "main",\n  "commit": "%s",\n  "requested_at": "",\n  "started_at": "%s",\n  "finished_at": "%s",\n  "stdout": "%s"\n}\n' \
  "${NEW_COMMIT}" "${DEPLOYED_AT}" "${DEPLOYED_AT}" "Deployed commit ${NEW_COMMIT:0:12}" > "${STATUS_TMP}"
chmod 600 "${STATUS_TMP}"
mv -f "${STATUS_TMP}" "${DEPLOY_STATE_DIR}/status.json"

echo "============================================================"
echo "BIT MONOREPO DEPLOYMENT REPORT"
echo "============================================================"
echo "Timestamp:     ${DEPLOYED_AT}"
echo "Branch:        main"
echo "Previous HEAD: ${PREV_COMMIT:0:12}"
echo "Deployed HEAD: ${NEW_COMMIT:0:12}"
echo "Commit Author: $(git log -1 --pretty=format:'%an <%ae>')"
echo "Commit Date:   $(git log -1 --pretty=format:'%cd')"
echo "Commit Msg:    $(git log -1 --pretty=format:'%s')"
echo "============================================================"
echo "DEPLOYMENT COMPLETED SUCCESSFULLY"
