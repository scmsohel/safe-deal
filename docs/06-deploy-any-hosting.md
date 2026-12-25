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

On the **old** server, in the project folder:

1. `php artisan down`
2. `sudo mysqldump --single-transaction safedeal | gzip > ~/safedeal-db.sql.gz`
3. `sudo tar czf ~/safedeal-files.tar.gz .env storage/app`
4. Copy both files to the new server.

On the **new** server (Ubuntu 24.04, user with sudo):

1. `git clone https://github.com/scmsohel/safe-deal.git ~/safe-deal && cd ~/safe-deal`
2. `sudo tar xzf ~/safedeal-files.tar.gz -C ~/safe-deal && sudo chown "$USER" .env` (brings `.env` with the same `APP_KEY`; never run `key:generate` on a moved site).
3. `bash scripts/setup-server.sh --domain yourdomain.com --https --no-dev`. Always give `--domain`, or `APP_URL` is replaced by the server's IP address.
4. `gunzip -c ~/safedeal-db.sql.gz | sudo mysql safedeal`
5. `sudo chgrp -R www-data storage && sudo chmod -R ug+rwX storage`
6. `bash scripts/update.sh --no-dev`
7. Set up HTTPS (certificate or Cloudflare Tunnel, see `docs/05` and `docs/09`), then point the domain to the new server.
8. Delete the two copied files. Keep the old server one week, in maintenance mode, before removing it.

On shared hosting do the same by hand: import the dump, upload the code, `.env` and `storage/app`, change the `DB_*` values, run the cache commands.

## Cutover checklist

- [ ] The home page opens with its styling over HTTPS, and `APP_DEBUG=false`
- [ ] Log in works, also with Google (new domain: change the redirect URL in Google Cloud Console and `GOOGLE_REDIRECT_URI` in `.env`)
- [ ] Admin panel `/admin` opens and the payment numbers are there
- [ ] Cron runs: `cat /etc/cron.d/safedeal-scheduler`
- [ ] An identity check photo opens on the review page (proves `APP_KEY` and `storage/app` moved)
- [ ] Test email: `php artisan safedeal:test-mail you@example.com`
- [ ] Test Telegram: `php artisan safedeal:telegram-test`
- [ ] Instant updates, if used: `sudo systemctl status safedeal-reverb`
- [ ] Daily backup set up on the new server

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
