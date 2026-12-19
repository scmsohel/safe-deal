# Safe Deal

A middleman (escrow) website for safe online deals in Bangladesh, mainly for digital products and services.

A buyer pays Safe Deal instead of paying the seller directly. The seller delivers. When the buyer confirms, Safe Deal pays the seller. If something goes wrong, an admin decides from the chat, deliveries and terms.

**Status:** planning finished, design prototypes done, code not started. See [docs/08-roadmap-progress.md](docs/08-roadmap-progress.md).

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
| [design/](design/README.md) | Clickable HTML prototypes of the website and admin panel |

## Stack in one line

Laravel (PHP), MySQL or MariaDB, Blade + Tailwind CSS + Alpine.js + Livewire, Filament admin panel, Chart.js, Google login (Socialite), Telegram bot for phone verification, Laravel scheduler for deadlines.

## Licence

Not decided yet.
