#!/usr/bin/env bash
# Sync trunk/ and assets/ to the WordPress.org plugin SVN repository.
#
# Only meant to run from the manual "Deploy to WordPress.org" GitHub Actions
# workflow (.github/workflows/deploy-wordpress.yml). Never run automatically.
#
# Env:
#   WP_ORG_PLUGIN_NAME  plugin slug on WordPress.org (required)
#   WP_ORG_USERNAME     WordPress.org SVN username (required unless DRY_RUN=true)
#   WP_ORG_PASSWORD     WordPress.org SVN password (required unless DRY_RUN=true)
#   DRY_RUN             "true" (default) shows the change set and commits nothing
set -euo pipefail

if [[ "${GITHUB_ACTIONS:-}" != "true" ]]; then
  echo "This script only runs from the GitHub Actions deploy workflow. Aborting." >&2
  exit 1
fi

DRY_RUN="${DRY_RUN:-true}"
: "${WP_ORG_PLUGIN_NAME:?WordPress.org plugin name not set}"
if [[ "$DRY_RUN" != "true" ]]; then
  : "${WP_ORG_USERNAME:?WordPress.org username not set}"
  : "${WP_ORG_PASSWORD:?WordPress.org password not set}"
fi

REPO_ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SVN_DIR="$(mktemp -d)"

svn checkout -q "https://plugins.svn.wordpress.org/${WP_ORG_PLUGIN_NAME}" "$SVN_DIR"

rsync -a --delete \
  --exclude node_modules \
  --exclude '*.test.js' \
  --exclude jest.config.js \
  "$REPO_ROOT/trunk/" "$SVN_DIR/trunk/"
rsync -a --delete "$REPO_ROOT/assets/" "$SVN_DIR/assets/"

cd "$SVN_DIR"
svn status | awk '/^\?/ {print $2}' | xargs -r -I x svn add -q x@
svn status | awk '/^!/ {print $2}' | xargs -r -I x svn rm -q --force x@

echo "Pending WordPress.org changes:"
svn status

if [[ "$DRY_RUN" == "true" ]]; then
  echo "Dry run: nothing committed."
  exit 0
fi

svn commit --non-interactive --no-auth-cache \
  --username "$WP_ORG_USERNAME" --password "$WP_ORG_PASSWORD" \
  -m "Deploy ${GITHUB_SHA:-unknown} from GitHub"
