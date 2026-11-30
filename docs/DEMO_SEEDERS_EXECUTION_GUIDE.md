# Demo seeders execution guide

The demo dataset is for local, preview and test databases only. It is never
called by `DatabaseSeeder` and must never be run against production or an
unidentified database.

## Safety rules

1. Confirm the target with `php artisan config:show database.default` and
   `php artisan config:show database.connections.<connection>.database`.
2. Use a disposable database. Do not run `migrate:fresh`, `db:wipe`,
   `schema:drop`, deletions or any reset command to prepare it.
3. Back up any database that contains work you want to keep.
4. Keep `APP_ENV=production` blocked. Both `PCDR_PREVIEW_INIT=true` and
   `PCDR_DEMO_SEED=true` are required by `DemoSeedManifest::assertSeedable()`.
5. The 2027 achievement records are `status=draft` and `report_type=target`.
   They are planning targets and must not be published as achieved results.

## Full demo seed

```bash
PCDR_PREVIEW_INIT=true PCDR_DEMO_SEED=true php artisan db:seed --class="Database\\Seeders\\Demo\\DemoDatabaseSeeder" --force --no-interaction
```

Add `--env=<name>` before the flags when deliberately targeting a configured
non-production environment, for example `--env=e2e`.

Repeated seeding is idempotent: `DemoSeedManifest::ensureRow()` tracks only
rows the seeder inserted and does not overwrite administrator-created content.

## Preview initialization

```bash
PCDR_PREVIEW_INIT=true PCDR_DEMO_SEED=true php artisan pcdr:preview:initialize --no-interaction
```

`pcdr:preview:initialize` applies migrations and seeds reference data once.
It skips demo seeding when `settings.preview.initialized_at` already exists,
even if the demo flags are present. Use the explicit `db:seed` command above
when the marker exists and you intentionally want to add the demo dataset.

## Verification

```bash
php artisan pcdr:demo:verify
```

Verify the public modules and the seeded year selector in a browser before
treating the preview as ready.

## Cleanup

Always inspect first:

```bash
PCDR_DEMO_SEED=true php artisan pcdr:demo:cleanup --dry-run
```

Only after reviewing the complete deletion summary, and only on a disposable
database, run:

```bash
PCDR_DEMO_SEED=true php artisan pcdr:demo:cleanup --force
```

Cleanup refuses production, removes only rows recorded in the private demo
manifest, and deletes copied media files only when their checksum still
matches. Source photographs are never deleted.

See `docs/DEMO_SEED_DATA.md` for record counts, strategic-goal relationships,
the success-story ethics notice and image attribution.
