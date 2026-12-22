#!/usr/bin/env bash
set -euo pipefail
cd /opt/blood
exec 9>.deploy.lock
flock -n 9
config=/opt/blood/config.php
test -s "$config"
name=blood-production
port=8080
if [[ -f /opt/blood/http-port ]]; then
  read -r port < /opt/blood/http-port
  [[ $port =~ ^[0-9]{2,5}$ ]] && (( port <= 65535 )) || exit 1
fi
old=$name-previous
healthy() {
  for i in {1..25}; do
    case $(docker inspect -f '{{.State.Health.Status}}' "$name") in
      healthy) return 0 ;;
      unhealthy) break ;;
    esac
    sleep 2
  done
  return 1
}
rollback() {
  docker container inspect "$old" >/dev/null
  docker rm -f "$name" >/dev/null 2>&1 || true
  docker rename "$old" "$name"
  docker update --restart unless-stopped "$name"
  docker start "$name"
  healthy
}
if [[ $1 == rollback ]]; then
  rollback
  exit 0
fi
[[ $1 =~ ^ghcr.io/abokorkeyse/blood@sha256:[a-f0-9]{64}$ ]]
docker pull "$1"
args=(--mount "type=bind,src=$config,dst=/var/www/html/config.php,readonly")
if docker network inspect blood-production >/dev/null 2>&1; then
  args+=(--network blood-production)
fi
# Check schema and config access as Apache before taking the old service offline.
docker run --rm --user www-data "${args[@]}" "$1" php -r '
  require "db.php";
  foreach (["SELECT hospital_id FROM donation_history LIMIT 0",
            "SELECT hospital_id FROM emergency_requests LIMIT 0",
            "SELECT hospital_id FROM blood_inventory LIMIT 0",
            "SELECT id FROM hospitals LIMIT 0", "SELECT donor_id FROM donor_map LIMIT 0"] as $sql)
    if (!$conn->query($sql)) exit(1);
  echo "ready";' | grep -qx ready
if docker container inspect "$name" >/dev/null 2>&1; then
  docker rm -f "$old" >/dev/null 2>&1 || true
  docker rename "$name" "$old"
  docker update --restart no "$old"
  docker stop "$old"
fi
if docker run -d --name "$name" --restart unless-stopped \
    --security-opt no-new-privileges --pids-limit 96 --log-opt max-size=10m --log-opt max-file=3 \
    -e BLOOD_TUNNEL=1 --memory 192m --cpus 0.75 -p "127.0.0.1:$port:80" "${args[@]}" "$1" apache2-foreground -D BLOOD_TLS && healthy; then
  echo "Deployment healthy"
else
  if docker container inspect "$old" >/dev/null 2>&1; then
    rollback
  else
    docker rm -f "$name" || true
  fi
  exit 1
fi
