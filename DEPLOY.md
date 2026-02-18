# Deploy real (recommended): VPS + Docker + Caddy (HTTPS auto)

This is the most logical deployment target for this SaaS-style, multi-tenant CRM:
a single VPS (Hetzner / DigitalOcean / OVH) running Docker Compose with:

- **Caddy** as HTTPS reverse proxy (auto Let's Encrypt)
- **Laravel API** (Sanctum + RBAC + tenancy strict)
- **Worker** + **Scheduler** (Redis queue)
- **MariaDB** + **Redis**

## 0) Choose a VPS size
- Minimum: 2 vCPU / 4 GB RAM
- Comfortable: 2–4 vCPU / 8 GB RAM

Ubuntu 22.04+ recommended.

## 1) DNS (Cloudflare recommended)
Assume your base domain is: `actflow.yourdomain.com`

Create DNS records pointing to the VPS public IP:

- `A  actflow.yourdomain.com  -> <VPS_IP>`
- `A  *.actflow.yourdomain.com -> <VPS_IP>`  (wildcard for subdomain tenancy)

For **custom client domains** (e.g. `crm.solicitors-uk.com`) you will add an A record
to the VPS and then verify it inside the app (TXT).

## 2) Install Docker on the VPS
On the VPS:

```bash
curl -fsSL https://get.docker.com | sh
sudo usermod -aG docker $USER
newgrp docker
```

## 3) Upload the project
Copy the repository folder to the VPS, for example:

```bash
scp -r ActFlowCRM user@<VPS_IP>:/opt/actflow
```

## 4) Configure env
On the VPS:

```bash
cd /opt/actflow/ActFlowCRM/deploy
cp .env.prod.example .env
nano .env
```

Set at least:
- `TENANT_BASE_DOMAIN`
- DB passwords
- SMTP credentials
- `ACME_EMAIL`

## 5) Start production stack
```bash
docker compose up -d --build
```

Now open:
- https://actflow.yourdomain.com

Healthcheck:
- https://actflow.yourdomain.com/api/health

## 6) Tenancy rules (important)
- `TENANT_STRICT=true` is enabled in the deploy compose.
- Subdomain tenancy works for: `<firm-slug>.actflow.yourdomain.com`
- Custom domains must be:
  1) Added inside Admin → Domains
  2) Verified (TXT)
  3) Then Caddy will auto-issue TLS for them (on-demand).

### How HTTPS for custom domains works
Caddy uses **on-demand TLS**, but asks the backend first:

`GET http://api:8000/api/tls/ask?domain=<requested-domain>`

The backend returns 200 only if:
- the domain is verified in `firm_domains`, or
- it is a known firm slug subdomain of `TENANT_BASE_DOMAIN`.

This prevents random domains from consuming certificates.

## 7) Updates / redeploy
```bash
cd /opt/actflow/ActFlowCRM/deploy
git pull   # if you use git
docker compose up -d --build
```

## 8) Backups (minimum)
- Database: dump `db_data` regularly
- Storage: backup `api_storage` volume

Example (manual):
```bash
docker exec -i $(docker ps -qf name=deploy-db) mariadb-dump -uactflow -p<pass> actflow > backup.sql
```

## Troubleshooting
- Check logs:
  ```bash
  docker compose logs -f caddy
  docker compose logs -f api
  docker compose logs -f worker
  ```
- If ACME fails: verify DNS A records resolve to the VPS IP.
