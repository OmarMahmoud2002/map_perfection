# Perfection MVP Deployment Guide

This guide covers day 14 deployment for:
- Backend: Laravel 10 on shared hosting
- Frontend: Next.js on Vercel

## 1) Backend Deployment (Shared Hosting)

1. Prepare production environment file
- Copy `backend/.env.production.example` to `.env` on server.
- Fill all real values (DB, domain, mail).
- Ensure `APP_DEBUG=false`.

2. Upload backend project
- Upload Laravel project to hosting account.
- Point public web root to `backend/public`.

3. Install dependencies
- Run in `backend` directory:
```bash
composer install --no-dev --optimize-autoloader
```

4. Generate app key (only once)
```bash
php artisan key:generate
```

5. Run migrations and seed admin
```bash
php artisan migrate --force
php artisan db:seed --force
```

6. Create storage symlink
```bash
php artisan storage:link
```

7. Cache optimization
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

8. Verify API health endpoint
- Open: `https://api.perfection.com/api/health`
- Expected JSON status: `ok`.

## 2) Frontend Deployment (Vercel)

1. Import `frontend` project to Vercel.
2. Set environment variable in Vercel project:
- `NEXT_PUBLIC_API_BASE_URL=https://api.perfection.com`
3. Deploy production build.
4. Verify home and admin routes are reachable.

## 3) Cross-Origin and Session Checklist

Backend `.env` must align with frontend domain:
- `FRONTEND_URL=https://app.perfection.com`
- `CORS_ALLOWED_ORIGINS=https://app.perfection.com`
- `SANCTUM_STATEFUL_DOMAINS=app.perfection.com`
- `SESSION_DOMAIN=.perfection.com`
- `SESSION_SECURE_COOKIE=true`
- `SESSION_SAME_SITE=none`

## 4) Final Smoke Test (Production)

Run this exact scenario end-to-end:

1. Open admin login page:
- `https://app.perfection.com/admin/login`

2. Login as admin.

3. Create map:
- Title + image upload.

4. Open zone editor:
- Draw polygon with at least 3 points.
- Save zone with name/type/description.

5. Edit zone metadata and save.

6. Publish map from admin maps page.

7. Open public URL:
- `https://app.perfection.com/map/{slug}`
- Confirm zone overlays visible.

8. Click zone:
- Confirm details panel shows correct data.

9. Search zone:
- Type by name or type.
- Confirm highlighted match and selectable result.

10. Regression checks:
- Unpublish map and confirm public endpoint returns not available.
- Re-publish and confirm map returns again.

## 5) Post-Deploy Commands (When Updating)

For every backend release:
```bash
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

For frontend release:
- Trigger new Vercel deployment from latest commit.

## 6) Rollback Plan (Simple)

1. Backend
- Keep previous release archive.
- Restore previous code and run cache clear:
```bash
php artisan optimize:clear
```

2. Frontend
- Use Vercel dashboard to redeploy previous successful deployment.

3. Data
- Restore database backup if migration caused schema issues.
