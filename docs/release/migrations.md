# Zero-downtime migrations: expand → migrate → contract (Phase 15)

During a deploy, the old code and the new code both run against the same database for a few seconds: the new release migrates, then the symlink switches, and Horizon workers drain on the old code. A rollback also puts the old code back on the new schema. So **every migration in a release must work with the previous release's code.**

| Allowed in any release (expand) | Only in a later, separate release (contract) |
|---|---|
| New table | Drop a table |
| New nullable column, or one with a default | Drop a column |
| New index (InnoDB builds it online: `ALGORITHM=INPLACE, LOCK=NONE`) | Rename a column or table |
| Widening a column (VARCHAR 100 → 191) | Narrowing a type, adding NOT NULL to existing data |
| Backfill in a queued job, in chunks | `->change()` that rewrites the table |

**Rename a column, the safe way (3 releases):**
1. Add the new column; the code writes both and reads the old one.
2. Backfill with a job; the code reads the new one.
3. Drop the old column.

**Big tables** (`bookings`, `payments`, `notification_logs`, `stock_movements`, the ledgers): never run a blocking `ALTER` during opening hours. Test the migration's duration on the perf database first (`DB_DATABASE=smartbarber_perf php artisan migrate --pretend`, then a real run on a restored copy).

The release workflow refuses a tag whose new migrations contain `dropColumn`, `renameColumn`, `drop(`, `dropIfExists` or `->change()`. A contract release still contains one of these words, so it goes out with a reviewer's sign-off: put "contract:" in the tag message, and run that step by hand on the production environment.

`migrate --force --isolated` runs once even when several servers deploy at the same moment.
