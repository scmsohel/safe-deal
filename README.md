# Safe Deal

A middleman (escrow) website for safe online deals in Bangladesh, mainly for digital products and services.

A buyer pays Safe Deal instead of paying the seller directly. The seller delivers. When the buyer confirms, Safe Deal pays the seller. If something goes wrong, an admin decides from the chat, deliveries and terms.

**Status:** built and running on a test server with test money. Do not take real money before [docs/04-security-and-legal.md](docs/04-security-and-legal.md) is satisfied. Latest work and open items: [docs/08-roadmap-progress.md](docs/08-roadmap-progress.md).

## Owner checklist

**Update the live site** (on the server, in the project folder):

```bash
git pull && bash scripts/test.sh && bash scripts/update.sh
```

If it fails: `bash scripts/last-error.sh`, and send the output to your assistant.

**GitHub holds only the code.** These three exist only on the server, so back them up and keep the copy somewhere else:

| What | Holds | If lost |
|---|---|---|
| Database | users, deals, chat, settings, payment numbers | everything is gone |
| `.env` | passwords and keys, above all `APP_KEY` | ID card photos, NID numbers and the saved Telegram token can never be read again |
| `storage/app` | encrypted ID card photos | identity checks lose their pictures |

```bash
sudo mysqldump --single-transaction safedeal | gzip > ~/safedeal-db-$(date +%F).sql.gz
sudo tar czf ~/safedeal-files-$(date +%F).tar.gz .env storage/app
```

**New server or other hosting:** [docs/06-deploy-any-hosting.md](docs/06-deploy-any-hosting.md).

**Optional services**, each set up once per server:

| Service | How |
|---|---|
| Email (password reset codes) | `bash scripts/setup-mail.sh`, [docs/10](docs/10-email-setup.md) |
| Google login | [docs/09](docs/09-google-login-setup.md) |
| Telegram alerts to the admin | [docs/11](docs/11-telegram-alerts.md) |
| Instant updates (Reverb) | `bash scripts/setup-realtime.sh`, [docs/06](docs/06-deploy-any-hosting.md) |
| First admin | `php artisan safedeal:make-admin your@email.com` |

**Adding a feature:** tell any assistant to read `CLAUDE.md` first. It must add tests, update the roadmap file, and add any new server need to `scripts/setup-server.sh` and `.env.example`.

## If you are an AI or a new developer, start here

1. Read [CLAUDE.md](CLAUDE.md)
2. Read [docs/00-START-HERE.md](docs/00-START-HERE.md)
3. Continue from the first unchecked item in [docs/08-roadmap-progress.md](docs/08-roadmap-progress.md)

## Documents

| File | What is in it |
|---|---|
| [docs/00-START-HERE.md](docs/00-START-HERE.md) | How to resume work with any AI or account, plus a short summary in Banglish for the owner |
| [docs/01-product-spec.md](docs/01-product-spec.md) | What the product does, every rule that was decided |
| [docs/02-architecture.md](docs/02-architecture.md) | Stack, modules, pages, database draft |
| [docs/03-deal-state-machine.md](docs/03-deal-state-machine.md) | Every deal state, who can move it, what the deadlines do |
| [docs/04-security-and-legal.md](docs/04-security-and-legal.md) | Money handling risks, licensing warning, prohibited items, data protection |
| [docs/05-proxmox-lxc-setup.md](docs/05-proxmox-lxc-setup.md) | Build the test server on Proxmox, step by step |
| [docs/06-deploy-any-hosting.md](docs/06-deploy-any-hosting.md) | Move the site to a VPS or cPanel hosting |
| [docs/07-design-system.md](docs/07-design-system.md) | Colours, fonts, tone of the Bangla copy, animation rules |
| [docs/08-roadmap-progress.md](docs/08-roadmap-progress.md) | Checklist of what is done and what is next. Update it after every piece of work |
| [docs/decisions.md](docs/decisions.md) | Why each big choice was made |
| [docs/09-google-login-setup.md](docs/09-google-login-setup.md) | Google login keys |
| [docs/10-email-setup.md](docs/10-email-setup.md) | Outgoing email |
| [docs/11-telegram-alerts.md](docs/11-telegram-alerts.md) | Telegram alerts for the admin |
| [design/](design/README.md) | Clickable HTML prototypes of the website and admin panel |

## Stack in one line

Laravel (PHP), MySQL or MariaDB, Blade + Tailwind CSS + Alpine.js + Livewire, Filament admin panel, Chart.js, Google login (Socialite), Telegram bot for admin alerts, Laravel Reverb (optional), Laravel scheduler for deadlines.

## Licence

Not decided yet.
