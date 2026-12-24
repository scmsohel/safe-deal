# Start here

## How to continue with any AI or any account

1. Open this repository (`scmsohel/safe-deal`) in the tool you use: Claude Code, Claude on the web with GitHub connected, Cursor, Copilot, ChatGPT with a repo connection, and so on. If the tool cannot read the repo, paste the content of `CLAUDE.md` and `docs/08-roadmap-progress.md` into the chat.
2. Paste this message:

   > Read CLAUDE.md and docs/00-START-HERE.md in this repo. Then continue from "Where I stopped" in docs/08-roadmap-progress.md. Reply in Banglish. When you finish a piece, update that file, commit and push.

3. Wait for it to finish. Check that a new commit appeared on GitHub and that `docs/08-roadmap-progress.md` changed.

If an AI stops in the middle (out of limit, error), nothing is lost as long as the last commit is pushed. The next AI reads the progress file and carries on.

## What this project is, in a few lines

- A website where a buyer and a seller do a deal through Safe Deal as the middleman.
- Money flow, phase 1: buyer sends money to the admin's bKash/Nagad/Rocket/bank number, admin checks it, seller delivers, buyer confirms, admin pays the seller. Admin can refund or decide in a dispute.
- Users log in with Google, fill a profile, are verified by hand (NID photos, selfie, mobile number, admin approves). No Telegram phone check (cancelled 2026-12-24).
- Everything is in Bangla and English.
- The owner wants **0% fee at the start**, with the admin able to change the fee and deadlines from the admin panel.

## Where things are

- Product rules: `docs/01-product-spec.md`
- Deal states and deadlines: `docs/03-deal-state-machine.md`
- Server setup: `docs/05-proxmox-lxc-setup.md`
- Moving to other hosting: `docs/06-deploy-any-hosting.md`
- Look and feel: `docs/07-design-system.md` and the prototypes in `design/prototypes/` (open the HTML files in a browser)

## Running the project

Not available yet. The Laravel project has not been created. The first roadmap items create it. When it exists, this section must say how to run it locally.

---

## Owner summary (Banglish)

**Ki ki thik hoyeche**
- Website: Laravel diye banano hobe. Admin panel Filament diye. Design: Tailwind + Alpine + Livewire.
- Login Google diye, tarpor profile fill up, Telegram diye number verify. NID lagbe na.
- Shuru te payment manual: buyer admin er number e send money kore TrxID dey, admin miliye dekhe verify kore.
- Seller delivery dey, buyer confirm korle admin seller ke tk pathay. Bhul hole 2 bar thik kore dite bola jay, tarpor admin ke dak.
- Fee shuru te 0, admin panel theke bodlano jay. Somoy sima (payment 12h, delivery 24h, check 24h) o admin bodlate pare.
- Bangla ar English duitai, digit English e.

**Tumi (owner) ki korba**
1. Proxmox e LXC banao: `docs/05-proxmox-lxc-setup.md`
2. Google Cloud e ekta project, Telegram e ekta bot (BotFather diye). Guide roadmap e ache.
3. Kono AI ke ei repo ta dekhao, upore er paste kora message ta dao.

**AI beshi kotha bolle ba atke gele:** `docs/08-roadmap-progress.md` er "Where I stopped" dekho, oi jaygay theke notun AI ke continue korte bolo.

**Ekta boro shotorkota:** ashol manusher tk neyar age `docs/04-security-and-legal.md` poro. Onumoti chara onner tk dhore rakha ain er jhamela hote pare. Lawyer er sathe kotha bolo.
