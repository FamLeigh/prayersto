#!/usr/bin/env bash
# One-shot deploy for prayersto.com — pulls latest from GitHub, syncs to public_html.
# Idempotent. Safe to re-run.
#
# CRITICAL: rsync uses --delete, so anything in dst not in src gets removed
# unless explicitly excluded below. Production-mutable files (uploads, logs,
# admin runtime state) MUST be excluded or they will be wiped on every deploy.
set -euo pipefail

REPO_DIR="${HOME}/prayersto"
WEB_DIR="${HOME}/domains/prayersto.com/public_html"

echo '── Pulling latest from origin/main…'
cd "$REPO_DIR"
git pull origin main

echo '── Syncing to public_html…'
rsync -a --delete \
  --exclude='.git' \
  --exclude='.gitignore' \
  --exclude='.gitattributes' \
  --exclude='deploy.sh' \
  --exclude='CLAUDE.md' \
  --exclude='README.md' \
  --exclude='_test-*.php' \
  --exclude='_log-*.php' \
  --exclude='tmp_*' \
  --exclude='scripts/' \
  \
  --exclude='admin/config.php' \
  --exclude='admin/.default_pw_cache' \
  --exclude='admin/.login-attempts.json' \
  --exclude='admin/settings.json' \
  \
  --exclude='content/changelog.json' \
  --exclude='content/contact-messages.json' \
  --exclude='content/newsletter-subscribers.json' \
  --exclude='content/loops-debug.log' \
  \
  --exclude='prayer/uploads/' \
  --exclude='prayer/uploads' \
  \
  "$REPO_DIR/" "$WEB_DIR/"

# Force PHP opcache to revalidate every .php file on the next request.
echo '── Refreshing PHP opcache (touching all *.php)…'
find "$WEB_DIR" -type f -name '*.php' -exec touch {} +

echo '── Done.'
echo "   Repo:  $REPO_DIR"
echo "   Web:   $WEB_DIR"
