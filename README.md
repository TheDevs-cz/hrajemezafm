# Stovky × Polárka eCup — hrajemezafm.online

Website, player registration and tournament administration for the eSport tournament
**Stovky × Polárka eCup** (FIFA Cup + NHL Cup), organised by Fotbal FM and HC Frýdek-Místek.

Symfony 8.2 · PHP 8.5 (FrankenPHP) · PostgreSQL 17 · Twig + Stimulus/Turbo · deployed to `lily.srv` via
[TheDevs-cz/ci](https://github.com/TheDevs-cz/ci).

## Local development

```bash
docker compose up -d                       # web on :8080, Postgres on :5433, Mailpit on :8025
WEB_PORT=8190 DB_PORT=5499 docker compose up -d   # every published port is overridable
docker compose exec web vendor/bin/phpunit
```

See `docs/` for architecture and operations.

**No secrets in this repository.** `.env*` hold safe defaults only; production values live in Infisical and the
lily.srv infra repo.
