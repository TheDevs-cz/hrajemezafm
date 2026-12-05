# Operations runbook

## Environments
| | Where | Notes |
|---|---|---|
| Local dev | `docker compose up -d` | web `:${WEB_PORT:-8080}`, Postgres `:${DB_PORT:-5433}`, Mailpit `:${MAILPIT_PORT:-8025}`; worker: `docker compose --profile worker up -d worker` |
| Production | `https://hrajemezafm.online` on `lily.srv.thedevs.cz`, stack `/srv/hrajemezafm` | defined in the private infra repo (`apps/hrajemezafm/`), secrets in Infisical project `hrajemezafm` (env `prod`) |

Every published port of the dev stack is parametrised: `WEB_PORT=8190 DB_PORT=5499 MAILPIT_PORT=8099 docker compose up -d`.

## Quality gates (CI = `.github/workflows/ci.yml`)
```bash
docker compose run --rm -T -e SKIP_DATABASE_MIGRATIONS=true web vendor/bin/phpunit
docker compose run --rm -T -e SKIP_DATABASE_MIGRATIONS=true web sh -c 'bin/console cache:warmup -q && vendor/bin/phpstan analyse'
docker compose run --rm -T -e SKIP_DATABASE_MIGRATIONS=true web vendor/bin/php-cs-fixer check
docker run --rm -v "$PWD:/repo" ghcr.io/gitleaks/gitleaks:v8.28.0 git /repo --redact   # secret scan (public repo!)
```
CI also builds the production image and boots it against Postgres (`compose.ci.yaml`).

## Deploy
Push to `main` → CI → Release (`TheDevs-cz/ci` `_ship.yml`) builds `ghcr.io/thedevs-cz/hrajemezafm:sha-<sha>` and
HMAC-triggers `https://deploy.lily.srv.thedevs.cz/hooks/hrajemezafm`; the box runs `/srv/hrajemezafm/deploy.sh <tag>`
(secrets from Infisical → `db` up → blue-green `web` rollout (migrations run on container start) → restart `worker`).
A green Release only means *queued*. The real result: on the box `grep hrajemezafm /var/log/lily/deploy.log | tail`
(`run-queue: END app=hrajemezafm … result=OK|FAILED`) or check the running image:
`docker inspect --format '{{.Config.Image}}' hrajemezafm-web-1`.

**Tournament day (16. 1. 2027): no deploys** from the evening before until the final whistle, and take a manual
database dump before the groups start and after closing the groups:
```bash
ssh root@lily.srv.thedevs.cz 'cd /srv/hrajemezafm && docker compose exec -T db pg_dump -U hrajemezafm -Fc hrajemezafm > /root/hrajemezafm-$(date +%F-%H%M).dump'
```
Scheduled backups (DB + uploads volume) run twice a day via the lily backup labels.

## Accounts
```bash
# create or reset an admin (ROLE_ADMIN = správce, ROLE_SCORER = zapisovatel výsledků)
ssh root@lily.srv.thedevs.cz
cd /srv/hrajemezafm && printf '%s\n' "$PASSWORD" | docker compose exec -T web bin/console app:admin:create someone@example.com --role=ROLE_SCORER --password-stdin
```
The initial organiser account's password is stored in Infisical (`hrajemezafm` / `prod` / `ADMIN_PASSWORD`).

## Mail
Sent asynchronously by the `worker` container (Messenger, Doctrine transport). Failed messages:
```bash
docker compose exec web bin/console messenger:failed:show
docker compose exec web bin/console messenger:failed:retry
docker compose exec web bin/console mailer:test someone@example.com   # SMTP smoke test
```
E-mail texts live in `templates/emails/` (drafts until the club supplies final texts).

## Tournament administration
- Registration open/closed: admin → Nastavení.
- Test/demo helpers (`app:demo:*`, admin tab „Testování“) only work with `APP_TEST_TOOLS=1`, which is **never** set on
  production.
- After an edition: export players/results (admin → Hráči → export CSV), then anonymise personal data
  (admin → Nastavení, or `bin/console app:gdpr:anonymize-edition <edition-slug>`). This wipes name, e-mail, phone,
  age, note and custom team (name and logo file) of every player, and deletes the queued and failed e-mails
  (`messenger_messages`) that contain their addresses. Nicknames, catalog teams and results stay.
- New edition: currently created by a migration/console (no UI yet).

## Monitoring
- Container healthcheck + Traefik health check on `/-/health-check/liveness`; blackbox probe of the public URL (reachability
  + TLS) via the `blackbox.url` label: alerts come from the lily Alertmanager.
- Errors: Sentry project `thedevscz/hrajemezafm` (release = git sha).
- Logs: JSON on stderr, buffered until an error (`fingers_crossed`). The `deprecation` channel is not logged on
  production; deprecations show in `var/log/dev.log` locally.
