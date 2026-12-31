#!/bin/sh
# Container start-up for LOCAL TESTING ONLY.
# 1. Puts the Docker-only config files in place (never overwrites a config that already exists).
# 2. Runs the one-time setup in docker/init.php (database tables, first admin account), if there is one.
# 3. Starts Apache.
set -e
DOCKER_DIR=/opt/app-docker

if [ -f "$DOCKER_DIR/config-map" ]; then
  while read -r src dest; do
    case "$src" in ''|\#*) continue ;; esac
    if [ ! -e "$dest" ]; then
      mkdir -p "$(dirname "$dest")"
      cp "$DOCKER_DIR/$src" "$dest"
      echo "[docker] installed local config $dest"
    fi
  done < "$DOCKER_DIR/config-map"
fi

mkdir -p /var/lib/app-secrets
for d in ${APP_WRITABLE_DIRS:-}; do mkdir -p "$d"; done

if [ -f "$DOCKER_DIR/init.php" ]; then
  php "$DOCKER_DIR/init.php"
fi

chown -R www-data:www-data /var/lib/app-secrets
for d in ${APP_WRITABLE_DIRS:-}; do chown -R www-data:www-data "$d"; done

exec docker-php-entrypoint "$@"
