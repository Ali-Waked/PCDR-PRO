# Volunteering removal

## Scope

The volunteering module has been removed from every active application surface. The change removes access and presentation only; it does not rewrite history or destroy records.

Removed from active use:

- Public inquiry intake for volunteering. Public contact and complaint intake remain available.
- CMS inquiry tab, metric, filtering and any `volunteer` inquiry type.
- Hidden operations routes/resources and dashboard configuration for volunteer records.
- Dashboard card and CMS UI that surfaced volunteer counts.
- `volunteers.*` permission definitions, role assignments and translated resource labels.
- Homepage/seed copy that promoted volunteering as an active programme.
- Volunteering-specific events, listeners, jobs, notifications, request classes and models used only by the active module.
- Navigation labels and documentation that presented volunteering as an active feature.

Preserved intentionally:

- Historical database tables and rows, including `volunteer_inquiries`, `volunteers`, `volunteer_teams`, `volunteer_team_members`, `volunteer_assignments`, `volunteer_trainings` and `volunteer_training`.
- Uploaded files and media references attached to historical records.
- Contact messages, complaints, partnership inquiries, news, projects, programmes/interventions, media, gallery, settings, CMS and shared navigation.
- Shared inquiry services, email delivery logging, notification infrastructure and RBAC services still used by other workflows.
- Executed migrations. No historical migration was edited and no table was dropped.

## Database handling

Volunteering tables are deliberately left in place so historical records and uploaded evidence remain available for authorized audit/export processes. The removal does not execute a destructive migration.

A single forward-only migration, `2026_11_28_190000_remove_volunteer_permissions.php`, removes only unused `volunteers.*` permission rows and their role assignments. Its `down()` is a no-op because restoring a removed capability is not part of this change. The migration was not executed as part of implementation.

## Active surfaces after removal

- Inquiry routes accept only `contact` and `complaint` types.
- Admin and CMS navigation no longer contain volunteer destinations.
- Operations configuration no longer exposes volunteer resources.
- Permissions no longer define `volunteers.*` capabilities.
- Notification categories no longer contain a volunteer category.
- Homepage and dashboard copy no longer advertises an active volunteering workflow.

Historical and architectural documents may still reference preserved tables for data-retention and audit context. Those references do not create active routes, permissions or UI surfaces.

## Verification

Verification performed before commit:

- `php -l` on all changed PHP files.
- Targeted Laravel tests for navigation, notifications, operations and removed public routes.
- Full PHPUnit suite.
- Node tests and `npm run build`.
- `php artisan route:list` inspection confirming no active volunteering route names.
- Repository searches confirming no active volunteering permissions, navigation items, routes or notification types remain.

Historical table names may still appear in migration files, data-retention documentation and tests that assert the tables are preserved. Those references are expected.
