#!/usr/bin/env bash
set -e

DRUPAL_ROOT="/opt/drupal"
WEB_ROOT="${DRUPAL_ROOT}/web"

export DRUPAL_DB_HOST="${DRUPAL_DB_HOST:-db}"
export DRUPAL_DB_NAME="${DRUPAL_DB_NAME:-drupal}"
export DRUPAL_DB_USER="${DRUPAL_DB_USER:-drupal}"
export DRUPAL_DB_PASS="${DRUPAL_DB_PASS:-drupal}"
export DRUPAL_SITE_NAME="${DRUPAL_SITE_NAME:-Crumb Dev}"
export DRUPAL_ADMIN_USER="${DRUPAL_ADMIN_USER:-admin}"
export DRUPAL_ADMIN_PASS="${DRUPAL_ADMIN_PASS:-admin}"
export DRUPAL_PROFILE="${DRUPAL_PROFILE:-standard}"

cd "${DRUPAL_ROOT}"

# Wait for the database port to accept TCP connections. Compose's
# depends_on: service_healthy already gates us, so this is just a safety net.
# We probe with bash's /dev/tcp instead of the mariadb client to avoid
# protocol/TLS quirks that can keep auth-level probes spinning even after the
# server is happily serving queries.
echo "[crumb] Waiting for database at ${DRUPAL_DB_HOST}:3306..."
for i in $(seq 1 60); do
  if timeout 2 bash -c "exec 3<>/dev/tcp/${DRUPAL_DB_HOST}/3306" 2>/dev/null; then
    echo "[crumb] Database port reachable."
    break
  fi
  if [ "$i" -eq 60 ]; then
    echo "[crumb] WARNING: database port not reachable after 120s — continuing anyway."
  fi
  sleep 2
done

# Install Drupal on first boot, enable the module, and rebuild caches.
php /usr/local/share/crumb/install.php
chown -R www-data:www-data "${WEB_ROOT}/sites"

echo "[crumb] Ready. Login: ${DRUPAL_ADMIN_USER} / ${DRUPAL_ADMIN_PASS}"
echo "[crumb] Settings: http://localhost:8080/admin/config/services/crumb"

exec "$@"
