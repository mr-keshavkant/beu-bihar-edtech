# BEU Bihar — ClawCloud Run + TiDB Cloud Deployment Guide (No Sleep, Free $5/mo Credit, No Credit Card)

## Why ClawCloud Run?
- **No Sleep / Always-On:** Unlike Render, ClawCloud Run keeps your container running 24/7 inside its recurring **$5/month free credit** (no credit card required for GitHub accounts older than 180 days — `mr-keshavkant` qualifies).
- **Play Store & Commercial Friendly:** Supports Google Play Trusted Web Activity (`.well-known/assetlinks.json`), paid courses, file uploads, and persistent PHP sessions cleanly (unlike Vercel Hobby, which forbids commercial apps and lacks persistent local storage).
- **Existing TiDB Cloud Database Works Directly:** Zero DB migration required!

---

## Step 1: Delete Old Render Service
1. Open [Render Dashboard](https://dashboard.render.com/).
2. Open your old `beu-bihar-app` service -> **Settings** -> **Delete Web Service** (all Render config files have already been removed from this repo).

---

## Step 2: Enable Auto-Build Docker Image on GitHub (`ghcr.io`)
*(GitHub CLI tokens without `workflow` scope cannot push `.github/workflows/*.yml`, so add it once directly in GitHub Web UI in 15 seconds):*
1. Open `https://github.com/mr-keshavkant/beu-bihar-edtech` -> click **Add file** -> **Create new file**.
2. Name the file: `.github/workflows/build-ghcr.yml`
3. Paste this exact YAML and click **Commit changes**:

```yaml
name: Build and Push Docker Image (ClawCloud Run)

on:
  push:
    branches: [ main ]
  workflow_dispatch:

jobs:
  build-and-push:
    runs-on: ubuntu-latest
    permissions:
      contents: read
      packages: write

    steps:
      - name: Checkout repository
        uses: actions/checkout@v4

      - name: Log in to GitHub Container Registry
        uses: docker/login-action@v3
        with:
          registry: ghcr.io
          username: ${{ github.actor }}
          password: ${{ secrets.GITHUB_TOKEN }}

      - name: Normalize image repository name
        id: meta
        run: |
          echo "IMAGE_REPO=ghcr.io/$(echo '${{ github.repository }}' | tr '[:upper:]' '[:lower:]')" >> "$GITHUB_OUTPUT"

      - name: Build and push Docker image
        uses: docker/build-push-action@v5
        with:
          context: .
          push: true
          tags: ${{ steps.meta.outputs.IMAGE_REPO }}:latest
```

4. Wait ~1–2 minutes until **Actions** finishes -> your image `ghcr.io/mr-keshavkant/beu-bihar-edtech:latest` is live! (Ensure package visibility in GitHub Packages is **Public** if needed.)

---

## Step 3: Deploy on ClawCloud Run (`run.claw.cloud`)
1. Open [ClawCloud Run](https://run.claw.cloud/) and click **Login with GitHub** (`mr-keshavkant`).
2. Open **App Launchpad** -> **Create App**:
   - **Application Name:** `beu-bihar-app`
   - **Image Name:** `ghcr.io/mr-keshavkant/beu-bihar-edtech:latest`
   - **Resources (Fits comfortably under Free $5/mo):** `0.5 vCPU` & `512 MB RAM`
   - **Network:** Port `8080`, **Enable Public Access** (optionally bind custom domain `app.beubihar.org.in` via CNAME with free SSL)
   - **Environment Variables:** Copy your existing TiDB & Auth keys:
     - `DB_TYPE` = `mysql`
     - `DB_HOST` = `gateway01.ap-southeast-1.prod.aws.tidbcloud.com` *(your TiDB host)*
     - `DB_PORT` = `4000`
     - `DB_NAME` = `beubihar` *(your TiDB DB name)*
     - `DB_USER` = *(your TiDB user)*
     - `DB_PASS` = *(your TiDB password)*
     - `DB_SSL_CA` = `/etc/ssl/certs/ca-certificates.crt`
     - `ADMIN_PASSWORD` = *(your admin password)*
     - `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` / `BREVO_API_KEY` *(if configured)*
3. Click **Deploy Application**.

---

## Step 4: Connect Blogger (`www.beubihar.org.in`) to ClawCloud Run
1. Once ClawCloud gives your live URL (e.g. `https://beu-bihar-app.ap-southeast-1.clawcloudrun.com` or your custom subdomain `https://app.beubihar.org.in`):
2. Upload [beu-bihar-blogger-theme.xml](blogger-theme/beu-bihar-blogger-theme.xml) in **Blogger Dashboard -> Theme -> Restore**.
3. Open **Blogger Dashboard -> Layout -> `Site App Redirect, Community & Popup Settings` (`HTML10`)** and set `appUrl` + `downloadUrl` to your new ClawCloud URL. Every link & the live BEU hub API sync across Blogger automatically!
