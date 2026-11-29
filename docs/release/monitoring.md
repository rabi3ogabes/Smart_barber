# Logging, error reporting and uptime (Phase 15)

| What | How | Alert |
|---|---|---|
| **Errors (backend)** | Sentry Laravel SDK (`SENTRY_LARAVEL_DSN`). Unhandled exceptions are reported. SQL bindings are off. 5 % of transactions are traced. | New issue, or spike > 20/min → on-call |
| **Errors (apps)** | Sentry Flutter (`SENTRY_DSN` define): Flutter, platform and zone errors. No PII, screenshots or view hierarchy. 5 % of sessions are traced for startup and screen timings. | Crash-free sessions < 99.5 % |
| **Failed jobs** | `Queue::failing` logs `critical`, which goes to Sentry. Failed jobs are kept in Horizon (7 days). | Any failure in the `payments` or `webhooks` queues |
| **Queue health** | Horizon dashboard (`admin.` host, platform admin + 2FA) and `horizon:snapshot` every 5 min | Horizon `LongWaitDetected`: > 60 s on `default`/`notifications`, > 30 s on `payments`/`webhooks` |
| **Slow queries** | `SLOW_QUERY_MS=500` writes `storage/logs/slow-queries-*.log` (14 days) | Weekly review |
| **App logs** | `daily` (14 days) + `stderr`, shipped by the host's log agent | — |
| **Uptime** | External monitor, every 1 min from 2+ regions (Better Stack, UptimeRobot or similar) on: `https://smartbarber.app/up`, `https://api.smartbarber.app/api/v1/meta/app-config`, a salon dashboard login page, and the TCP/TLS check `wss://ws.smartbarber.app` | 2 failed checks in a row → SMS + call |
| **Scheduler** | `analytics:aggregate` (every 15 min) pings `SCHEDULER_HEARTBEAT_URL` on success | No ping for 30 min |
| **Backups** | `backup.sh` pings `BACKUP_OK_PING_URL` or `BACKUP_FAIL_PING_URL` (cron) | No OK ping for 26 h |
| **TLS** | Certificate expiry check on the monitor | < 14 days left |
| **Disk, CPU, memory** | Host metrics (provider agent) | Disk > 80 %, memory > 90 % for 10 min |

The on-call rota and contact numbers are kept in the operations runbook, not in this repository.
