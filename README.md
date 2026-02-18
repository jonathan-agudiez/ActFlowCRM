# ActFlow CRM (Laravel API + React/Tailwind)

Monorepo:
- `backend/` — Laravel API (built inside Docker, custom overlay in `backend/custom/`)
- `frontend/` — React (Vite) + Tailwind (clean, modern UI)

## Key features
- **Multi-tenant**: resolve firm by verified **custom domain** or by **subdomain** (`slug.<base_domain>`)
- **Auth + RBAC**: Sanctum + roles/permissions (admin vs solicitor)
- **Deadlines**: tasks with due dates + calendar + reminders
- **Notifications**: in-app notifications + (queued) emails
- **Client portal**: public token link to upload required documents
- **Billing**: invoices w/ line items + VAT + CSV export + **PDF invoices**
- **Dashboard**: KPIs + charts (Recharts)
- **Production-ready knobs**: strict tenancy, Redis queues, S3 optional

---

## Local dev (recommended)

### 1) Backend (Docker)
```bash
cd backend
cp custom/.env.example custom/.env
docker compose up --build
```
API: `http://localhost:8080/api`
Health: `http://localhost:8080/api/health`

### 2) Frontend (Vite)
```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```
UI: `http://localhost:5173`

## Demo credentials
Seeded on first backend run:
- email: `admin@demo.test`
- password: `Admin12345!`

---

## Tenant host notes
- If `TENANT_STRICT=false` (default for local), unknown hosts **fallback** to the demo firm.
- For real subdomain testing locally, add to your hosts file:
  ```
  127.0.0.1 demo.actflow.local
  ```
  and set in `backend/custom/.env`:
  ```
  TENANT_BASE_DOMAIN=actflow.local
  TENANT_SUBDOMAIN_MODE=true
  TENANT_STRICT=false
  ```

---

## Production-ish Docker
A more “deploy-like” compose is provided at `backend/docker-compose.prod.yml`:

```bash
cd backend
cp custom/.env.example custom/.env
# edit custom/.env:
# - APP_ENV=production
# - APP_DEBUG=false
# - TENANT_STRICT=true
# - MAIL_* (real SMTP)
# - optional S3 settings

docker compose -f docker-compose.prod.yml up --build -d
```

### Notes
- Email sending is queued (Redis). Make sure `worker` service is running.
- Storage is namespaced per firm using `ACTFLOW_STORAGE_ROOT` (works for local disk or S3).

---

## Deploy real (HTTPS + custom domains)
For a real deployment target, use **VPS + Docker + Caddy** (auto HTTPS + on-demand TLS for verified custom domains):

- See: `DEPLOY.md`

