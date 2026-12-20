# Move to ordinary hosting (VPS or cPanel)

The code is plain Laravel, so any host that offers PHP, MySQL/MariaDB, SSH or Git and cron works. Check the PHP version the project requires (`composer.json`) before buying.

## What the host must have

- PHP at the required version, with: mbstring, xml, curl, zip, bcmath, intl, gd, pdo_mysql (and sqlite3 if you run the tests there)
- MySQL or MariaDB
- Cron jobs (needed for deadlines)
- SSH is strongly preferred. Without SSH, build on your computer and upload the files, including `vendor/`.
- Free HTTPS (Let's Encrypt)

## A. VPS (full control)

On an Ubuntu 24.04 VPS, create a `deploy` user with sudo, clone the repo and run `bash scripts/setup-server.sh --domain yourdomain.com --no-dev`. Details in `docs/05-proxmox-lxc-setup.md`. Update later with `bash scripts/update.sh --no-dev`.

## B. cPanel / shared hosting

1. Create the database and user in "MySQL Databases". Note the full names, usually with a prefix.
2. Pick the PHP version in "Select PHP Version" or "MultiPHP Manager" and enable the extensions above.
3. Upload the project **outside** the public folder, for example `/home/USER/safedeal/`.
4. Make the domain's **document root** point to `/home/USER/safedeal/public`. In cPanel: Domains, Manage, Document Root. If the host does not allow that, put the contents of `public/` in `public_html/` and edit `index.php` so the two paths to `vendor/autoload.php` and `bootstrap/app.php` point to the project folder. Never leave `.env` or `vendor` inside `public_html`.
5. With SSH or the Terminal: `composer install --no-dev --optimize-autoloader`. Without it, run it locally and upload `vendor/`.
6. Copy `.env.example` to `.env`, fill in values, then `php artisan key:generate` (only on a fresh install, never when moving an existing site or all sessions break and encrypted data is lost).
7. `php artisan migrate --force`, `php artisan storage:link`, then the three cache commands.
8. Cron job, every minute: `* * * * * /usr/local/bin/php /home/USER/safedeal/artisan schedule:run >> /dev/null 2>&1` (use the PHP path the host shows).
9. Make `storage/` and `bootstrap/cache/` writable.
10. Turn on HTTPS and force it in `.env` through `APP_URL=https://...`.

## Moving an existing site (with real data)

1. Put the old site in maintenance mode: `php artisan down`.
2. Export the database: `mysqldump -u USER -p DBNAME | gzip > safedeal.sql.gz`.
3. Copy `storage/app` (uploads) and `.env`. Keep the same `APP_KEY`.
4. On the new host: import the dump, upload the files, change the `DB_*` values, run the cache commands.
5. Test with a temporary address or your computer's hosts file.
6. Lower the DNS TTL a day before. Switch the DNS record in Cloudflare to the new server. Wait, watch the logs.
7. Keep the old server one week, then remove it.
8. `php artisan up` on the new one when everything works.

## Cutover checklist

- [ ] Login with Google works (update the redirect URL in Google Cloud Console to the new domain)
- [ ] Telegram bot webhook points to the new URL
- [ ] Cron runs (check a deadline test)
- [ ] File upload and download work
- [ ] Email or notifications work if used
- [ ] HTTPS valid, `APP_DEBUG=false`
- [ ] Backups configured on the new host
- [ ] Admin two-step verification works

## Cache warning

After `php artisan config:cache`, Laravel stops reading `.env`. Use `env()` only inside files in `config/`. After changing `.env` on the server, run `php artisan config:cache` again.


## Real-time (optional, Laravel Reverb)

Deal pages update instantly when Reverb runs. Without it they still update by polling every 4 seconds, so this part can be skipped on simple hosting.

What it needs on any server:
1. A long-running process: `php artisan reverb:start --host=127.0.0.1 --port=8080` kept alive by systemd or Supervisor.
2. The web server must proxy `/app/` to `http://127.0.0.1:8080` and pass the WebSocket headers (`Upgrade`, `Connection: Upgrade`). Cloudflare Tunnel passes WebSockets without extra setup.
3. `.env`: `BROADCAST_CONNECTION=reverb`, `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST=127.0.0.1`, `REVERB_PORT=8080`, `REVERB_SCHEME=http`, `REVERB_SERVER_HOST=127.0.0.1`, `REVERB_SERVER_PORT=8080`.
4. Restart the service after every deploy (`scripts/update.sh` does it on the LXC).

On the Proxmox LXC: `bash scripts/install-realtime.sh` once (installs, sets up nginx and the service), later `bash scripts/setup-realtime.sh` on a new server that already has the code.
To switch it off: set `BROADCAST_CONNECTION=log` and run `php artisan config:cache`.
If it does not work: `sudo systemctl status safedeal-reverb` and `sudo journalctl -u safedeal-reverb -n 50`.
