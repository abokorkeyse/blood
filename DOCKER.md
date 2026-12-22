# BloodSave Docker Deployment

This Docker setup runs the PHP app with Apache inside a container.

## Local or VPS Run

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

## Copy Project To VPS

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
