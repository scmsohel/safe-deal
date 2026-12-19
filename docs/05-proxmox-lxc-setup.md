# Setup on a Proxmox LXC (Ubuntu 24.04)

Goal: run Safe Deal on a small container on your own Proxmox while building. Later move to normal hosting with `docs/06-deploy-any-hosting.md`. No code change is needed for the move.

## Quick way (recommended)

After steps 1 and 2 (create the container, create a `deploy` user with sudo), everything else is one script in the repo:

```bash
su - deploy
git clone https://github.com/scmsohel/safe-deal.git ~/safe-deal
cd ~/safe-deal
bash scripts/setup-server.sh
```

It installs the packages and Composer, makes `.env`, creates the database (asks for a password once), sets permissions, writes the nginx site, adds the scheduler cron, runs migrations and prints the address to open. It is safe to run again. Options: `--domain example.com`, `--https`, `--no-dev`.

To deploy new code later: `bash scripts/update.sh`.

To run the tests: `bash scripts/test.sh` (never plain `pest` on the server, it would use the real database).

To create the first admin (log in at `/admin`): `php artisan safedeal:make-admin your@email.com`. It asks for a name and a password (8+ characters). Run it again with the same email to make an existing user admin or change the password.

The manual steps below explain what the script does. Use them only if the script fails.

## 1. Create the container (Proxmox web page)

- Template: Ubuntu 24.04 (download in Proxmox: local storage, CT Templates).
- Unprivileged container: yes. Cores 2, RAM 2048 MB, swap 512 MB, disk 20 GB.
- Network: a fixed IP on your LAN, or DHCP with a reservation on the router.
- Options: enable "Start at boot". Features: nesting is not needed.
- Backups: Datacenter, Backup, add a daily job for this container.

## 2. First login and updates

```bash
apt update && apt upgrade -y
adduser deploy
usermod -aG sudo deploy
timedatectl set-timezone Asia/Dhaka
```

Work as `deploy` from now on, using `sudo` when needed.

## 3. Install packages

Check the PHP version the installed Laravel needs (`composer.json` after scaffolding, or the Laravel docs) and use that version.

```bash
sudo apt install -y nginx mariadb-server git unzip curl \
  php-fpm php-cli php-mysql php-mbstring php-xml php-curl php-zip php-bcmath php-intl php-gd php-sqlite3
sudo apt install -y composer   # or install Composer from getcomposer.org if the apt version is too old
```

Node is only needed to build the CSS and JS. Install it from NodeSource or `nvm`, current LTS. Alternative: build on your own computer or a CI service and copy `public/build` to the server.

## 4. Create the database

```bash
sudo mysql_secure_installation
sudo mysql
```
```sql
CREATE DATABASE safedeal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'safedeal'@'localhost' IDENTIFIED BY 'PUT-A-LONG-RANDOM-PASSWORD-HERE';
GRANT ALL PRIVILEGES ON safedeal.* TO 'safedeal'@'localhost';
FLUSH PRIVILEGES;
```

## 5. Get the code

```bash
sudo mkdir -p /var/www/safedeal && sudo chown deploy:deploy /var/www/safedeal
cd /var/www/safedeal
git clone https://github.com/scmsohel/safe-deal.git .
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edit `.env` (`nano .env`): set `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, the `DB_*` values, Google and Telegram keys. Never commit `.env`.

```bash
php artisan migrate --force
npm ci && npm run build        # skip if you copy public/build another way
php artisan storage:link
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwx storage bootstrap/cache
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

After `config:cache`, `.env` is no longer read at runtime. If you change `.env`, run `php artisan config:cache` again.

## 6. Nginx

`/etc/nginx/sites-available/safedeal` (change the PHP socket version if needed, see `ls /run/php/`):

```nginx
server {
    listen 80;
    server_name safedeal.example.com;
    root /var/www/safedeal/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/safedeal /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

The web root must be the `public` folder. Never point it at the project root.

## 7. Scheduler and queue (deadlines depend on this)

```bash
sudo crontab -u www-data -e
```
Add:
```
* * * * * cd /var/www/safedeal && php artisan schedule:run >> /dev/null 2>&1
```

If the queue is used, run a worker under systemd (`php artisan queue:work --tries=3`) and restart it after every deploy (`php artisan queue:restart`).

## 8. Show it on the internet (choose one)

- **Cloudflare Tunnel** (no open ports): install `cloudflared` in the container, create a tunnel in the Cloudflare dashboard, add a "Published application" route from your subdomain to `http://localhost:80`. Your domain is already on Cloudflare DNS, so this needs no hosting change. Check Cloudflare's current page for limits on subdomain depth and certificates.
- **Port forward**: forward ports 80 and 443 on your router to the container IP and put a DNS A record in Cloudflare. Then install a free certificate: `sudo apt install certbot python3-certbot-nginx && sudo certbot --nginx`.

Use HTTPS only. Set `APP_URL` to the https address.

## 9. Updating the site later

```bash
cd /var/www/safedeal
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
```

## 10. Backups

- Proxmox backup of the whole container, daily.
- Also a database dump, kept off the server: `mysqldump safedeal | gzip > backup.sql.gz` (or `spatie/laravel-backup`).
- Test a restore once before launch.
