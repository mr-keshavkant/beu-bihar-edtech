# BEU Bihar — Vercel (`vercel-php`) + TiDB Cloud Deployment

## Architecture (No Sleep, Free Tier, Instant Git Auto-Deploy)
- **Runtime:** Single-function front controller [api/router.php](api/router.php) running PHP 8.3 (`vercel-php@0.7.4`) cleanly under Vercel Hobby's function limit.
- **Sessions:** Persistent TiDB Cloud MySQL sessions (`php_sessions` table in [common/config.php](common/config.php)) so login, OTP, Google Auth & Admin sessions work seamlessly across serverless instances.
- **Static CDN:** `assets/`, `uploads/`, `.well-known/`, `manifest.json`, and `service-worker.js` are served from Vercel's edge CDN via `public/` during build; PHP sources stay private.

## Required Environment Variables in Vercel
- `DB_TYPE` = `mysql`
- `DB_HOST` = `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`
- `DB_PORT` = `4000`
- `DB_NAME` = `beubihar`
- `DB_USER` = your TiDB Cloud username
- `DB_PASS` = your TiDB Cloud password
- `ADMIN_PASSWORD` = your Admin Studio password
- *(Optional)* `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `BREVO_API_KEY`
