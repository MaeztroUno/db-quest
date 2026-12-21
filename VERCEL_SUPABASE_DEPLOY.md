# Deploying DB Quest to Vercel + Supabase (Free Tiers)

Yes! Both **Vercel (Hobby)** and **Supabase (Free)** are free for personal/student projects.

> **Important Note on Vercel:** Because Vercel's filesystem is read-only outside `/tmp`, your main app database (users, worlds, missions, XP, sections, showdown rooms) lives persistently in **Supabase PostgreSQL**, while per-student SQLite mission sandboxes are stored in `/tmp/sandboxes` (and auto-reseed from `$mission->seed_sql` whenever a serverless container recycles).

---

## 1. Create a Free Supabase PostgreSQL Database
1. Go to [supabase.com](https://supabase.com) → **New Project** (Free plan).
2. Open **Project Settings → Database** (or **Connect → Connection string → Transaction/Session pooler**).
   - **Tip for Vercel:** Use the **Session Pooler** (IPv4-compatible) host, e.g. `aws-0-<region>.pooler.supabase.com`, port `5432`, user `postgres.<project-ref>`, database `postgres`.
3. Run migrations & seeders against Supabase from your local machine (`e:\db-quest`) or CI:
   ```powershell
   # Temporarily set DB_CONNECTION=pgsql + Supabase credentials in .env, then:
   php artisan migrate --force
   php artisan db:seed --force
   ```

---

## 2. Deploy to Vercel
1. Make sure `public/build/` is built locally (`npm run build`) and committed if deploying from Git.
2. Push `e:\db-quest` to GitHub/GitLab/Bitbucket, or deploy with Vercel CLI (`npx vercel`).
3. In **Vercel Project → Settings → Environment Variables**, add:
   - `APP_KEY` = (copy from your local `.env`, e.g. `base64:...`)
   - `APP_URL` = `https://your-project.vercel.app`
   - `DB_CONNECTION` = `pgsql`
   - `DB_HOST` = `<your-supabase-pooler-host>`
   - `DB_PORT` = `5432`
   - `DB_DATABASE` = `postgres`
   - `DB_USERNAME` = `postgres.<project-ref>`
   - `DB_PASSWORD` = `<your-supabase-db-password>`
   - `DB_SSLMODE` = `require`
4. Redeploy so the environment variables take effect.
