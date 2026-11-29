# Rollback plan (Phase 15)

**Rule:** roll back first, investigate second. Either of the two named release owners may decide; no meeting is needed.

## When to roll back (any one is enough)
- `/up` or the API smoke test fails for more than 2 minutes after a deploy.
- 5xx rate above 2 % for 5 minutes, or a new Sentry issue affecting more than 20 users.
- Payments, bookings or check-in are broken for any salon.
- A tenant-isolation or data-exposure suspicion. Roll back, then follow the incident process: preserve logs and notify the security owner.
- Horizon `payments` or `webhooks` queues fail jobs repeatedly.

## Level 1 — Code rollback (1–2 minutes, the normal case)
The deploy script already switches back on its own when the health check fails. To roll back by hand, on **each** app server as `deploy`:
```bash
/var/www/smartbarber/current/infra/deploy/rollback.sh
```
To go to a specific release instead:
```bash
/var/www/smartbarber/current/infra/deploy/rollback.sh 20261215093000
```
This swaps the `current` symlink, reloads PHP-FPM, restarts Horizon and Reverb, and runs the health check. The last 5 releases are kept.

The database is **not** touched. That is safe because each release's migrations are expand-only (`migrations.md`): the previous code runs on the new schema.

**Mobile apps.** A store release can't be pulled back. Instead:
- Stop a staged rollout (Play: halt rollout; App Store: pause phased release).
- The backend stays compatible with the previous two app versions (API `v1`, additive changes only).
- For a dangerous app bug, raise the minimum version in app-config to force the fixed build.

Then: tell the status channel, open an incident note, and fix forward on a branch. The fix goes through CI like any release.

## Level 2 — Bad data written by a bad release (minutes to hours)
Do **not** restore the whole database over live data; that would also erase every good booking and payment since the backup.
1. Roll back the code (Level 1) so no more bad data is written.
2. Find the affected rows from the audit log (`audit_logs`), the ledgers and the release time window.
3. Fix with a reviewed, tested artisan command or migration:
   - Financial and ledger records get **reversal rows**, never edits (CLAUDE.md rule 3/4).
   - Other rows get targeted updates.
4. Restore the latest backup into a **scratch** database if you need the before-values:
   ```bash
   DB_DATABASE=smartbarber_restore infra/backup/restore.sh <file>
   ```
   (it refuses a non-empty target). Copy only the rows needed.

## Level 3 — Database lost or corrupt (disaster recovery)
Targets: **RPO ≤ 24 h** (daily backup; managed-MySQL point-in-time recovery, if enabled, gives RPO of about 5 min), **RTO ≤ 2 h**.
1. Put the dashboard and API in maintenance:
   ```bash
   php artisan down --render="errors::503" --retry=60
   ```
   The apps show their "unavailable, try again" state.
2. Create a fresh database. Restore the newest good backup (`restore.sh`). The drill took 56 s for 870 k rows; production will scale with size.
3. Check the `.sha256` sidecar and row counts. Run `php artisan migrate --force` (no-op if the schema matches).
4. Point `DB_HOST` at the restored database and run `php artisan config:cache` on every server, then `php artisan up`.
5. Reconcile from outside sources for the gap since the backup:
   - Payments: from the Tap dashboard (webhook replay is idempotent).
   - WhatsApp delivery: from Meta.
   - Bookings: tell the affected salons.
6. Write the incident report within 48 h.

## Restore drill
Repeat it every quarter and after any schema-heavy phase: restore last night's backup into a scratch database, compare checksums and row counts, and record the time in `docs/audit/report.md`.
