#!/usr/bin/env bash
set -euo pipefail
image=$1
tmp=$(mktemp -d)
trap 'docker rm -f blood-ci-app blood-ci-db >/dev/null 2>&1 || true; docker network rm blood-ci >/dev/null 2>&1 || true; rm -f "$tmp/config.php"; rmdir "$tmp"' EXIT
docker network create blood-ci
docker run -d --network blood-ci --name blood-ci-db \
  -e MARIADB_RANDOM_ROOT_PASSWORD=1 -e MARIADB_DATABASE=blood_local \
  -e MARIADB_USER=blood_user -e MARIADB_PASSWORD=ci-only mariadb:10.11
db() { docker exec -i blood-ci-db mariadb -ublood_user -pci-only blood_local; }
for i in {1..40}; do
  if db <<< 'SELECT 1' 2>/dev/null; then break; fi
  sleep 2
done
sed -E '/^(CREATE DATABASE|USE )/d' blood_donation.sql | db
db < portal.sql
db < portal.sql
sed -e "s/'DB_HOST', 'localhost'/'DB_HOST', 'blood-ci-db'/" \
    -e "s/'DB_PASS', ''/'DB_PASS', 'ci-only'/" config.example.php > "$tmp/config.php"
chmod 644 "$tmp/config.php"
docker run -d --network blood-ci --name blood-ci-app -p 127.0.0.1:18080:80 \
  -v "$tmp/config.php:/var/www/html/config.php:ro" "$image"
base=http://127.0.0.1:18080
trap 'docker logs blood-ci-app' ERR
for i in {1..30}; do
  state=$(docker inspect -f '{{.State.Health.Status}}' blood-ci-app)
  [[ $state == starting ]] || break
  sleep 2
done
test "$state" = healthy
curl -fsS "$base/api/health" | jq -e '.data.status == "healthy"'
for path in / /portal.php /map.php /admin.php /api_docs.php /download.php /register.php \
  /forgot_password.php /appointments.php /advanced_search.php /contact.php /emergency.php \
  /blood.php /rewards.php /privacy.php /about.php; do
  echo "Checking $path"
  page=$(curl -fsS "$base$path")
  grep -qi '</html>' <<< "$page"
  case "$path" in
    /) grep -q 'map.php' <<< "$page" ;;
    /portal.php) grep -q 'Diiwaangeli isbitaal' <<< "$page" ;;
    /map.php) grep -q 'Khariidadda' <<< "$page" ;;
    /api_docs.php) grep -q '/api/health' <<< "$page" ;;
    /download.php) grep -q 'download_apk.php' <<< "$page" ;;
  esac
done
expected=$(cat downloads/downloads/bloodsave.part* | sha256sum)
actual=$(curl -fsS "$base/download_apk.php" | sha256sum)
test "$actual" = "$expected"
curl -fsSI "$base/download_apk.php" | grep -i '^Content-Type: application/vnd.android.package-archive'
test "$(curl -fsSIL -o /dev/null -w '%{http_code}' "$base/downloads/download_apk.php")" = 200
for path in blood_donation.sql create_admin.php setup_database.php; do
  test "$(curl -sS -o /dev/null -w '%{http_code}' "$base/$path")" = 404
done
