# Installing DMARC Processor

This guide sets up the whole stack on one Linux server with Docker Compose. Budget about an hour, most of it waiting for DNS.

## 1. What you need

- A Linux VPS: 2 vCPU, 4 GB RAM and 40 GB disk handles roughly 500 domains
- Docker Engine 24+ with the Compose plugin
- Inbound TCP **25** (SMTP), **80** and **443** open (443 isn't needed with Cloudflare Tunnel, section 8). Many providers block port 25 by default; ask them to unblock it for inbound mail.
- A domain you control for the service (examples below use `example-msp.com`)
- An SMTP relay for outbound mail (alerts, invitations, summaries): your existing provider, Microsoft 365, SES, Postmark…

## 2. DNS

Create these records in your MSP's zone, pointing at the server:

| Name | Type | Value | Purpose |
|---|---|---|---|
| `dmarc.example-msp.com` | A / AAAA | server IP | Web UI (`APP_HOST`) |
| `mx.reports.example-msp.com` | A / AAAA | server IP | Receives reports (`MX_HOSTNAME`) |
| `reports.example-msp.com` | MX | `10 mx.reports.example-msp.com.` | Reporting domain (`REPORTS_DOMAIN`) |
| `*._report._dmarc.reports.example-msp.com` | TXT | `v=DMARC1` | Authorizes reports for **every** customer domain ([RFC 7489 §7.1](https://www.rfc-editor.org/rfc/rfc7489#section-7.1)) |

Without the wildcard TXT record, Google and other providers silently drop reports for customer domains. The setup wizard flags it on every domain until it exists.

Optionally, set a PTR (reverse DNS) record for the server IP to `mx.reports.example-msp.com`.

## Quick install (recommended)

On a fresh Ubuntu or Debian server, after creating the DNS records in section 2:

```bash
git clone https://github.com/alephcom/dmarc-processor.git
```
```bash
cd dmarc-processor && sudo ./install.sh
```

The script:
- checks the server (ports 25/80/443 free, memory) and offers to install Docker from Docker's official repository;
- asks for the site name, your hostnames and SMTP relay, and whether to turn on the public home page with free account requests (plus its Cloudflare Turnstile keys, section 7); generates every secret and writes `.env` (mode 600);
- checks that your DNS resolves, then builds and starts the stack;
- downloads the IP database, creates the first MSP admin, and runs `dmarc:install --check`.

Re-running it is safe: existing settings and secrets are kept, and the stack is rebuilt and restarted, so it also works for upgrades. `--reconfigure` asks the questions again (backing up `.env` first, and keeping the secrets).

For automation, pass `--non-interactive` and provide the answers as environment variables. Run `./install.sh --help` for the list. The first admin is created from `ADMIN_EMAIL`, `ADMIN_NAME` and `ADMIN_PASSWORD`; the password is passed via standard input, never on a command line.

Sections 3–4 below describe the same steps done by hand.

## 3. Configure

```bash
git clone https://github.com/alephcom/dmarc-processor.git
```
```bash
cd dmarc-processor && cp .env.example .env
```

Edit `.env`:

- `APP_HOST`, `REPORTS_DOMAIN`, `MX_HOSTNAME`, `APP_URL` (= `https://` + `APP_HOST`), `ACME_EMAIL` (Let's Encrypt notices)
- `DB_PASSWORD`: a long random string
- `INGEST_HMAC_SECRET`: shared by the SMTP receiver and the app. Generate it with:
  ```bash
  openssl rand -hex 32
  ```
- `MAIL_*`: your SMTP relay
- Optional: `IPINFO_TOKEN` (better sender identification), `DMARC_BRAND_*` (report branding), SSO keys (section 6), `PUBLIC_SITE_*` (section 7)
- `APP_NAME`: the site name, shown on every page, email and sign-in screen

Generate the application key and paste it into `APP_KEY`:

```bash
docker compose run --rm web php artisan key:generate --show
```

## 4. Start

```bash
docker compose up -d --build
```

The `web` container runs database migrations on start. Caddy obtains TLS certificates for the web UI and the MX host within a minute or two; the SMTP receiver picks up its certificate automatically once it exists.

Run the installation check. It verifies configuration, the database and your DNS records, and offers to create the first MSP admin:

```bash
docker compose exec web php artisan dmarc:install
```

Download the IP-to-network database (the scheduler also refreshes it weekly):

```bash
docker compose exec web php artisan dmarc:update-ip-db
```

## 5. First sign-in

1. Open `https://dmarc.example-msp.com/admin` and sign in as the super-admin. You'll be asked to set up two-factor authentication; this is mandatory for MSP admins.
2. **Tenants → New**: create a customer.
3. On the customer's **Members** tab, invite their first owner (or invite yourself to try it).
4. In the customer workspace (`/app/<customer>`), add a domain. The setup wizard takes it from there.
5. Under **Settings → MSP notifications**, add an email or webhook channel to receive every customer's alerts.

To check mail is flowing end to end, add a test domain you control, publish its DMARC record from the wizard, and wait for the first reports (usually within 24–48 hours). **Admin → Ingest queue** shows every received message.

## 6. Single sign-on (optional)

Customer users can sign in with Microsoft 365 or Google Workspace. MSP admins always use a password plus two-factor code.

Each customer must be configured explicitly under **Admin → Tenants → (customer) → Single sign-on**:

- **Email domains**: e.g. `acme.com`
- **Microsoft Entra directory IDs**: required for Microsoft sign-in. Find it in the customer's Entra admin centre under Overview → Tenant ID.
- **Role for new users**: Viewer (default) or Admin

On first sign-in, matching users get an account automatically. Existing accounts with the same email are linked. Email addresses alone are never trusted:
- **Microsoft:** the user must come from an allow-listed Entra directory.
- **Google:** the account must be a Workspace account whose verified domain matches.

### Microsoft Entra ID

1. In the Entra admin centre for **your MSP's** tenant: App registrations → New registration.
2. Supported account types: **Accounts in any organizational directory (multitenant)**.
3. Redirect URI (Web): `https://dmarc.example-msp.com/auth/sso/microsoft/callback`
4. Certificates & secrets → New client secret.
5. Set `MICROSOFT_CLIENT_ID` (Application ID) and `MICROSOFT_CLIENT_SECRET` in `.env`, then run:
   ```bash
   docker compose up -d
   ```

The first time a customer's user signs in, they (or their admin) consent to the app reading their basic profile.

### Google Workspace

1. Google Cloud console → APIs & Services → Credentials → Create OAuth client ID → Web application.
2. Authorized redirect URI: `https://dmarc.example-msp.com/auth/sso/google/callback`
3. OAuth consent screen: user type **External** (so any Workspace organization can use it); scopes `openid`, `email`, `profile`.
4. Set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`, then run:
   ```bash
   docker compose up -d
   ```

## 7. Public home page and free accounts (optional)

By default `/` sends visitors straight to the sign-in page. To offer free hosted accounts, answer yes to the installer's public-page question (`sudo ./install.sh --reconfigure` on an existing install), or set in `.env`:

```
PUBLIC_SITE_ENABLED=true
TURNSTILE_SITE_KEY=...      # Cloudflare Turnstile, strongly recommended
TURNSTILE_SECRET_KEY=...
# Optional, shown with these defaults:
PUBLIC_SITE_FREE_MONTHLY_EMAILS=10000
PUBLIC_SITE_REVIEW_HOURS=48
PUBLIC_SITE_REPO_URL=https://github.com/alephcom/dmarc-processor
PUBLIC_SITE_OPERATOR="Aleph Communications Ltd."   # set this to your company
```

To get the Turnstile keys, open the Cloudflare dashboard → **Turnstile** → **Add widget**, enter your web UI hostname (e.g. `dmarc.example-msp.com`) and choose **Managed** mode. Without the keys the form still works, protected only by rate limiting and a hidden honeypot field, and `dmarc:install --check` shows a warning.

Then run:

```bash
docker compose up -d
```

`/` then shows a public page explaining the service, with a **Request a free account** form. Each request appears under **Admin → Account requests** (super-admins also get an in-app notification and an email). **Approve** creates the organization and emails the requester an invitation to join as owner; **Decline** can email them a short note pointing to the self-hosting instructions.

### Using your own name

The site name is `APP_NAME`, shown on the public pages, the sign-in screens and in emails. Your company name can differ: `DMARC_BRAND_NAME` is used on printable reports (it follows `APP_NAME` unless you set it), and `PUBLIC_SITE_OPERATOR` in the public site's "Operated by" line. The app can live on a bare domain: with `APP_HOST=example.ca`, reports go to `reports.example.ca`, and the bare domain's existing MX records for your own email are not affected. The installer then also sets `WWW_HOST=www.example.ca`, which redirects to the bare domain; give it an A/AAAA record pointing at the server. To redirect other names, list them all, e.g. `WWW_HOST="www.example.ca, old.example.net"`; the installer keeps your list.

To rename a running install, use `sudo ./install.sh --reconfigure`. Laravel names its queues, cache and sessions after `APP_NAME`, so the installer first pins the old names (`REDIS_PREFIX`, `CACHE_PREFIX`, `HORIZON_PREFIX`, `SESSION_COOKIE`): queued reports are still processed and nobody is signed out. If you only edit `APP_NAME` in `.env`, or the installer warns that it can't convert the old name, everyone has to sign in again and jobs still waiting are not run.

## 8. Cloudflare Tunnel (optional)

The web UI can be published through a [Cloudflare Tunnel](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/) instead of an open port 443. Reports arrive as email, which a tunnel can't carry, so ports **25** and **80** (for the mail server's certificate) stay open and `MX_HOSTNAME` still reveals the server's address.

1. In Cloudflare's Zero Trust dashboard, create a tunnel with the **cloudflared** connector, choose **Docker** and copy the command it shows. Don't run it: the installer only needs the token in it.
2. On the server, run the installer, answer yes to Cloudflare Tunnel and paste the token:

   ```bash
   sudo ./install.sh --reconfigure
   ```
3. In the tunnel, add a public hostname for `APP_HOST`, and one for each name in `WWW_HOST`. Names in another domain work if that domain is in the same Cloudflare account. Service type **HTTP**, URL `caddy:8081`. Cloudflare creates the DNS records; delete any old A/AAAA records for those names first.
4. Set the `MX_HOSTNAME` record to **DNS only** (grey cloud). Behind Cloudflare's proxy no reports arrive.
5. Turn off **Email Address Obfuscation** for the zone: it can garble the DMARC records people copy from the app.
6. Close port 443 in your firewall.

The installer sets `COMPOSE_FILE=docker-compose.yml:docker-compose.tunnel.yml` in `.env`, so all `docker compose` commands include the tunnel. It needs Docker Compose 2.24.4 or later. Cloudflare's free certificate covers `example.ca` and `www.example.ca`, but not deeper names such as `dmarc.app.example.ca`.

Cloudflare Access is a good extra lock on `/admin`. Don't put it on the whole site: customers, invitations and shared report links would be blocked.

To go back, restore the A/AAAA records, open port 443, and answer no when you run the installer with `--reconfigure`.

## 9. Separate mail relay (optional)

For an app server that can't accept mail on port 25. A small relay server runs only `smtp-receiver` (and Caddy, for its certificate) and delivers reports to the app over HTTPS through the tunnel, signed with `INGEST_HMAC_SECRET`. The app server opens no ports.

| Server | Runs | Inbound ports |
|---|---|---|
| App | everything except `smtp-receiver`, behind the tunnel (section 8) | none |
| Relay | `smtp-receiver`, Caddy | 25 and 80 |

`REPORTS_DOMAIN`, `MX_HOSTNAME` and the MX records don't change, and `MX_HOSTNAME` points at the relay. While the app is unreachable, the relay keeps accepted reports and retries for 72 hours, and tells senders to try the rest again later.

**App server:** run `sudo ./install.sh --reconfigure`, turn on Cloudflare Tunnel and answer yes to the relay question. That sets:

```
REMOTE_RECEIVER=true
COMPOSE_FILE=docker-compose.yml:docker-compose.tunnel.yml:docker-compose.remote-receiver.yml
```

**Relay:** clone the repository and create `.env` (mode 600) with:

```
COMPOSE_FILE=docker-compose.relay.yml
REPORTS_DOMAIN=reports.example-msp.com
MX_HOSTNAME=mx.reports.example-msp.com
ACME_EMAIL=ops@example-msp.com
RELAY_APP_URL=https://dmarc.example-msp.com
INGEST_HMAC_SECRET=the value from the app server's .env
```

```bash
docker compose up -d --build
```

Update the relay the same way after `git pull`; don't run `install.sh` on it. Cloudflare's bot and firewall rules must not challenge `/internal/*` on the web UI hostname, and don't put Cloudflare Access on that path.

### Turning an existing server into the relay

This moves the app and its history to a new server and leaves mail arriving where it does now. Senders retry reports that arrive during the move.

1. **Both servers:** get the same, current version of the repository (`git pull`). Don't rebuild the existing server yet.
2. **Existing server:** stop it and write the bundle, then copy it across. It contains secrets.
   ```bash
   sudo scripts/migrate.sh export
   ```
3. **New server:** restore the data without starting anything, then configure it as the app server above. On Arcane, clone into a folder named `dmarc` in its projects directory.
   ```bash
   sudo scripts/migrate.sh import ~/dmarc-migration-YYYYMMDD-HHMMSS.tar --no-start
   ```
   ```bash
   sudo ./install.sh --reconfigure
   ```
4. **Cloudflare:** delete the A/AAAA records for the web UI hostname and add it to the tunnel (section 8). Leave the MX host's records alone. Sign in and check your history is there.
5. **Existing server:** in `.env`, set `COMPOSE_FILE=docker-compose.relay.yml` and add `RELAY_APP_URL=https://<web UI hostname>`, then:
   ```bash
   docker compose up -d --build --remove-orphans
   ```
6. **Check:** `docker compose logs -f smtp-receiver` on the relay, and send a test report:
   ```bash
   scripts/smtp-test.py mx.reports.example-msp.com --to rua-<token>@reports.example-msp.com --domain customer.com
   ```

The old database and report files stay in the relay's Docker volumes. Keep them until you're satisfied, as a fallback; going back means losing anything received after the export. Then delete the bundle, and remove the `dmarc_mariadb_data`, `dmarc_app_storage` and `dmarc_redis_data` volumes and the unneeded secrets from the relay's `.env`.

## 10. Next

See [OPERATIONS.md](OPERATIONS.md) for upgrades, backups, moving to a new server, monitoring and troubleshooting.
