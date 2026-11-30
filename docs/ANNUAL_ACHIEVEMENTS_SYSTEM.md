# Annual Achievements & Impact Statistics System

## Audit and decision

Before this change, public impact figures were duplicated in CMS homepage items and static copy on the achievements page. There was no single editable record with an audit-friendly status, year, and report type.

The new system makes the database the only authoritative source for annual figures:

- `achievement_years` holds one row per reporting year.
- `achievement_metrics` holds the indicators for each year.
- `AchievementService` is the only read/write path used by the admin dashboard, public achievements page, and homepage impact section.
- The existing CMS `impact` section still controls heading text and section visibility; it no longer owns numeric statistics.
- The existing public route `/{locale}/about/achievements` and its Inertia component were kept so current links continue to work.

## Schema

Migration: `database/migrations/2026_11_30_140000_create_annual_achievements_schema.php`

### `achievement_years`

- `year` (unique, 1900–2100 in validation)
- `title_ar`, `title_en`, `description_ar`, `description_en`
- `report_type`: `target` or `achieved`
- `status`: `draft`, `published`, or `archived`
- `is_default`
- `published_at`
- timestamps

### `achievement_metrics`

- `achievement_year_id` (foreign key, cascade delete)
- `key` (unique per year, slug-style)
- `label_ar`, `label_en`
- `value` (decimal 2)
- `unit_ar`, `unit_en`, `description_ar`, `description_en`
- `icon` (allow-listed icon name)
- `sort_order`
- `is_visible`
- timestamps

Models: `App\Models\AchievementYear`, `App\Models\AchievementMetric`.

## Administration

Route prefix: `/{locale}/admin/achievements`

| Method | Route name | Purpose |
| --- | --- | --- |
| GET | `admin.achievements.index` | Dashboard with summary and all years |
| GET/POST | `admin.achievements.create` / `store` | Create a reporting year |
| GET/PUT/DELETE | `admin.achievements.edit` / `update` / `destroy` | Edit or remove a year |
| POST | `admin.achievements.publish` / `unpublish` / `archive` | Change lifecycle status |
| POST | `admin.achievements.default` | Set the public default year |
| POST/PUT/DELETE/POST | `admin.achievements.metrics.*` | Create, edit, delete, reorder metrics |

Permissions: `achievements.view`, `achievements.create`, `achievements.update`, `achievements.delete`, `achievements.publish`. They are registered in `config/permissions.php` and surfaced in `config/admin_navigation.php`.

Rules enforced by `AchievementService` and `AchievementController`:

- Only published years are visible publicly.
- Only visible metrics are exposed publicly.
- A default year must be published; setting a default clears the flag on all other years.
- Unpublishing or archiving a year clears its default flag.
- Metrics are scoped to their parent year; cross-year edits/deletes fail with 404.
- Metric keys are unique within a year and restricted to `a-z`, `0-9`, `_`, and `-`.
- Cache invalidation runs after every year/metric mutation.

Admin pages live in `resources/js/Pages/Admin/Achievements/` and use the existing dashboard UI patterns.

## Public achievements page

`App\Http\Controllers\Public\AchievementsController` replaces the former static `AboutChildController::achievements` handler. It:

- checks `about_achievements` visibility with the existing page-visibility mechanism;
- passes only published years and visible metrics;
- accepts an optional `?year=` selector;
- falls back to the published default year (or latest published year);
- labels figures as **planned targets** or **achieved results** using `report_type`;
- keeps AR/EN metadata, direction, and canonical/alternate links.

The Vue page is `resources/js/Pages/Public/About/Achievements.vue`.

## Homepage impact section

`App\Http\Controllers\Public\HomeController` passes `achievements` from `AchievementService::homepagePayload()`. `resources/js/Pages/Public/Home.vue` forwards that prop only to the `impact` section.

`resources/js/Components/RedesignHome/ProImpact.vue` renders those database metrics. It no longer reads `stat-*` or `target-*` CMS items for numbers. The `impact` CMS section remains the switch for showing/hiding the whole section and supplies the heading/fingerprint introduction.

## Caching

Public reads use short-lived cache keys:

- `achievements.published-years`
- `achievements.year-{id}`

`AchievementService::flush()` forgets these keys after create, update, publish, unpublish, archive, default, delete, reorder, and metric changes. No manual cache clearing is needed after admin edits.

Only plain arrays are written to these keys. Laravel 13 disables restoring PHP classes from cache by default, so storing Eloquent models there can produce `__PHP_Incomplete_Class` values on a cache hit. The service validates cached arrays, hydrates them back into Eloquent models, and discards any unreadable legacy payload before rebuilding it from the database.

## Initial 2027 seed data

`database/seeders/Demo/DemoAchievementsSeeder.php` is called from `DemoDatabaseSeeder`.

It creates exactly seven 2027 indicators:

1. Families benefiting from food security programs — 500
2. Supported small businesses — 50
3. Orphans benefiting from care programs — 100
4. People with disabilities benefiting from support and empowerment programs — 100
5. Beneficiaries of psychosocial support programs — 200
6. Young men and women benefiting from training and capacity building — 500
7. Active community committees — 10

The year is seeded as `report_type=target`, `status=draft`, `is_default=false`, `published_at=null`. These are **planning targets, not verified results**. The seeder is idempotent and never overwrites records created by administrators. Nothing is publicly visible until an authorized administrator reviews and publishes the year.

## Tests

`tests/Feature/AnnualAchievementsSystemTest.php` covers:

- permission gating;
- duplicate years and publication/default rules;
- metric CRUD, ordering, and cross-year ownership;
- public filtering of draft/archived years and hidden metrics;
- year selector fallback behavior;
- cache invalidation;
- recovery from unserializable legacy cache payloads;
- admin dashboard props;
- homepage payload locale labels;
- exact 2027 seeder contents as unpublished targets.

Run with:

```bash
php -d memory_limit=1G vendor/bin/phpunit --colors=never tests/Feature/AnnualAchievementsSystemTest.php
```

## Deployment and management notes

1. Run the new migration.
2. Run `php artisan pcdr:permissions:sync` so the five new permissions are assigned to existing roles as appropriate.
3. Run demo seeders only in demo/development environments. Production should create years through the admin UI after figures are verified.
4. If the homepage should show a specific year, publish that year and mark it as default.
5. To retract a figure, unpublish or archive its year; do not edit public CMS copy.

## Limitations

- No import/export workflow was added; data is managed through the admin screens.
- No approval chain beyond existing role permissions was introduced.
- `target` rows must not be presented as achieved outcomes without authorized review and an explicit change to `achieved`.
