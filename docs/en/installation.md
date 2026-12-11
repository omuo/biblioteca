# Installation and deployment (BanaHosting / cPanel)

## Requirements
PHP 8.4 (the code runs on 8.3, but the test tooling requires 8.4), extensions `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `curl`; MariaDB 10.3+ (target 11.4) in `utf8mb4`; Composer 2.

> Check that the **PHP version assigned to the website** (cPanel → "Select PHP Version") matches the terminal's PHP version and extensions. The installer shows a requirements checklist.

## Steps
1. In cPanel create a **subdomain** (e.g. `biblioteca.yourdomain.com`) and set its **document root to `<project-folder>/public`**. Never expose the project root: it contains `.env` and the code.
2. Enable HTTPS (AutoSSL) for the subdomain.
3. In cPanel → "MySQL Databases" create a database and a user with all privileges on it (`utf8mb4_unicode_ci` is used).
4. Upload the code (git clone or zip) and, from the terminal in the project folder:
   ```bash
   composer install --no-dev --optimize-autoloader
   chmod -R u+rwX storage bootstrap/cache
   ```
   No Node or asset build is needed.
5. Open `https://your-subdomain/`. You are redirected to `/instalar`: enter the URL, the database details and the **general administrator** account. The installer generates `APP_KEY`, writes `.env`, creates the tables and **locks itself** when done (`storage/app/private/installed.lock`; `/instalar` then returns 404).
6. Log in with that account: you are forced to set up TOTP and shown your recovery codes (store them).
7. Create the cPanel cron job (every minute):
   ```
   * * * * * /usr/local/bin/php /home/USER/path/project/artisan schedule:run >> /dev/null 2>&1
   ```
   There are no persistent workers: the queue is synchronous and periodic tasks go through `schedule:run`.
8. Under "Settings" configure SMTP and send a test email (needed for invitations and password recovery).

## Reinstalling
With an empty database: delete `storage/app/private/installed.lock` and `.env`. **This lets the installer run again; only do it if you know what you are doing.**

## Updating
`git pull && composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan optimize:clear`
