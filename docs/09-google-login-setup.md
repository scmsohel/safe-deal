# Google login setup

The code for Google login is in the repo (`GoogleController`, `GoogleLoginService`). It stays hidden until the Google keys are in `.env`. This guide gets the keys.

## Step 0: the site needs a public https address

Google only accepts `https://` addresses on a real domain as the login return address. A LAN address such as `http://192.168.0.50` does not work. The owner's domain is on Cloudflare DNS, so the simplest way is a **Cloudflare Tunnel** from the LXC. No router ports need to be opened.

1. Cloudflare dashboard, Zero Trust, Networks, Tunnels, Create a tunnel (type Cloudflared). Name it `safe-deal`.
2. It shows an install command for Linux. Run that command on the LXC (the `cloudflared` service starts by itself).
3. Add a public hostname (published application route): subdomain such as `deal`, your domain, service type HTTP, URL `localhost:80`.
4. Open `https://deal.yourdomain.com`. The Safe Deal home page should open.
5. On the LXC: `bash scripts/set-env.sh APP_URL` and enter `https://deal.yourdomain.com`.

Cloudflare's screens change. If a label differs, follow their current "Create a tunnel" guide. The app already trusts the tunnel's forwarded https headers (`trustProxies` in `bootstrap/app.php`).

## Step 1: Google Cloud Console

1. Go to console.cloud.google.com and create a project, for example `Safe Deal`.
2. APIs and Services, OAuth consent screen (may be called Google Auth Platform, Branding). User type External. App name `Safe Deal`, support email and developer email are the owner's. Save.
3. While the app is in **Testing** mode, only listed test users can log in. Add the owner's Gmail addresses under Test users. Before launch, publish the app (Audience, Publish app). Basic scopes (email, profile) need no Google review.
4. APIs and Services, Credentials, Create credentials, OAuth client ID. Application type **Web application**.
5. Authorized redirect URIs: `https://deal.yourdomain.com/auth/google/callback` (exactly this, with your real domain).
6. Create. Copy the **Client ID** and **Client secret**.

## Step 2: put the keys on the server

On the LXC, from `~/safe-deal`:

```bash
bash scripts/set-env.sh GOOGLE_CLIENT_ID
bash scripts/set-env.sh GOOGLE_CLIENT_SECRET
bash scripts/set-env.sh GOOGLE_REDIRECT_URI
```

For the last one enter the same address as in step 1.5. Never paste the secret into chat or commit it.

Then open the site. A "Log in with Google" button appears in the top bar. After login the visitor lands on `/dashboard`.

## Notes

- An account is matched by Google id, then by email. If the owner's admin account (made with `safedeal:make-admin`) has the same Gmail, Google login links to it and it stays admin.
- People who log in with Google have no password. Only admins use a password, at `/admin`.
