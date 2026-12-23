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
  -v "$tmp/config.php:/var/www/html/config.php:ro" "$image" apache2-foreground -D BLOOD_TLS
base=http://localhost:18080
trap 'docker logs blood-ci-app' ERR
for i in {1..30}; do
  state=$(docker inspect -f '{{.State.Health.Status}}' blood-ci-app)
  [[ $state == starting ]] || break
  sleep 2
done
test "$state" = healthy
curl -fsS "$base/api/health" | jq -e '.data.status == "healthy"'
curl -fsS "$base/manifest.webmanifest" | jq -e '.display == "standalone" and .start_url == "./index.php"'
curl -fsSI "$base/manifest.webmanifest" | grep -i '^Content-Type: application/manifest+json'
for size in 180 192 512; do
  curl -fsS "$base/assets/pwa/icon-$size.png" | cmp - "assets/pwa/icon-$size.png"
done
curl -fsS "$base/offline.html" | grep 'Internet ma jiro' >/dev/null
for script in sw.js install.js; do
  curl -fsS "$base/$script" | node --check
done
curl -fsS "$base/index.php" | grep 'data-install' >/dev/null
curl -fsS "$base/download.php" | grep 'manifest.webmanifest' >/dev/null
db <<< "INSERT INTO donors(name,phone,city,neighborhood,blood_type) VALUES('PrivateFixture','123456789','TestCity','TestArea','A+')"
for route in donors appointments emergency inventory search notifications; do
  test "$(curl -sS -o /dev/null -w '%{http_code}' "$base/api/$route")" = 401
done
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST -d 'login=1' "$base/admin.php")" = 403
curl -fsS -D - -o /dev/null "$base/admin.php" | grep -i '^Set-Cookie: .*secure.*httponly.*samesite=lax' >/dev/null
hash=$(docker exec blood-ci-app php -r 'echo password_hash("FixtureAdminOnly", PASSWORD_DEFAULT);')
db <<< "UPDATE admin_users SET password_hash='$hash' WHERE username='admin'"
jar=$tmp/session
trap 'rm -f "$jar"; docker logs blood-ci-app' ERR
csrf=$(curl -sS -d 'login=1&csrf_token=expired' -c "$jar" "$base/admin.php" | sed -n 's/.*name="csrf_token" value="\([a-f0-9]*\)".*/\1/p')
test "${#csrf}" = 64
before=$(awk '/PHPSESSID/ {print $NF}' "$jar")
test "$(curl -sS -b "$jar" -c "$jar" -o /dev/null -w '%{http_code}' -d "login=1&username=admin&password=FixtureAdminOnly&csrf_token=$csrf" "$base/admin.php")" = 303
test "$(curl -sS -b "$jar" -o /dev/null -w '%{http_code}' -d "login=1&csrf_token=$csrf" "$base/admin.php")" = 303
test "$before" != "$(awk '/PHPSESSID/ {print $NF}' "$jar")"
curl -fsS -b "$jar" "$base/admin.php" | grep 'Dashboard Pro' >/dev/null
test "$(curl -sS -b "$jar" -o /dev/null -w '%{http_code}' -d 'update_settings=1' "$base/settings.php")" = 403
rm -f "$jar"
trap 'docker logs blood-ci-app' ERR
token=$(curl -fsS -H 'Content-Type: application/json' -d '{"username":"admin","password":"FixtureAdminOnly"}' "$base/api/auth/login" | jq -er '.data.token')
curl -fsS -H "Authorization: Bearer $token" "$base/api/donors" | jq -e '.data.donors[0].name == "PrivateFixture"'
db <<< "UPDATE admin_users SET status='Inactive' WHERE username='admin'"
test "$(curl -sS -H "Authorization: Bearer $token" -o /dev/null -w '%{http_code}' "$base/api/donors")" = 401
for path in / /portal.php /map.php /admin.php /api_docs.php /download.php /register.php \
  /forgot_password.php /appointments.php /advanced_search.php /contact.php /emergency.php \
  /blood.php /rewards.php /privacy.php /about.php; do
  echo "Checking $path"
  page=$(curl -fsS "$base$path")
  grep -qi '</html>' <<< "$page"
  case "$path" in
    /blood.php|/advanced_search.php)
      for field in PrivateFixture 'tel:123456789' TestCity TestArea; do grep -q "$field" <<< "$page"; done ;;
    *) if grep -qE 'PrivateFixture|123456789' <<< "$page"; then exit 1; fi ;;
  esac
  case "$path" in
    /) grep -q 'map.php' <<< "$page" ;;
    /portal.php) grep -q 'Diiwaangeli isbitaal' <<< "$page" ;;
    /map.php) grep -q 'Khariidadda' <<< "$page" ;;
    /api_docs.php) grep -q '/api/health' <<< "$page" ;;
    /download.php) grep -q 'download_apk.php' <<< "$page" ;;
  esac
done
expected=$(cat downloads/downloads/bloodsave.part* | sha256sum)
db <<< "INSERT INTO donors(name,phone,city,neighborhood,blood_type,status,notes) VALUES ('HiddenFixture','123456788','TestCity','TestArea','A+','Inactive','HiddenNotes')"
db <<< "UPDATE donors SET notes='PrivateNotes',emergency_contact='PrivateContact' WHERE name='PrivateFixture'"
filtered=$(curl -fsS "$base/blood.php?blood_type=A%2B")
grep -q 'PrivateFixture' <<< "$filtered"
grep -q 'id="place"' <<< "$filtered"
curl -fsS "$base/assets/css/directory.css" | grep 'grid-template-columns' >/dev/null
if grep -qE 'HiddenFixture|PrivateNotes|PrivateContact' <<< "$filtered"; then exit 1; fi
other=$(curl -fsS "$base/blood.php?blood_type=B%2B")
if grep -q 'PrivateFixture' <<< "$other"; then exit 1; fi
csrf=$(curl -fsS -c "$jar" "$base/register.php" | sed -n 's/.*name="csrf_token" value="\([a-f0-9]*\)".*/\1/p')
curl -fsS -b "$jar" -d "csrf_token=$csrf&name=First+Donor&phone=634567891&blood_type=O%2B&city=Hargeisa&neighborhood=Jigjiga+Yar&age=25&gender=Male&never_donated=1&last_donation_date=2020-01-01" "$base/save_donor.php"
rm -f "$jar"
db <<< "SELECT COUNT(*) FROM donors WHERE name='First Donor' AND last_donation_date IS NULL" | grep -qx 1
actual=$(curl -fsS "$base/download_apk.php" | sha256sum)
test "$actual" = "$expected"
curl -fsSI "$base/download_apk.php" | grep -i '^Content-Type: application/vnd.android.package-archive'
test "$(curl -fsSIL -o /dev/null -w '%{http_code}' "$base/downloads/download_apk.php")" = 200
for path in blood_donation.sql create_admin.php setup_database.php; do
  test "$(curl -sS -o /dev/null -w '%{http_code}' "$base/$path")" = 404
done
