# BloodSave Docker Deployment

This Docker setup runs the PHP app with Apache inside a container.

## Production CI/CD

Pull requests test PHP 8.2, Docker, MariaDB 10.11 and HTTP endpoints.
Pushes to main also publish ghcr.io/abokorkeyse/blood tagged with the
full commit SHA. Production uses the tested digest, not a moving tag.

One-time setup for a Linux amd64 VPS with Bash, flock and Docker:

1. Configure a dedicated deploy user with Docker access (root-equivalent).
   Create /opt/blood writable by that user. Place the existing production
   config.php there, readable by container UID 33, not world-readable.
   Use a reachable database hostname, not localhost. For a containerized
   DB, attach it to a Docker network named blood-production.
2. Back up MariaDB. For an existing BloodSave database, apply portal.sql once
   if needed. For a fresh install, provision the base schema first, adapting
   the database name in blood_donation.sql and replacing the default admin
   credentials before exposure. CI/CD never modifies the production schema.
3. For private GHCR packages run docker login ghcr.io as the deploy user
   with a read:packages token. Reserve 127.0.0.1:8080 for blood-production.
   To override 8080 put a port number followed by a newline in /opt/blood/http-port.
   Use a TLS reverse proxy. Do not run the local Compose stack on that port.
4. In GitHub Settings > Environments create production, restrict it to main
   and set secrets VPS_HOST, VPS_USER, VPS_SSH_KEY (dedicated private key),
   VPS_KNOWN_HOSTS (verified OpenSSH known_hosts entry, including the port
   for nonstandard SSH). Install the public key on the VPS. Protect main.
5. In Settings > Secrets and variables > Actions > Variables set repository
   variable VPS_PORT if not 22, then VPS_ENABLED=true. Run BloodSave CI/CD
   on main with release. Subsequent main pushes deploy automatically.

Deployment checks schema before replacing the container. Expect brief
downtime on restart. Failed health checks restore the previous container
when available. Actions > BloodSave CI/CD > Run workflow > rollback restores
that container manually, not the database. Set VPS_ENABLED=false to pause CD.

## Local development only

```bash
docker compose up -d --build
```

Open:

```text
http://SERVER_IP:8080
```

Admin:

```text
http://SERVER_IP:8080/admin.php
```

API:

```text
http://SERVER_IP:8080/api/health
```

## VPS With Nginx Reverse Proxy

Point your domain to the VPS, then proxy Apache container port `8080`.

Example Nginx server block:

```nginx
server {
    listen 80;
    server_name your-domain.com www.your-domain.com;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

Then reload Nginx:

```bash
sudo nginx -t
sudo systemctl reload nginx
```

## Manual development copy (not production)

From your computer:

```bash
scp -r blood user@SERVER_IP:/home/user/blood
```

On the VPS:

```bash
cd /home/user/blood
docker compose up -d --build
docker compose ps
docker compose logs -f blood-app
```

If port `8080` is already used on the VPS, edit `docker-compose.yml` and change:

```yaml
ports:
  - "8080:80"
```

to another port, for example:

```yaml
ports:
  - "8081:80"
```

## Notes

- `config.php` is unchanged and still controls the database connection.
- Apache `mod_rewrite` is enabled so `/api/...` routes can work.
- The container exposes port `80`, mapped to VPS port `8080`.
