#!/usr/bin/env bash
# Nightly backup → Cloudflare R2 (S3-compatible, no egress fees) via rclone.
# Runs as `ember` from ember-backup.timer. rclone remote "r2" is configured once:
#   rclone config create r2 s3 provider=Cloudflare access_key_id=… secret_access_key=… \
#     endpoint=https://<account_id>.r2.cloudflarestorage.com
# Retention: daily 14 days, plus first-of-month kept 12 months (bucket lifecycle handles deletes).
set -euo pipefail
APP=/srv/ember
WP="wp --path=$APP/current/web/wp --quiet"
STAMP="$(date -u +%Y%m%d-%H%M)"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
BUCKET="${EMBER_BACKUP_BUCKET:-r2:ember-backups}"

$WP db export --single-transaction "$TMP/db.sql"
grep -q "Dump completed" <<<"$(tail -n 1 "$TMP/db.sql")" || { echo "DB dump incomplete" >&2; exit 1; }
# Business-critical tables must be present (subscriptions = recurring revenue).
grep -q "ec_subscriptions" "$TMP/db.sql" || { echo "subscriptions table missing from dump" >&2; exit 1; }
gzip -9 "$TMP/db.sql"

PREFIX="daily"
[[ "$(date -u +%d)" == "01" ]] && PREFIX="monthly"
rclone copyto "$TMP/db.sql.gz" "$BUCKET/$PREFIX/db-$STAMP.sql.gz" --s3-no-check-bucket
# Uploads: incremental sync (only changed files), deletions kept for 30 days by versioning.
rclone sync "$APP/shared/uploads" "$BUCKET/uploads" --s3-no-check-bucket --fast-list --transfers 8

echo "backup ok $STAMP ($(du -h "$TMP/db.sql.gz" | cut -f1))" >> /var/log/ember/backup.log
