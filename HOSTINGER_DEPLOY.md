# Deploying DB Quest to Hostinger

DB Quest runs on **Laravel 12 + Livewire 4 + Vite (pre-built)** and uses **PHP 8.2+** with `pdo_sqlite` / `pdo_mysql`.

---

## 1. Hostinger hPanel Prerequisites
1. **PHP Version:** In Hostinger hPanel → **Advanced → PHP Configuration**, select **PHP 8.2** (or **8.3**).
   - Ensure `pdo_sqlite`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, and `tokenizer` extensions are enabled (they are enabled by default on Hostinger).
2. **Database (Choose One):**
   - **SQLite (Zero setup):** Keep `DB_CONNECTION=sqlite` and ensure `database/database.sqlite` exists and is writable.
   - **Hostinger MySQL (Recommended for large classes):** Create a MySQL database in hPanel → **Databases → Management**, then set `DB_CONNECTION=mysql`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.
   - *(Note: Student mission sandboxes always use isolated `.sqlite` files inside `storage/app/sandboxes/` automatically.)*

---

## 2. Upload Project Files
### Option A — ZIP Upload (Recommended if no Node.js on Hostinger)
Because `npm run build` has already compiled the production CSS/JS into `public/build/`, you can zip and upload directly:
1. On your local machine (`e:\db-quest`), make sure `public/build/` is up to date (`npm run build`).
2. Create a `.zip` of `e:\db-quest` (excluding `node_modules/`, `.git/`, and `storage/app/sandboxes/`).
3. In Hostinger **File Manager**, upload and extract the `.zip` into your domain's root folder (e.g. `domains/yourdomain.com/` — **above** `public_html` if possible, or inside `public_html`).

### Option B — Git Deployment + SSH
If deploying via Git on Hostinger SSH:
```bash
git clone <your-repo-url> db-quest
cd db-quest
composer install --no-dev --optimize-autoloader
```
*(Remember to also upload `public/build/` if `npm` is not available on your Hostinger plan.)*

---

## 3. Point Web Root to `public/`
- **Best:** In hPanel (or via symlink), point your domain's **Document Root** to `.../db-quest/public`.
- **If Document Root is fixed to `public_html/`:** Place DB Quest in a subfolder or directly in `public_html/` and create a root `.htaccess` in `public_html/` with:
  ```apache
  <IfModule mod_rewrite.c>
      RewriteEngine On
      RewriteRule ^(.*)$ public/$1 [L]
  </IfModule>
  ```

---

## 4. Configure `.env` & Permissions
1. Copy `.env.production.example` to `.env` and update `APP_URL` (e.g. `https://dbquest.yourdomain.com`) and database credentials.
2. Connect via **SSH** (hPanel → **Advanced → SSH Access**) and run:
   ```bash
   cd ~/domains/yourdomain.com/db-quest   # adjust to your path
   php artisan key:generate
   touch database/database.sqlite         # only if using SQLite
   chmod -R 775 storage bootstrap/cache database
   php artisan migrate --force
   php artisan db:seed --force
   php artisan optimize
   ```

---

## 5. Verify Live Site
1. Open `https://yourdomain.com` — you should see the **DB Quest Landing Page** with the interactive World Maps.
2. Test **Instant Play (Demo)** or **Sign In**:
   - Demo Student: `student@dbquest.test` / `password`
   - Demo Instructor: `instructor@dbquest.test` / `password`
   *(Remember to change or remove demo passwords in production if used with real classes!)*
