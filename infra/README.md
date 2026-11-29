# Infrastructure as documented code (Phase 15)

Everything a server needs is in this folder. Secrets are never here: they live in the server's `.env` and the CI secret store.

## Environments
| | local | staging | production |
|---|---|---|---|
| URL | `*.smartbarber.test` | `*.staging.smartbarber.app` | `*.smartbarber.app` |
| Deploys | — | every green push to `main` (`.github/workflows/deploy-staging.yml`) | a `v*.*.*` tag plus reviewer approval (`release.yml`) |
| Data | seeders / `smartbarber:demo-salon` | demo salons, Tap test keys | real |
| Env file | `backend/.env.example` | `env/staging.env.example` | `env/production.env.example` (every variable, documented) |

## Production topology
```
                 ┌─────────── CDN (media.) ── S3 media bucket (private, versioned)
 Users ── TLS ──►│ Nginx (nginx/smartbarber.conf)
                 │   *.  admin.  api.  →  PHP-FPM  →  Laravel (current release)
                 │   ws.            →  Reverb :8080 (Supervisor)
                 └── Horizon workers (Supervisor) ─┬─ Redis (cache, queues, sessions, locks)
                     Scheduler (cron, onOneServer) ┘─ MySQL 8 (managed, TLS, daily encrypted backup → S3, 30 days)
 Sentry (errors, apps + backend) · uptime monitor (docs/release/monitoring.md)
```
One app server is enough at launch. To scale out:
- Add servers behind a load balancer; they share Redis and MySQL.
- Every scheduled task is already `onOneServer`.
- Reverb must run on one host, or set `REVERB_SCALING_ENABLED=true` (it uses Redis pub/sub).

## Files
| File | Installs to | Purpose |
|---|---|---|
| `nginx/smartbarber.conf` | `/etc/nginx/sites-enabled/` | hosts, TLS, PHP-FPM, Reverb proxy, asset caching |
| `supervisor/smartbarber.conf` | `/etc/supervisor/conf.d/` | Horizon + Reverb as `deploy` |
| `cron/smartbarber` | `/etc/cron.d/` | scheduler every minute, daily backup with heartbeat |
| `deploy/deploy.sh` | run from CI over SSH | zero-downtime release, auto switch-back on failed health check |
| `deploy/rollback.sh` | run by hand | switch to the previous release |
| `backup/backup.sh`, `backup/restore.sh` | cron / by hand | encrypted dump to S3; restore into an empty database |
| `s3-lifecycle.json` | backups bucket | expire backups after 30 days |
| `env/*.env.example` | reference | every env var, secrets marked (S) |

## First server setup (Ubuntu 24.04)
1. Packages: `nginx php8.3-fpm php8.3-{mysql,redis,gd,intl,mbstring,bcmath,zip,curl,xml} composer nodejs(22) supervisor mysql-client awscli`.
2. `adduser --disabled-password deploy`. Give it an SSH key for CI. Give it a sudoers rule for **only** `/usr/bin/systemctl reload php8.3-fpm`.
3. PHP-FPM pool `smartbarber` runs as `deploy`, socket `/run/php/php8.3-fpm-smartbarber.sock`. Set `opcache.validate_timestamps=0`; the deploy reload clears the cache.
4. Create `/var/www/smartbarber/shared/.env` from `env/production.env.example` (0600, deploy) and `/etc/smartbarber/backup.{env,key}` (0400, deploy).
5. As `deploy`: clone, then run `infra/deploy/deploy.sh vX.Y.Z` once. Install the nginx, supervisor and cron files above.
6. Apply the S3 lifecycle:
   ```bash
   aws s3api put-bucket-lifecycle-configuration --bucket smartbarber-backups --lifecycle-configuration file://infra/s3-lifecycle.json
   ```
7. Run the go-live checklist (`docs/release/go-live-checklist.md`).
